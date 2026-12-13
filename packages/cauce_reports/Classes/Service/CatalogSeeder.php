<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Ai\Backend\TrustedBackendUser;
use Cauce\Reports\Domain\CatalogDefinition;
use Cauce\Reports\Domain\ContentCatalog;
use Cauce\Reports\Domain\TerritorialCatalog;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class CatalogSeeder
{
    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly TrustedBackendUser $backendUser,
        private readonly ReferenceDocumentSeeder $documents,
        private readonly LockFactory $locks,
        private readonly EditorialCatalog $catalog,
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
        $this->ensurePublishedCatalogs();
        $this->documents->ensure();
    }

    public function ensurePublishedCatalogs(): void
    {
        $lock = $this->locks->createLocker('cauce:catalogs:ensure');
        if (!$lock->acquire()) {
            throw new \RuntimeException('No se pudo bloquear la semilla de catálogos.');
        }
        try {
            $this->backendUser->authenticate();
            $this->ensureFolder();
            $this->ensureCatalogRecords('tx_caucereports_procedure', TerritorialCatalog::procedures(), ContentCatalog::procedures());
            $this->ensureCatalogRecords('tx_caucereports_attraction', TerritorialCatalog::attractions(), ContentCatalog::attractions());
        } finally {
            $lock->release();
        }
    }

    private function ensureCatalogRecords(string $table, array $records, array $previous): void
    {
        $original = array_column($previous, null, 'identifier');
        $connection = $this->connectionPool->getConnectionForTable($table);
        $changes = [];
        foreach ($records as $fields) {
            $id = $fields['identifier'];
            $row = $connection->select(['*'], $table, ['identifier' => $id, 't3ver_wsid' => 0])->fetchAssociative();
            if ($row === false) {
                $changes['NEW' . str_replace('-', '', $id)] = ['pid' => $this->catalog->folder($table)] + $fields;
                continue;
            }
            if ((int)$row['deleted'] !== 0 || !in_array((int)$row['pid'], [ReportWorkflow::FOLDER_UID, $this->catalog->folder($table)], true) || !isset($original[$id]) || $row['official_url'] !== '') {
                continue;
            }
            // Update the stock seed only. Preserve any editor-authored version.
            foreach ($original[$id] as $field => $value) {
                $existing = is_float($value) ? (float)$row[$field] : $row[$field];
                if ($existing !== $value) {
                    continue 2;
                }
            }
            $changes[(int)$row['uid']] = $fields;
        }
        if ($changes !== []) {
            $handler = GeneralUtility::makeInstance(DataHandler::class);
            $handler->start([$table => $changes], []);
            $handler->process_datamap();
            if ($handler->errorLog !== []) {
                throw new \RuntimeException('DataHandler: ' . implode(' | ', $handler->errorLog));
            }
        }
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
