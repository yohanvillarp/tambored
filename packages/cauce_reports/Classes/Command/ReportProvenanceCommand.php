<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Service\RecordWriter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;

#[AsCommand(name: 'cauce:reports:provenance', description: 'Clasifica casos anteriores con evidencia de procedencia')]
final class ReportProvenanceCommand extends Command
{
    private const TABLE = 'tx_caucereports_report';

    public function __construct(private readonly ConnectionPool $connections, private readonly RecordWriter $writer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Guarda la clasificación verificable');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $query = $this->connections->getQueryBuilderForTable(self::TABLE);
        $rows = $query->select('uid', 'self_check')->addSelectLiteral(
            'CASE WHEN receipt_digest IS NULL THEN 0 ELSE 1 END AS has_receipt',
            "CASE WHEN title LIKE 'Caso simulado · %' AND description LIKE 'Caso simulado de Cauce. %' THEN 1 ELSE 0 END AS seeded",
        )->from(self::TABLE)
            ->where($query->expr()->eq('provenance', $query->createNamedParameter('unverified')))
            ->executeQuery()->fetchAllAssociative();
        $changes = [];
        foreach ($rows as $row) {
            if ((bool)$row['self_check'] || (bool)$row['seeded']) {
                $changes[(int)$row['uid']] = ['provenance' => 'reference'];
            } elseif ((bool)$row['has_receipt']) {
                $changes[(int)$row['uid']] = ['provenance' => 'operational'];
            }
        }
        if ($changes !== [] && $input->getOption('apply')) {
            Bootstrap::initializeBackendAuthentication();
            $this->writer->update([self::TABLE => $changes]);
        }
        $output->writeln(sprintf('%d clasificables. %d requieren revisión humana.', count($changes), count($rows) - count($changes)));
        return self::SUCCESS;
    }
}
