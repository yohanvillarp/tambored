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
    public const SCOPES = ['cauce', 'tambopata', 'transparencia', 'turismo', 'ambiente'];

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
        $resources = match ($scope) {
            'transparencia' => $this->passages($terms),
            'turismo' => $this->attractions($visitMinutes, $landOnly),
            'ambiente' => [...$this->environmentCategories(), ...$this->resources($scope), ...$this->passages($terms, environmentalOnly: true)],
            default => $this->resources($scope),
        };
        $scores = [];
        foreach ($resources as $candidate) {
            $scores[$candidate['id']] = self::score($terms, $candidate['title']) * 3
                + self::score($terms, $candidate['text'] . ' ' . ($candidate['keywords'] ?? ''));
        }
        usort($resources, static fn (array $a, array $b): int => $scores[$b['id']] <=> $scores[$a['id']]);
        $manual = array_values(array_slice(array_filter(
            $resources, static fn (array $candidate): bool => $scores[$candidate['id']] > 0,
        ), 0, 4));
        $responseMode = 'manual';
        $selection = $manual;

        if ($assisted && $resources !== []) {
            $topScore = $scores[$resources[0]['id']];
            $eligible = $topScore >= 2
                ? array_filter($resources, static fn (array $row): bool => $scores[$row['id']] >= max(1, $topScore - 2))
                : $resources;
            $pool = array_slice(array_values($eligible), 0, 18);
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
                        'id' => $candidate['id'], 'title' => $candidate['title'],
                        'text' => mb_substr($candidate['text'] . ' ' . ($candidate['keywords'] ?? ''), 0, 460),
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
                    if (isset($byId[$id])) {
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
            'assistedUnavailable' => $assisted && $responseMode === 'manual',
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
                $text = trim((string)($page['description'] ?: $page['subtitle'] ?: ''));
                if ($text === '') {
                    $text = trim((string)$site->getSettings()->get('cauce.portalLead', ''));
                }
                $related = [];
                foreach (array_slice($this->catalog->liveRecords('tt_content', ['pid' => $uid]), 0, 4) as $block) {
                    if (!in_array(trim((string)$block['fe_group']), ['', '0'], true)) {
                        continue;
                    }
                    $text .= ' ' . strip_tags((string)$block['header']) . ' ' . strip_tags((string)$block['bodytext']);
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
                            'id' => 'publication-' . $publication['uid'], 'title' => $publication['title'],
                            'text' => mb_substr(strip_tags((string)$publication['body']), 0, 260), 'url' => $link,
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
                $resources[] = ['id' => 'page-' . $uid, 'title' => $page['title'], 'text' => mb_substr(trim($text), 0, 320),
                    'keywords' => $keywords, 'url' => $url];
                array_push($queue, ...($byParent[$uid] ?? []));
            }
        }
        if ($scope !== 'ambiente') {
            $tambopata = $this->sites->getSiteByIdentifier('tambopata');
            $root = $tambopata->getRootPageId();
            if (isset($roots[$root])) {
                foreach ($this->catalog->liveRecords('tx_tamboredsitepackage_activity', ['pid' => $root]) as $activity) {
                    $anchor = $activity['kind'] === 'event' ? 'actividad-' : 'publicacion-';
                    $resources[] = ['id' => 'activity-' . $activity['uid'], 'title' => $activity['title'],
                        'text' => mb_substr(strip_tags((string)$activity['summary']), 0, 260),
                        'url' => (string)$tambopata->getRouter()->generateUri($root, type: 'url') . '#' . $anchor . $activity['uid']];
                }
            }
            $catalogUrl = (string)$this->sites->getSiteByIdentifier('servicios')->getRouter()->generateUri(231, type: 'url');
            foreach ($this->workflow->procedures() as $procedure) {
                $resources[] = ['id' => 'service-' . $procedure['identifier'], 'title' => $procedure['heading'],
                    'text' => $procedure['disclaimer'], 'keywords' => implode(' ', $procedure['keywords']), 'url' => $catalogUrl . '#tramite-' . rawurlencode($procedure['identifier'])];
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
            $records[] = ['id' => 'env-' . $category, 'title' => $row['title'], 'text' => 'Categoría para registrar una incidencia ambiental.',
                'keywords' => $keywords, 'url' => (string)$router->generateUri(210, ['ambito' => 'ambiente', 'categoria' => $category], 'estudio-reporte', 'url')];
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
            $items[] = ['id' => 'attraction-' . $row['id'], 'title' => $row['name'],
                'text' => trim(implode(' ', array_filter([$row['accessDetails'], $row['restrictions'], $row['visitDetails']]))),
                'keywords' => $row['tag'] . ' ' . $row['activities'],
                'durationMinutes' => $minutes ?: null, 'url' => $url . '#atractivo-' . rawurlencode($row['id'])];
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
                    $resources[] = ['id' => 'pdf-' . $row['uid'] . '-' . $number,
                        'title' => $row['title'], 'text' => $best, 'page' => $number,
                        'simulated' => (bool)$row['simulated'],
                        'url' => rtrim($baseUrl, '/') . '/cauce/api/documents/' . rawurlencode($row['identifier']) . '/file#page=' . $number];
                }
            }
        }
        return $resources;
    }

    private static function score(array $terms, string $text): int
    {
        return count(array_intersect($terms, self::terms($text)));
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
