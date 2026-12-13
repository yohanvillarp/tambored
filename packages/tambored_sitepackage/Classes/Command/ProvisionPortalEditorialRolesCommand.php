<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TamboRed\Sitepackage\Editorial\PortalComponents;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsCommand(
    name: 'tambored:editorial:roles',
    description: 'Prepara el workspace y los grupos editoriales de un portal Cauce',
)]
final class ProvisionPortalEditorialRolesCommand extends Command
{
    private const PORTALS = ['cauce', 'tambopata', 'participa', 'transparencia', 'servicios', 'turismo', 'ambiente'];
    private const CTYPES = ['cauce_hero', 'cauce_ecosystem', 'cauce_territories', 'cauce_principles', 'cauce_editorial_band', 'text'];
    private const ITEMS = 'tx_tamboredsitepackage_item';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly SiteFinder $sites,
        private readonly StorageRepository $storages,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('portal', InputArgument::REQUIRED, 'Identificador del portal Cauce');
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Crea los registros que faltan');
        $this->addOption('claim-tree', null, InputOption::VALUE_NONE, 'Asigna el árbol sin reemplazar otros grupos propietarios');
        $this->addOption('adopt-workspace', null, InputOption::VALUE_REQUIRED, 'UID de un workspace existente del mismo portal');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $portal = $input->getArgument('portal');
        if (!in_array($portal, self::PORTALS, true)) {
            throw new \InvalidArgumentException('Identificador de portal Cauce desconocido.');
        }

        $site = $this->sites->getSiteByIdentifier($portal);
        $pid = $site->getRootPageId();
        $adoption = $input->getOption('adopt-workspace');
        if ($adoption !== null && (!ctype_digit($adoption) || (int)$adoption < 1 || !$input->getOption('claim-tree'))) {
            throw new \InvalidArgumentException('--adopt-workspace requiere un UID y --apply --claim-tree.');
        }
        $legacy = $adoption === null ? null : $this->getAdoptableWorkspace((int)$adoption, $pid);
        $page = $this->connectionPool->getConnectionForTable('pages')->select(['uid'], 'pages', [
            'uid' => $pid, 'is_siteroot' => 1, 'tx_tambored_sitepackage_sitekey' => $portal,
        ])->fetchOne();
        if ($page === false) {
            throw new \RuntimeException('Falta la raíz del portal. Ejecuta tambored:sites:ensure.');
        }

        $prefix = 'Cauce ' . $portal;
        $folder = '/cauce/portales/' . $portal . '/';
        $output->writeln(sprintf('%s · DB mount %d · FAL %s · Edición, Revisión, Publicación', $prefix, $pid, $folder));
        if (!$input->getOption('apply')) {
            if ($input->getOption('claim-tree')) {
                throw new \InvalidArgumentException('--claim-tree requiere --apply.');
            }
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();
        if ((int)$GLOBALS['BE_USER']->workspace !== 0) {
            throw new \RuntimeException('La configuración editorial debe crearse en LIVE.');
        }
        $storage = $this->storages->getDefaultStorage();
        if ($storage === null || !$storage->isPublic() || !$storage->isWritable()) {
            throw new \RuntimeException('Configura el almacenamiento público y escribible de recursos editoriales.');
        }
        if (!$storage->hasFolder($folder)) {
            $storage->createFolder(trim($folder, '/'));
        }
        $mounts = [$this->ensureRecord('sys_filemounts', $prefix . ' · Archivos', [
            'identifier' => $storage->getUid() . ':' . $folder,
        ])];
        if (in_array($portal, ['cauce', 'turismo'], true) && $storage->hasFolder('/cauce/editorial/')) {
            $mounts[] = $this->ensureRecord('sys_filemounts', 'Cauce · Imágenes iniciales', [
                'identifier' => $storage->getUid() . ':/cauce/editorial/',
                'read_only' => 1,
            ]);
        }

        $tables = 'tt_content,' . self::ITEMS . ',sys_file_reference';
        $catalogTables = '';
        $modules = 'web_layout,media_management,workspaces_publish';
        $fields = 'tt_content:hidden,tt_content:starttime,tt_content:endtime,'
            . self::ITEMS . ':hidden,sys_file_reference:alternative,sys_file_reference:title,'
            . 'sys_file_reference:description,sys_file_reference:crop,sys_file_reference:link';
        $components = PortalComponents::forPortal($portal);
        if (in_array('cauce_resource_search', $components, true)) {
            $fields .= ',tt_content:subheader';
        }
        if ($portal === 'tambopata') {
            $activity = 'tx_tamboredsitepackage_activity';
            $tables .= ',' . $activity;
            $catalogTables = ',sys_category';
            $modules .= ',records';
            $fields .= ',' . $activity . ':hidden,' . $activity . ':starttime,' . $activity . ':endtime';
        }
        $editor = $this->ensureRecord('be_groups', $prefix . ' · Edición', [
            'db_mountpoints' => (string)$pid,
            'file_mountpoints' => implode(',', $mounts),
            'file_permissions' => 'readFolder,readFile,addFile',
            'groupMods' => $modules,
            'tables_select' => 'pages,tt_content,' . self::ITEMS . ',sys_file,sys_file_reference,sys_file_metadata'
                . $catalogTables . ($portal === 'tambopata' ? ',' . $activity : ''),
            'tables_modify' => $tables,
            'explicit_allowdeny' => implode(',', array_map(static fn (string $type): string => 'tt_content:CType:' . $type, [...self::CTYPES, ...$components])),
            'non_exclude_fields' => $fields,
            'allowed_languages' => implode(',', array_keys($site->getAllLanguages())),
            'workspace_perms' => 0,
        ]);
        $reviewer = $this->ensureRecord('be_groups', $prefix . ' · Revisión', ['subgroup' => (string)$editor]);
        $publisher = $this->ensureRecord('be_groups', $prefix . ' · Publicación', ['subgroup' => (string)$editor]);

        $workspaceFields = [
            'adminusers' => 'be_groups_' . $publisher,
            'members' => 'be_groups_' . $editor,
            'db_mountpoints' => (string)$pid,
            'file_mountpoints' => implode(',', $mounts),
            'publish_access' => 3,
            'live_edit' => 0,
        ];
        if ($legacy !== null) {
            $workspace = (int)$legacy['uid'];
            $this->claimTree($pid, $editor, $output, (int)$legacy['editor_group']);
            $workspaceFields['adminusers'] = implode(',', array_unique(array_filter([
                ...explode(',', (string)$legacy['adminusers']), $workspaceFields['adminusers'],
            ])));
            $this->writeRecords([
                'sys_workspace' => [$workspace => $workspaceFields],
                'sys_workspace_stage' => [$legacy['stage_uid'] => ['responsible_persons' => 'be_groups_' . $reviewer]],
            ]);
        } else {
            $workspace = $this->ensureRecord('sys_workspace', $prefix . ' editorial', $workspaceFields + [
                'custom_stages' => 'NEWreview',
            ], [
                'sys_workspace_stage' => ['NEWreview' => [
                    'pid' => 0,
                    'title' => 'Revisión editorial',
                    'responsible_persons' => 'be_groups_' . $reviewer,
                ]],
            ]);
        }
        if ((int)$this->connectionPool->getConnectionForTable('sys_workspace_stage')->count(
            'uid', 'sys_workspace_stage', [
                'parentid' => $workspace,
                'responsible_persons' => 'be_groups_' . $reviewer,
            ],
        ) !== 1) {
            throw new \RuntimeException('La etapa de revisión existente requiere revisión de permisos.');
        }
        $output->writeln(sprintf('Grupos %d, %d y %d · Workspace %d.', $editor, $reviewer, $publisher, $workspace));
        if ($input->getOption('claim-tree') && $legacy === null) {
            $this->claimTree($pid, $editor, $output, 0);
        }

        return Command::SUCCESS;
    }

    private function getAdoptableWorkspace(int $uid, int $pid): array
    {
        $connection = $this->connectionPool->getConnectionForTable('sys_workspace');
        $workspace = $connection->select(['uid', 'members', 'adminusers', 'db_mountpoints'], 'sys_workspace', ['uid' => $uid])->fetchAssociative();
        $stages = $this->connectionPool->getConnectionForTable('sys_workspace_stage')
            ->select(['uid'], 'sys_workspace_stage', ['parentid' => $uid])->fetchFirstColumn();
        if ($workspace === false || (string)$workspace['db_mountpoints'] !== (string)$pid
            || !preg_match('/^be_groups_([1-9][0-9]*)$/D', (string)$workspace['members'], $member) || count($stages) !== 1
        ) {
            throw new \RuntimeException('La adopción requiere un workspace del mismo portal con un grupo editor y una etapa.');
        }
        return $workspace + ['stage_uid' => (int)$stages[0], 'editor_group' => (int)$member[1]];
    }

    private function claimTree(int $rootPid, int $editor, OutputInterface $output, int $legacyEditor): void
    {
        $connection = $this->connectionPool->getConnectionForTable('pages');
        $pending = [$rootPid];
        $changes = [];
        while ($pending !== []) {
            $pid = array_shift($pending);
            $owner = $connection->fetchOne('SELECT perms_groupid FROM pages WHERE uid = ?', [$pid]);
            if (!in_array((int)$owner, [0, $editor, $legacyEditor], true)) {
                throw new \RuntimeException(sprintf('La página %d ya tiene otro grupo propietario.', $pid));
            }
            if ((int)$owner !== $editor) {
                $changes[$pid] = ['perms_groupid' => $editor, 'perms_group' => 17];
            }
            foreach ($connection->fetchFirstColumn(
                'SELECT uid FROM pages WHERE pid = ? AND is_siteroot = 0 AND sys_language_uid = 0 AND deleted = 0 AND t3ver_wsid = 0',
                [$pid],
            ) as $child) {
                $pending[] = (int)$child;
            }
        }

        if ($changes !== []) {
            $this->writeRecords(['pages' => $changes]);
        }
        $output->writeln(sprintf('ACL editorial asignada a %d páginas.', count($changes)));
    }

    private function ensureRecord(string $table, string $title, array $fields, array $children = []): int
    {
        $connection = $this->connectionPool->getConnectionForTable($table);
        $expected = $fields;
        if ($children !== []) {
            $expected['custom_stages'] = 1;
        }
        $existing = $connection->select(['uid', ...array_keys($expected)], $table, [
            'title' => $title,
            'deleted' => 0,
        ])->fetchAllAssociative();
        if (count($existing) > 1) {
            throw new \RuntimeException('Hay más de un registro de configuración titulado ' . $title);
        }
        if ($existing !== []) {
            foreach ($expected as $field => $value) {
                if ((string)$existing[0][$field] !== (string)$value) {
                    throw new \RuntimeException($title . ' ya existe con una configuración diferente en ' . $field);
                }
            }
            return (int)$existing[0]['uid'];
        }

        $handler = $this->writeRecords([$table => ['NEWrecord' => ['pid' => 0, 'title' => $title] + $fields]] + $children);
        $uid = (int)($handler->substNEWwithIDs['NEWrecord'] ?? 0);
        if ($uid < 1) {
            throw new \RuntimeException('No se pudo crear ' . $title);
        }

        return $uid;
    }

    private function writeRecords(array $data): DataHandler
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data, []);
        $handler->process_datamap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode(' | ', $handler->errorLog));
        }
        return $handler;
    }
}
