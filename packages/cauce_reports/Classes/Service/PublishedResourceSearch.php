<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Ai\Runtime\AiMode;
use Cauce\Ai\Runtime\OperationService;
use Cauce\Reports\Domain\PdfCitations;
use Cauce\Reports\Domain\TerritorialDatasets;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\Uri;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException;
use TYPO3\CMS\Core\Site\Entity\Site;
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

    public function __construct(
        private readonly SiteFinder $sites,
        private readonly EditorialCatalog $catalog,
        private readonly ReportWorkflow $workflow,
        private readonly CommuniqueService $communiques,
        private readonly OperationService $operations,
        private readonly AiMode $mode,
        private readonly LogManager $logging,
        #[Autowire(service: 'cache.hash')]
        private readonly FrontendInterface $cache,
        private readonly SearchEasterEgg $easterEggs,
    ) {}

    public function search(string $scope, string $query, bool $assisted, int $visitMinutes = 0, bool $landOnly = false, ?string $portalOnly = null): array
    {
        // The date in an exact public CAU code is not a personal identifier.
        $isReportCode = preg_match('/^CAU-\d{8}-[A-F0-9]{6}$/iD', $query) === 1;
        if (!in_array($scope, self::SCOPES, true) || !mb_check_encoding($query, 'UTF-8') || mb_strlen($query) > 240
            || $visitMinutes < 0 || $visitMinutes > 720
            || (!$isReportCode && preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}|\b\d{8,}\b/iu', $query))
        ) {
            throw new WorkflowException('invalid_query');
        }
        $terms = ResourceRanking::terms($query);
        $resources = $terms === [] ? [] : $this->candidates($scope, $query, $visitMinutes, $landOnly, $portalOnly);
        if (ResourceRanking::isFormalizationQuery($query)) {
            $resources = array_values(array_filter($resources, ResourceRanking::supportsFormalization(...)));
        }
        $global = $scope === 'cauce' && $portalOnly === null;
        $ranking = ResourceRanking::rank($query, $resources, $scope === 'turismo' ? 12 : 5);
        $selection = $ranking['manual'];
        $pool = [];
        $source = 'direct';
        $easterEgg = $global && !$ranking['direct'] ? $this->easterEggs->match($query) : null;
        if ($easterEgg !== null) {
            $selection = [];
        }
        $reason = match (true) {
            $terms === [] => 'empty_query',
            !$assisted || $isReportCode => 'direct_requested',
            self::isPromptInjection($query) => 'unsafe_instructions',
            $easterEgg !== null => 'off_purpose',
            $resources === [] => 'no_candidates',
            $ranking['directAction'] => 'published_action_match',
            $ranking['intentResolved'] => 'published_intent_match',
            $ranking['direct'] => 'lexical_confidence',
            default => 'needs_intent',
        };
        $assistanceNeeded = $reason === 'needs_intent';
        $operationUid = 0;
        $assistMode = getenv('CAUCE_PUBLIC_ASSIST_MODE');

        if ($assistanceNeeded) {
            if ($assistMode === 'test' && !Environment::getContext()->isProduction()) {
                $source = 'test';
                $reason = 'local_test';
            } elseif ($assistMode !== 'live' || !$this->mode->isLive()) {
                $reason = 'provider_disabled';
            } elseif (!$this->mode->hasKey()) {
                $reason = 'missing_key';
            } else {
                $pool = ResourceRanking::pool($ranking['ranked'], 28);
                $byId = array_column($pool, null, 'id');
                try {
                    $result = $this->operations->run('resources.select', [
                        'query' => $query,
                        'scope' => $portalOnly ?? $scope,
                        'candidates' => array_map(static fn (array $candidate): array => self::modelCandidate($candidate, $query), $pool),
                    ]);
                    $operationUid = $result->operationUid;
                    $ids = $result->proposal['ids'] ?? null;
                    if ($result->fallback) {
                        $reason = $result->reason;
                    } elseif ($result->accountVerified && is_array($ids) && array_diff($ids, array_keys($byId)) === []) {
                        $selection = array_map(static fn (string $id): array => $byId[$id], $ids);
                        $source = $result->cached ? 'meta-cache' : 'meta';
                        $reason = $selection === [] ? 'no_semantic_match' : 'validated_selection';
                        if ($selection === [] && $global && is_string($result->proposal['intent'] ?? null)) {
                            $easterEgg = $this->easterEggs->resolveByKey($result->proposal['intent'], $query);
                        }
                    } else {
                        $reason = 'invalid_selection';
                    }
                } catch (\RuntimeException) {
                    $reason = 'operation_unavailable';
                }
            }
        }

        // Keep this context limited to server-owned identifiers and numeric counts.
        $this->logging->getLogger('Cauce.Reports.Search')->info('Decisión de búsqueda de recursos', [
            'scope' => $portalOnly ?? $scope,
            'source' => $source,
            'reason' => $reason,
            'candidateCounts' => array_count_values(array_column($resources, 'category')),
            'topScores' => array_map(static fn (array $candidate): array => [
                'id' => $candidate['id'],
                'score' => round($ranking['scores'][$candidate['id']], 3),
                'coverage' => round($ranking['coverage'][$candidate['id']], 3),
            ], array_slice($ranking['ranked'], 0, 5)),
            'shortlist' => array_column($pool, 'id'),
            'selected' => array_column($selection, 'id'),
            'operationUid' => $operationUid,
        ]);

        $providerSelected = in_array($source, ['meta', 'meta-cache'], true);
        return [
            'mode' => $providerSelected ? 'live' : ($source === 'test' ? 'test' : 'manual'),
            'selectionSource' => $source,
            'assistedUnavailable' => $assistanceNeeded && $source === 'direct',
            'featuredId' => !$providerSelected && $ranking['direct'] ? ($selection[0]['id'] ?? null) : null,
            'easterEgg' => $selection === [] ? $easterEgg : null,
            'results' => array_map(static function (array $resource) use ($query, $terms): array {
                if (isset($resource['index']) && ($resource['category'] ?? '') !== 'Trámite') {
                    $fragment = ResourceRanking::passage($query, $resource['index']);
                    if ($fragment !== null && ResourceRanking::matches($terms, $fragment) > ResourceRanking::matches($terms, $resource['text'])) {
                        $resource['text'] = self::cleanExcerpt($fragment, 180);
                    }
                }
                if (($resource['category'] ?? '') !== 'Atractivo') {
                    unset($resource['accessType']);
                }
                unset($resource['keywords'], $resource['index'], $resource['headings'], $resource['group'], $resource['actions'], $resource['capability'], $resource['aliases'], $resource['related']);
                return $resource;
            }, $selection),
        ];
    }

    private static function modelCandidate(array $candidate, string $query): array
    {
        return [
            'id' => $candidate['id'],
            'title' => $candidate['title'],
            'category' => $candidate['category'],
            'portal' => $candidate['portal'],
            'text' => self::cleanExcerpt(implode(' ', array_filter([
                $candidate['text'],
                $candidate['keywords'] ?? '',
                $candidate['actions'] ?? '',
                isset($candidate['index']) ? ResourceRanking::passage($query, $candidate['index']) : null,
            ])), 420),
        ] + array_intersect_key($candidate, array_flip(['durationMinutes', 'accessType', 'page', 'simulated']));
    }

    private function resources(string $scope, array &$destinations, bool $toolsOnly = false, ?string $portalOnly = null): array
    {
        $sites = $this->sites->getAllSites();
        $portals = match (true) {
            $portalOnly !== null => [$portalOnly],
            $toolsOnly && $scope !== 'cauce' => [$scope],
            $scope === 'servicios' => ['servicios'],
            $scope === 'tambopata' => ['tambopata', 'ambiente', 'servicios'],
            $scope === 'ambiente' => ['ambiente'],
            default => array_keys($sites),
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
            $site = $sites[$portal] ?? null;
            if ($site === null || !isset($roots[$site->getRootPageId()])) {
                continue;
            }
            $queue = [$roots[$site->getRootPageId()]];
            while ($queue !== []) {
                $page = array_shift($queue);
                $uid = (int)$page['uid'];
                array_push($queue, ...($byParent[$uid] ?? []));
                $url = (string)$site->getRouter()->generateUri($uid, type: 'url');
                $summary = trim((string)($page['description'] ?: $page['subtitle'] ?: ''));
                if ($summary === '' && $uid === $site->getRootPageId()) {
                    $summary = trim((string)$site->getSettings()->get('cauce.portalLead', ''));
                }
                $bodyIndex = $summary;
                $headings = [];
                $group = 'page-' . $uid;
                $related = [];
                foreach ($this->catalog->liveRecords('tt_content', ['pid' => $uid, 'colPos' => 0]) as $block) {
                    if (!in_array(trim((string)$block['fe_group']), ['', '0'], true)
                        || !in_array((int)$block['sys_language_uid'], [-1, 0], true)
                    ) {
                        continue;
                    }
                    if (empty($page['no_search'])) {
                        $destinations[$portal][$block['CType']] = $url;
                    }
                    $blockHeader = self::editorialText((string)$block['header']);
                    $blockBody = self::editorialText((string)$block['bodytext']);
                    if (empty($page['no_search']) && ($tool = self::functionalResource($site, $block, $blockHeader, $blockBody)) !== null) {
                        $resources[] = $tool;
                        continue;
                    }
                    if ($toolsOnly) {
                        continue;
                    }
                    $headings[] = $blockHeader;
                    $bodyIndex .= ' ' . $blockBody;

                    if ($block['CType'] === 'cauce_editorial_band') {
                        if ($blockHeader !== '' && $blockBody !== '' && mb_strlen($blockBody) >= 40) {
                            $related[] = [
                                'id' => 'section-' . $block['uid'],
                                'title' => $blockHeader,
                                'portal' => self::PORTAL_LABELS[$portal] ?? ucfirst($portal),
                                'category' => 'Sección',
                                'text' => self::cleanExcerpt($blockBody, 180),
                                'headings' => self::editorialText((string)($block['tx_tambored_kicker'] ?? '')),
                                'index' => self::cleanExcerpt($blockBody, 1200),
                                'group' => $group,
                                'url' => $url . '#c' . $block['uid'],
                            ];
                        }
                        foreach ($this->catalog->liveRecords('tx_tamboredsitepackage_item', [
                            'parent_uid' => (int)$block['uid'], 'parent_table' => 'tt_content', 'parent_field' => 'tx_tambored_items',
                        ], 'sorting') as $item) {
                            $itemTitle = self::editorialText((string)$item['title']);
                            $itemBody = self::editorialText((string)$item['body']);
                            $headings[] = $itemTitle;
                            $bodyIndex .= ' ' . $itemBody;
                            $link = (string)$item['link'];
                            $host = parse_url($link, PHP_URL_HOST);
                            if ($portal === 'ambiente' && $itemTitle !== '' && $itemBody !== ''
                                && parse_url($link, PHP_URL_SCHEME) === 'https'
                                && in_array($host, ['www.gob.pe', 'sigrid.cenepred.gob.pe'], true)
                            ) {
                                $related[] = [
                                    'id' => 'publication-' . $item['uid'],
                                    'title' => $itemTitle,
                                    'portal' => 'Ambiente',
                                    'category' => 'Publicación',
                                    'text' => self::cleanExcerpt($itemBody, 180),
                                    'group' => 'source-' . $link,
                                    'url' => $link,
                                ];
                            } elseif ($itemTitle !== '' && $itemBody !== '' && mb_strlen($itemBody) >= 30) {
                                $related[] = [
                                    'id' => 'item-' . $item['uid'],
                                    'title' => $itemTitle,
                                    'portal' => self::PORTAL_LABELS[$portal] ?? ucfirst($portal),
                                    'category' => 'Sección',
                                    'text' => self::cleanExcerpt($itemBody, 180),
                                    'headings' => $blockHeader,
                                    'index' => self::cleanExcerpt($itemBody, 1200),
                                    'group' => $group,
                                    'url' => $url . '#c' . $block['uid'],
                                ];
                            }
                        }
                    }
                }
                if ($toolsOnly) {
                    continue;
                }
                array_push($resources, ...$related);
                $resources[] = [
                    'id' => 'page-' . $uid,
                    'title' => $page['title'],
                    'portal' => self::PORTAL_LABELS[$portal] ?? ucfirst($portal),
                    'category' => 'Página',
                    'text' => self::cleanExcerpt($summary, 180),
                    'headings' => self::cleanExcerpt(implode(' ', $headings), 2400),
                    'index' => self::cleanExcerpt(trim($bodyIndex), 4800),
                    'group' => $group,
                    'url' => $url,
                ];
            }
        }
        return $resources;
    }

    private function candidates(string $scope, string $query, int $visitMinutes, bool $landOnly, ?string $portalOnly): array
    {
        $destinations = [];
        $specialized = $portalOnly === null && in_array($scope, ['turismo', 'transparencia'], true);
        $resources = $this->resources($scope, $destinations, $specialized, $portalOnly);
        foreach ($destinations as $portal => $components) {
            array_push($resources, ...$this->activities($portal, $components), ...$this->cases($portal, $components));
            if (isset($components['cauce_tambopata_communiques'])) {
                array_push($resources, ...$this->communiqueResources($portal, $components['cauce_tambopata_communiques']));
            }
            if (isset($components['cauce_services_catalog'])) {
                array_push($resources, ...$this->procedures($portal, $components['cauce_services_catalog']));
            }
            if (isset($components['cauce_tourism_catalog'])) {
                array_push($resources, ...$this->attractions($portal, $components['cauce_tourism_catalog'], $visitMinutes, $landOnly));
            }
            if (isset($components['cauce_document_room'])) {
                array_push($resources, ...$this->documents($portal));
                if ($specialized) {
                    array_push($resources, ...$this->passages($query, $portal));
                }
            }
        }
        if ($portalOnly === null && in_array($scope, ['ambiente', 'cauce'], true)) {
            $otherDestinations = [];
            $tools = $scope === 'cauce' ? $resources : $this->resources('cauce', $otherDestinations, toolsOnly: true);
            array_push($resources, ...$this->environmentCategories($tools));
            if ($scope === 'ambiente') {
                array_push($resources, ...$this->passages($query, 'transparencia', environmentalOnly: true));
            }
        }
        return $scope === 'servicios'
            ? array_values(array_filter($resources, static fn (array $resource): bool => isset($resource['procedureIdentifier'])))
            : $resources;
    }

    private function activities(string $portal, array $components): array
    {
        $resources = [];
        $root = $this->sites->getSiteByIdentifier($portal)->getRootPageId();
        foreach (['cauce_tambopata_publications' => 'publication', 'cauce_tambopata_agenda' => 'event'] as $type => $kind) {
            if (!isset($components[$type])) {
                continue;
            }
            $anchor = $kind === 'event' ? 'actividad-' : 'publicacion-';
            foreach ($this->catalog->liveRecords('tx_tamboredsitepackage_activity', ['pid' => $root, 'kind' => $kind, 'sys_language_uid' => 0]) as $activity) {
                $resources[] = [
                    'id' => 'activity-' . $activity['uid'],
                    'title' => $activity['title'],
                    'portal' => self::portalLabel($portal),
                    'category' => $kind === 'event' ? 'Agenda' : 'Publicación',
                    'text' => self::cleanExcerpt(self::editorialText($activity['summary']), 180),
                    'index' => self::cleanExcerpt(self::editorialText($activity['summary'] . ' ' . $activity['bodytext']), 1800),
                    'url' => $components[$type] . '#' . $anchor . $activity['uid'],
                ];
            }
        }
        return $resources;
    }

    private function cases(string $portal, array $components): array
    {
        $environmental = !isset($components['cauce_public_map']);
        $url = $components['cauce_public_map'] ?? $components['cauce_environment_map'] ?? null;
        if ($url === null) {
            return [];
        }
        return array_map(static function (array $report) use ($portal, $url): array {
            $code = $report['publicCode'];
            return [
                'id' => 'report-' . $portal . '-' . $code,
                'title' => $report['title'],
                'portal' => self::portalLabel($portal),
                'category' => 'Incidencia',
                'text' => self::cleanExcerpt(self::editorialText($report['description']), 180),
                'index' => self::editorialText($report['description']),
                'keywords' => $code . ' ' . str_replace('_', ' ', $report['category']),
                'aliases' => [$code, self::caseTitle($report['title'])],
                'group' => 'report-' . $code,
                'related' => 'case-' . $code,
                'simulated' => $report['simulated'],
                'url' => (string)(new Uri($url))->withFragment('incidencia-' . $code),
            ];
        }, $this->workflow->publicReports($environmental ? 'ambiente' : null, withEvidence: false));
    }

    private function communiqueResources(string $portal, string $url): array
    {
        $resources = [];
        foreach ($this->communiques->publicRecords() as $row) {
            $code = $row['public_code'];
            $resources[$code] ??= [
                'id' => 'communique-' . $code,
                'title' => $row['title'],
                'portal' => self::portalLabel($portal),
                'category' => 'Comunicado',
                'text' => self::cleanExcerpt(self::editorialText($row['body']), 180),
                'headings' => self::caseTitle($row['report_title']),
                'keywords' => $code . ' ' . str_replace('_', ' ', (string)$row['category_id']),
                'index' => self::editorialText($row['body'] . ' ' . $row['report_description']),
                'aliases' => [$code, self::caseTitle($row['title']), self::caseTitle($row['report_title'])],
                'related' => 'case-' . $code,
                'simulated' => $row['provenance'] === 'synthetic',
                'url' => $url . '#comunicado-' . rawurlencode($code),
            ];
        }
        return array_values($resources);
    }

    private static function portalLabel(string $portal): string
    {
        return self::PORTAL_LABELS[$portal] ?? ucfirst($portal);
    }

    private static function caseTitle(string $title): string
    {
        return preg_replace('/^\[Simulado\]\s*/u', '', $title) ?? $title;
    }

    private function procedures(string $portal, string $catalogUrl): array
    {
        $resources = [];
        foreach ($this->workflow->procedures() as $procedure) {
            $guide = [(string)$procedure['responsibleEntity'], (string)$procedure['disclaimer']];
            $headings = [];
            foreach ($procedure['blocks'] as $block) {
                $headings[] = (string)($block['title'] ?? $block['label'] ?? '');
                $guide[] = (string)($block['body'] ?? '');
                array_push($guide, ...array_map('strval', (array)($block['items'] ?? [])));
            }
            $resources[] = [
                'id' => 'service-' . $procedure['identifier'],
                'procedureIdentifier' => $procedure['identifier'],
                'title' => $procedure['heading'],
                'portal' => self::portalLabel($portal),
                'category' => 'Trámite',
                'text' => self::cleanExcerpt(trim($procedure['disclaimer'] ?: $procedure['responsibleEntity']), 180),
                'keywords' => implode(' ', $procedure['keywords']),
                'headings' => self::editorialText(implode(' ', $headings)),
                'index' => self::cleanExcerpt(self::editorialText(implode(' ', $guide)), 2400),
                'url' => (string)(new Uri($catalogUrl))->withQuery('tramite=' . rawurlencode($procedure['identifier'])),
            ];
        }
        return $resources;
    }

    private static function functionalResource(Site $site, array $block, string $header, string $body): ?array
    {
        $type = $block['CType'];
        $metadata = $GLOBALS['TCA']['tt_content']['types'][$type]['cauceSearch'] ?? [];
        if ($metadata === [] || (int)$block['colPos'] !== 0 || !in_array((int)$block['sys_language_uid'], [-1, 0], true)) {
            return null;
        }
        $portal = $site->getIdentifier();
        return [
            'id' => 'tool-' . $block['uid'],
            'title' => $header !== '' ? $header : $metadata['title'],
            'portal' => self::PORTAL_LABELS[$portal] ?? ucfirst($portal),
            'category' => 'Herramienta',
            'text' => self::cleanExcerpt($body !== '' ? $body : $metadata['description'], 180),
            'keywords' => $metadata['topics'] . ' ' . self::editorialText((string)$block['subheader']),
            'actions' => $metadata['actions'],
            'capability' => $metadata['capability'] ?? '',
            'group' => 'tool-' . $type,
            'url' => (string)$site->getRouter()->generateUri((int)$block['pid'], fragment: 'c' . $block['uid'], type: 'url'),
        ];
    }

    private function environmentCategories(array $resources): array
    {
        $form = array_find($resources, static fn (array $resource): bool => ($resource['capability'] ?? '') === 'report.create');
        if ($form === null) {
            return [];
        }
        $uri = new Uri($form['url']);
        parse_str($uri->getQuery(), $parameters);
        $records = [];
        foreach ($this->catalog->liveRecords('tx_caucereports_category') as $row) {
            if ($row['scope'] === 'participacion' || !in_array($row['identifier'], ['residuos', 'inundacion', 'espacio_publico'], true)) {
                continue;
            }
            $category = $row['identifier'];
            $records[] = [
                'id' => 'env-' . $category,
                'title' => $row['title'],
                'portal' => 'Ambiente',
                'category' => 'Categoría ambiental',
                'text' => 'Categoría para registrar una incidencia ambiental.',
                'group' => $form['group'],
                'url' => (string)$uri->withQuery(http_build_query(
                    ['ambito' => 'ambiente', 'categoria' => $category] + $parameters,
                    encoding_type: PHP_QUERY_RFC3986,
                )),
            ];
        }
        return $records;
    }

    private function attractions(string $portal, string $url, int $visitMinutes, bool $landOnly): array
    {
        $items = [];
        foreach ($this->workflow->attractions() as $row) {
            $minutes = (int)$row['durationMinutes'];
            if (($landOnly && $row['accessType'] !== 'land') || ($visitMinutes > 0 && ($minutes < 1 || $minutes > $visitMinutes))) {
                continue;
            }
            $photoUrl = is_array($row['photos'] ?? null) && isset($row['photos'][0]['url'])
                ? (string)$row['photos'][0]['url']
                : '';
            $isMincetur = str_starts_with((string)$row['id'], 'mincetur-');
            $summarySource = $isMincetur
                ? trim(implode(' · ', array_filter([$row['activities'], $row['slot'], $row['accessDetails']])))
                : trim(implode(' ', array_filter([$row['note'], $row['activities'], $row['accessDetails']])));
            if ($summarySource === '') {
                $summarySource = (string)$row['note'];
            }
            $keywords = self::attractionKeywords($row);
            $items[] = [
                'id' => 'attraction-' . $row['id'],
                'attractionId' => $row['id'],
                'title' => $row['name'],
                'portal' => self::portalLabel($portal),
                'category' => 'Atractivo',
                'tag' => $row['tag'],
                'slot' => $row['slot'],
                'origin' => $isMincetur ? 'mincetur' : 'curated',
                'text' => self::cleanExcerpt($summarySource, 180),
                'keywords' => $keywords,
                'index' => self::cleanExcerpt(implode(' ', array_filter([
                    $row['name'],
                    $row['note'],
                    $row['slot'],
                    $row['activities'],
                    $row['visitDetails'],
                    $row['accessDetails'],
                    $row['restrictions'],
                ])), 1800),
                'accessType' => $row['accessType'],
                'documentedDuration' => $row['documentedDuration'] ?: null,
                'durationMinutes' => $minutes ?: null,
                'coords' => $row['coords'],
                'image' => $photoUrl !== '' ? $photoUrl : null,
                'url' => $url . '?atractivo=' . rawurlencode($row['id']),
            ];
        }
        return $items;
    }

    private static function attractionKeywords(array $row): string
    {
        $source = ResourceRanking::terms(implode(' ', array_filter([
            (string)($row['name'] ?? ''),
            (string)($row['tag'] ?? ''),
            (string)($row['slot'] ?? ''),
            (string)($row['activities'] ?? ''),
            (string)($row['note'] ?? ''),
            (string)($row['accessDetails'] ?? ''),
        ])));
        $bag = array_fill_keys($source, true);
        $synonyms = [(string)($row['tag'] ?? '')];
        $groups = [
            [['agua', 'lago', 'lagos', 'cocha', 'cochas', 'rio', 'rios', 'catarata', 'cataratas', 'caida', 'caidas', 'cascada', 'cascadas', 'aguajal', 'aguajales', 'quebrada', 'quebradas', 'humedal', 'playa', 'fluvial', 'navegacion', 'bote'], 'agua lago cocha rio catarata cascada aguajal quebrada fluvial'],
            [['ave', 'aves', 'guacamayo', 'guacamayos', 'collpa', 'collpas', 'fauna', 'avistamiento', 'observacion', 'loro', 'loros', 'caiman', 'caimanes', 'lobo', 'nutria'], 'aves fauna guacamayos collpa avistamiento'],
            [['bosque', 'selva', 'reserva', 'parque', 'sendero', 'trocha', 'caminata', 'arbol', 'castana', 'naturaleza', 'mirador'], 'bosque selva caminata sendero naturaleza'],
            [['ciudad', 'urbano', 'puerto', 'maldonado', 'plaza', 'malecon', 'obelisco', 'museo', 'iglesia', 'cultura', 'historia'], 'ciudad urbano paseo puerto maldonado cultura'],
            [['mercado', 'gastronomia', 'alimentos', 'comida', 'juane', 'pescado', 'cacao', 'frutas', 'culinaria'], 'gastronomia comida mercado alimentos local'],
            [['comunidad', 'nativa', 'indigena', 'ese', 'eja', 'artesania', 'patrimonio', 'festividad'], 'comunidad nativa cultura artesania'],
        ];
        foreach ($groups as [$triggers, $expansion]) {
            foreach ($triggers as $trigger) {
                if (isset($bag[$trigger])) {
                    $synonyms[] = $expansion;
                    break;
                }
            }
        }
        if (($row['accessType'] ?? '') === 'land') {
            $synonyms[] = 'terrestre tierra sin navegacion';
        } elseif (($row['accessType'] ?? '') === 'boat') {
            $synonyms[] = 'fluvial bote rio navegacion';
        }
        return implode(' ', $synonyms);
    }

    private function documents(string $portal): array
    {
        $baseUrl = rtrim((string)$this->sites->getSiteByIdentifier($portal)->getBase(), '/');
        $items = [];
        $datasets = TerritorialDatasets::bySourceUrl();
        foreach ($this->catalog->liveRecords(EditorialCatalog::DOCUMENT) as $row) {
            $source = (string)$row['source_url'];
            $url = '';
            try {
                $file = $this->catalog->documentFile($row);
                if ($file !== null && !$file->isMissing() && $file->getMimeType() === 'application/pdf') {
                    $url = $baseUrl . '/cauce/api/documents/' . rawurlencode($row['identifier']) . '/file';
                }
            } catch (ResourceDoesNotExistException) {
                // Metadata can still point to the published original.
            }
            if ($url === '' && filter_var($source, FILTER_VALIDATE_URL) && parse_url($source, PHP_URL_SCHEME) === 'https') {
                $url = $source;
            }
            if ($url === '') {
                continue;
            }
            $items[] = [
                'id' => 'document-' . $row['identifier'],
                'documentIdentifier' => $row['identifier'],
                'group' => 'document-' . $row['identifier'],
                'title' => $row['title'],
                'portal' => self::portalLabel($portal),
                'category' => 'Documento',
                'text' => self::cleanExcerpt(strip_tags(TerritorialDatasets::publicSummary(
                    (string)$row['summary'],
                    $row['simulated'] ? null : ($datasets[$source] ?? null),
                )), 180),
                'keywords' => $row['topic'] . ' ' . $row['issuer'],
                'simulated' => (bool)$row['simulated'],
                'url' => $url,
            ];
        }
        return $items;
    }

    private function passages(string $query, string $portal, bool $environmentalOnly = false): array
    {
        $resources = [];
        $baseUrl = (string)$this->sites->getSiteByIdentifier($portal)->getBase();
        foreach (array_slice($this->catalog->liveRecords(EditorialCatalog::DOCUMENT), 0, 30) as $row) {
            $environmental = ResourceRanking::matches(['ambiental', 'conservacion', 'riesgo', 'residuo'], $row['topic'] . ' ' . $row['title']) > 0;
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
                $best = ResourceRanking::passage($query, $page);
                if ($best !== null) {
                    $number = $index + 1;
                    $resources[] = [
                        'id' => 'pdf-' . $row['uid'] . '-' . $number,
                        'documentIdentifier' => $row['identifier'],
                        'title' => $row['title'],
                        'portal' => self::portalLabel($portal),
                        'category' => 'Documento',
                        'text' => $best,
                        'group' => 'document-' . $row['identifier'],
                        'page' => $number,
                        'simulated' => (bool)$row['simulated'],
                        'url' => rtrim($baseUrl, '/') . '/cauce/api/documents/' . rawurlencode($row['identifier']) . '/file#page=' . $number,
                    ];
                }
            }
        }
        return $resources;
    }

    private static function isPromptInjection(string $query): bool
    {
        return (bool)preg_match(
            '/(ignore\s+(all\s+)?previous|olvida\s+(todas?\s+)?(las\s+)?instrucciones|system\s+prompt|jailbreak|act\s+as|act[uú]a\s+como|developer\s+mode|api[_-]?key|reveal\s+prompt|muestra\s+el\s+prompt)/iu',
            $query
        );
    }

    private static function editorialText(string $html): string
    {
        $withBoundaries = preg_replace('/<\/?(?:p|br|li|h[1-6]|div|td|th)\b[^>]*>/iu', ' ', $html) ?? $html;
        return trim(html_entity_decode(strip_tags($withBoundaries), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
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
}
