<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Service\RecordWriter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsCommand(name: 'cauce:storage:relocate-private', description: 'Actualiza el directorio FAL privado tras restaurar los archivos')]
final class RelocatePrivateStorageCommand extends Command
{
    public function __construct(
        private readonly ConnectionPool $connections,
        private readonly FlexFormTools $forms,
        private readonly RecordWriter $writer,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Confirma el cambio después de restaurar los medios');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $path = Environment::getProjectPath() . '/var/caucereports/';
        $table = 'sys_file_storage';
        $rows = $this->connections->getConnectionForTable($table)
            ->select(['uid', 'configuration'], $table, ['name' => 'cauce-reports-private', 'driver' => 'Local', 'is_public' => 0])
            ->fetchAllAssociative();
        if (count($rows) !== 1 || !is_dir($path) || !is_readable($path)) {
            throw new \RuntimeException('Se requiere un almacén privado Local único y el directorio de medios restaurado.');
        }
        $row = $rows[0];
        $configuration = GeneralUtility::xml2array($row['configuration']);
        $fields = $configuration['data']['sDEF']['lDEF'] ?? [];
        if (($fields['pathType']['vDEF'] ?? '') !== 'absolute' || !isset($fields['basePath']['vDEF'])) {
            throw new \RuntimeException('La configuración del almacén no tiene una ruta local absoluta reconocida.');
        }
        if ($fields['basePath']['vDEF'] === $path) {
            $output->writeln('La ruta privada ya coincide con el entorno actual.');
            return self::SUCCESS;
        }
        if (!is_file($path . '.cauce-media-restored')) {
            throw new \RuntimeException('Falta el marcador .cauce-media-restored del volumen restaurado.');
        }
        $output->writeln(sprintf('Se conserva el almacén FAL %d y se ajusta su directorio privado a %s', $row['uid'], $path));
        if ($input->getOption('apply')) {
            Bootstrap::initializeBackendAuthentication();
            $configuration['data']['sDEF']['lDEF']['basePath']['vDEF'] = $path;
            $this->writer->update([$table => [(int)$row['uid'] => [
                'configuration' => $this->forms->flexArray2Xml($configuration),
            ]]]);
        }
        return self::SUCCESS;
    }
}
