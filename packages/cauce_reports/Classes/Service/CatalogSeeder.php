<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Ai\Backend\TrustedBackendUser;
use Cauce\Reports\Domain\CatalogDefinition;
use Cauce\Reports\Domain\ContentCatalog;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class CatalogSeeder
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly TrustedBackendUser $backendUser,
    ) {}

    public function ensure(): void
    {
        $this->backendUser->authenticate();
        $this->ensureFolder();
        $this->ensureStorage();
        $this->ensureRows('tx_caucereports_territory', CatalogDefinition::territories());
        $this->ensureRows('tx_caucereports_department', CatalogDefinition::departments());
        $categories = [];
        foreach (CatalogDefinition::categories() as $category) {
            $department = $this->identifierUid('tx_caucereports_department', $category['department']);
            $categories[] = [
                'identifier' => $category['identifier'],
                'title' => $category['title'],
                'scope' => $category['scope'],
                'department' => $department,
            ];
        }
        $this->ensureRows('tx_caucereports_category', $categories);
        $this->ensureContent();
        $this->grantEditors();
    }

    private function ensureFolder(): void
    {
        $query = $this->connectionPool->getQueryBuilderForTable('pages');
        $query->getRestrictions()->removeAll();
        $row = $query
            ->select('uid', 'doktype', 'deleted')
            ->from('pages')
            ->where($query->expr()->eq('uid', $query->createNamedParameter(ReportWorkflow::FOLDER_UID, \TYPO3\CMS\Core\Database\Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative();
        if ($row !== false && (int)$row['deleted'] === 0 && (int)$row['doktype'] === 254) {
            return;
        }
        if ($row !== false) {
            throw new \RuntimeException('La página 250 existe y no es la carpeta de registros de Cauce.');
        }
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->suggestedInsertUids['pages:' . ReportWorkflow::FOLDER_UID] = true;
        $dataHandler->start([
            'pages' => [
                'NEWFOLDER' => [
                    'uid' => ReportWorkflow::FOLDER_UID,
                    'pid' => 0,
                    'title' => 'Registros Cauce',
                    'doktype' => 254,
                    'slug' => '/registros-cauce',
                    'hidden' => 0,
                ],
            ],
        ], []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException('DataHandler: ' . implode(' ', $dataHandler->errorLog));
        }
    }

    private function ensureStorage(): void
    {
        $path = Environment::getProjectPath() . '/var/caucereports/';
        if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
            throw new \RuntimeException('No se pudo crear var/caucereports.');
        }
        $repository = GeneralUtility::makeInstance(StorageRepository::class);
        foreach ($repository->findAll() as $storage) {
            if ($storage->getName() === 'cauce-reports-private') {
                return;
            }
        }
        $uid = $repository->createLocalStorage('cauce-reports-private', $path, 'absolute', 'Archivos privados de reportes de Cauce', false);
        $query = $this->connectionPool->getQueryBuilderForTable('sys_file_storage');
        $query->update('sys_file_storage')
            ->set('is_public', 0)
            ->where($query->expr()->eq('uid', $query->createNamedParameter($uid, \TYPO3\CMS\Core\Database\Connection::PARAM_INT)))
            ->executeStatement();
    }

    /**
     * @param list<array<string, int|string>> $rows
     */
    private function ensureRows(string $table, array $rows): void
    {
        $data = [];
        foreach ($rows as $row) {
            if ($this->identifierUid($table, (string)$row['identifier']) > 0) {
                continue;
            }
            $data['NEW' . $row['identifier']] = array_merge($row, ['pid' => ReportWorkflow::FOLDER_UID]);
        }
        if ($data === []) {
            return;
        }
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([$table => $data], []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException('DataHandler: ' . implode(' ', $dataHandler->errorLog));
        }
    }

    private function ensureContent(): void
    {
        $this->ensureRows('tx_caucereports_procedure', ContentCatalog::procedures());
        $this->ensureRows('tx_caucereports_attraction', ContentCatalog::attractions());
        if ($this->identifierUid('tx_caucereports_document', 'plan-vial') > 0) {
            return;
        }
        $fileUid = $this->storePdf(ContentCatalog::samplePdf(), 'plan-vial-simulado.pdf');
        $this->ensureRows('tx_caucereports_document', [[
            'identifier' => 'plan-vial',
            'title' => 'Plan anual de mantenimiento vial — Tambopata',
            'summary' => 'Documento de muestra. La extracción está marcada como simulada y no proviene de una lectura real del PDF.',
            'extraction_json' => json_encode([
                'simulated' => true,
                'citations' => [[
                    'page' => 1,
                    'quote' => 'SIMULATED: cita de muestra, no extraída del archivo.',
                    'claim' => 'Priorización basada en reportes ciudadanos verificados',
                ]],
            ], JSON_THROW_ON_ERROR),
            'file_reference' => $fileUid,
            'simulated' => 1,
        ]]);
    }

    private function storePdf(string $bytes, string $filename): int
    {
        $path = Environment::getProjectPath() . '/var/caucereports/';
        if (!is_dir($path)) {
            mkdir($path, 0775, true);
        }
        $temporary = tempnam(sys_get_temp_dir(), 'caucepdf');
        if ($temporary === false) {
            throw new \RuntimeException('No se pudo crear el PDF de muestra.');
        }
        file_put_contents($temporary, $bytes);
        $repository = GeneralUtility::makeInstance(StorageRepository::class);
        $query = $this->connectionPool->getQueryBuilderForTable('sys_file_storage');
        $storageUid = (int)$query->select('uid')->from('sys_file_storage')
            ->where($query->expr()->eq('name', $query->createNamedParameter('cauce-reports-private')))
            ->executeQuery()->fetchOne();
        $file = $repository->getStorageObject($storageUid)->addFile(
            $temporary,
            $repository->getStorageObject($storageUid)->getRootLevelFolder(),
            $filename,
            \TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior::RENAME,
        );
        @unlink($temporary);
        return $file->getUid();
    }

    private function grantEditors(): void
    {
        $tables = 'tx_caucereports_report,tx_caucereports_evidence,tx_caucereports_status_event,tx_caucereports_intervention,tx_caucereports_communique,tx_caucereports_document,tx_caucereports_procedure,tx_caucereports_attraction,tx_caucereports_category,tx_caucereports_department,tx_caucereports_territory';
        $query = $this->connectionPool->getQueryBuilderForTable('be_groups');
        $groups = $query->select('uid', 'db_mountpoints', 'tables_modify', 'tables_select', 'groupMods')
            ->from('be_groups')
            ->where($query->expr()->or(
                $query->expr()->eq('uid', $query->createNamedParameter(1, \TYPO3\CMS\Core\Database\Connection::PARAM_INT)),
                $query->expr()->eq('uid', $query->createNamedParameter(2, \TYPO3\CMS\Core\Database\Connection::PARAM_INT)),
            ))
            ->executeQuery()
            ->fetchAllAssociative();
        $data = [];
        foreach ($groups as $group) {
            $data[(int)$group['uid']] = [
                'db_mountpoints' => $this->appendList((string)$group['db_mountpoints'], (string)ReportWorkflow::FOLDER_UID),
                'tables_modify' => $this->appendList((string)$group['tables_modify'], $tables),
                'tables_select' => $this->appendList((string)$group['tables_select'], $tables),
                'groupMods' => $this->appendList((string)$group['groupMods'], 'web_cauce_reports'),
            ];
        }
        if ($data !== []) {
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start(['be_groups' => $data], []);
            $dataHandler->process_datamap();
        }
        $pages = GeneralUtility::makeInstance(DataHandler::class);
        $pages->start(['pages' => [ReportWorkflow::FOLDER_UID => ['perms_everybody' => 1]]], []);
        $pages->process_datamap();
    }

    private function appendList(string $current, string $items): string
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $current)), static fn (string $part): bool => $part !== ''));
        foreach (explode(',', $items) as $item) {
            if (!in_array($item, $parts, true)) {
                $parts[] = $item;
            }
        }
        return implode(',', $parts);
    }

    private function identifierUid(string $table, string $identifier): int
    {
        $query = $this->connectionPool->getQueryBuilderForTable($table);
        $uid = $query
            ->select('uid')
            ->from($table)
            ->where($query->expr()->eq('identifier', $query->createNamedParameter($identifier)))
            ->executeQuery()
            ->fetchOne();
        return (int)$uid;
    }
}
