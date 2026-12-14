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
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Guarda la clasificación verificable')
            ->addOption('test-code', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                'Código exacto de una prueba editorial confirmada. Puede repetirse.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($input->getOption('test-code') !== []) {
            return $this->excludeConfirmedTests(array_unique($input->getOption('test-code')), (bool)$input->getOption('apply'), $output);
        }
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

    private function excludeConfirmedTests(array $codes, bool $apply, OutputInterface $output): int
    {
        $db = $this->connections->getConnectionForTable(self::TABLE);
        return $db->transactional(function () use ($db, $codes, $apply, $output): int {
            $changes = [];
            foreach ($codes as $code) {
                if (!preg_match('/^CAU-\d{8}-[A-Z0-9]{4,12}$/D', $code)) {
                    $output->writeln('Indica únicamente códigos CAU completos de pruebas confirmadas.');
                    return self::INVALID;
                }
                $row = $db->fetchAssociative(
                    'SELECT uid, provenance FROM ' . self::TABLE . ' WHERE public_code = ? AND deleted = 0 FOR UPDATE', [$code],
                );
                if ($row === false || !in_array($row['provenance'], ['operational', 'reference'], true)) {
                    $output->writeln($code . ' no es un reporte operativo ni una referencia existente.');
                    return self::INVALID;
                }
                if ($row['provenance'] === 'operational') {
                    $changes[(int)$row['uid']] = ['provenance' => 'reference'];
                }
            }
            if ($apply && $changes !== []) {
                Bootstrap::initializeBackendAuthentication();
                $this->writer->update([self::TABLE => $changes]);
            }
            $output->writeln(sprintf('%d reportes %s como referencias fuera de los indicadores operativos.',
                count($changes), $apply ? 'clasificados' : 'por clasificar'));
            return self::SUCCESS;
        });
    }
}
