<?php

declare(strict_types=1);

namespace Cauce\Ai\Log;

use Cauce\Ai\Backend\TrustedBackendUser;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class DatabaseOperationLog implements OperationLog
{
    private const TABLE = 'tx_cauceai_operation';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly TrustedBackendUser $backendUser,
    ) {}

    public function findValidated(string $operation, string $hash): ?array
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $row = $query
            ->select('*')
            ->from(self::TABLE)
            ->where(
                $query->expr()->eq('operation', $query->createNamedParameter($operation)),
                $query->expr()->eq('input_hash', $query->createNamedParameter($hash)),
                $query->expr()->eq('status', $query->createNamedParameter('validated')),
            )
            ->orderBy('uid', 'DESC')
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();
        return $row === false ? null : $row;
    }

    public function countToday(): int
    {
        $query = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        return (int)$query
            ->count('uid')
            ->from(self::TABLE)
            ->where(
                $query->expr()->gte(
                    'crdate',
                    $query->createNamedParameter(strtotime('today'), Connection::PARAM_INT),
                ),
            )
            ->executeQuery()
            ->fetchOne();
    }

    public function append(array $record): int
    {
        $this->backendUser->authenticate();
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([
            self::TABLE => [
                'NEW1' => array_merge($record, ['pid' => 250]),
            ],
        ], []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException('DataHandler: ' . implode(' ', $dataHandler->errorLog));
        }
        return (int)($dataHandler->substNEWwithIDs['NEW1'] ?? 0);
    }
}
