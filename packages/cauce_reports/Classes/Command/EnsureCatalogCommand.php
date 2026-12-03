<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Service\CatalogSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'cauce:reports:ensure', description: 'Crea la carpeta, el catálogo y el almacenamiento privado de reportes')]
final class EnsureCatalogCommand extends Command
{
    public function __construct(private readonly CatalogSeeder $seeder)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->seeder->ensure();
        $output->writeln('Catálogo de reportes listo.');
        return Command::SUCCESS;
    }
}
