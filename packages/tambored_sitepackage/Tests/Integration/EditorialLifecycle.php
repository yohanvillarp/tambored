<?php

declare(strict_types=1);

use Cauce\Reports\Controller\ModerationController;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\WorkspaceAspect;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Workspaces\Authorization\WorkspacePublishGate;

use Symfony\Component\Console\Tester\CommandTester;
use TYPO3\CMS\Core\Authentication\CommandLineUserAuthentication;
use TYPO3\CMS\Core\Console\CommandRegistry;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Database\Schema\SchemaMigrator;
use TYPO3\CMS\Core\Database\Schema\SqlReader;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Http\ServerRequest;

$project = dirname(__DIR__, 4);
$fixture = sys_get_temp_dir() . '/cauce-editorial-' . bin2hex(random_bytes(8));
mkdir($fixture . '/config/system', 0700, true);
mkdir($fixture . '/public/fileadmin', 0700, true);
foreach (['vendor', 'packages', 'composer.json', 'composer.lock'] as $entry) {
    symlink($project . '/' . $entry, $fixture . '/' . $entry);
}
register_shutdown_function(static fn () => GeneralUtility::rmdir($fixture, true));

$settings = [
    'DB' => ['Connections' => ['Default' => ['driver' => 'pdo_sqlite', 'path' => $fixture . '/fixture.sqlite']]],
    'SYS' => ['encryptionKey' => bin2hex(random_bytes(32))],
];
file_put_contents($fixture . '/config/system/settings.php', '<?php return ' . var_export($settings, true) . ';');
foreach (glob($project . '/config/sites/*/config.yaml') as $file) {
    $site = basename(dirname($file));
    mkdir($fixture . '/config/sites/' . $site, 0700, true);
    $yaml = file_get_contents($file);
    if ($site === 'cauce') {
        $language = "  -\n    title: English (fixture)\n    enabled: true\n    languageId: 1\n"
            . "    base: /en/\n    locale: en_US.UTF-8\n    navigationTitle: English\n"
            . "    flag: gb\n    fallbackType: strict\n";
        $yaml = str_replace("\nerrorHandling:", "\n" . $language . 'errorHandling:', $yaml);
    }
    file_put_contents($fixture . '/config/sites/' . $site . '/config.yaml', $yaml);
}

putenv('TYPO3_PATH_APP=' . $fixture);
putenv('TYPO3_PATH_ROOT=' . $fixture . '/public');
putenv('TYPO3_CONTEXT=Development/Testing');
$loader = require $project . '/vendor/autoload.php';
SystemEnvironmentBuilder::run(1, SystemEnvironmentBuilder::REQUESTTYPE_CLI);
$container = Bootstrap::init($loader);
$reader = $container->get(SqlReader::class);
$errors = $container->get(SchemaMigrator::class)->install(
    $reader->getCreateTableStatementArray($reader->getTablesDefinitionString()),
);
if (array_filter($errors) !== []) {
    throw new RuntimeException(implode("\n", array_filter($errors)));
}
Bootstrap::initializeBackendUser(CommandLineUserAuthentication::class);
Bootstrap::initializeBackendAuthentication();
$GLOBALS['LANG'] = $container->get(LanguageServiceFactory::class)->createFromUserPreferences($GLOBALS['BE_USER']);

$db = $container->get(ConnectionPool::class)->getConnectionByName('Default');
$itemTable = 'tx_tamboredsitepackage_item';
$ledger = 'tx_tamboredsitepackage_seed';
foreach ([
    'cauce' => [200, 201, 202, 203],
    'tambopata' => [9, 10, 11, 12],
    'ambiente' => [13, 14, 15],
    'participa' => [210, 211],
    'transparencia' => [220],
    'servicios' => [230],
    'turismo' => [240],
] as $site => $pages) {
    foreach ($pages as $index => $pid) {
        $db->insert('pages', [
            'uid' => $pid, 'pid' => $index === 0 ? 0 : $pages[0], 'doktype' => 1,
            'title' => $site . '-' . $pid, 'is_siteroot' => $index === 0 ? 1 : 0,
            'tx_tambored_sitepackage_sitekey' => $site,
        ]);
    }
}

$registry = $container->get(CommandRegistry::class);
$seed = new CommandTester($registry->getCommandByIdentifier('tambored:editorial:seed'));
$db->executeStatement("CREATE TRIGGER fail_fal BEFORE INSERT ON sys_file_reference BEGIN SELECT RAISE(ABORT, 'FAL fixture failure'); END");
check($seed->execute([]) === 1, 'Seed reports a FAL failure');
check((int)$db->count('uid', 'tt_content', ['pid' => 200]) === 0
    && !$db->select(['seed_key'], $ledger, ['seed_key' => 'cauce/home/hero'])->fetchOne(),
    'Failed block rolls back the parent and its installation entry');
check((int)$db->count('uid', 'tt_content', ['pid' => 9]) === 1, 'Independent pages still seed');
$db->executeStatement('DROP TRIGGER fail_fal');

$legacy = handle(['tt_content' => ['NEWlegacy' => [
    'pid' => 200, 'CType' => 'cauce_principles', 'header' => 'Edited legacy block', 'hidden' => 1,
]]]);
$legacyUid = (int)$legacy->substNEWwithIDs['NEWlegacy'];
check($seed->execute([]) === 1, 'Seed detects a hidden legacy block');
$adoptions = $fixture . '/adoptions.json';
file_put_contents($adoptions, json_encode(['cauce/home/principios' => $legacyUid]));
if ($seed->execute(['--adopt' => $adoptions]) !== 0) {
    throw new RuntimeException($seed->getDisplay());
}
check((int)$db->count('seed_key', $ledger, []) === 23
    && (int)$db->fetchOne('SELECT COUNT(*) FROM tt_content WHERE deleted = 0') === 23,
    'Retry resumes a partial installation and adopts the legacy record');
$legacyRow = BackendUtility::getRecord('tt_content', $legacyUid);
check($legacyRow['header'] === 'Edited legacy block' && (int)$legacyRow['hidden'] === 1,
    'Adoption preserves the existing edits and visibility');
handle(commands: ['tt_content' => [$legacyUid => ['delete' => 1]]]);
check($seed->execute([]) === 0
    && (int)$db->fetchOne('SELECT COUNT(*) FROM tt_content WHERE deleted = 0') === 22,
    'A repeated seed preserves intentional deletions');
$hero = (int)$db->select(['content_uid'], $ledger, ['seed_key' => 'cauce/home/hero'])->fetchOne();

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo $message, PHP_EOL;
}

function handle(array $data = [], array $commands = []): DataHandler
{
    $handler = GeneralUtility::makeInstance(DataHandler::class);
    $handler->start($data, $commands);
    $data === [] ? $handler->process_cmdmap() : $handler->process_datamap();
    if ($handler->errorLog !== []) {
        throw new RuntimeException(implode(PHP_EOL, $handler->errorLog));
    }
    return $handler;
}

$heroRow = BackendUtility::getRecord('tt_content', $hero);
check((int)$heroRow['tx_tambored_items'] === 3
    && (int)$db->count('uid', $itemTable, ['parent_uid' => $hero, 'parent_field' => 'tx_tambored_items']) === 3
    && (int)$heroRow['image'] === 1
    && (int)$db->count('uid', 'sys_file_reference', ['uid_foreign' => $hero, 'tablenames' => 'tt_content', 'fieldname' => 'image']) === 1,
    'Seed stores the IRRE and FAL relations as well as their counters');

$activityTable = 'tx_tamboredsitepackage_activity';
$activity = handle([
    'sys_category' => ['NEWcategory' => ['pid' => 9, 'title' => 'Fixture category']],
    $activityTable => ['NEWactivity' => [
        'pid' => 9, 'kind' => 'event', 'title' => 'Fixture event', 'activity_date' => '2026-12-10T15:00:00Z',
        'category' => 'NEWcategory', 'author' => 'Fixture author', 'bodytext' => '<p>Fixture detail</p>',
    ]],
]);
$savedActivity = BackendUtility::getRecord($activityTable, $activity->substNEWwithIDs['NEWactivity']);
check((int)$savedActivity['category'] === $activity->substNEWwithIDs['NEWcategory']
    && $savedActivity['kind'] === 'event'
    && (int)$savedActivity['activity_date'] === strtotime('2026-12-10T15:00:00Z'),
    'An agenda record stores the native category and event date');

$roles = new CommandTester($registry->getCommandByIdentifier('tambored:editorial:roles'));
check($roles->execute(['portal' => 'cauce']) === 0 && (int)$db->count('uid', 'be_groups', []) === 0,
    'The default permission command only shows the plan');
foreach (['cauce', 'turismo', 'cauce'] as $portal) {
    if ($roles->execute(['portal' => $portal, '--apply' => true, '--claim-tree' => true]) !== 0) {
        throw new RuntimeException($roles->getDisplay());
    }
}
check((int)$db->count('uid', 'be_groups', []) === 6, 'Portal role provisioning is repeatable');
$scope = BackendUtility::getRecord('sys_workspace', (int)$db->select(['uid'], 'sys_workspace', [
    'title' => 'Cauce cauce editorial',
])->fetchOne());
$stage = $db->select(['uid'], 'sys_workspace_stage', ['parentid' => $scope['uid']])->fetchOne();
$editorGroup = (int)$db->select(['uid'], 'be_groups', ['title' => 'Cauce cauce · Edición'])->fetchOne();
check((int)$db->count('uid', 'pages', ['perms_groupid' => $editorGroup, 'perms_group' => 17]) === 4,
    'Provisioning assigns content-only permissions on the portal root and descendants');
$gate = new WorkspacePublishGate();
foreach (['Edición', 'Revisión', 'Publicación'] as $role) {
    $group = (int)$db->select(['uid'], 'be_groups', ['title' => 'Cauce cauce · ' . $role])->fetchOne();
    $db->insert('be_users', ['username' => 'fixture-' . $group, 'usergroup' => (string)$group, 'options' => 3]);
    $account = GeneralUtility::makeInstance(BackendUserAuthentication::class);
    $account->user = BackendUtility::getRecord('be_users', (int)$db->lastInsertId());
    $account->fetchGroupData();
    $account->workspace = (int)$scope['uid'];
    check($account->isInWebMount(200) && !$account->isInWebMount(240), $role . ' is scoped to its own portal');
    check($account->checkWorkspace(0) === false
        && $gate->isGranted($account, (int)$scope['uid']) === ($role === 'Publicación')
        && $account->workspaceCheckStageForCurrent((int)$stage) === ($role !== 'Edición'),
        $role . ' has the expected review and publication rights');
    if ($role === 'Edición') {
        $cliUser = $GLOBALS['BE_USER'];
        $context = $container->get(Context::class);
        $GLOBALS['BE_USER'] = $account;
        $context->setAspect('workspace', new WorkspaceAspect($account->workspace));
        try {
            $edit = handle(['tt_content' => [$hero => ['header' => 'Workspace editor draft']]]);
            $draftUid = (int)($edit->autoVersionIdMap['tt_content'][$hero] ?? 0);
            check($draftUid > 0
                && BackendUtility::getRecord('tt_content', $draftUid)['header'] === 'Workspace editor draft'
                && BackendUtility::getRecord('tt_content', $hero)['header'] === $heroRow['header'],
                'A non-admin editor can save a Cauce block to the assigned workspace');
        } finally {
            $GLOBALS['BE_USER'] = $cliUser;
            $context->setAspect('workspace', new WorkspaceAspect(0));
        }
    }
}

$controller = GeneralUtility::makeInstance(ModerationController::class);
$cliUser = $GLOBALS['BE_USER'];
try {
    foreach (['moderate' => 'publish_communique', 'publishCommuniques' => 'publish'] as $permission => $forbiddenAction) {
        $account = GeneralUtility::makeInstance(BackendUserAuthentication::class);
        $account->groupData['custom_options'] = 'cauceReports:' . $permission;
        $GLOBALS['BE_USER'] = $account;
        $request = (new ServerRequest('https://cauce.ddev.site/', 'POST'))->withParsedBody(['action' => $forbiddenAction]);
        check($controller->indexAction($request)->getStatusCode() === 403, 'The reports module denies ' . $forbiddenAction . ' for ' . $permission);
    }
} finally {
    $GLOBALS['BE_USER'] = $cliUser;
}
