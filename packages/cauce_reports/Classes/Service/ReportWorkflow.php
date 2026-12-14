<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Ai\Backend\TrustedBackendUser;
use Cauce\Ai\Runtime\OperationResult;
use Cauce\Ai\Runtime\OperationService;
use Cauce\Reports\Domain\DocumentaryCleanup;
use Cauce\Reports\Domain\Geo;
use Cauce\Reports\Domain\IndicatorSummary;
use Cauce\Reports\Domain\TerritorialDatasets;
use Cauce\Reports\Domain\ReportEvidence;
use Cauce\Reports\Domain\ReportStatus;
use Cauce\Reports\Domain\ReportReceipt;
use Cauce\Reports\Image\ImageFingerprint;
use Cauce\Reports\Image\ImageInspector;
use Cauce\Reports\Image\ImageRejected;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Crypto\HashAlgo;
use TYPO3\CMS\Core\Crypto\HashService;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\Exception\FileDoesNotExistException;
use TYPO3\CMS\Core\Resource\ResourceFactory;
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
        private readonly EditorialCatalog $catalog,
        private readonly DuplicateReportCheck $duplicateCheck,
        private readonly HashService $hashes,
    ) {}

    /** @param array{sha256: string, bytes: string} $image */
    public function analyzeImage(string $scope, string $note, array $image, bool $cacheOnly = false): OperationResult
    {
        return $this->operations->run('image.classify', [
            'scope' => $scope,
            'note' => trim($note),
            'imageSha256' => $image['sha256'],
            'imageBase64' => base64_encode($image['bytes']),
        ], cacheOnly: $cacheOnly);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{publicCode: string, receiptToken: string, status: string, possibleDuplicates: array, replayed: bool}
     */
    public function submit(array $input, bool $selfCheck = false, int $feUserUid = 0): array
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
        $analysis = $this->analyzeImage($scope, $note, $image, cacheOnly: true);
        $key = $input['submissionKey'] ?? ReportReceipt::issue();
        if (!is_string($key) || ReportReceipt::digest($key) === null) {
            throw new WorkflowException('invalid_submission_key');
        }
        $token = rtrim(strtr(base64_encode(hex2bin($this->hashes->hmac(
            $key, 'cauce-report-receipt-v1', HashAlgo::SHA256,
        ))), '+/', '-_'), '=');
        $digest = ReportReceipt::digest($token);
        $image['visualHash'] = ImageFingerprint::visual($image['bytes']);
        $duplicateCode = is_string($input['duplicateOf'] ?? null) ? trim($input['duplicateOf']) : '';
        $confirmation = is_string($input['duplicateConfirmation'] ?? null) ? $input['duplicateConfirmation'] : '';
        $fingerprint = $this->hashes->hmac(json_encode([
            $scope, $territory['uid'], $category['uid'], $department['uid'], $title, $description, $note,
            round($latitude, 7), round($longitude, 7), $image['sha256'], $duplicateCode, $selfCheck,
        ], JSON_THROW_ON_ERROR), 'cauce-report-payload-v1', HashAlgo::SHA256);
        $connection = $this->connectionPool->getConnectionForTable(self::REPORT);
        foreach (['tx_caucereports_territory', 'tx_caucereports_evidence', 'tx_caucereports_status_event'] as $table) {
            if ($this->connectionPool->getConnectionForTable($table) !== $connection) {
                throw new \RuntimeException('El registro de incidencias requiere una conexión transaccional común.');
            }
        }

        return $connection->transactional(function () use (
            $connection, $token, $digest, $scope, $territory, $category, $department, $title,
            $description, $latitude, $longitude, $image, $selfCheck, $feUserUid, $analysis, $fingerprint,
            $confirmation, $duplicateCode,
        ): array {
            // Serialize the definitive check and write, including when two distinct senders report the same case.
            $connection->fetchOne('SELECT uid FROM tx_caucereports_territory WHERE uid = ? FOR UPDATE', [(int)$territory['uid']]);
            $previous = $connection->select(['public_code', 'status', 'deleted', 'submission_fingerprint', 'fe_user'], self::REPORT, [
                'receipt_digest' => $digest,
            ])->fetchAssociative();
            if ($previous !== false) {
                if ((int)$previous['deleted'] !== 0 || (int)$previous['fe_user'] !== $feUserUid || !hash_equals($previous['submission_fingerprint'], $fingerprint)) {
                    throw new WorkflowException('submission_conflict');
                }
                return $this->submissionResult($previous['public_code'], $token, $previous['status'], true);
            }
            if (ReportEvidence::isClearlyUnrelated($analysis)) {
                throw new WorkflowException('unrelated_evidence');
            }
            $duplicates = $selfCheck ? [] : $this->duplicateCheck->candidates(
                (int)$territory['uid'], (int)$category['uid'], $latitude, $longitude, "$title $description", $image,
            );
            if ($duplicates !== []) {
                $proof = $this->hashes->hmac(
                    $digest . ':' . $fingerprint . ':' . implode(',', $duplicates), 'cauce-report-duplicate-v1', HashAlgo::SHA256,
                );
                if (!hash_equals($proof, $confirmation)) {
                    throw new PossibleDuplicate($proof);
                }
            }
            $duplicateUid = 0;
            if ($duplicateCode !== '') {
                $linked = $this->findReportByCode($duplicateCode);
                if (($linked['provenance'] ?? '') === 'operational' && ReportStatus::isPublic($linked['status'])
                    && in_array((int)$linked['uid'], $duplicates, true)) {
                    $duplicateUid = (int)$linked['uid'];
                }
            }
            $publicCode = $this->newPublicCode();
            $ids = $this->writer->insert([
                self::REPORT => [
                    'NEWREPORT' => [
                        'pid' => self::FOLDER_UID,
                        'public_code' => $publicCode,
                        'receipt_digest' => $digest,
                        'submission_fingerprint' => $fingerprint,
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
                        'self_check' => $selfCheck ? 1 : 0,
                        'provenance' => $selfCheck ? 'reference' : 'operational',
                        'fe_user' => max(0, $feUserUid),
                    ],
                ],
            ]);
            $reportUid = $ids['NEWREPORT'] ?? throw new \RuntimeException('Falta el UID del reporte guardado.');
            $this->addEvent($reportUid, '', ReportStatus::PENDING, 'citizen', 'Alta confirmada por la persona.');
            $this->storeEvidence($reportUid, 'before', $image);
            return $this->submissionResult($publicCode, $token, ReportStatus::PENDING, false);
        });
    }

    private function submissionResult(string $code, string $token, string $status, bool $replayed): array
    {
        return [
            'publicCode' => $code,
            'receiptToken' => $token,
            'status' => $status,
            'possibleDuplicates' => [],
            'replayed' => $replayed,
        ];
    }

    public function privateStatus(string $token): ?array
    {
        $digest = ReportReceipt::digest($token);
        if ($digest === null) {
            return null;
        }
        $query = $this->connectionPool->getQueryBuilderForTable(self::REPORT);
        $report = $query->select('uid', 'public_code', 'status', 'crdate')
            ->from(self::REPORT)
            ->where($query->expr()->eq('receipt_digest', $query->createNamedParameter($digest)))
            ->andWhere($query->expr()->gte('crdate', time() - ReportReceipt::LIFETIME))
            ->setMaxResults(1)->executeQuery()->fetchAssociative();
        $status = $report === false ? null : ReportReceipt::citizenStatus((string)$report['status']);
        if ($status === null) {
            return null;
        }
        $result = [
            'publicCode' => $report['public_code'],
            'status' => $status,
            'receivedOn' => gmdate('Y-m-d', (int)$report['crdate']),
        ];
        if ($status === 'action_needed') {
            $events = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_status_event');
            $event = $events->select('*')->from('tx_caucereports_status_event')
                ->where($events->expr()->eq('report', (int)$report['uid']),
                    $events->expr()->eq('to_status', $events->createNamedParameter(ReportStatus::NEEDS_INFORMATION)))
                ->orderBy('uid', 'DESC')->setMaxResults(1)->executeQuery()->fetchAssociative();
            $message = $event['citizen_message'] ?? '';
            if ($message !== '') {
                $result['citizenMessage'] = $message;
            }
        }
        return $result;
    }

    public function addPrivateClarification(string $token, string $note): ?array
    {
        $digest = ReportReceipt::digest($token);
        if ($digest === null) {
            return null;
        }
        $note = $this->clarificationText($note);
        $connection = $this->connectionPool->getConnectionForTable(self::REPORT);
        return $connection->transactional(function () use ($connection, $token, $digest, $note): ?array {
            $row = $connection->fetchAssociative(
                'SELECT uid, status FROM ' . self::REPORT . ' WHERE receipt_digest = ? AND crdate >= ? AND deleted = 0 FOR UPDATE',
                [$digest, time() - ReportReceipt::LIFETIME],
            );
            if ($row === false) {
                return null;
            }
            if ($row['status'] !== ReportStatus::NEEDS_INFORMATION) {
                throw new WorkflowException('clarification_not_requested');
            }
            $this->recordClarification($row, $note, 'citizen');
            return $this->privateStatus($token);
        });
    }

    public function addOwnedClarification(int $feUserUid, int $reportUid, string $note): void
    {
        if ($feUserUid <= 0 || $reportUid <= 0) {
            throw new WorkflowException('unknown_report');
        }
        $note = $this->clarificationText(strip_tags($note));
        $connection = $this->connectionPool->getConnectionForTable(self::REPORT);
        $connection->transactional(function () use ($connection, $feUserUid, $reportUid, $note): void {
            $row = $connection->fetchAssociative(
                'SELECT uid, status FROM ' . self::REPORT . ' WHERE uid = ? AND fe_user = ? AND deleted = 0 FOR UPDATE',
                [$reportUid, $feUserUid],
            );
            if ($row === false) {
                throw new WorkflowException('unknown_report');
            }
            if (!in_array($row['status'], [ReportStatus::PENDING, ReportStatus::NEEDS_INFORMATION], true)) {
                throw new WorkflowException('clarification_not_allowed');
            }
            $this->recordClarification($row, $note, 'citizen_account');
        });
    }

    private function clarificationText(string $note): string
    {
        $note = trim($note);
        if ($note === '' || !mb_check_encoding($note, 'UTF-8') || mb_strlen($note) > 800
            || preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}|\b\d{8,}\b/iu', $note)
        ) {
            throw new WorkflowException('invalid_clarification');
        }
        return $note;
    }

    private function recordClarification(array $row, string $note, string $actor): void
    {
        $uid = (int)$row['uid'];
        if ($row['status'] === ReportStatus::NEEDS_INFORMATION) {
            $this->writer->update([self::REPORT => [$uid => ['status' => ReportStatus::PENDING]]]);
        }
        $this->addEvent($uid, (string)$row['status'], ReportStatus::PENDING, $actor, $note);
    }

    public function transition(string $publicCode, string $action, string $note = '', string $publicSummary = '', string $citizenMessage = '', int $backendActor = 0, ?int $revision = null): string
    {
        $note = trim($note);
        if ($action === 'withdraw' && ($note === '' || mb_strlen($note) > 2000)) {
            throw new WorkflowException('withdraw_reason_required');
        }
        $citizenMessage = $action === 'request_information' ? trim($citizenMessage) : '';
        if ($action === 'request_information' && ($citizenMessage === '' || mb_strlen($citizenMessage) > 800)) {
            throw new WorkflowException('citizen_message_required');
        }
        return $this->connectionPool->getConnectionForTable(self::REPORT)->transactional(
            fn (): string => $this->commitTransition($publicCode, $action, mb_substr($note, 0, 2000), mb_substr($publicSummary, 0, 1000), $citizenMessage, $backendActor, $revision),
        );
    }

    private function commitTransition(string $publicCode, string $action, string $note, string $publicSummary, string $citizenMessage, int $backendActor, ?int $revision): string
    {
        $connection = $this->connectionPool->getConnectionForTable(self::REPORT);
        $connection->fetchOne('SELECT uid FROM ' . self::REPORT . ' WHERE public_code = ? FOR UPDATE', [$publicCode]);
        $report = $this->findReportByCode($publicCode);
        if ($report === null) {
            throw new WorkflowException('unknown_report');
        }
        $this->requireEditableCase($report);
        $reportUid = (int)$report['uid'];
        if ($revision !== null && $revision !== self::moderationRevision($connection, $reportUid)) {
            throw new WorkflowException('stale_report');
        }
        $target = match ($action) {
            'publish' => ReportStatus::PUBLISHED,
            'reject' => ReportStatus::REJECTED,
            'request_information' => ReportStatus::NEEDS_INFORMATION,
            'return_review', 'withdraw' => ReportStatus::PENDING,
            'intervene' => ReportStatus::INTERVENTION,
            'resolve' => ReportStatus::RESOLVED,
            default => throw new WorkflowException('invalid_action'),
        };
        $current = (string)$report['status'];
        $allowed = $action === 'withdraw'
            ? ReportStatus::isPublic($current) && $report['provenance'] !== 'reference'
            : ReportStatus::canTransition($current, $target);
        if (!$allowed) {
            throw new WorkflowException('invalid_transition');
        }
        $this->writer->update([
            self::REPORT => [
                $reportUid => ['status' => $target],
            ],
        ]);
        $actor = $action === 'withdraw' ? 'moderator_withdraw' : 'moderator';
        $this->addEvent($reportUid, $current, $target, $actor, $note, $citizenMessage, $backendActor);
        if ($action === 'withdraw') {
            $this->withdrawRelatedPublication($reportUid);
        }
        $latest = $action === 'intervene' ? $this->latestIntervention($reportUid) : null;
        if ($action === 'intervene' && ($latest === null
            || ($latest['status'] !== 'active' && $publicCode !== DocumentaryCleanup::CODE))) {
            $this->writer->insert([
                'tx_caucereports_intervention' => [
                    'NEWINTERVENTION' => [
                        'pid' => self::FOLDER_UID,
                        'report' => $reportUid,
                        'department' => (int)$report['department'],
                        'summary' => $publicSummary,
                        'status' => 'active',
                    ],
                ],
            ]);
        }
        if ($action === 'resolve') {
            $this->closeIntervention($reportUid);
        }
        return $target;
    }

    public static function moderationRevision(Connection $connection, int $reportUid): int
    {
        return (int)$connection->fetchOne(
            'SELECT MAX(uid) FROM tx_caucereports_status_event WHERE report = ? AND deleted = 0',
            [$reportUid],
        );
    }

    private function withdrawRelatedPublication(int $reportUid): void
    {
        $updates = [];
        foreach ([
            'tx_caucereports_evidence' => ['publicly_visible', 1, 0],
            'tx_caucereports_communique' => ['status', 'published', 'draft'],
        ] as $table => [$field, $published, $withdrawn]) {
            $query = $this->connectionPool->getQueryBuilderForTable($table);
            $uids = $query->select('uid')->from($table)
                ->where($query->expr()->eq('report', $reportUid),
                    $query->expr()->eq($field, $query->createNamedParameter($published)))
                ->executeQuery()->fetchFirstColumn();
            foreach ($uids as $uid) {
                $updates[$table][(int)$uid] = [$field => $withdrawn];
            }
        }
        if ($updates !== []) {
            $this->writer->update($updates);
        }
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
                    'provenance' => 'reference',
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

    public function installDocumentaryCleanup(string $beforePath, string $afterPath): bool
    {
        $connection = $this->connectionPool->getConnectionForTable(self::REPORT);
        return $connection->transactional(function () use ($connection, $beforePath, $afterPath): bool {
            $code = DocumentaryCleanup::CODE;
            $existing = $connection->fetchAssociative(
                'SELECT uid, deleted, provenance, status FROM ' . self::REPORT . ' WHERE public_code = ? FOR UPDATE',
                [$code],
            );
            $status = $existing === false ? ReportStatus::PENDING : $existing['status'];
            // Los estados de moderación y las bajas editoriales reservan el código.
            if ($existing !== false && ((int)$existing['deleted'] !== 0 || $existing['provenance'] !== 'reference'
                || !in_array($status, [ReportStatus::PENDING, ...ReportStatus::PUBLIC_STATUSES], true))) {
                return false;
            }
            $uid = $existing === false ? $this->createDocumentaryCleanup() : (int)$existing['uid'];
            $changed = $this->completeDocumentaryEvidence($uid, 'before', $beforePath);
            $changed = $this->completeDocumentaryEvidence($uid, 'after', $afterPath) || $changed;
            if ($status === ReportStatus::RESOLVED || count($this->evidenceLinks($code, $uid)) !== 2) {
                return $changed;
            }
            if ($status === ReportStatus::PENDING) {
                $status = $this->transition($code, 'publish', 'Se verificaron la fuente y la licencia de ambas fotografías.');
            }
            if ($status === ReportStatus::PUBLISHED) {
                $status = $this->transition($code, 'intervene', publicSummary: 'La campaña comunitaria de Pariaman retiró los residuos visibles en el sector documentado.');
            }
            if ($status === ReportStatus::INTERVENTION) {
                $this->transition($code, 'resolve', 'Se incorporó la fotografía tomada inmediatamente después de la jornada.');
                $changed = true;
            }
            return $changed;
        });
    }

    private function createDocumentaryCleanup(): int
    {
        $category = $this->requireCategory('residuos', 'ambiente');
        $ids = $this->writer->insert([
            self::REPORT => ['NEWREPORT' => [
                'pid' => self::FOLDER_UID,
                'public_code' => DocumentaryCleanup::CODE,
                'scope' => 'ambiente',
                'category' => (int)$category['uid'],
                'department' => (int)$category['department'],
                'title' => DocumentaryCleanup::TITLE,
                'description' => DocumentaryCleanup::DESCRIPTION,
                'provenance' => 'reference',
                'status' => ReportStatus::PENDING,
            ]],
        ]);
        $uid = $ids['NEWREPORT'] ?? 0;
        if ($uid === 0) {
            throw new \RuntimeException('DataHandler no devolvió el UID del caso documental.');
        }
        $this->addEvent($uid, '', ReportStatus::PENDING, 'editorial', 'Se registró una referencia documental externa.');
        return $uid;
    }

    private function completeDocumentaryEvidence(int $reportUid, string $role, string $path): bool
    {
        $table = 'tx_caucereports_evidence';
        // Una evidencia dada de baja también reserva su papel en el comparador.
        $row = $this->connectionPool->getConnectionForTable($table)->fetchAssociative(
            'SELECT uid, deleted, sha256, file_reference FROM ' . $table . ' WHERE report = ? AND role = ? ORDER BY deleted, uid DESC LIMIT 1',
            [$reportUid, $role],
        );
        if ($row !== false && ((int)$row['deleted'] !== 0 || $this->evidenceFileExists((int)$row['file_reference']))) {
            return false;
        }
        $bytes = file_get_contents($path);
        if ($bytes === false) {
            throw new \RuntimeException('Falta una fotografía del caso documental.');
        }
        $photo = $this->images->reencode(base64_encode($bytes));
        if ($row !== false && $row['sha256'] !== '' && $row['sha256'] !== $photo['sha256']) {
            throw new \RuntimeException('La evidencia existente tiene otra huella. Restaura el archivo referenciado desde su copia de seguridad.');
        }
        $fields = [
            'sha256' => $photo['sha256'],
            'mime_type' => $photo['mime'],
            'file_reference' => $this->storePrivateFile($photo['bytes'], $photo['sha256'] . '.jpg', reuseExisting: true),
        ];
        if ($row === false) {
            $this->writer->insert([$table => ['NEWEVIDENCE' => $fields + [
                'pid' => self::FOLDER_UID, 'report' => $reportUid, 'role' => $role, 'publicly_visible' => 1,
            ]]]);
        } else {
            $this->writer->update([$table => [(int)$row['uid'] => $fields]]);
        }
        return true;
    }

    private function evidenceFileExists(int $uid): bool
    {
        try {
            return $uid > 0 && GeneralUtility::makeInstance(ResourceFactory::class)->getFileObject($uid)->exists();
        } catch (FileDoesNotExistException) {
            return false;
        }
    }

    public function comparisonReports(): array
    {
        $reports = array_values(array_filter($this->publicReports(), static fn (array $report): bool => $report['evidence'] !== []));
        $reference = $this->findReportByCode(DocumentaryCleanup::CODE);
        if ($reference !== null && $this->isDocumentaryComparison($reference)) {
            $evidence = $this->evidenceLinks(DocumentaryCleanup::CODE, (int)$reference['uid']);
            if (count($evidence) === 2) {
                $reports[] = [
                    'publicCode' => DocumentaryCleanup::CODE,
                    'title' => $reference['title'],
                    'description' => $reference['description'],
                    'evidence' => $evidence,
                    'credit' => DocumentaryCleanup::CREDIT,
                ];
            }
        }
        return $reports;
    }

    private function isDocumentaryComparison(array $report): bool
    {
        return $report['public_code'] === DocumentaryCleanup::CODE
            && $report['provenance'] === 'reference'
            && $report['status'] === ReportStatus::RESOLVED;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function publicReports(mixed $scope = null, bool $withEvidence = true): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::REPORT);
        $query
            ->select('uid', 'public_code', 'title', 'description', 'scope', 'status', 'latitude', 'longitude', 'category', 'provenance')
            ->from(self::REPORT)
            ->where($query->expr()->in('provenance', $query->createNamedParameter(['operational', 'synthetic'], Connection::PARAM_STR_ARRAY)))
            ->andWhere($query->expr()->in('status', $query->createNamedParameter(ReportStatus::PUBLIC_STATUSES, Connection::PARAM_STR_ARRAY)))
            ->andWhere($query->expr()->eq('self_check', 0))->orderBy('crdate', 'DESC')->addOrderBy('uid', 'DESC');
        if ($scope !== null) {
            $query->andWhere($query->expr()->eq('scope', $query->createNamedParameter($this->requireScope($scope))));
        }
        $rows = $query->executeQuery()->fetchAllAssociative();
        if ($rows === []) {
            return [];
        }
        $categories = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_category')
            ->select('uid', 'identifier')->from('tx_caucereports_category')->executeQuery()->fetchAllKeyValue();
        $rolesByReport = $withEvidence ? $this->publicEvidenceRoles(array_map('intval', array_column($rows, 'uid'))) : [];
        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->publicCard(
                $row,
                (string)($categories[$row['category']] ?? ''),
                $row['provenance'] === 'operational' ? ($rolesByReport[$row['uid']] ?? []) : [],
            );
        }
        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    public function publicDetail(string $publicCode, bool $includeSynthetic = false): array
    {
        $report = $this->findReportByCode($publicCode);
        $provenance = $report['provenance'] ?? null;
        if ($report === null || (int)$report['self_check'] !== 0
            || ($provenance !== 'operational' && !($includeSynthetic && $provenance === 'synthetic'))
            || !ReportStatus::isPublic((string)$report['status'])) {
            throw new WorkflowException('unknown_report');
        }
        $category = $this->findByUid('tx_caucereports_category', (int)$report['category']);
        $card = $this->publicCard($report, (string)($category['identifier'] ?? ''), $provenance === 'synthetic' ? [] : null);
        $card['history'] = $this->history((int)$report['uid'], publicOnly: true);
        $intervention = in_array($report['status'], [ReportStatus::INTERVENTION, ReportStatus::RESOLVED], true)
            ? $this->latestIntervention((int)$report['uid'])
            : null;
        $card['intervention'] = $intervention;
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
        if ($report === null || (!$this->isDocumentaryComparison($report)
            && ($report['provenance'] !== 'operational' || !ReportStatus::isPublic((string)$report['status'])))) {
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
            ->andWhere($query->expr()->eq('publicly_visible', 1))
            ->orderBy('uid', 'DESC')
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
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function moderationQueue(bool $onlyCommuniqueCandidates = false, array $filters = []): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::REPORT);
        if ($onlyCommuniqueCandidates) {
            $query->where($query->expr()->in('status', $query->createNamedParameter(
                [ReportStatus::INTERVENTION, ReportStatus::RESOLVED],
                Connection::PARAM_STR_ARRAY,
            )), $query->expr()->neq('provenance', $query->createNamedParameter('historical')));
        }
        foreach (['scope' => 'scope', 'status' => 'status', 'case' => 'public_code', 'provenance' => 'provenance'] as $filter => $column) {
            $value = $filters[$filter] ?? '';
            if (is_string($value) && $value !== '' && strlen($value) <= 50) {
                $query->andWhere($query->expr()->eq($column, $query->createNamedParameter($value)));
            }
        }
        $query->from(self::REPORT);
        $total = (int)(clone $query)->count('uid')->executeQuery()->fetchOne();
        $pageSize = 20;
        $pages = max(1, (int)ceil($total / $pageSize));
        $page = max(1, min($pages, (int)($filters['page'] ?? 1)));
        $rows = $query
            ->select('public_code', 'title', 'scope', 'status', 'provenance', 'crdate')
            ->addSelectLiteral("CASE
                WHEN provenance = 'operational' AND status = 'pending_moderation' THEN 0
                WHEN provenance = 'operational' AND status = 'needs_information' THEN 1
                WHEN provenance = 'operational' THEN 2
                WHEN provenance = 'historical' THEN 4
                ELSE 3
            END AS attention")
            ->orderBy('attention', 'ASC')
            ->addOrderBy('crdate', 'DESC')->addOrderBy('uid', 'DESC')
            ->setFirstResult(($page - 1) * $pageSize)->setMaxResults($pageSize)
            ->executeQuery()
            ->fetchAllAssociative();
        $items = array_map(static fn (array $row): array => [
            'publicCode' => $row['public_code'],
            'title' => $row['title'],
            'scope' => $row['scope'],
            'status' => $row['status'],
            'provenance' => $row['provenance'], 'createdAt' => (int)$row['crdate'],
        ], $rows);
        return compact('items', 'total', 'page', 'pages');
    }

    public function moderationDetail(string $code, bool $withInternal = true): ?array
    {
        $row = $this->findReportByCode($code);
        if ($row === null) {
            return null;
        }
        $status = (string)$row['status'];
        $detail = [
            'publicCode' => $row['public_code'], 'title' => $row['title'], 'description' => $row['description'],
            'scope' => $row['scope'], 'status' => $status, 'provenance' => $row['provenance'],
            'createdAt' => (int)$row['crdate'],
            'revision' => self::moderationRevision($this->connectionPool->getConnectionForTable(self::REPORT), (int)$row['uid']),
        ];
        if (!$withInternal) {
            return ReportStatus::isPublic($status) && $row['provenance'] !== 'historical' ? $detail : null;
        }
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_evidence');
        $evidence = $query->select('uid', 'role', 'publicly_visible')->from('tx_caucereports_evidence')
            ->where($query->expr()->eq('report', (int)$row['uid']))
            ->orderBy('role', 'DESC')->addOrderBy('uid', 'DESC')->executeQuery()->fetchAllAssociative();
        $category = $this->findByUid('tx_caucereports_category', (int)$row['category']);
        $editable = $row['provenance'] !== 'historical' && $status !== ReportStatus::REJECTED;
        $actions = [];
        if ($editable && $row['provenance'] !== 'reference' && ReportStatus::isPublic($status)) {
            $actions['withdraw'] = true;
        }
        foreach ([
            'publish' => ReportStatus::PUBLISHED,
            'reject' => ReportStatus::REJECTED,
            'request_information' => ReportStatus::NEEDS_INFORMATION,
            'return_review' => ReportStatus::PENDING,
            'intervene' => ReportStatus::INTERVENTION,
            'resolve' => ReportStatus::RESOLVED,
        ] as $action => $target) {
            if ($editable && ReportStatus::canTransition($status, $target)) {
                $actions[$action] = true;
            }
        }
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_category');
        return $detail + [
            'category' => $category['identifier'] ?? '', 'categoryTitle' => $category['title'] ?? '',
            'categoryOptions' => $query->select('identifier', 'title')->from('tx_caucereports_category')
                ->orderBy('title')->executeQuery()->fetchAllAssociative(),
            'editable' => $editable, 'editVersion' => $this->editVersion($row),
            'latitude' => $row['latitude'], 'longitude' => $row['longitude'], 'actions' => $actions, 'evidence' => $evidence,
            'history' => $this->history((int)$row['uid']), 'intervention' => $this->latestIntervention((int)$row['uid']),
        ];
    }

    public function editModeratedReport(string $code, string $title, string $description, string $categoryId, string $scope, string $version, int $actor): void
    {
        $title = trim($title);
        $description = trim($description);
        if ($title === '' || $description === '' || mb_strlen($title) > 160 || mb_strlen($description) > 1200) {
            throw new WorkflowException('invalid_report_text');
        }
        $scope = $this->requireScope($scope);
        $category = $this->requireCategory($categoryId, $scope);
        $connection = $this->connectionPool->getConnectionForTable(self::REPORT);
        $connection->transactional(function () use ($connection, $code, $title, $description, $category, $scope, $version, $actor): void {
            $connection->fetchOne('SELECT uid FROM ' . self::REPORT . ' WHERE public_code = ? FOR UPDATE', [$code]);
            $row = $this->findReportByCode($code);
            $this->requireEditableCase($row);
            if (!hash_equals($this->editVersion($row), $version)) {
                throw new WorkflowException('stale_report');
            }
            $fields = ['title' => $title, 'description' => $description, 'category' => (int)$category['uid'], 'scope' => $scope];
            $previous = array_intersect_key($row, $fields);
            $previous['category'] = (int)$previous['category'];
            if ($fields == $previous) {
                return;
            }
            $audit = [];
            foreach (['title' => 'Título', 'description' => 'Descripción', 'category' => 'Categoría', 'scope' => 'Ámbito'] as $field => $label) {
                if ($previous[$field] !== $fields[$field]) {
                    $before = $field === 'category' ? ($this->findByUid('tx_caucereports_category', $previous[$field])['title'] ?? '—') : $previous[$field];
                    $after = $field === 'category' ? $category['title'] : $fields[$field];
                    $audit[] = $label . ' · Original: ' . $before . ' · Corrección: ' . $after;
                }
            }
            if ($previous['category'] !== $fields['category']) {
                $fields['department'] = (int)$category['department'];
            }
            $uid = (int)$row['uid'];
            $this->writer->update([self::REPORT => [$uid => $fields]]);
            $this->addEvent($uid, $row['status'], $row['status'], 'moderator_edit', implode("\n", $audit), backendActor: $actor);
        });
    }

    private function editVersion(array $row): string
    {
        return hash('sha256', serialize([$row['title'], $row['description'], (int)$row['category'], $row['scope']]));
    }

    private function requireEditableCase(?array $row): void
    {
        if ($row === null) {
            throw new WorkflowException('unknown_report');
        }
        if ($row['provenance'] === 'historical' || $row['status'] === ReportStatus::REJECTED) {
            throw new WorkflowException('read_only_report');
        }
    }

    public function moderationEvidence(string $code, int $uid): array
    {
        $row = $this->caseEvidence($code, $uid);
        return $this->withPrivateEvidenceAccess(static function () use ($row): array {
            $file = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Resource\ResourceFactory::class)
                ->getFileObject((int)$row['file_reference']);
            if ($file->isMissing() || $file->getMimeType() !== 'image/jpeg'
                || $file->getStorage()->isPublic() || $file->getStorage()->getName() !== 'cauce-reports-private') {
                throw new WorkflowException('invalid_evidence');
            }
            return ['bytes' => $file->getContents(), 'mime' => 'image/jpeg'];
        });
    }

    public function setEvidenceVisibility(string $code, int $uid, bool $visible): void
    {
        $connection = $this->connectionPool->getConnectionForTable(self::REPORT);
        $connection->transactional(function () use ($connection, $code, $uid, $visible): void {
            $connection->fetchOne('SELECT uid FROM ' . self::REPORT . ' WHERE public_code = ? FOR UPDATE', [$code]);
            $row = $this->findReportByCode($code);
            if ($visible || $row === null || $row['provenance'] === 'historical') {
                $this->requireEditableCase($row);
            }
            if ((bool)$this->caseEvidence($code, $uid)['publicly_visible'] !== $visible) {
                $this->writer->update(['tx_caucereports_evidence' => [$uid => ['publicly_visible' => $visible ? 1 : 0]]]);
            }
        });
    }

    public function uploadModerationEvidence(string $code, string $role, string $bytes): void
    {
        if (!in_array($role, ['before', 'after'], true) || $bytes === '') {
            throw new WorkflowException('invalid_evidence');
        }
        $image = $this->images->reencode(base64_encode($bytes));
        $connection = $this->connectionPool->getConnectionForTable(self::REPORT);
        $connection->transactional(function () use ($connection, $code, $role, $image): void {
            $connection->fetchOne('SELECT uid FROM ' . self::REPORT . ' WHERE public_code = ? FOR UPDATE', [$code]);
            $row = $this->findReportByCode($code);
            $this->requireEditableCase($row);
            $uid = (int)$row['uid'];
            if ($connection->count('uid', 'tx_caucereports_evidence', ['report' => $uid, 'role' => $role, 'sha256' => $image['sha256'], 'deleted' => 0]) === 0) {
                $this->withPrivateEvidenceAccess(fn () => $this->storeEvidence($uid, $role, $image));
            }
        });
    }

    private function withPrivateEvidenceAccess(callable $operation): mixed
    {
        $backendUser = $GLOBALS['BE_USER'];
        try {
            // The module checks the moderation role and case before using the private storage.
            GeneralUtility::makeInstance(TrustedBackendUser::class)->authenticate();
            return $operation();
        } finally {
            $GLOBALS['BE_USER'] = $backendUser;
        }
    }

    private function caseEvidence(string $code, int $uid): array
    {
        $case = $this->findReportByCode($code);
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_evidence');
        $evidence = $case === null ? false : $query->select('*')->from('tx_caucereports_evidence')
            ->where($query->expr()->eq('report', (int)$case['uid']), $query->expr()->eq('uid', $uid))->executeQuery()->fetchAssociative();
        if ($evidence === false) {
            throw new WorkflowException('unknown_report');
        }
        return $evidence;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function documents(): array
    {
        $datasets = TerritorialDatasets::bySourceUrl();
        return $this->catalogRows(EditorialCatalog::DOCUMENT, function (array $row) use ($datasets): array {
            $file = $this->publicDocumentPdf($row);
            $summary = $row['summary'];
            $extraction = json_decode((string)$row['extraction_json'], true);
            if ($file !== null && isset($extraction['fileSha1'], $extraction['fileUid'])) {
                if ((int)$extraction['fileUid'] === $file->getUid() && hash_equals((string)$extraction['fileSha1'], $file->getSha1())) {
                    $summary = $extraction['plain_language_summary'] ?? $summary;
                } else {
                    $extraction = [];
                }
            }
            $findings = [];
            if ($file !== null && ((int)$row['structured_document'] === 1 || (int)$row['findings'] > 0)) {
                $findings = $this->catalog->verifiedFindings($row);
            } elseif ($file !== null && is_array($extraction['citations'] ?? null)) {
                $findings = array_values(array_map(
                    static fn (array $citation): array => $citation + ['claim' => $citation['quote'] ?? ''],
                    array_filter($extraction['citations'], 'is_array'),
                ));
            }
            $annexes = [];
            foreach ($this->catalog->references($row, EditorialCatalog::DOCUMENT, 'annexes') as $reference) {
                if ($this->publicDocumentPdf($row, (int)$reference['uid']) !== null) {
                    $annexes[] = [
                        'title' => $reference['title'] ?: 'Anexo PDF',
                        'url' => '/cauce/api/documents/' . rawurlencode($row['identifier']) . '/annex/' . (int)$reference['uid'],
                    ];
                }
            }
            $sourceUrl = self::httpsUrl($row['source_url']);
            $dataset = (int)$row['simulated'] === 0 ? ($datasets[$sourceUrl] ?? null) : null;
            return [
                'identifier' => $row['identifier'],
                'title' => $row['title'],
                'summary' => TerritorialDatasets::publicSummary((string)$summary, $dataset),
                'simulated' => (int)$row['simulated'] === 1,
                'fileUrl' => $file !== null ? '/cauce/api/documents/' . rawurlencode($row['identifier']) . '/file' : null,
                'findings' => $findings,
                'issuer' => $row['issuer'],
                'issuedOn' => $row['issued_on'],
                'topic' => $row['topic'],
                'documentKind' => $row['document_kind'],
                'sourceUrl' => $sourceUrl,
                'dataset' => $dataset,
                'resourceType' => $dataset !== null || preg_match('/datos abiertos|conjunto de datos|dataset/iu', (string)$row['document_kind'])
                    ? 'dataset'
                    : ($file !== null ? 'pdf' : 'external'),
                'annexes' => $annexes,
            ];
        });
    }

    /**
     * @return array{bytes: string, mime: string}
     */
    public function documentFile(string $identifier, int $annex = 0): array
    {
        $row = $this->catalog->liveRecords(EditorialCatalog::DOCUMENT, ['identifier' => $identifier])[0] ?? null;
        $file = $row === null ? null : $this->publicDocumentPdf($row, $annex);
        if ($file === null) {
            throw new WorkflowException('unknown_report');
        }
        return ['bytes' => $file->getContents(), 'mime' => 'application/pdf'];
    }

    private function publicDocumentPdf(array $row, int $annex = 0): ?\TYPO3\CMS\Core\Resource\File
    {
        try {
            $file = $annex > 0
                ? $this->catalog->publishedFileReference($row, EditorialCatalog::DOCUMENT, 'annexes', $annex)
                : $this->catalog->documentFile($row);
        } catch (\TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException) {
            return null;
        }
        return $file !== null && !$file->isMissing() && $file->getMimeType() === 'application/pdf' ? $file : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function procedures(): array
    {
        return $this->catalogRows(EditorialCatalog::PROCEDURE, function (array $row): array {
            return [
                'identifier' => $row['identifier'],
                'heading' => $row['title'],
                'keywords' => array_values(array_filter(explode(',', (string)$row['keywords']))),
                'disclaimer' => $row['disclaimer'],
                'officialUrl' => self::httpsUrl($row['official_url']),
                'blocks' => $this->catalog->procedureBlocks($row),
                'responsibleEntity' => $row['responsible_entity'],
                'sourceUrl' => self::httpsUrl($row['source_url']),
                'reviewedOn' => $row['reviewed_on'],
                'restrictions' => $row['restrictions'] ?? '',
            ];
        });
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function attractions(): array
    {
        return $this->catalogRows(EditorialCatalog::ATTRACTION, function (array $row): array {
            return [
                'id' => $row['identifier'],
                'name' => $row['title'],
                'tag' => $row['tag'],
                'slot' => $row['slot'],
                'note' => (string)$row['note'],
                'visitDetails' => (string)$row['visit_details'],
                'photos' => $this->catalog->attractionPhotos($row),
                'activities' => $row['activities'] ?? '',
                'accessDetails' => $row['access_details'] ?? '',
                'accessType' => $row['access_type'] ?: 'unverified',
                'documentedDuration' => $row['documented_duration'],
                'durationMinutes' => (int)$row['duration_minutes'],
                'restrictions' => $row['visit_restrictions'] ?? '',
                'officialUrl' => self::httpsUrl($row['official_url']),
                'reviewedOn' => $row['reviewed_on'],
                'coords' => Geo::insideMadreDeDios((float)$row['latitude'], (float)$row['longitude'])
                    ? [(float)$row['latitude'], (float)$row['longitude']]
                    : null,
            ];
        });
    }

    private static function httpsUrl(string $url): string
    {
        return filter_var($url, FILTER_VALIDATE_URL) && parse_url($url, PHP_URL_SCHEME) === 'https' ? $url : '';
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
        $allRows = $query->select('public_code', 'status', 'scope', 'category', 'provenance')->from(self::REPORT)
            ->where($query->expr()->in('provenance', $query->createNamedParameter(['operational', 'synthetic', 'historical'], Connection::PARAM_STR_ARRAY)))
            ->andWhere($query->expr()->eq('self_check', 0))
            ->executeQuery()->fetchAllAssociative();
        $countsByProvenance = ['operational' => 0, 'synthetic' => 0, 'historical' => 0];
        $participationRows = ['operational' => [], 'synthetic' => []];
        $historicalBySource = [];
        foreach ($allRows as $row) {
            $origin = $row['provenance'];
            $countsByProvenance[$origin]++;
            if ($origin === 'historical') {
                // The official-data loader uses these prefixes to identify each imported series.
                $source = explode('-', (string)$row['public_code'], 2)[0];
                if (in_array($source, TerritorialDatasets::HISTORICAL_PREFIXES, true)) {
                    $historicalBySource[$source] = ($historicalBySource[$source] ?? 0) + 1;
                }
                continue;
            }
            $row['category'] = $categories[$row['category']] ?? 'sin_categoria';
            $participationRows[$origin][] = $row;
        }
        $byOrigin = array_map(IndicatorSummary::fromRows(...), $participationRows);
        $summary = $byOrigin['operational'];
        $summary['countsByProvenance'] = $countsByProvenance;
        $summary['includesSynthetic'] = false;
        $summary['participationByOrigin'] = $byOrigin;
        $summary['historicalBySource'] = (object)$historicalBySource;
        return $summary;
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string>|null $evidenceRoles
     * @return array<string, mixed>
     */
    private function publicCard(array $row, string $category, ?array $evidenceRoles = null): array
    {
        $code = (string)$row['public_code'];
        return [
            'publicCode' => $code,
            'title' => $row['title'],
            'description' => $row['description'],
            'scope' => $row['scope'],
            'category' => $category,
            'status' => $row['status'],
            'provenance' => $row['provenance'] ?? 'operational',
            'simulated' => ($row['provenance'] ?? '') === 'synthetic',
            'latitude' => (float)$row['latitude'],
            'longitude' => (float)$row['longitude'],
            'evidence' => $this->evidenceLinks($code, (int)$row['uid'], $evidenceRoles),
        ];
    }

    /**
     * @param list<string>|null $roles
     * @return list<array{role: string, url: string}>
     */
    private function evidenceLinks(string $publicCode, int $reportUid, ?array $roles = null): array
    {
        $roles ??= $this->publicEvidenceRoles([$reportUid])[$reportUid] ?? [];
        return array_map(static fn (string $role): array => [
            'role' => $role,
            'url' => '/cauce/api/reports/' . rawurlencode($publicCode) . '/evidence/' . $role,
        ], $roles);
    }

    /**
     * @param non-empty-list<int> $reportUids
     * @return array<int, list<string>>
     */
    private function publicEvidenceRoles(array $reportUids): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_evidence');
        $rows = $query
            ->select('report', 'role')->distinct()
            ->from('tx_caucereports_evidence')
            ->where($query->expr()->in('report', $query->createNamedParameter($reportUids, Connection::PARAM_INT_ARRAY)))
            ->andWhere($query->expr()->eq('publicly_visible', 1))
            ->andWhere($query->expr()->in('role', $query->createNamedParameter(['before', 'after'], Connection::PARAM_STR_ARRAY)))
            ->executeQuery()
            ->fetchAllAssociative();
        $roles = [];
        foreach ($rows as $row) {
            $roles[(int)$row['report']][] = $row['role'];
        }
        return $roles;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function history(int $reportUid, bool $publicOnly = false): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_status_event');
        $query->select('event.from_status', 'event.to_status', 'event.actor', 'event.note', 'event.crdate')
            ->from('tx_caucereports_status_event', 'event')
            ->where($query->expr()->eq('event.report', $reportUid))->orderBy('event.uid', 'ASC');
        if ($publicOnly) {
            $query->andWhere($query->expr()->neq('event.actor', $query->createNamedParameter('moderator_edit')));
        } else {
            $query->addSelect('event.citizen_message', 'event.backend_actor', 'account.username')
                ->leftJoin('event', 'be_users', 'account', $query->expr()->eq('event.backend_actor', $query->quoteIdentifier('account.uid')));
        }
        $localTimezone = new \DateTimeZone('America/Lima');
        return array_map(static function (array $row) use ($publicOnly, $localTimezone): array {
            $event = [
                'from' => $row['from_status'], 'to' => $row['to_status'], 'actor' => $row['actor'],
                'note' => !$publicOnly || $row['actor'] === 'editorial' ? (string)$row['note'] : '',
            ];
            if ($publicOnly) {
                $date = (int)$row['crdate'];
                return $event + ['date' => $date > 0 ? (new \DateTimeImmutable('@' . $date))->setTimezone($localTimezone)->format('Y-m-d') : null];
            }
            return $event + [
                'createdAt' => (int)$row['crdate'],
                'citizenMessage' => $row['citizen_message'], 'username' => $row['username'], 'backendActor' => (int)$row['backend_actor'],
            ];
        }, $query->executeQuery()->fetchAllAssociative());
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
        return array_map($map, $this->catalog->liveRecords($table));
    }

    /**
     * @param array{bytes: string, sha256: string, mime: string} $image
     */
    private function storeEvidence(int $reportUid, string $role, array $image): void
    {
        $fileUid = $this->storePrivateFile($image['bytes'], $image['sha256'] . '.jpg', reuseExisting: true);
        $this->writer->insert([
            'tx_caucereports_evidence' => [
                'NEWEIDENCE' => [
                    'pid' => self::FOLDER_UID,
                    'report' => $reportUid,
                    'role' => $role,
                    'sha256' => $image['sha256'],
                    'visual_hash' => $image['visualHash'] ?? ImageFingerprint::visual($image['bytes']),
                    'mime_type' => $image['mime'],
                    'publicly_visible' => 0,
                    'file_reference' => $fileUid,
                ],
            ],
        ]);
    }

    private function storePrivateFile(string $bytes, string $filename, bool $reuseExisting = false): int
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
        $configuration = $storage->getConfiguration();
        $basePath = (string)($configuration['basePath'] ?? '');
        $root = $basePath === '' ? false : realpath(
            ($configuration['pathType'] ?? '') === 'relative' ? Environment::getPublicPath() . '/' . $basePath : $basePath,
        );
        if ($storage->getDriverType() !== 'Local' || $storage->isPublic() || !$storage->isOnline() || !$storage->isWritable()
            || $root === false || $root === '/' || !is_dir($root) || !is_writable($root)) {
            throw new \RuntimeException('El almacén privado de Cauce no está disponible. Verifica el volumen y ejecuta cauce:storage:relocate-private.');
        }
        $folder = $storage->getRootLevelFolder();
        if ($reuseExisting && $folder->hasFile($filename)) {
            $existing = $folder->getFile($filename);
            if ($existing === null || hash('sha256', $existing->getContents()) !== hash('sha256', $bytes)) {
                throw new \RuntimeException('El archivo existente en FAL tiene contenido distinto. Se ha conservado.');
            }
            return $existing->getUid();
        }
        $temporary = $this->createPrivateImportFile($root);
        try {
            if (file_put_contents($temporary, $bytes) !== strlen($bytes)) {
                throw new \RuntimeException('No se pudo preparar el archivo para FAL.');
            }
            return $storage->addFile(
                $temporary,
                $folder,
                $filename,
                $reuseExisting ? DuplicationBehavior::CANCEL : DuplicationBehavior::RENAME,
                removeOriginal: false,
            )->getUid();
        } finally {
            unlink($temporary);
        }
    }

    private function createPrivateImportFile(string $storageRoot): string
    {
        foreach ([Environment::getVarPath(), sys_get_temp_dir(), '/tmp'] as $directory) {
            $directory = realpath($directory);
            if ($directory === false || !is_dir($directory) || !is_writable($directory)
                || str_starts_with($directory . '/', $storageRoot . '/')) {
                continue;
            }
            $temporary = tempnam($directory, 'cauce-import-');
            if ($temporary === false) {
                continue;
            }
            if (dirname($temporary) === $directory) {
                return $temporary;
            }
            unlink($temporary);
        }
        throw new \RuntimeException('No hay un directorio temporal escribible fuera del almacén privado de Cauce.');
    }

    private function addEvent(int $reportUid, string $from, string $to, string $actor, string $note, string $citizenMessage = '', int $backendActor = 0): void
    {
        $fields = [
            'pid' => self::FOLDER_UID,
            'report' => $reportUid,
            'from_status' => $from,
            'to_status' => $to,
            'actor' => $actor,
            'note' => $note,
        ];
        if ($citizenMessage !== '') {
            $fields['citizen_message'] = $citizenMessage;
        }
        if ($backendActor > 0) {
            $fields['backend_actor'] = $backendActor;
        }
        $this->writer->insert(['tx_caucereports_status_event' => ['NEWEVENT' => $fields]]);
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
