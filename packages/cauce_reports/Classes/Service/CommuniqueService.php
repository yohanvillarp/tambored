<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Ai\Runtime\OperationService;
use Cauce\Reports\Domain\CommuniqueFacts;
use Cauce\Reports\Domain\CommuniqueText;
use Cauce\Reports\Domain\IndicatorSummary;
use Cauce\Reports\Domain\ReportStatus;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

final class CommuniqueService
{
    private const TABLE = 'tx_caucereports_communique';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly RecordWriter $writer,
        private readonly OperationService $operations,
    ) {}

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function enrichQueue(array $rows): array
    {
        $stored = $this->byPublicCode(array_column($rows, 'publicCode'));
        foreach ($rows as &$row) {
            $code = (string)($row['publicCode'] ?? '');
            $current = $stored[$code] ?? null;
            $row['canDraft'] = ($row['provenance'] ?? '') !== 'historical'
                && in_array((string)($row['status'] ?? ''), [ReportStatus::INTERVENTION, ReportStatus::RESOLVED], true);
            $row['communiqueTitle'] = (string)($current['title'] ?? '');
            $row['communiqueBody'] = (string)($current['body'] ?? '');
            $row['communiqueStatus'] = (string)($current['status'] ?? '');
        }
        unset($row);
        return $rows;
    }

    /**
     * @return array{title: string, body: string, status: string, origin: string}
     */
    public function draft(string $publicCode): array
    {
        $report = $this->requireDraftable($publicCode);
        if ($this->communiqueForReport((int)$report['uid']) !== null) {
            throw new WorkflowException('communique_draft_exists');
        }
        $facts = $this->facts($report);
        $indicators = $this->indicators();
        $result = $this->operations->run('communique.draft', $facts, self::TABLE, (int)$report['uid']);
        if ($result->fallback || !is_array($result->proposal)) {
            $text = CommuniqueText::fallback($facts, $indicators);
            $origin = 'fallback';
        } else {
            $text = CommuniqueText::fromProposal(
                (string)($result->proposal['title'] ?? ''),
                (string)($result->proposal['body'] ?? ''),
                $facts,
                $indicators,
            );
            $origin = $result->mode;
        }
        $this->store((int)$report['uid'], $text['title'], $text['body'], 'draft', $origin, $facts);
        return $text + ['status' => 'draft', 'origin' => $origin];
    }

    /**
     * @return array{title: string, body: string, status: string, origin: string}
     */
    public function save(string $publicCode, string $title, string $body, bool $publish, ?int $revision = null): array
    {
        $report = $this->requireDraftable($publicCode);
        $title = trim(strip_tags($title));
        $body = trim(strip_tags($body));
        if ($title === '' || $body === '') {
            throw new WorkflowException('invalid_json');
        }
        if (mb_strlen($title) > 255) {
            $title = mb_substr($title, 0, 255);
        }
        if (mb_strlen($body) > 12000) {
            throw new WorkflowException('communique_too_long');
        }
        $status = $publish ? 'published' : 'draft';
        $this->store((int)$report['uid'], $title, $body, $status, 'editor', $this->facts($report), $revision);
        return ['title' => $title, 'body' => $body, 'status' => $status, 'origin' => 'editor'];
    }

    /**
     * @return list<array{publicCode: string, title: string, summary: string, body: string, reportStatus: string, updatedAt: string}>
     */
    public function publicRecords(?string $publicCode = null, ?int $limit = null, ?int $uid = null): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $query
            ->select('c.uid', 'c.title', 'c.body', 'c.tstamp', 'r.public_code', 'r.provenance')
            ->addSelectLiteral('r.uid AS report_uid, r.title AS report_title, r.description AS report_description, r.scope AS report_scope, r.crdate AS report_crdate, r.status AS report_status, cat.identifier AS category_id')
            ->from(self::TABLE, 'c')
            ->join(
                'c',
                'tx_caucereports_report',
                'r',
                $query->expr()->eq('r.uid', $query->quoteIdentifier('c.report')),
            )
            ->leftJoin(
                'r',
                'tx_caucereports_category',
                'cat',
                $query->expr()->eq('cat.uid', $query->quoteIdentifier('r.category')),
            )
            ->where($query->expr()->eq('c.status', $query->createNamedParameter('published')))
            ->andWhere($query->expr()->in('r.provenance', $query->createNamedParameter(['operational', 'synthetic'], Connection::PARAM_STR_ARRAY)))
            ->andWhere($query->expr()->in('r.status', $query->createNamedParameter(ReportStatus::PUBLIC_STATUSES, Connection::PARAM_STR_ARRAY)))
            ->orderBy('c.tstamp', 'DESC')
            ->addOrderBy('c.uid', 'DESC');
        if ($publicCode !== null) {
            $query->andWhere($query->expr()->eq('r.public_code', $query->createNamedParameter($publicCode)));
        }
        if ($uid !== null) {
            $query->andWhere($query->expr()->eq('c.uid', $query->createNamedParameter($uid, Connection::PARAM_INT)));
        }
        if ($limit !== null) {
            $query->setMaxResults($limit);
        }
        return $query->executeQuery()->fetchAllAssociative();
    }

    public function published(?string $publicCode = null, ?int $uid = null): array
    {
        $rows = $this->publicRecords($publicCode, $publicCode === null ? 20 : 1, $uid);

        if ($rows === []) {
            return [];
        }

        $reportUids = array_values(array_unique(array_map(static fn (array $r): int => (int)$r['report_uid'], $rows)));
        $historyByReport = $this->publicHistoryByReport($reportUids);
        $interventionsByReport = $this->interventionsByReport($reportUids);
        $evidenceByReport = $this->publicEvidenceByReport($reportUids);

        $items = [];
        foreach ($rows as $row) {
            $reportUid = (int)$row['report_uid'];
            $publicCode = (string)$row['public_code'];
            $body = trim((string)$row['body']);
            $paragraph = preg_split('/\R\h*\R/u', $body, 2)[0] ?? '';
            $cleanParagraph = preg_replace('/\s+/u', ' ', $paragraph) ?? $paragraph;
            $summary = mb_strlen($cleanParagraph) > 160 ? mb_strimwidth($cleanParagraph, 0, 160, '…') : '';
            $prov = (string)($row['provenance'] ?? 'operational');
            $evidence = array_map(
                static fn (string $role): array => [
                    'role' => $role,
                    'url' => '/cauce/api/reports/' . rawurlencode($publicCode) . '/evidence/' . rawurlencode($role),
                ],
                $evidenceByReport[$reportUid] ?? []
            );

            $items[] = [
                'uid' => (int)$row['uid'],
                'publicCode' => $publicCode,
                'title' => (string)$row['title'],
                'summary' => $summary,
                'body' => $body,
                'reportStatus' => (string)$row['report_status'],
                'category' => (string)($row['category_id'] ?? 'otro'),
                'provenance' => $prov,
                'simulated' => $prov === 'synthetic',
                'updatedAt' => gmdate(DATE_ATOM, (int)$row['tstamp']),
                'report' => [
                    'code' => $publicCode,
                    'title' => (string)$row['report_title'],
                    'description' => trim((string)$row['report_description']),
                    'scope' => (string)$row['report_scope'],
                    'createdAt' => (int)$row['report_crdate'] > 0 ? gmdate(DATE_ATOM, (int)$row['report_crdate']) : '',
                ],
                'history' => $historyByReport[$reportUid] ?? [],
                'interventions' => $interventionsByReport[$reportUid] ?? [],
                'evidence' => $evidence,
            ];
        }
        return $items;
    }

    /** @param list<int> $reportUids @return array<int, list<array{fromStatus:string,toStatus:string,note:string,createdAt:string}>> */
    private function publicHistoryByReport(array $reportUids): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_status_event');
        $rows = $qb->select('report', 'from_status', 'to_status', 'actor', 'note', 'crdate')
            ->from('tx_caucereports_status_event')
            ->where($qb->expr()->in('report', $qb->createNamedParameter($reportUids, Connection::PARAM_INT_ARRAY)))
            ->andWhere($qb->expr()->neq('actor', $qb->createNamedParameter('moderator_edit')))
            ->orderBy('crdate', 'ASC')
            ->addOrderBy('uid', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int)$row['report']][] = [
                'fromStatus' => (string)$row['from_status'],
                'toStatus' => (string)$row['to_status'],
                'actor' => (string)$row['actor'],
                'note' => in_array($row['actor'], ['editorial', 'demo_seed', 'revisor_demo'], true) ? trim((string)$row['note']) : '',
                'createdAt' => (int)$row['crdate'] > 0 ? gmdate(DATE_ATOM, (int)$row['crdate']) : '',
            ];
        }
        return $grouped;
    }

    /** @param list<int> $reportUids @return array<int, list<array{department:string,summary:string,status:string,createdAt:string}>> */
    private function interventionsByReport(array $reportUids): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_intervention');
        $rows = $qb->select('i.report', 'i.summary', 'i.status', 'i.crdate')
            ->addSelectLiteral('d.title AS department_title')
            ->from('tx_caucereports_intervention', 'i')
            ->leftJoin('i', 'tx_caucereports_department', 'd', $qb->expr()->eq('d.uid', $qb->quoteIdentifier('i.department')))
            ->where($qb->expr()->in('i.report', $qb->createNamedParameter($reportUids, Connection::PARAM_INT_ARRAY)))
            ->orderBy('i.crdate', 'DESC')
            ->executeQuery()
            ->fetchAllAssociative();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int)$row['report']][] = [
                'department' => (string)($row['department_title'] ?? ''),
                'summary' => trim((string)$row['summary']),
                'status' => (string)$row['status'],
                'createdAt' => (int)$row['crdate'] > 0 ? gmdate(DATE_ATOM, (int)$row['crdate']) : '',
            ];
        }
        return $grouped;
    }

    /** @param list<int> $reportUids @return array<int, list<string>> */
    private function publicEvidenceByReport(array $reportUids): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_evidence');
        $rows = $qb->select('report', 'role')
            ->from('tx_caucereports_evidence')
            ->where(
                $qb->expr()->in('report', $qb->createNamedParameter($reportUids, Connection::PARAM_INT_ARRAY)),
                $qb->expr()->eq('publicly_visible', 1),
                $qb->expr()->gt('file_reference', 0),
            )
            ->executeQuery()
            ->fetchAllAssociative();
        $grouped = [];
        foreach ($rows as $row) {
            $role = (string)$row['role'];
            if ($role !== '' && !in_array($role, $grouped[(int)$row['report']] ?? [], true)) {
                $grouped[(int)$row['report']][] = $role;
            }
        }
        return $grouped;
    }

    /**
     * @return array<string, mixed>
     */
    private function requireDraftable(string $publicCode): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_report');
        $report = $query
            ->select('uid', 'public_code', 'title', 'status', 'category', 'territory', 'provenance')
            ->from('tx_caucereports_report')
            ->where($query->expr()->eq('public_code', $query->createNamedParameter($publicCode)))
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        if ($report === false) {
            throw new WorkflowException('unknown_report');
        }
        if ($report['provenance'] === 'historical') {
            throw new WorkflowException('read_only_report');
        }
        if (!in_array((string)$report['status'], [ReportStatus::INTERVENTION, ReportStatus::RESOLVED], true)) {
            throw new WorkflowException('invalid_transition');
        }
        return $report;
    }

    /**
     * @param array<string, mixed> $report
     * @return array{publicCode: string, category: string, territory: string, status: string, title: string, interventionSummary: string}
     */
    private function facts(array $report): array
    {
        $facts = [
            'publicCode' => (string)$report['public_code'],
            'category' => $this->label('tx_caucereports_category', (int)$report['category'], 'identifier'),
            'territory' => $this->label('tx_caucereports_territory', (int)$report['territory'], 'title'),
            'status' => (string)$report['status'] === ReportStatus::RESOLVED ? 'resuelto' : 'en intervención',
            'title' => (string)$report['title'],
            'interventionSummary' => $this->interventionSummary((int)$report['uid']),
        ];
        CommuniqueFacts::assertAllowed($facts);
        return $facts;
    }

    private function label(string $table, int $uid, string $field): string
    {
        if ($uid === 0) {
            return '';
        }
        $query = $this->connectionPool->getQueryBuilderForTable($table);
        $value = $query
            ->select($field)
            ->from($table)
            ->where($query->expr()->eq('uid', $query->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchOne();
        return is_string($value) ? $value : '';
    }

    private function interventionSummary(int $reportUid): string
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_intervention');
        $value = $query
            ->select('summary')
            ->from('tx_caucereports_intervention')
            ->where($query->expr()->eq('report', $query->createNamedParameter($reportUid, Connection::PARAM_INT)))
            ->orderBy('uid', 'DESC')
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();
        return is_string($value) ? trim($value) : '';
    }

    /**
     * @return array<string, mixed>
     */
    private function indicators(): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_report');
        $rows = $query->select('status', 'scope')->from('tx_caucereports_report')
            ->where($query->expr()->eq('provenance', $query->createNamedParameter('operational')))
            ->andWhere($query->expr()->eq('self_check', 0))->executeQuery()->fetchAllAssociative();
        return IndicatorSummary::fromRows($rows);
    }

    /**
     * @param array{publicCode: string, category: string, territory: string, status: string, title: string, interventionSummary: string} $facts
     */
    private function store(int $reportUid, string $title, string $body, string $status, string $origin, array $facts, ?int $revision = null): void
    {
        $fields = [
            'title' => $title,
            'body' => $body,
            'status' => $status,
            'origin' => $origin,
            'source_json' => json_encode($facts, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ];
        $connection = $this->connectionPool->getConnectionForTable('tx_caucereports_report');
        $connection->transactional(function () use ($connection, $reportUid, $fields, $origin, $revision): void {
            $reportStatus = $connection->fetchOne('SELECT status FROM tx_caucereports_report WHERE uid = ? AND deleted = 0 FOR UPDATE', [$reportUid]);
            if (!in_array($reportStatus, [ReportStatus::INTERVENTION, ReportStatus::RESOLVED], true)) {
                throw new WorkflowException('invalid_transition');
            }
            if ($revision !== null && $revision !== ReportWorkflow::moderationRevision($connection, $reportUid)) {
                throw new WorkflowException('stale_report');
            }
            $existing = $this->communiqueForReport($reportUid);
            if ($existing === null) {
                $this->writer->insert([
                    self::TABLE => [
                        'NEWCOMMUNIQUE' => $fields + ['pid' => ReportWorkflow::FOLDER_UID, 'report' => $reportUid],
                    ],
                ]);
                return;
            }
            if ($existing['status'] === $fields['status'] && $existing['title'] === $fields['title'] && $existing['body'] === $fields['body']) {
                return;
            }
            if ($existing['status'] === 'published') {
                throw new WorkflowException('communique_published');
            }
            if ($origin !== 'editor') {
                throw new WorkflowException('communique_draft_exists');
            }
            $this->writer->update([self::TABLE => [(int)$existing['uid'] => $fields]]);
        });
    }

    private function communiqueForReport(int $reportUid): ?array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $row = $query->select('uid', 'status', 'title', 'body')->from(self::TABLE)
            ->where($query->expr()->eq('report', $reportUid))
            ->orderBy('uid')->setMaxResults(1)->executeQuery()->fetchAssociative();
        return $row === false ? null : $row;
    }

    /**
     * @return array<string, array{title: string, body: string, status: string}>
     */
    private function byPublicCode(array $codes): array
    {
        if ($codes === []) {
            return [];
        }
        $query = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $rows = $query
            ->select('c.title', 'c.body', 'c.status', 'r.public_code')
            ->from(self::TABLE, 'c')
            ->join(
                'c',
                'tx_caucereports_report',
                'r',
                $query->expr()->eq('r.uid', $query->quoteIdentifier('c.report')),
            )
            ->where($query->expr()->in('r.public_code', $query->createNamedParameter($codes, Connection::PARAM_STR_ARRAY)))
            ->orderBy('c.uid', 'DESC')
            ->executeQuery()
            ->fetchAllAssociative();
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(string)$row['public_code']] = [
                'title' => (string)$row['title'],
                'body' => (string)$row['body'],
                'status' => (string)$row['status'],
            ];
        }
        return $indexed;
    }
}
