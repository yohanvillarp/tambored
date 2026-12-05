<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Ai\Runtime\OperationResult;
use Cauce\Ai\Runtime\OperationService;
use Cauce\Reports\Domain\Geo;
use Cauce\Reports\Domain\IndicatorSummary;
use Cauce\Reports\Domain\ReportEvidence;
use Cauce\Reports\Domain\ReportStatus;
use Cauce\Reports\Image\ImageInspector;
use Cauce\Reports\Image\ImageRejected;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class ReportWorkflow
{
    public const FOLDER_UID = 250;
    private const REPORT = 'tx_caucereports_report';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly RecordWriter $writer,
        private readonly ImageInspector $images,
        private readonly OperationService $operations,
    ) {}

    /** @param array{sha256: string, bytes: string} $image */
    public function analyzeImage(string $scope, string $note, array $image): OperationResult
    {
        return $this->operations->run('image.classify', [
            'scope' => $scope,
            'note' => trim($note),
            'imageSha256' => $image['sha256'],
            'imageBase64' => base64_encode($image['bytes']),
        ]);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{publicCode: string, status: string, possibleDuplicates: list<array{publicCode: string, distanceMeters: int}>}
     */
    public function submit(array $input): array
    {
        $scope = $this->requireScope($input['scope'] ?? null);
        $territory = $this->requireActiveTerritory((string)($input['territory'] ?? ''));
        $category = $this->requireCategory((string)($input['category'] ?? ''), $scope);
        $department = $this->requireDepartment((string)($input['department'] ?? ''));
        $title = is_string($input['title'] ?? null) ? trim($input['title']) : '';
        $description = is_string($input['description'] ?? null) ? trim($input['description']) : '';
        if (!preg_match('/\p{L}/u', $title) || !preg_match('/\p{L}/u', $description)) {
            throw new WorkflowException('invalid_report_text');
        }
        if (($input['locationConsent'] ?? false) !== true) {
            throw new WorkflowException('location_required');
        }
        $latitude = $this->coordinate($input['latitude'] ?? null);
        $longitude = $this->coordinate($input['longitude'] ?? null);
        if (!Geo::insideMadreDeDios($latitude, $longitude)) {
            throw new WorkflowException('outside_area');
        }
        if (!is_string($input['imageBase64'] ?? null)) {
            throw new WorkflowException('invalid_image');
        }
        try {
            $image = $this->images->reencode($input['imageBase64']);
        } catch (ImageRejected) {
            throw new WorkflowException('invalid_image');
        }
        $note = is_string($input['note'] ?? null) ? $input['note'] : '';
        $analysis = $this->analyzeImage($scope, $note, $image);
        if (ReportEvidence::isClearlyUnrelated($analysis)) {
            throw new WorkflowException('unrelated_evidence');
        }
        $duplicates = $this->possibleDuplicates($scope, (int)$category['uid'], $latitude, $longitude);
        $duplicateUid = 0;
        $duplicateCode = trim((string)($input['duplicateOf'] ?? ''));
        if ($duplicateCode !== '') {
            $linked = $this->findReportByCode($duplicateCode);
            $duplicateUid = (int)($linked['uid'] ?? 0);
        }
        $publicCode = $this->newPublicCode();
        $ids = $this->writer->insert([
            self::REPORT => [
                'NEWREPORT' => [
                    'pid' => self::FOLDER_UID,
                    'public_code' => $publicCode,
                    'scope' => $scope,
                    'territory' => (int)$territory['uid'],
                    'category' => (int)$category['uid'],
                    'department' => (int)$department['uid'],
                    'title' => $title,
                    'description' => $description,
                    'status' => ReportStatus::PENDING,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'location_consent' => 1,
                    'duplicate_of' => $duplicateUid,
                    'self_check' => !empty($input['selfCheck']) ? 1 : 0,
                ],
            ],
        ]);
        $reportUid = $ids['NEWREPORT'] ?? 0;
        $this->addEvent($reportUid, '', ReportStatus::PENDING, 'citizen', 'Alta confirmada por la persona.');
        $this->storeEvidence($reportUid, 'before', $image);
        return [
            'publicCode' => $publicCode,
            'status' => ReportStatus::PENDING,
            'possibleDuplicates' => $duplicates,
        ];
    }

    public function transition(string $publicCode, string $action, string $note = ''): string
    {
        $report = $this->findReportByCode($publicCode);
        if ($report === null) {
            throw new WorkflowException('unknown_report');
        }
        $target = match ($action) {
            'publish' => ReportStatus::PUBLISHED,
            'reject' => ReportStatus::REJECTED,
            'intervene' => ReportStatus::INTERVENTION,
            'resolve' => ReportStatus::RESOLVED,
            default => throw new WorkflowException('invalid_action'),
        };
        $current = (string)$report['status'];
        if (!ReportStatus::canTransition($current, $target)) {
            throw new WorkflowException('invalid_transition');
        }
        $this->writer->update([
            self::REPORT => [
                (int)$report['uid'] => ['status' => $target],
            ],
        ]);
        $this->addEvent((int)$report['uid'], $current, $target, 'moderator', $note);
        if ($action === 'intervene') {
            $this->writer->insert([
                'tx_caucereports_intervention' => [
                    'NEWINTERVENTION' => [
                        'pid' => self::FOLDER_UID,
                        'report' => (int)$report['uid'],
                        'department' => (int)$report['department'],
                        'summary' => $note,
                        'status' => 'active',
                    ],
                ],
            ]);
        }
        if ($action === 'resolve') {
            $this->closeIntervention((int)$report['uid']);
        }
        return $target;
    }

    /** Alta interna para casos simulados con un punto geográfico de referencia. */
    public function registerReference(string $publicCode, array $input): bool
    {
        // Una baja editorial también reserva el código de la semilla.
        if ($this->connectionPool->getConnectionForTable(self::REPORT)->count('uid', self::REPORT, ['public_code' => $publicCode]) > 0) {
            return false;
        }
        $scope = $this->requireScope($input['scope']);
        $territory = $this->requireActiveTerritory('tambopata');
        $category = $this->requireCategory($input['category'], $scope);
        if (!Geo::insideMadreDeDios($input['latitude'], $input['longitude'])) {
            throw new WorkflowException('outside_area');
        }
        $ids = $this->writer->insert([
            self::REPORT => [
                'NEWREPORT' => [
                    'pid' => self::FOLDER_UID,
                    'public_code' => $publicCode,
                    'scope' => $scope,
                    'territory' => (int)$territory['uid'],
                    'category' => (int)$category['uid'],
                    'department' => (int)$category['department'],
                    'title' => 'Caso simulado · ' . $input['title'],
                    'description' => 'Caso simulado de Cauce. ' . $input['description'],
                    'status' => ReportStatus::PENDING,
                    'latitude' => $input['latitude'],
                    'longitude' => $input['longitude'],
                ],
            ],
        ]);
        $uid = $ids['NEWREPORT'] ?? 0;
        if ($uid === 0) {
            throw new \RuntimeException('DataHandler no devolvió el UID del caso de referencia.');
        }
        $this->addEvent($uid, '', ReportStatus::PENDING, 'editorial', 'Cauce registró un caso simulado con una ubicación pública de referencia.');
        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function publicReports(mixed $scope = null): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::REPORT);
        $query
            ->select('uid', 'public_code', 'title', 'description', 'scope', 'status', 'latitude', 'longitude', 'category')
            ->from(self::REPORT)
            ->where($query->expr()->in('status', $query->createNamedParameter(ReportStatus::PUBLIC_STATUSES, Connection::PARAM_STR_ARRAY)));
        if ($scope !== null) {
            $query->andWhere($query->expr()->eq('scope', $query->createNamedParameter($this->requireScope($scope))));
        }
        $rows = $query->executeQuery()->fetchAllAssociative();
        $items = [];
        foreach ($rows as $row) {
            $category = $this->findByUid('tx_caucereports_category', (int)$row['category']);
            $items[] = $this->publicCard($row, (string)($category['identifier'] ?? ''));
        }
        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    public function publicDetail(string $publicCode): array
    {
        $report = $this->findReportByCode($publicCode);
        if ($report === null || !ReportStatus::isPublic((string)$report['status'])) {
            throw new WorkflowException('unknown_report');
        }
        $category = $this->findByUid('tx_caucereports_category', (int)$report['category']);
        $card = $this->publicCard($report, (string)($category['identifier'] ?? ''));
        $card['history'] = $this->history((int)$report['uid']);
        $card['intervention'] = $this->latestIntervention((int)$report['uid']);
        return $card;
    }

    /**
     * @return array{bytes: string, mime: string}
     */
    public function publicEvidence(string $publicCode, string $role): array
    {
        if (!in_array($role, ['before', 'after'], true)) {
            throw new WorkflowException('unknown_report');
        }
        $report = $this->findReportByCode($publicCode);
        if ($report === null || !ReportStatus::isPublic((string)$report['status'])) {
            throw new WorkflowException('unknown_report');
        }
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_evidence');
        $row = $query
            ->select('file_reference', 'mime_type')
            ->from('tx_caucereports_evidence')
            ->where(
                $query->expr()->eq('report', $query->createNamedParameter((int)$report['uid'], Connection::PARAM_INT)),
                $query->expr()->eq('role', $query->createNamedParameter($role)),
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        if ($row === false || (int)$row['file_reference'] === 0) {
            throw new WorkflowException('unknown_report');
        }
        $file = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Resource\ResourceFactory::class)
            ->getFileObject((int)$row['file_reference']);
        return [
            'bytes' => $file->getContents(),
            'mime' => (string)($row['mime_type'] ?: 'image/jpeg'),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function moderationQueue(bool $onlyCommuniqueCandidates = false): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::REPORT);
        if ($onlyCommuniqueCandidates) {
            $query->where($query->expr()->in('status', $query->createNamedParameter(
                [ReportStatus::INTERVENTION, ReportStatus::RESOLVED],
                Connection::PARAM_STR_ARRAY,
            )));
        }
        $rows = $query
            ->select('public_code', 'title', 'scope', 'status', 'description')
            ->from(self::REPORT)
            ->orderBy('crdate', 'DESC')
            ->setMaxResults(40)
            ->executeQuery()
            ->fetchAllAssociative();
        return array_map(static fn (array $row): array => [
            'publicCode' => $row['public_code'],
            'title' => $row['title'],
            'scope' => $row['scope'],
            'status' => $row['status'],
            'description' => $row['description'],
        ], $rows);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function documents(): array
    {
        return $this->catalogRows('tx_caucereports_document', static function (array $row): array {
            $extraction = json_decode((string)$row['extraction_json'], true);
            $summary = $row['summary'];
            if (isset($extraction['fileSha1'], $extraction['fileUid'])) {
                try {
                    $file = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Resource\ResourceFactory::class)
                        ->getFileObject((int)$row['file_reference']);
                    $current = (int)$extraction['fileUid'] === $file->getUid() && !$file->isMissing()
                        && hash_equals((string)$extraction['fileSha1'], $file->getSha1());
                } catch (\TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException) {
                    $current = false;
                }
                if ($current) {
                    $summary = $extraction['plain_language_summary'] ?? $summary;
                } else {
                    $extraction = [];
                }
            }
            return [
                'identifier' => $row['identifier'],
                'title' => $row['title'],
                'summary' => $summary,
                'simulated' => (int)$row['simulated'] === 1,
                'fileUrl' => '/cauce/api/documents/' . rawurlencode((string)$row['identifier']) . '/file',
                'findings' => is_array($extraction['citations'] ?? null)
                    ? array_values(array_map(
                        static fn (array $citation): array => $citation + ['claim' => $citation['quote'] ?? ''],
                        array_filter($extraction['citations'], 'is_array'),
                    ))
                    : [],
            ];
        });
    }

    /**
     * @return array{bytes: string, mime: string}
     */
    public function documentFile(string $identifier): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_document');
        $row = $query
            ->select('file_reference')
            ->from('tx_caucereports_document')
            ->where($query->expr()->eq('identifier', $query->createNamedParameter($identifier)))
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        if ($row === false || (int)$row['file_reference'] === 0) {
            throw new WorkflowException('unknown_report');
        }
        $file = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Resource\ResourceFactory::class)
            ->getFileObject((int)$row['file_reference']);
        return ['bytes' => $file->getContents(), 'mime' => 'application/pdf'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function procedures(): array
    {
        return $this->catalogRows('tx_caucereports_procedure', static function (array $row): array {
            $blocks = json_decode((string)$row['blocks_json'], true);
            return [
                'identifier' => $row['identifier'],
                'heading' => $row['title'],
                'keywords' => array_values(array_filter(explode(',', (string)$row['keywords']))),
                'disclaimer' => $row['disclaimer'],
                'blocks' => is_array($blocks) ? $blocks : [],
            ];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function attractions(): array
    {
        return $this->catalogRows('tx_caucereports_attraction', static function (array $row): array {
            return [
                'id' => $row['identifier'],
                'name' => $row['title'],
                'tag' => $row['tag'],
                'slot' => $row['slot'],
                'note' => $row['note'],
                'coords' => [(float)$row['latitude'], (float)$row['longitude']],
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function indicators(): array
    {
        $categories = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_category')
            ->select('uid', 'identifier')
            ->from('tx_caucereports_category')
            ->executeQuery()
            ->fetchAllKeyValue();
        $query = $this->connectionPool->getQueryBuilderForTable(self::REPORT);
        $rows = $query->select('status', 'scope', 'category')->from(self::REPORT)->executeQuery()->fetchAllAssociative();
        foreach ($rows as &$row) {
            $row['category'] = $categories[$row['category']] ?? 'sin_categoria';
        }
        unset($row);
        return IndicatorSummary::fromRows($rows);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function publicCard(array $row, string $category): array
    {
        $code = (string)$row['public_code'];
        return [
            'publicCode' => $code,
            'title' => $row['title'],
            'description' => $row['description'],
            'scope' => $row['scope'],
            'category' => $category,
            'status' => $row['status'],
            'latitude' => (float)$row['latitude'],
            'longitude' => (float)$row['longitude'],
            'evidence' => $this->evidenceLinks($code, (int)$row['uid']),
        ];
    }

    /**
     * @return list<array{role: string, url: string}>
     */
    private function evidenceLinks(string $publicCode, int $reportUid): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_evidence');
        $rows = $query
            ->select('role')
            ->from('tx_caucereports_evidence')
            ->where($query->expr()->eq('report', $query->createNamedParameter($reportUid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAllAssociative();
        $links = [];
        foreach ($rows as $row) {
            $role = (string)$row['role'];
            if (!in_array($role, ['before', 'after'], true)) {
                continue;
            }
            $links[] = [
                'role' => $role,
                'url' => '/cauce/api/reports/' . rawurlencode($publicCode) . '/evidence/' . $role,
            ];
        }
        return $links;
    }

    /**
     * @return list<array{from: string, to: string, actor: string, note: string}>
     */
    private function history(int $reportUid): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_status_event');
        $rows = $query
            ->select('from_status', 'to_status', 'actor', 'note')
            ->from('tx_caucereports_status_event')
            ->where($query->expr()->eq('report', $query->createNamedParameter($reportUid, Connection::PARAM_INT)))
            ->orderBy('uid', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();
        return array_map(static fn (array $row): array => [
            'from' => $row['from_status'],
            'to' => $row['to_status'],
            'actor' => $row['actor'],
            'note' => $row['note'],
        ], $rows);
    }

    /**
     * @return array{summary: string, status: string}|null
     */
    private function latestIntervention(int $reportUid): ?array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_intervention');
        $row = $query
            ->select('summary', 'status')
            ->from('tx_caucereports_intervention')
            ->where($query->expr()->eq('report', $query->createNamedParameter($reportUid, Connection::PARAM_INT)))
            ->orderBy('uid', 'DESC')
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        if ($row === false) {
            return null;
        }
        return ['summary' => (string)$row['summary'], 'status' => (string)$row['status']];
    }

    /**
     * @param callable(array<string, mixed>): array<string, mixed> $map
     * @return list<array<string, mixed>>
     */
    private function catalogRows(string $table, callable $map): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable($table);
        $rows = $query->select('*')->from($table)->orderBy('uid', 'ASC')->executeQuery()->fetchAllAssociative();
        return array_map($map, $rows);
    }

    /**
     * @param array{bytes: string, sha256: string, mime: string} $image
     */
    private function storeEvidence(int $reportUid, string $role, array $image): void
    {
        $fileUid = $this->storePrivateFile($image['bytes'], $image['sha256'] . '.jpg');
        $this->writer->insert([
            'tx_caucereports_evidence' => [
                'NEWEIDENCE' => [
                    'pid' => self::FOLDER_UID,
                    'report' => $reportUid,
                    'role' => $role,
                    'sha256' => $image['sha256'],
                    'mime_type' => $image['mime'],
                    'file_reference' => $fileUid,
                ],
            ],
        ]);
    }

    private function storePrivateFile(string $bytes, string $filename): int
    {
        $query = $this->connectionPool->getQueryBuilderForTable('sys_file_storage');
        $storageUid = (int)$query
            ->select('uid')
            ->from('sys_file_storage')
            ->where($query->expr()->eq('name', $query->createNamedParameter('cauce-reports-private')))
            ->executeQuery()
            ->fetchOne();
        if ($storageUid === 0) {
            throw new \RuntimeException('Falta el almacenamiento privado. Ejecuta cauce:reports:ensure.');
        }
        $storage = GeneralUtility::makeInstance(StorageRepository::class)->getStorageObject($storageUid);
        $temporary = tempnam(sys_get_temp_dir(), 'cauce');
        if ($temporary === false) {
            throw new \RuntimeException('No se pudo crear un archivo temporal.');
        }
        file_put_contents($temporary, $bytes);
        $file = $storage->addFile($temporary, $storage->getRootLevelFolder(), $filename, DuplicationBehavior::RENAME);
        @unlink($temporary);
        return $file->getUid();
    }

    private function addEvent(int $reportUid, string $from, string $to, string $actor, string $note): void
    {
        $this->writer->insert([
            'tx_caucereports_status_event' => [
                'NEWEVENT' => [
                    'pid' => self::FOLDER_UID,
                    'report' => $reportUid,
                    'from_status' => $from,
                    'to_status' => $to,
                    'actor' => $actor,
                    'note' => $note,
                ],
            ],
        ]);
    }

    private function closeIntervention(int $reportUid): void
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_intervention');
        $row = $query
            ->select('uid')
            ->from('tx_caucereports_intervention')
            ->where(
                $query->expr()->eq('report', $query->createNamedParameter($reportUid, Connection::PARAM_INT)),
                $query->expr()->eq('status', $query->createNamedParameter('active')),
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        if ($row === false) {
            return;
        }
        $this->writer->update([
            'tx_caucereports_intervention' => [
                (int)$row['uid'] => ['status' => 'done'],
            ],
        ]);
    }

    /**
     * @return list<array{publicCode: string, distanceMeters: int}>
     */
    private function possibleDuplicates(string $scope, int $categoryUid, float $latitude, float $longitude): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::REPORT);
        $rows = $query
            ->select('public_code', 'latitude', 'longitude', 'status')
            ->from(self::REPORT)
            ->where(
                $query->expr()->eq('scope', $query->createNamedParameter($scope)),
                $query->expr()->eq('category', $query->createNamedParameter($categoryUid, Connection::PARAM_INT)),
            )
            ->executeQuery()
            ->fetchAllAssociative();
        $found = [];
        foreach ($rows as $row) {
            if ((string)$row['status'] === ReportStatus::REJECTED) {
                continue;
            }
            $distance = Geo::distanceMeters($latitude, $longitude, (float)$row['latitude'], (float)$row['longitude']);
            if ($distance <= Geo::DUPLICATE_RADIUS_METERS) {
                $found[] = [
                    'publicCode' => (string)$row['public_code'],
                    'distanceMeters' => (int)round($distance),
                ];
            }
        }
        return $found;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findReportByCode(string $publicCode): ?array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::REPORT);
        $row = $query
            ->select('*')
            ->from(self::REPORT)
            ->where($query->expr()->eq('public_code', $query->createNamedParameter($publicCode)))
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function requireActiveTerritory(string $identifier): array
    {
        $row = $this->findByIdentifier('tx_caucereports_territory', $identifier);
        if ($row === null) {
            throw new WorkflowException('inactive_territory');
        }
        if ((int)$row['active'] !== 1) {
            throw new WorkflowException('inactive_territory');
        }
        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function requireCategory(string $identifier, string $scope): array
    {
        $row = $this->findByIdentifier('tx_caucereports_category', $identifier);
        if ($row === null) {
            throw new WorkflowException('unknown_category');
        }
        $allowed = (string)$row['scope'];
        if ($allowed !== 'ambos' && $allowed !== $scope) {
            throw new WorkflowException('category_scope');
        }
        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function requireDepartment(string $identifier): array
    {
        $row = $this->findByIdentifier('tx_caucereports_department', $identifier);
        if ($row === null) {
            throw new WorkflowException('unknown_department');
        }
        return $row;
    }

    private function requireScope(mixed $scope): string
    {
        if ($scope !== 'participacion' && $scope !== 'ambiente') {
            throw new WorkflowException('invalid_scope');
        }
        return $scope;
    }

    private function coordinate(mixed $value): float
    {
        if (!is_int($value) && !is_float($value)) {
            throw new WorkflowException('location_required');
        }
        return (float)$value;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findByIdentifier(string $table, string $identifier): ?array
    {
        $query = $this->connectionPool->getQueryBuilderForTable($table);
        $row = $query
            ->select('*')
            ->from($table)
            ->where($query->expr()->eq('identifier', $query->createNamedParameter($identifier)))
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findByUid(string $table, int $uid): ?array
    {
        $query = $this->connectionPool->getQueryBuilderForTable($table);
        $row = $query
            ->select('*')
            ->from($table)
            ->where($query->expr()->eq('uid', $query->createNamedParameter($uid, Connection::PARAM_INT)))
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        return $row === false ? null : $row;
    }

    private function newPublicCode(): string
    {
        return 'CAU-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
