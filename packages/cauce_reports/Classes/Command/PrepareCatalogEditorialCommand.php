<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Domain\TerritorialCatalog;
use Cauce\Reports\Service\EditorialCatalog;
use Cauce\Reports\Service\ReportWorkflow;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsCommand(name: 'cauce:catalogs:editorial', description: 'Prepara permisos y formularios de los tres catálogos Cauce')]
final class PrepareCatalogEditorialCommand extends Command
{
    public function __construct(
        private readonly ConnectionPool $connections,
        private readonly EditorialCatalog $catalog,
        private readonly LockFactory $locks,
        private readonly StorageRepository $storages,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Aplica los cambios en la instalación actual');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach (EditorialCatalog::PORTALS as $portal => [$table, $title]) {
            $output->writeln(sprintf('%s · %s · carpeta hija de %d · %s', $portal, $title, ReportWorkflow::FOLDER_UID, $table));
        }
        if (!$input->getOption('apply')) {
            return self::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        $lock = $this->locks->createLocker('cauce:catalogs:editorial');
        if (!$lock->acquire()) {
            throw new \RuntimeException('La preparación editorial ya está en ejecución.');
        }

        try {
            $this->prepare($output);
        } finally {
            $lock->release();
        }
        return self::SUCCESS;
    }

    private function prepare(OutputInterface $output): void
    {
        $roles = $this->connections->getConnectionForTable('be_groups');
        $workspaces = $this->connections->getConnectionForTable('sys_workspace');
        $groups = [];
        $workspaceIds = [];
        foreach (['cauce', ...array_keys(EditorialCatalog::PORTALS)] as $portal) {
            $group = $roles->select(['*'], 'be_groups', ['title' => 'Cauce ' . $portal . ' · Edición', 'deleted' => 0])->fetchAssociative();
            if ($group === false) {
                throw new \RuntimeException('Prepara primero los roles editoriales de ' . $portal);
            }
            $groups[$portal] = $group;
            if ($portal === 'cauce') {
                continue;
            }
            $workspace = $workspaces->select(['*'], 'sys_workspace', ['members' => 'be_groups_' . $group['uid'], 'deleted' => 0])->fetchAssociative();
            if ($workspace === false) {
                throw new \RuntimeException('Falta el workspace de ' . $portal);
            }
            $workspaceIds[$portal] = $workspace;
        }

        $pages = $this->connections->getConnectionForTable('pages');
        $page = $pages->select(['pid', 'perms_groupid', 'perms_group'], 'pages', ['uid' => 300, 'deleted' => 0])->fetchAssociative();
        $cauceGroup = (int)$groups['cauce']['uid'];
        if ($page !== false && (int)$page['pid'] === 200 && in_array((int)$page['perms_groupid'], [0, $cauceGroup], true)
            && ((int)$page['perms_groupid'] !== $cauceGroup || (int)$page['perms_group'] !== 17)
        ) {
            $this->write(['pages' => [300 => ['perms_groupid' => $cauceGroup, 'perms_group' => 17]]]);
        }

        $filePermissions = [];
        foreach (['cauce', 'tambopata', 'participa', 'transparencia', 'servicios', 'turismo', 'ambiente'] as $portal) {
            foreach (['Revisión', 'Publicación'] as $role) {
                $row = $roles->select(['uid', 'file_permissions'], 'be_groups', [
                    'title' => 'Cauce ' . $portal . ' · ' . $role, 'deleted' => 0,
                ])->fetchAssociative();
                if ($row !== false && $row['file_permissions'] !== 'readFolder,readFile') {
                    $filePermissions[(int)$row['uid']] = ['file_permissions' => 'readFolder,readFile'];
                }
            }
        }
        if ($filePermissions !== []) {
            $this->write(['be_groups' => $filePermissions]);
        }

        [$privateMount, $privateFolder] = $this->privateDocumentMount();
        foreach (EditorialCatalog::PORTALS as $portal => $settings) {
            [$table, $title] = $settings;
            $childTables = array_slice($settings, 2);
            $group = $groups[$portal];
            $workspace = $workspaceIds[$portal];
            $editor = (int)$group['uid'];
            $folder = $this->catalog->folder($table);
            if ($folder === ReportWorkflow::FOLDER_UID) {
                $folder = (int)$this->write(['pages' => ['NEWcatalog' => [
                    'pid' => ReportWorkflow::FOLDER_UID, 'title' => $title, 'doktype' => 254,
                    'hidden' => 0, 'perms_groupid' => $editor, 'perms_group' => 17, 'perms_everybody' => 0,
                ]]])->substNEWwithIDs['NEWcatalog'];
            }
            $owner = $pages->select(['perms_groupid'], 'pages', ['uid' => $folder])->fetchOne();
            if ((int)$owner !== $editor) {
                throw new \RuntimeException('La carpeta de ' . $portal . ' pertenece a otro grupo.');
            }

            $tables = [$table, ...$childTables];
            $groupFields = [
                'db_mountpoints' => $this->append($group['db_mountpoints'], $folder),
                'groupMods' => $this->append($group['groupMods'], 'records'),
                'tables_select' => $this->append($group['tables_select'], ...$tables),
                'tables_modify' => $this->append($group['tables_modify'], ...$tables),
            ];
            $workspaceFields = ['db_mountpoints' => $this->append($workspace['db_mountpoints'], $folder)];
            if ($portal === 'transparencia') {
                $groupFields['file_mountpoints'] = $this->append($group['file_mountpoints'], $privateMount);
                $workspaceFields['file_mountpoints'] = $this->append($workspace['file_mountpoints'], $privateMount);
            }
            $this->write([
                'be_groups' => [$editor => array_diff_assoc($groupFields, $group)],
                'sys_workspace' => [(int)$workspace['uid'] => array_diff_assoc($workspaceFields, $workspace)],
            ]);

            $moves = [];
            foreach ($this->connections->getConnectionForTable($table)->select(
                ['uid'], $table, ['pid' => ReportWorkflow::FOLDER_UID, 'deleted' => 0, 't3ver_wsid' => 0],
            )->fetchFirstColumn() as $uid) {
                // Materialize child records after moving the parent so that all inherit the catalog PID.
                $moves[(int)$uid] = ['move' => $folder];
            }
            if ($moves !== []) {
                $this->write([], [$table => $moves]);
            }
            $output->writeln(sprintf('%s · montaje %d · %d registros trasladados', $portal, $folder, count($moves)));
        }
        $this->convertGuides();
        $this->convertDocuments($privateFolder);
        $this->prepareMetadata();
    }

    private function privateDocumentMount(): array
    {
        $storage = null;
        foreach ($this->storages->findAll() as $candidate) {
            if ($candidate->getName() === 'cauce-reports-private' && !$candidate->isPublic()) {
                $storage = $candidate;
                break;
            }
        }
        if ($storage === null) {
            throw new \RuntimeException('Falta el almacenamiento privado de Cauce.');
        }
        $path = '/documentos-editoriales/';
        if (!$storage->hasFolder($path)) {
            $storage->createFolder(trim($path, '/'));
        }
        $identifier = $storage->getUid() . ':' . $path;
        $uid = $this->connections->getConnectionForTable('sys_filemounts')->select(
            ['uid'], 'sys_filemounts', ['identifier' => $identifier, 'deleted' => 0],
        )->fetchOne();
        if ($uid !== false) {
            return [(int)$uid, $storage->getFolder($path)];
        }
        $uid = (int)$this->write(['sys_filemounts' => ['NEWmount' => [
            'pid' => 0, 'title' => 'Cauce · PDF editoriales privados', 'identifier' => $identifier,
        ]]])->substNEWwithIDs['NEWmount'];
        return [$uid, $storage->getFolder($path)];
    }

    private function convertGuides(): void
    {
        $table = EditorialCatalog::PROCEDURE;
        foreach ($this->catalog->liveRecords($table, ['structured_guide' => 0]) as $row) {
            $blocks = json_decode((string)($row['blocks_json'] ?: '[]'), true, flags: JSON_THROW_ON_ERROR);
            $data = [];
            foreach ($blocks as $sectionIndex => $block) {
                $section = 'NEWsection' . $sectionIndex;
                $items = [];
                foreach ($block['items'] ?? [] as $index => $value) {
                    $item = 'NEWitem' . $sectionIndex . 'I' . $index;
                    $data[EditorialCatalog::ITEM][$item] = ['pid' => $row['pid'], 'label' => $value];
                    $items[] = $item;
                }
                $data[EditorialCatalog::SECTION][$section] = [
                    'pid' => $row['pid'], 'title' => $block['title'], 'kind' => $block['type'],
                    'body' => $block['body'] ?? '', 'portal' => $block['portal'] ?? '',
                    'link_label' => $block['label'] ?? '', 'items' => implode(',', $items),
                ];
            }
            $uid = (int)$row['uid'];
            $connection = $this->connections->getConnectionForTable($table);
            $connection->transactional(function () use ($table, $uid, $row, $data): void {
                if ((int)$row['guide_sections'] === 0 && $data !== []) {
                    $sections = array_keys($data[EditorialCatalog::SECTION]);
                    $this->write([$table => [$uid => ['guide_sections' => implode(',', $sections)]]] + $data);
                }
                $this->write([$table => [$uid => ['structured_guide' => 1]]]);
            });
        }
    }

    private function convertDocuments(Folder $folder): void
    {
        $table = EditorialCatalog::DOCUMENT;
        foreach ($this->catalog->liveRecords($table, ['structured_document' => 0]) as $row) {
            $file = $this->catalog->documentFile($row);
            if ($file === null || $file->isMissing()) {
                continue;
            }
            $extract = json_decode((string)($row['extraction_json'] ?: '{}'), true, flags: JSON_THROW_ON_ERROR);
            $hash = $file->getSha1();
            $name = 'documento-' . $hash . '.pdf';
            $copy = $folder->getFile($name) ?? $file->copyTo($folder, $name, DuplicationBehavior::CANCEL);
            if ($copy->getSha1() !== $hash) {
                throw new \RuntimeException('La copia editorial del PDF no coincide con el original.');
            }
            $data = [];
            $fields = ['structured_document' => 1];
            if ((int)$row['pdf'] === 0) {
                $fields['pdf'] = 'NEWpdf';
                $data['sys_file_reference']['NEWpdf'] = [
                    'pid' => $row['pid'], 'uid_local' => $copy->getUid(), 'uid_foreign' => $row['uid'],
                    'tablenames' => $table, 'fieldname' => 'pdf',
                ];
            }
            if ((int)$row['findings'] === 0 && ($extract['fileSha1'] ?? null) === $hash
                && (int)($extract['fileUid'] ?? 0) === $file->getUid()
            ) {
                foreach ($extract['citations'] ?? [] as $index => $finding) {
                    $data[EditorialCatalog::FINDING]['NEWfinding' . $index] = [
                        'pid' => $row['pid'], 'page_number' => $finding['page'],
                        'quote' => $finding['quote'], 'claim' => $finding['claim'] ?? $finding['quote'], 'verified' => 1,
                    ];
                }
                if (isset($data[EditorialCatalog::FINDING])) {
                    $fields['findings'] = implode(',', array_keys($data[EditorialCatalog::FINDING]));
                }
                $extract['fileUid'] = $copy->getUid();
                $fields['extraction_json'] = json_encode($extract, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            }
            $this->connections->getConnectionForTable($table)->transactional(
                fn () => $this->write([$table => [(int)$row['uid'] => $fields]] + $data),
            );
        }
    }

    private function prepareMetadata(): void
    {
        $changes = [];
        foreach ([
            EditorialCatalog::PROCEDURE => TerritorialCatalog::procedures(),
            EditorialCatalog::ATTRACTION => TerritorialCatalog::attractions(),
        ] as $table => $seeds) {
            $baselines = array_column($seeds, null, 'identifier');
            foreach ($this->catalog->liveRecords($table, ['catalog_metadata_initialized' => 0]) as $row) {
                $baseline = $baselines[$row['identifier']] ?? null;
                if ($baseline === null || $row['official_url'] !== $baseline['official_url']) {
                    continue;
                }
                $fields = $table === EditorialCatalog::PROCEDURE
                    ? TerritorialCatalog::procedureMetadata($baseline)
                    : TerritorialCatalog::attractionMetadata($baseline);
                $updates = ['catalog_metadata_initialized' => 1];
                foreach ($fields as $field => $value) {
                    if (($row[$field] === null || $row[$field] === '') && $value !== '') {
                        $updates[$field] = $value;
                    }
                }
                $changes[$table][(int)$row['uid']] = $updates;
            }
        }
        $baselines = array_column(TerritorialCatalog::attractions(), null, 'identifier');
        foreach ($this->catalog->liveRecords(EditorialCatalog::ATTRACTION, ['access_type' => '']) as $row) {
            $baseline = $baselines[$row['identifier']] ?? null;
            if ($baseline !== null && $row['official_url'] === $baseline['official_url']) {
                $changes[EditorialCatalog::ATTRACTION][(int)$row['uid']]['access_type'] = TerritorialCatalog::attractionAccess($row['identifier']);
            }
        }
        if ($changes !== []) {
            $this->write($changes);
        }
    }

    private function append(?string $list, string|int ...$values): string
    {
        return implode(',', array_unique(array_filter([...explode(',', $list ?? ''), ...$values])));
    }

    private function write(array $data, array $commands = []): DataHandler
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data, $commands);
        $handler->process_datamap();
        $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode(' | ', $handler->errorLog));
        }
        return $handler;
    }
}
