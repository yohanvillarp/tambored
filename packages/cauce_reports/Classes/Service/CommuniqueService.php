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
        $stored = $this->byPublicCode();
        foreach ($rows as &$row) {
            $code = (string)($row['publicCode'] ?? '');
            $current = $stored[$code] ?? null;
            $row['canDraft'] = in_array((string)($row['status'] ?? ''), [ReportStatus::INTERVENTION, ReportStatus::RESOLVED], true);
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
    public function save(string $publicCode, string $title, string $body, bool $publish): array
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
        $status = $publish ? 'published' : 'draft';
        $this->store((int)$report['uid'], $title, $body, $status, 'editor', $this->facts($report));
        return ['title' => $title, 'body' => $body, 'status' => $status, 'origin' => 'editor'];
    }

    /**
     * @return list<array{publicCode: string, title: string, summary: string, body: string, reportStatus: string, updatedAt: string}>
     */
    public function published(): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $rows = $query
            ->select('c.title', 'c.body', 'c.tstamp', 'r.public_code', 'r.provenance')
            ->addSelectLiteral('r.status AS report_status, cat.identifier AS category_id')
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
            ->addOrderBy('c.uid', 'DESC')
            ->setMaxResults(20)
            ->executeQuery()
            ->fetchAllAssociative();
        $items = [];
        foreach ($rows as $row) {
            $body = (string)$row['body'];
            $paragraph = preg_split('/\R\h*\R/u', trim($body), 2)[0] ?? '';
            $prov = (string)($row['provenance'] ?? 'operational');
            $items[] = [
                'publicCode' => (string)$row['public_code'],
                'title' => (string)$row['title'],
                'summary' => mb_strimwidth(preg_replace('/\s+/u', ' ', $paragraph) ?? $paragraph, 0, 240, '…'),
                'body' => $body,
                'reportStatus' => (string)$row['report_status'],
                'category' => (string)($row['category_id'] ?? 'otro'),
                'provenance' => $prov,
                'simulated' => $prov === 'synthetic',
                'updatedAt' => gmdate(DATE_ATOM, (int)$row['tstamp']),
            ];
        }
        return $items;
    }

    /**
     * @return array<string, mixed>
     */
    private function requireDraftable(string $publicCode): array
    {
        $query = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_report');
        $report = $query
            ->select('uid', 'public_code', 'title', 'status', 'category', 'territory')
            ->from('tx_caucereports_report')
            ->where($query->expr()->eq('public_code', $query->createNamedParameter($publicCode)))
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        if ($report === false) {
            throw new WorkflowException('unknown_report');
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
        $rows = $query->select('status', 'scope')->from('tx_caucereports_report')->executeQuery()->fetchAllAssociative();
        return IndicatorSummary::fromRows($rows);
    }

    /**
     * @param array{publicCode: string, category: string, territory: string, status: string, title: string, interventionSummary: string} $facts
     */
    private function store(int $reportUid, string $title, string $body, string $status, string $origin, array $facts): void
    {
        $fields = [
            'title' => $title,
            'body' => $body,
            'status' => $status,
            'origin' => $origin,
            'source_json' => json_encode($facts, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ];
        $existing = $this->uidForReport($reportUid);
        if ($existing === 0) {
            $this->writer->insert([
                self::TABLE => [
                    'NEWCOMMUNIQUE' => $fields + [
                        'pid' => ReportWorkflow::FOLDER_UID,
                        'report' => $reportUid,
                    ],
                ],
            ]);
            return;
        }
        $this->writer->update([
            self::TABLE => [
                $existing => $fields,
            ],
        ]);
    }

    private function uidForReport(int $reportUid): int
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $uid = $query
            ->select('uid')
            ->from(self::TABLE)
            ->where($query->expr()->eq('report', $query->createNamedParameter($reportUid, Connection::PARAM_INT)))
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();
        return is_int($uid) ? $uid : (int)$uid;
    }

    /**
     * @return array<string, array{title: string, body: string, status: string}>
     */
    private function byPublicCode(): array
    {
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
