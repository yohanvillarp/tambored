<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Service\CatalogSeeder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'cauce:catalogs:ensure', description: 'Instala las fichas de Servicios y Turismo')]
final class EnsurePublishedCatalogsCommand extends Command
{
    public function __construct(private readonly CatalogSeeder $catalog)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->catalog->ensurePublishedCatalogs();
        $output->writeln('Catálogos de Servicios y Turismo preparados.');
        return Command::SUCCESS;
    }
}
