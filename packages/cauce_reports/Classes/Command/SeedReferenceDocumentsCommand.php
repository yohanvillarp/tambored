<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Service\ReferenceDocumentSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Bootstrap;

#[AsCommand(name: 'cauce:documents:seed-reference', description: 'Publica los PDF y las citas verificadas de referencia de Tambopata')]
final class SeedReferenceDocumentsCommand extends Command
{
    public function __construct(private readonly ReferenceDocumentSeeder $seeder)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        Bootstrap::initializeBackendAuthentication();
        $output->writeln(sprintf('Documentos de referencia instalados o actualizados: %d.', $this->seeder->ensure()));
        return Command::SUCCESS;
    }
}
