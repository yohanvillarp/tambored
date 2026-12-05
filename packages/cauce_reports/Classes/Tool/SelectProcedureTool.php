<?php

declare(strict_types=1);

namespace Cauce\Reports\Tool;

use Cauce\Ai\Tool\Tool;
use TYPO3\CMS\Core\Database\ConnectionPool;

final class SelectProcedureTool implements Tool
{
    public function __construct(private readonly ConnectionPool $connections) {}

    public function name(): string
    {
        return 'select_procedure';
    }

    public function execute(array $arguments): array
    {
        $identifier = $arguments['identifier'] ?? null;
        if (!is_string($identifier) || $identifier === '') {
            return [];
        }
        $query = $this->connections->getQueryBuilderForTable('tx_caucereports_procedure');
        $found = $query->select('identifier')->from('tx_caucereports_procedure')
            ->where($query->expr()->eq('identifier', $query->createNamedParameter($identifier)))
            ->setMaxResults(1)->executeQuery()->fetchOne();
        return is_string($found) ? [$found] : [];
    }
}
