<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Ai\Log\OperationLog;
use Cauce\Ai\Runtime\AiMode;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;

#[AsCommand(name: 'cauce:search:status', description: 'Consulta el modo, cuota y registros recientes del buscador sin llamar al proveedor')]
final class SearchStatusCommand extends Command
{
    public function __construct(
        private readonly AiMode $mode,
        private readonly OperationLog $operations,
        private readonly ConnectionPool $database,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $query = $this->database->getQueryBuilderForTable('tx_cauceai_operation');
        $recent = $query->select('uid', 'crdate', 'status', 'provider_requests', 'input_tokens', 'output_tokens', 'error_message')
            ->from('tx_cauceai_operation')
            ->where($query->expr()->eq('operation', $query->createNamedParameter('resources.select')))
            ->orderBy('uid', 'DESC')
            ->setMaxResults(10)->executeQuery()->fetchAllAssociative();
        foreach ($recent as &$row) {
            $error = (string)$row['error_message'];
            unset($row['error_message']);
            if ($row['status'] === 'fallback') {
                $row['reason'] = match (true) {
                    preg_match('/(?:provider_http_|^El proveedor respondió HTTP )([1-5][0-9]{2})$/D', $error, $status) === 1 => 'provider_http_' . $status[1],
                    in_array($error, ['invalid_selection', 'provider_transport', 'provider_output_limit'], true) => $error,
                    default => 'provider_or_schema_error',
                };
            }
        }
        unset($row);
        $publicMode = getenv('CAUCE_PUBLIC_ASSIST_MODE');
        $output->writeln(json_encode([
            'publicMode' => in_array($publicMode, ['manual', 'test', 'live'], true) ? $publicMode : 'disabled',
            'metaMode' => $this->mode->name(),
            'metaConfigured' => $this->mode->hasKey(),
            'dailyLimit' => $this->mode->dailyLimit(),
            'dailyRecords' => $this->operations->countToday(),
            'recentSelections' => $recent,
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), OutputInterface::OUTPUT_RAW);
        return Command::SUCCESS;
    }
}
