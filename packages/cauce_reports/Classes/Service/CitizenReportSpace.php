<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Reports\Domain\ReportReceipt;
use Cauce\Reports\Domain\ReportStatus;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\Entity\Site;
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
        private readonly ReportWorkflow $workflow,
    ) {}

    /** @return array{uid:int,username:string,name:string}|null */
    public function currentUser(ServerRequestInterface $request): ?array
    {
        $feUser = $request->getAttribute('frontend.user');
        if (!$this->isParticipa($request) || !$feUser instanceof FrontendUserAuthentication || !is_array($feUser->user)) {
            return null;
        }
        $uid = (int)($feUser->user['uid'] ?? 0);
        if ($uid <= 0) {
            return null;
        }
        $row = $this->authorizedUser($request, 'uid', $uid);
        if ($row === null) {
            $feUser->logoff();
            return null;
        }
        return $this->profile($row);
    }

    /** @return array{uid:int,username:string,name:string}|null */
    public function authenticate(ServerRequestInterface $request, string $username, string $password): ?array
    {
        $username = mb_strtolower(trim($username));
        if ($username === '' || $password === '' || mb_strlen($username) > 120 || mb_strlen($password) > 200) {
            return null;
        }
        $feUser = $request->getAttribute('frontend.user');
        if (!$feUser instanceof FrontendUserAuthentication) {
            return null;
        }
        $row = $this->authorizedUser($request, 'username', $username);
        if ($row === null || !is_string($row['password'] ?? null) || $row['password'] === '') {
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

        // Discard the old identity and let TYPO3 issue a new authenticated session cookie.
        $feUser->logoff();
        $feUser->createUserSession($row);
        $feUser->user = $row;
        $feUser->enforceNewSessionId();
        return $this->profile($row);
    }

    public function isParticipa(ServerRequestInterface $request): bool
    {
        $site = $request->getAttribute('site');
        return $site instanceof Site && $site->getIdentifier() === 'participa';
    }

    private function authorizedUser(ServerRequestInterface $request, string $field, int|string $value): ?array
    {
        $site = $request->getAttribute('site');
        if (!$site instanceof Site || $site->getIdentifier() !== 'participa') {
            return null;
        }
        $pid = (int)$site->getSettings()->get('cauce.citizen.storagePid', 0);
        $groupUid = (int)$site->getSettings()->get('cauce.citizen.groupUid', 0);
        if ($pid <= 0 || $groupUid <= 0) {
            return null;
        }
        $qb = $this->connectionPool->getQueryBuilderForTable('fe_users');
        $row = $qb->select('uid', 'pid', 'username', 'name', 'usergroup')
            ->from('fe_users')->where(
                $qb->expr()->eq($field, $qb->createNamedParameter($value, is_int($value) ? Connection::PARAM_INT : Connection::PARAM_STR)),
                $qb->expr()->eq('pid', $pid),
            )->setMaxResults(1);
        if ($field === 'username') {
            $qb->addSelect('password');
        }
        $row = $qb->executeQuery()->fetchAssociative();
        if ($row === false || !in_array($groupUid, array_map('intval', explode(',', (string)$row['usergroup'])), true)) {
            return null;
        }
        $groups = $this->connectionPool->getQueryBuilderForTable('fe_groups');
        return $groups->count('uid')->from('fe_groups')
            ->where($groups->expr()->eq('uid', $groupUid), $groups->expr()->eq('pid', $pid))
            ->executeQuery()->fetchOne() ? $row : null;
    }

    /** @return array{uid:int,username:string,name:string} */
    private function profile(array $row): array
    {
        return [
            'uid' => (int)$row['uid'],
            'username' => (string)$row['username'],
            'name' => trim((string)$row['name']) ?: (string)$row['username'],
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
            $canClarify = in_array($status, [ReportStatus::PENDING, ReportStatus::NEEDS_INFORMATION], true);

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
        return $conn->transactional(function () use ($conn, $digest, $feUserUid): array {
            $row = $conn->fetchAssociative(
                'SELECT uid, fe_user, title, status FROM ' . self::REPORT
                . ' WHERE receipt_digest = ? AND deleted = 0 AND crdate >= ? FOR UPDATE',
                [$digest, time() - ReportReceipt::LIFETIME],
            );
            if ($row === false || !in_array((int)$row['fe_user'], [0, $feUserUid], true)) {
                throw new WorkflowException('unknown_report');
            }
            if ((int)$row['fe_user'] === 0) {
                $conn->update(self::REPORT, ['fe_user' => $feUserUid, 'tstamp' => time()], ['uid' => (int)$row['uid']]);
            }
            return [
                'linked' => true,
                'uid' => (int)$row['uid'],
                'title' => (string)$row['title'],
                'status' => (string)$row['status'],
            ];
        });
    }

    /** @return array{recorded:bool,uid:int} */
    public function clarifyOwned(int $feUserUid, int $reportUid, string $note): array
    {
        $this->workflow->addOwnedClarification($feUserUid, $reportUid, $note);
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
