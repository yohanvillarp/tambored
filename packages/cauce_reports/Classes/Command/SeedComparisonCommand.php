<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Service\ReportWorkflow;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Locking\LockFactory;

#[AsCommand(name: 'cauce:reports:seed-comparison', description: 'Instala el caso documental de residuos para el comparador')]
final class SeedComparisonCommand extends Command
{
    public function __construct(private readonly ReportWorkflow $workflow, private readonly LockFactory $locks)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        Bootstrap::initializeBackendAuthentication();
        $lock = $this->locks->createLocker('cauce:reports:seed-comparison');
        if (!$lock->acquire()) {
            throw new \RuntimeException('No se pudo bloquear la inicialización del caso documental.');
        }
        try {
            $directory = __DIR__ . '/../../Resources/Private/Comparison/';
            $created = $this->workflow->installDocumentaryCleanup($directory . 'pariaman-antes.jpg', $directory . 'pariaman-despues.jpg');
        } finally {
            $lock->release();
        }
        $output->writeln($created ? 'Caso documental instalado o completado.' : 'El caso documental ya está registrado.');
        return Command::SUCCESS;
    }
}
