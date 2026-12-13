<?php

declare(strict_types=1);

namespace Cauce\Ai\Editorial;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

final class EditorialFieldAccess
{
    public function allows(BackendUserAuthentication $user, string $table, int $uid, string $field): bool
    {
        if ($uid < 1 || !in_array($field, EditorialProfile::FIELDS[$table] ?? [], true)
            || !$user->check('tables_modify', $table)
        ) {
            return false;
        }

        $row = BackendUtility::getRecordWSOL($table, $uid);
        if (!is_array($row) || !$user->checkRecordEditAccess($table, $row)->isAllowed
            || !$user->workspaceCheckStageForCurrent((int)($row['t3ver_stage'] ?? 0))
            || ((int)($row['t3ver_wsid'] ?? 0) > 0 && (int)$row['t3ver_wsid'] !== $user->workspace)
        ) {
            return false;
        }
        if ($table === 'tt_content' && $field === 'bodytext' && !in_array($row['CType'] ?? '', [
            'cauce_hero', 'cauce_ecosystem', 'cauce_territories', 'cauce_principles', 'cauce_editorial_band',
        ], true)) {
            return false;
        }
        $page = $table === 'pages' ? $row : BackendUtility::getRecord('pages', (int)$row['pid']);
        if (!is_array($page) || !$user->isInWebMount((int)$page['uid'])
            || (($user->calcPerms($page) & ($table === 'pages' ? 2 : 16)) === 0)
        ) {
            return false;
        }
        $config = $GLOBALS['TCA'][$table]['columns'][$field] ?? [];
        return !($config['config']['readOnly'] ?? false)
            && (!(bool)($config['exclude'] ?? false) || $user->check('non_exclude_fields', $table . ':' . $field));
    }
}
