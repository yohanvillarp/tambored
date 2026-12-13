<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Ai\Runtime\AiMode;
use Cauce\Ai\Runtime\OperationService;
use Cauce\Reports\Domain\PdfCitations;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException;
use TYPO3\CMS\Core\Site\SiteFinder;

final class PublishedResourceSearch
{
    public const SCOPES = ['cauce', 'tambopata', 'participa', 'transparencia', 'servicios', 'turismo', 'ambiente'];

    private const PORTAL_LABELS = [
        'cauce' => 'Cauce',
        'tambopata' => 'Tambopata',
        'participa' => 'Participación',
        'transparencia' => 'Transparencia',
        'servicios' => 'Servicios',
        'turismo' => 'Turismo',
        'ambiente' => 'Ambiente',
    ];

    private const GEO_TERMS = [
        'puerto', 'maldonado', 'madre', 'dio', 'dios', 'tambopata',
        'cauce', 'peru', 'region', 'provincia', 'ciudad', 'local',
    ];

    private const SYNONYMS = [
        'basura' => ['residuo', 'limpieza', 'botadero'],
        'residuo' => ['basura', 'limpieza'],
        'hueco' => ['bache', 'pista', 'via'],
        'bache' => ['hueco', 'pista', 'via'],
        'luz' => ['alumbrado', 'iluminacion', 'poste'],
        'agua' => ['drenaje', 'inundacion', 'lluvia', 'rio'],
        'lluvia' => ['inundacion', 'drenaje', 'riesgo'],
        'tramite' => ['servicio', 'requisito', 'licencia'],
        'servicio' => ['tramite', 'orientacion'],
        'reclamo' => ['reporte', 'incidencia', 'denuncia'],
        'queja' => ['reporte', 'incidencia'],
        'gasto' => ['presupuesto', 'documento', 'transparencia'],
        'lago' => ['atractivo', 'turismo', 'reserva'],
        'bosque' => ['ambiente', 'conservacion', 'fauna'],
    ];

    public function __construct(
        private readonly SiteFinder $sites,
        private readonly EditorialCatalog $catalog,
        private readonly ReportWorkflow $workflow,
        private readonly OperationService $operations,
        private readonly AiMode $mode,
        #[Autowire(service: 'cache.hash')]
        private readonly FrontendInterface $cache,
    ) {}

    public function search(string $scope, string $query, bool $assisted, int $visitMinutes = 0, bool $landOnly = false): array
    {
        if (!in_array($scope, self::SCOPES, true) || !mb_check_encoding($query, 'UTF-8') || mb_strlen($query) > 240
            || $visitMinutes < 0 || $visitMinutes > 720 || preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}|\b\d{8,}\b/iu', $query)
        ) {
            throw new WorkflowException('invalid_query');
        }
        $terms = self::terms($query);
        if ($terms === []) {
            return ['mode' => 'manual', 'assistedUnavailable' => false, 'results' => []];
        }
        $semanticTerms = array_values(array_diff($terms, self::GEO_TERMS));
        $expanded = self::expandSynonyms($semanticTerms !== [] ? $semanticTerms : $terms);
        $resources = match ($scope) {
            'transparencia' => $this->passages($expanded),
            'turismo' => $this->attractions($visitMinutes, $landOnly),
            'ambiente' => [...$this->environmentCategories(), ...$this->resources($scope), ...$this->passages($expanded, environmentalOnly: true)],
            'cauce' => [...$this->resources($scope), ...$this->attractions(0, false), ...$this->environmentCategories()],
            default => $this->resources($scope),
        };
        $normalizedQuery = self::normalize($query);
        $scores = [];
        $semanticScores = [];
        $exactTitleHits = [];
        foreach ($resources as $candidate) {
            $titleNorm = self::normalize($candidate['title']);
            $isExactTitle = $normalizedQuery !== '' && ($titleNorm === $normalizedQuery || (count($terms) <= 2 && str_contains($titleNorm, $normalizedQuery)));
            $exactTitleHits[$candidate['id']] = $isExactTitle;

            $semScore = $semanticTerms !== []
                ? self::score($semanticTerms, $candidate['title']) * 3
                    + self::score($expanded, $candidate['text'] . ' ' . ($candidate['keywords'] ?? ''))
                : 0;
            $geoBonus = ($semScore > 0 || $isExactTitle) ? min(1, self::score($terms, $candidate['title'] . ' ' . $candidate['text'])) : 0;
            $semanticScores[$candidate['id']] = $semScore;
            $scores[$candidate['id']] = ($isExactTitle ? 8 : 0) + $semScore + $geoBonus;
        }
        usort($resources, static fn (array $a, array $b): int => $scores[$b['id']] <=> $scores[$a['id']]);
        $manual = array_values(array_slice(array_filter(
            $resources,
            static fn (array $candidate): bool => $exactTitleHits[$candidate['id']] || $semanticScores[$candidate['id']] >= 2,
        ), 0, 5));
        $responseMode = 'manual';
        $selection = $manual;

        $topId = $manual[0]['id'] ?? null;
        $topScore = $topId !== null ? $scores[$topId] : 0;
        $topSemantic = $topId !== null ? $semanticScores[$topId] : 0;
        $secondScore = isset($manual[1]) ? $scores[$manual[1]['id']] : 0;
        $confidentManual = $topId !== null && (
            $exactTitleHits[$topId]
            || $topSemantic >= 6
            || ($topSemantic >= 4 && ($topScore - $secondScore) >= 2)
        );
        $allowAi = $assisted && !$confidentManual && !self::isPromptInjection($query) && $resources !== [];

        if ($allowAi) {
            $pool = self::balancedPool($resources, $scores, 18);
            $byId = array_column($pool, null, 'id');
            $mode = getenv('CAUCE_PUBLIC_ASSIST_MODE');
            $ids = null;
            if ($mode === 'test' && !\TYPO3\CMS\Core\Core\Environment::getContext()->isProduction()) {
                $ids = array_column($manual, 'id');
                $responseMode = 'test';
            } elseif ($mode === 'live' && $this->mode->isLive() && $this->mode->hasKey()) {
                $result = $this->operations->run('resources.select', [
                    'query' => $query,
                    'scope' => $scope,
                    'candidates' => array_map(static fn (array $candidate): array => [
                        'id' => $candidate['id'],
                        'title' => $candidate['title'],
                        'category' => $candidate['category'] ?? '',
                        'portal' => $candidate['portal'] ?? '',
                        'text' => mb_substr($candidate['text'] . ' ' . ($candidate['keywords'] ?? ''), 0, 320),
                    ], $pool),
                ]);
                if (!$result->fallback && $result->accountVerified && is_array($result->proposal['ids'] ?? null)) {
                    $ids = array_slice(array_unique($result->proposal['ids']), 0, 4);
                    $responseMode = 'live';
                }
            }
            if ($ids !== null) {
                $accepted = [];
                foreach ($ids as $id) {
                    if (is_string($id) && isset($byId[$id])) {
                        $accepted[] = $byId[$id];
                    }
                }
                if ($accepted !== [] || $manual === []) {
                    $selection = $accepted;
                } else {
                    $responseMode = 'manual';
                }
            }
        }

        return [
            'mode' => $responseMode,
            'assistedUnavailable' => $allowAi && $responseMode === 'manual',
            'results' => array_map(static function (array $resource): array {
                unset($resource['keywords']);
                return $resource;
            }, $selection),
        ];
    }

    private function resources(string $scope): array
    {
        $portals = match ($scope) {
            'tambopata' => ['tambopata', 'ambiente', 'servicios'],
            'ambiente' => ['ambiente'],
            default => ['cauce', 'tambopata', 'participa', 'transparencia', 'servicios', 'turismo', 'ambiente'],
        };
        $pages = $this->catalog->liveRecords('pages', ['doktype' => 1]);
        $byParent = [];
        foreach ($pages as $row) {
            if ((bool)$row['extendToSubpages'] || !in_array(trim((string)$row['fe_group']), ['', '0'], true)
                || (int)$row['sys_language_uid'] !== 0
            ) {
                continue;
            }
            $byParent[(int)$row['pid']][] = $row;
        }
        $roots = array_column($byParent[0] ?? [], null, 'uid');
        $resources = [];
        foreach ($portals as $portal) {
            $site = $this->sites->getSiteByIdentifier($portal);
            if (!isset($roots[$site->getRootPageId()])) {
                continue;
            }
            $queue = [$roots[$site->getRootPageId()]];
            while ($queue !== []) {
                $page = array_shift($queue);
                $uid = (int)$page['uid'];
                $url = (string)$site->getRouter()->generateUri($uid, type: 'url');
                $summary = trim((string)($page['description'] ?: $page['subtitle'] ?: ''));
                if ($summary === '') {
                    $summary = trim((string)$site->getSettings()->get('cauce.portalLead', ''));
                }
                $bodyIndex = '';
                $related = [];
                foreach (array_slice($this->catalog->liveRecords('tt_content', ['pid' => $uid]), 0, 4) as $block) {
                    if (!in_array(trim((string)$block['fe_group']), ['', '0'], true)) {
                        continue;
                    }
                    $bodyIndex .= ' ' . strip_tags((string)$block['header']) . ' ' . strip_tags((string)$block['bodytext']);
                    if ($portal !== 'ambiente' || $uid !== 14 || $block['CType'] !== 'cauce_editorial_band') {
                        continue;
                    }
                    foreach ($this->catalog->liveRecords('tx_tamboredsitepackage_item', [
                        'parent_uid' => (int)$block['uid'], 'parent_table' => 'tt_content', 'parent_field' => 'tx_tambored_items',
                    ], 'sorting') as $publication) {
                        $link = (string)$publication['link'];
                        $host = parse_url($link, PHP_URL_HOST);
                        if (parse_url($link, PHP_URL_SCHEME) !== 'https' || !in_array($host, ['www.gob.pe', 'sigrid.cenepred.gob.pe'], true)) {
                            continue;
                        }
                        $related[] = [
                            'id' => 'publication-' . $publication['uid'],
                            'title' => $publication['title'],
                            'portal' => 'Ambiente',
                            'category' => 'Publicación',
                            'text' => self::cleanExcerpt(strip_tags((string)$publication['body']), 180),
                            'url' => $link,
                        ];
                    }
                }
                array_push($resources, ...$related);
                $keywords = match ($portal) {
                    'participa' => 'reportes incidencias baches bache foto reclamo seguimiento mapa CAU',
                    'ambiente' => 'alertas medio ambiente drenajes residuos río inundaciones conservación',
                    'transparencia' => 'documentos cifras presupuesto indicadores archivo PDF',
                    'tambopata' => 'publicaciones agenda comunicado Puerto Maldonado municipio',
                    'servicios' => 'requisitos licencia trámite orientación',
                    default => '',
                };
                $resources[] = [
                    'id' => 'page-' . $uid,
                    'title' => $page['title'],
                    'portal' => self::PORTAL_LABELS[$portal] ?? ucfirst($portal),
                    'category' => 'Página',
                    'text' => self::cleanExcerpt($summary, 180),
                    'keywords' => trim($keywords . ' ' . $bodyIndex),
                    'url' => $url,
                ];
                array_push($queue, ...($byParent[$uid] ?? []));
            }
        }
        if ($scope !== 'ambiente') {
            $tambopata = $this->sites->getSiteByIdentifier('tambopata');
            $root = $tambopata->getRootPageId();
            if (isset($roots[$root])) {
                foreach ($this->catalog->liveRecords('tx_tamboredsitepackage_activity', ['pid' => $root]) as $activity) {
                    $anchor = $activity['kind'] === 'event' ? 'actividad-' : 'publicacion-';
                    $resources[] = [
                        'id' => 'activity-' . $activity['uid'],
                        'title' => $activity['title'],
                        'portal' => 'Tambopata',
                        'category' => $activity['kind'] === 'event' ? 'Agenda' : 'Publicación',
                        'text' => self::cleanExcerpt(strip_tags((string)$activity['summary']), 180),
                        'url' => (string)$tambopata->getRouter()->generateUri($root, type: 'url') . '#' . $anchor . $activity['uid'],
                    ];
                }
            }
            $catalogUrl = (string)$this->sites->getSiteByIdentifier('servicios')->getRouter()->generateUri(231, type: 'url');
            foreach ($this->workflow->procedures() as $procedure) {
                $resources[] = [
                    'id' => 'service-' . $procedure['identifier'],
                    'title' => $procedure['heading'],
                    'portal' => 'Servicios',
                    'category' => 'Trámite',
                    'text' => self::cleanExcerpt((string)$procedure['disclaimer'], 180),
                    'keywords' => implode(' ', $procedure['keywords']),
                    'url' => $catalogUrl . '#tramite-' . rawurlencode($procedure['identifier']),
                ];
            }
        }
        return $resources;
    }

    private function environmentCategories(): array
    {
        $router = $this->sites->getSiteByIdentifier('participa')->getRouter();
        $records = [];
        foreach ($this->catalog->liveRecords('tx_caucereports_category') as $row) {
            if ($row['scope'] === 'participacion' || !in_array($row['identifier'], ['residuos', 'inundacion', 'espacio_publico'], true)) {
                continue;
            }
            $category = $row['identifier'];
            $keywords = match ($category) {
                'residuos' => 'basura desechos acumulación botadero',
                'inundacion' => 'agua desborde drenaje quebrada aniego',
                default => 'parque jardín vereda áreas verdes espacio público',
            };
            $records[] = [
                'id' => 'env-' . $category,
                'title' => $row['title'],
                'portal' => 'Ambiente',
                'category' => 'Categoría ambiental',
                'text' => 'Categoría para registrar una incidencia ambiental.',
                'keywords' => $keywords,
                'url' => (string)$router->generateUri(210, ['ambito' => 'ambiente', 'categoria' => $category], 'estudio-reporte', 'url'),
            ];
        }
        return $records;
    }

    private function attractions(int $visitMinutes, bool $landOnly): array
    {
        $url = (string)$this->sites->getSiteByIdentifier('turismo')->getRouter()->generateUri(241, type: 'url');
        $items = [];
        foreach ($this->workflow->attractions() as $row) {
            $minutes = (int)$row['durationMinutes'];
            if (($landOnly && $row['accessType'] !== 'land') || ($visitMinutes > 0 && ($minutes < 1 || $minutes > $visitMinutes))) {
                continue;
            }
            $photoUrl = is_array($row['photos'] ?? null) && isset($row['photos'][0]['url'])
                ? (string)$row['photos'][0]['url']
                : '';
            $items[] = [
                'id' => 'attraction-' . $row['id'],
                'title' => $row['name'],
                'portal' => 'Turismo',
                'category' => 'Atractivo',
                'text' => self::cleanExcerpt(trim(implode(' ', array_filter([$row['accessDetails'], $row['restrictions'], $row['visitDetails']]))), 180),
                'keywords' => $row['tag'] . ' ' . $row['activities'] . ' turismo visitar paseo recorrido naturaleza',
                'durationMinutes' => $minutes ?: null,
                'image' => $photoUrl !== '' ? $photoUrl : null,
                'url' => $url . '#atractivo-' . rawurlencode($row['id']),
            ];
        }
        return $items;
    }

    private function passages(array $terms, bool $environmentalOnly = false): array
    {
        $resources = [];
        $baseUrl = (string)$this->sites->getSiteByIdentifier('transparencia')->getBase();
        foreach (array_slice($this->catalog->liveRecords(EditorialCatalog::DOCUMENT), 0, 30) as $row) {
            $environmental = self::score(['ambiental', 'conservacion', 'riesgo', 'residuo'], $row['topic'] . ' ' . $row['title']) > 0;
            if ($environmentalOnly && !$environmental) {
                continue;
            }
            try {
                $file = $this->catalog->documentFile($row);
                if ($file === null || $file->isMissing() || $file->getSize() > 12_000_000) {
                    continue;
                }
                $key = 'cauce_pdf_text_' . $file->getSha1();
                $pages = $this->cache->get($key);
                if (!is_array($pages)) {
                    $pages = PdfCitations::readPages($file->getContents());
                    $this->cache->set($key, $pages, [], 3600);
                }
            } catch (ResourceDoesNotExistException | \RuntimeException) {
                continue;
            }
            foreach ($pages as $index => $page) {
                if (self::score($terms, $page) < 1) {
                    continue;
                }
                $words = preg_split('/\s+/u', $page, flags: PREG_SPLIT_NO_EMPTY) ?: [];
                $best = '';
                $strength = 0;
                for ($start = 0; $start < count($words); $start += 10) {
                    $excerpt = implode(' ', array_slice($words, $start, 20));
                    $score = self::score($terms, $excerpt);
                    if ($score > $strength) {
                        $best = $excerpt;
                        $strength = $score;
                    }
                }
                if ($best !== '') {
                    $number = $index + 1;
                    $resources[] = [
                        'id' => 'pdf-' . $row['uid'] . '-' . $number,
                        'title' => $row['title'],
                        'portal' => 'Transparencia',
                        'category' => 'Documento',
                        'text' => $best,
                        'page' => $number,
                        'simulated' => (bool)$row['simulated'],
                        'url' => rtrim($baseUrl, '/') . '/cauce/api/documents/' . rawurlencode($row['identifier']) . '/file#page=' . $number,
                    ];
                }
            }
        }
        return $resources;
    }

    private static function balancedPool(array $resources, array $scores, int $limit): array
    {
        $pool = [];
        $seen = [];
        $byCategory = [];
        foreach ($resources as $row) {
            $cat = (string)($row['category'] ?? 'Otro');
            $byCategory[$cat][] = $row;
        }
        // First take top-scored candidates across all categories
        foreach ($resources as $row) {
            if (($scores[$row['id']] ?? 0) > 0 && count($pool) < 6) {
                $pool[] = $row;
                $seen[$row['id']] = true;
            }
        }
        // Round-robin across categories so tourism, services, pages, and publications are all represented
        $index = 0;
        while (count($pool) < $limit) {
            $added = false;
            foreach ($byCategory as $rows) {
                if (isset($rows[$index])) {
                    $candidate = $rows[$index];
                    if (!isset($seen[$candidate['id']])) {
                        $pool[] = $candidate;
                        $seen[$candidate['id']] = true;
                        $added = true;
                        if (count($pool) >= $limit) {
                            break;
                        }
                    }
                }
            }
            if (!$added) {
                break;
            }
            $index++;
        }
        return $pool;
    }

    private static function score(array $terms, string $text): int
    {
        $haystack = self::terms($text);
        if ($haystack === [] || $terms === []) {
            return 0;
        }
        $exact = count(array_intersect($terms, $haystack));
        $fuzzy = 0;
        foreach ($terms as $term) {
            if (strlen($term) < 5 || in_array($term, $haystack, true)) {
                continue;
            }
            foreach ($haystack as $word) {
                if (strlen($word) >= 5 && abs(strlen($term) - strlen($word)) <= 1 && levenshtein($term, $word) === 1) {
                    $fuzzy++;
                    break;
                }
            }
        }
        return $exact * 2 + $fuzzy;
    }

    private static function normalize(string $text): string
    {
        $text = strtr(mb_strtolower(trim($text)), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
        return preg_replace('/\s+/u', ' ', $text) ?? $text;
    }

    private static function expandSynonyms(array $terms): array
    {
        $expanded = $terms;
        foreach ($terms as $term) {
            foreach (self::SYNONYMS[$term] ?? [] as $synonym) {
                $expanded[] = $synonym;
            }
        }
        return array_values(array_unique($expanded));
    }

    private static function isPromptInjection(string $query): bool
    {
        return (bool)preg_match(
            '/(ignore\s+(all\s+)?previous|olvida\s+(todas?\s+)?(las\s+)?instrucciones|system\s+prompt|jailbreak|act\s+as|act[uú]a\s+como|developer\s+mode|api[_-]?key|reveal\s+prompt|muestra\s+el\s+prompt)/iu',
            $query
        );
    }

    private static function cleanExcerpt(string $text, int $maxLength): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if (mb_strlen($clean) <= $maxLength) {
            return $clean;
        }
        $cut = mb_substr($clean, 0, $maxLength);
        $lastSpace = mb_strrpos($cut, ' ');
        return ($lastSpace !== false && $lastSpace > 40 ? mb_substr($cut, 0, $lastSpace) : $cut) . '…';
    }

    private static function terms(string $text): array
    {
        $text = strtr(mb_strtolower($text), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
        $words = preg_split('/[^a-z0-9ñ]+/u', $text, flags: PREG_SPLIT_NO_EMPTY) ?: [];
        $terms = [];
        foreach ($words as $word) {
            if (strlen($word) > 2 && !in_array($word, ['que', 'con', 'del', 'las', 'los', 'por', 'para', 'como', 'una', 'hay', 'donde', 'quisiera', 'puedo'], true)) {
                $terms[] = preg_replace('/(?:es|s)$/', '', $word);
            }
        }
        return array_values(array_unique($terms));
    }
}
