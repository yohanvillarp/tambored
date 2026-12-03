<?php

declare(strict_types=1);

use TamboRed\Sitepackage\Hook\WorkspaceStageTransitionGuard;

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['t3lib/class.t3lib_tcemain.php']['processCmdmapClass']['tamboredWorkspaceStage'] = WorkspaceStageTransitionGuard::class;
