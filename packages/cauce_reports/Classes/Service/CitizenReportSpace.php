<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Reports\Domain\ReportReceipt;
use Cauce\Reports\Domain\ReportStatus;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;

/**
 * Server-side citizen space backed by TYPO3 native fe_users & FrontendUserAuthentication.
 * Strictly isolated from TYPO3 backend users (be_users) and never stores plaintext receipts.
 */
final class CitizenReportSpace
{
    private const REPORT = 'tx_caucereports_report';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly PasswordHashFactory $passwordHashFactory,
    ) {}

    /** @return array{uid:int,username:string,name:string}|null */
    public function currentUser(ServerRequestInterface $request): ?array
    {
        $feUser = $request->getAttribute('frontend.user');
        if (!$feUser instanceof FrontendUserAuthentication || !is_array($feUser->user)) {
            return null;
        }
        $uid = (int)($feUser->user['uid'] ?? 0);
        if ($uid <= 0) {
            return null;
        }
        return [
            'uid' => $uid,
            'username' => (string)($feUser->user['username'] ?? ''),
            'name' => trim((string)($feUser->user['name'] ?: $feUser->user['username'] ?? '')),
        ];
    }

    /** @return array{uid:int,username:string,name:string}|null */
    public function authenticate(ServerRequestInterface $request, string $username, string $password): ?array
    {
        $username = trim($username);
        if ($username === '' || $password === '' || mb_strlen($username) > 120 || mb_strlen($password) > 200) {
            return null;
        }
        $feUser = $request->getAttribute('frontend.user');
        if (!$feUser instanceof FrontendUserAuthentication) {
            return null;
        }

        $qb = $this->connectionPool->getQueryBuilderForTable('fe_users');
        $row = $qb->select('uid', 'pid', 'username', 'password', 'name', 'usergroup', 'disable', 'deleted')
            ->from('fe_users')
            ->where(
                $qb->expr()->eq('username', $qb->createNamedParameter($username)),
                $qb->expr()->eq('disable', 0),
                $qb->expr()->eq('deleted', 0),
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();

        if ($row === false || !is_string($row['password'] ?? null) || $row['password'] === '') {
            return null;
        }

        try {
            $checker = $this->passwordHashFactory->get($row['password'], 'FE');
            if (!$checker->checkPassword($password, $row['password'])) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }

        $feUser->createUserSession($row);
        $feUser->user = $row;
        $feUser->setAndSaveSessionData('cauce_citizen_uid', (int)$row['uid']);

        return [
            'uid' => (int)$row['uid'],
            'username' => (string)$row['username'],
            'name' => trim((string)($row['name'] ?: $row['username'])),
        ];
    }

    public function logout(ServerRequestInterface $request): void
    {
        $feUser = $request->getAttribute('frontend.user');
        if ($feUser instanceof FrontendUserAuthentication) {
            $feUser->logoff();
        }
    }

    /** @return list<array<string, mixed>> */
    public function listForUser(int $feUserUid): array
    {
        if ($feUserUid <= 0) {
            return [];
        }
        $categories = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_category')
            ->select('uid', 'title')
            ->from('tx_caucereports_category')
            ->executeQuery()
            ->fetchAllKeyValue();

        $qb = $this->connectionPool->getQueryBuilderForTable(self::REPORT);
        $rows = $qb->select('uid', 'public_code', 'title', 'description', 'scope', 'status', 'category', 'provenance', 'crdate', 'tstamp')
            ->from(self::REPORT)
            ->where(
                $qb->expr()->eq('fe_user', $qb->createNamedParameter($feUserUid, Connection::PARAM_INT)),
                $qb->expr()->eq('deleted', 0),
            )
            ->orderBy('crdate', 'DESC')
            ->setMaxResults(50)
            ->executeQuery()
            ->fetchAllAssociative();

        if ($rows === []) {
            return [];
        }

        $uids = array_map(static fn (array $r): int => (int)$r['uid'], $rows);
        $eventsByReport = $this->eventsForReports($uids);

        $items = [];
        foreach ($rows as $row) {
            $uid = (int)$row['uid'];
            $status = (string)$row['status'];
            $events = $eventsByReport[$uid] ?? [];
            $latestNote = $events !== [] ? (string)($events[count($events) - 1]['note'] ?? '') : '';
            $isPublic = ReportStatus::isPublic($status);
            $canClarify = $status === ReportStatus::PENDING || $status === 'action_needed';

            $items[] = [
                'uid' => $uid,
                'publicCode' => $isPublic ? (string)$row['public_code'] : null,
                'title' => (string)$row['title'],
                'description' => (string)$row['description'],
                'scope' => (string)$row['scope'],
                'category' => (string)($categories[$row['category']] ?? 'Incidencia'),
                'status' => $status,
                'isPublic' => $isPublic,
                'canClarify' => $canClarify,
                'latestNote' => $latestNote,
                'createdAt' => (int)$row['crdate'] > 0 ? gmdate(DATE_ATOM, (int)$row['crdate']) : '',
                'history' => $events,
            ];
        }
        return $items;
    }

    /**
     * Links an existing anonymous report to the authenticated citizen via its private receipt token.
     * Refuses reports already owned by another citizen and never stores the plaintext token.
     *
     * @return array<string, mixed>
     */
    public function claimByReceipt(int $feUserUid, string $token): array
    {
        if ($feUserUid <= 0) {
            throw new WorkflowException('unauthorized');
        }
        $digest = ReportReceipt::digest(trim($token));
        if ($digest === null) {
            throw new WorkflowException('invalid_receipt');
        }

        $conn = $this->connectionPool->getConnectionForTable(self::REPORT);
        $row = $conn->fetchAssociative(
            'SELECT uid, fe_user, title, status, public_code FROM ' . self::REPORT . ' WHERE receipt_digest = ? AND deleted = 0',
            [$digest]
        );
        if ($row === false) {
            throw new WorkflowException('unknown_report');
        }

        $currentOwner = (int)($row['fe_user'] ?? 0);
        if ($currentOwner !== 0 && $currentOwner !== $feUserUid) {
            // Do not disclose that another user owns this receipt
            throw new WorkflowException('unknown_report');
        }

        if ($currentOwner === 0) {
            $conn->update(self::REPORT, ['fe_user' => $feUserUid, 'tstamp' => time()], ['uid' => (int)$row['uid']]);
        }

        return [
            'linked' => true,
            'uid' => (int)$row['uid'],
            'title' => (string)$row['title'],
            'status' => (string)$row['status'],
        ];
    }

    /**
     * Submits a clarification note for a report strictly owned by the authenticated citizen.
     *
     * @return array{recorded:bool,uid:int}
     */
    public function clarifyOwned(int $feUserUid, int $reportUid, string $note): array
    {
        $note = trim(strip_tags($note));
        if ($feUserUid <= 0 || $reportUid <= 0 || $note === '' || mb_strlen($note) > 800) {
            throw new WorkflowException('invalid_clarification');
        }

        $conn = $this->connectionPool->getConnectionForTable(self::REPORT);
        $row = $conn->fetchAssociative(
            'SELECT uid, pid, status, fe_user FROM ' . self::REPORT . ' WHERE uid = ? AND deleted = 0',
            [$reportUid]
        );
        if ($row === false || (int)$row['fe_user'] !== $feUserUid) {
            throw new WorkflowException('unknown_report');
        }
        $status = (string)$row['status'];
        if ($status !== ReportStatus::PENDING && $status !== 'action_needed') {
            throw new WorkflowException('clarification_not_allowed');
        }

        $now = time();
        $this->connectionPool->getConnectionForTable('tx_caucereports_status_event')->insert('tx_caucereports_status_event', [
            'pid' => (int)$row['pid'],
            'crdate' => $now,
            'tstamp' => $now,
            'report' => $reportUid,
            'from_status' => $status,
            'to_status' => ReportStatus::PENDING,
            'actor' => 'citizen_account',
            'note' => 'Aclaración ciudadana: ' . $note,
        ]);

        return ['recorded' => true, 'uid' => $reportUid];
    }

    /** @param list<int> $uids @return array<int, list<array{toStatus:string,note:string,createdAt:string}>> */
    private function eventsForReports(array $uids): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable('tx_caucereports_status_event');
        $rows = $qb->select('report', 'to_status', 'actor', 'note', 'citizen_message', 'crdate')
            ->from('tx_caucereports_status_event')
            ->where($qb->expr()->in('report', $qb->createNamedParameter($uids, Connection::PARAM_INT_ARRAY)))
            ->andWhere($qb->expr()->neq('actor', $qb->createNamedParameter('moderator_edit')))
            ->orderBy('crdate', 'ASC')
            ->addOrderBy('uid', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int)$row['report']][] = [
                'toStatus' => (string)$row['to_status'],
                'note' => in_array($row['actor'], ['citizen', 'citizen_account', 'editorial'], true)
                    ? trim((string)$row['note'])
                    : trim((string)$row['citizen_message']),
                'createdAt' => (int)$row['crdate'] > 0 ? gmdate(DATE_ATOM, (int)$row['crdate']) : '',
            ];
        }
        return $grouped;
    }
}
