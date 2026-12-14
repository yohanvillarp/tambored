<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\ViewHelpers;

use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

final class FrontendEntryViewHelper extends AbstractViewHelper
{
    public function render(): string
    {
        $manifestFile = GeneralUtility::getFileAbsFileName('EXT:tambored_sitepackage/Resources/Public/Dist/manifest.json');
        $manifest = json_decode((string)file_get_contents($manifestFile), true, flags: JSON_THROW_ON_ERROR);
        foreach ($manifest as $asset) {
            $file = $asset['file'] ?? '';
            if (($asset['isEntry'] ?? false) && preg_match('#^chunks/cauce-[A-Za-z0-9_-]{8}[.]js$#D', $file)) {
                return 'Dist/' . $file;
            }
        }

        throw new \RuntimeException('The Cauce frontend entry is missing from the Vite manifest.', 1797215243);
    }
}
