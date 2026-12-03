<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Hook;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Members may move a version only to the previous or next stage.
 * Owners and administrators keep the native ability to move a version
 * directly to any stage, including "ready to publish".
 */
final class WorkspaceStageTransitionGuard
{
    private const STAGE_EDIT = 0;
    private const STAGE_READY_TO_PUBLISH = -10;

    /**
     * @var array<string, array{stage: int, workspace: int}>
     */
    private array $previous = [];

    public function processCmdmap_preProcess(
        string $command,
        string $table,
        mixed $id,
        mixed $value,
        DataHandler $dataHandler,
    ): void {
        if (!$this->isStageChange($command, $value)) {
            return;
        }
        $record = BackendUtility::getRecord($table, (int)$id);
        if (!is_array($record)) {
            return;
        }
        $this->previous[$table . ':' . (int)$id] = [
            'stage' => (int)($record['t3ver_stage'] ?? self::STAGE_EDIT),
            'workspace' => (int)($record['t3ver_wsid'] ?? 0),
        ];
    }

    public function processCmdmap_postProcess(
        string $command,
        string $table,
        mixed $id,
        mixed $value,
        DataHandler $dataHandler,
    ): void {
        if (!$this->isStageChange($command, $value)) {
            return;
        }
        $key = $table . ':' . (int)$id;
        $previous = $this->previous[$key] ?? null;
        if ($previous === null || $previous['workspace'] <= 0) {
            return;
        }
        $user = $dataHandler->BE_USER;
        if ($user->isAdmin() || $this->isWorkspaceOwner($user->user['uid'] ?? 0, $user->userGroupsUID, $previous['workspace'])) {
            return;
        }
        $targetStage = (int)$value['stageId'];
        if (in_array($targetStage, $this->adjacentStages($previous['workspace'], $previous['stage']), true)) {
            return;
        }
        GeneralUtility::makeInstance(ConnectionPool::class)
            ->getConnectionForTable($table)
            ->update($table, ['t3ver_stage' => $previous['stage']], ['uid' => (int)$id]);
        $dataHandler->log(
            $table,
            (int)$id,
            0,
            0,
            1,
            'Workspace member cannot skip from stage {from} to stage {to}',
            null,
            ['from' => $previous['stage'], 'to' => $targetStage],
            -1
        );
    }

    private function isStageChange(string $command, mixed $value): bool
    {
        return $command === 'version'
            && is_array($value)
            && ($value['action'] ?? '') === 'setStage';
    }

    /**
     * @param list<int> $groupUids
     */
    private function isWorkspaceOwner(int|string $userUid, array $groupUids, int $workspaceId): bool
    {
        $workspace = BackendUtility::getRecord('sys_workspace', $workspaceId);
        $owners = (string)($workspace['adminusers'] ?? '');
        if (GeneralUtility::inList($owners, 'be_users_' . (int)$userUid)) {
            return true;
        }
        foreach ($groupUids as $groupUid) {
            if (GeneralUtility::inList($owners, 'be_groups_' . (int)$groupUid)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return list<int>
     */
    private function adjacentStages(int $workspaceId, int $currentStage): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('sys_workspace_stage');
        $customStages = $queryBuilder
            ->select('uid')
            ->from('sys_workspace_stage')
            ->where(
                $queryBuilder->expr()->eq('parentid', $queryBuilder->createNamedParameter($workspaceId, \TYPO3\CMS\Core\Database\Connection::PARAM_INT))
            )
            ->orderBy('sorting')
            ->executeQuery()
            ->fetchFirstColumn();
        $stages = array_merge([self::STAGE_EDIT], array_map(intval(...), $customStages), [self::STAGE_READY_TO_PUBLISH]);
        $position = array_search($currentStage, $stages, true);
        if ($position === false) {
            return [];
        }
        $adjacent = [];
        if ($position > 0) {
            $adjacent[] = $stages[$position - 1];
        }
        if ($position < count($stages) - 1) {
            $adjacent[] = $stages[$position + 1];
        }
        return $adjacent;
    }
}
