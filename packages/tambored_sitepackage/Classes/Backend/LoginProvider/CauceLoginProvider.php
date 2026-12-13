<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Backend\LoginProvider;

use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Authentication\PasswordReset;
use TYPO3\CMS\Backend\LoginProvider\LoginProviderInterface;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewInterface;
use TYPO3\CMS\Fluid\View\FluidViewAdapter;

#[Autoconfigure(public: true)]
final readonly class CauceLoginProvider implements LoginProviderInterface
{
    public function __construct(
        private PasswordReset $passwordReset,
        private PageRenderer $pageRenderer,
    ) {}

    public function modifyView(ServerRequestInterface $request, ViewInterface $view): string
    {
        $this->pageRenderer->addCssFile('EXT:tambored_sitepackage/Resources/Public/Backend/login.css');

        if ($view instanceof FluidViewAdapter) {
            $templatePaths = $view->getRenderingContext()->getTemplatePaths();
            $templatePaths->setTemplateRootPaths([
                0 => 'EXT:backend/Resources/Private/Templates',
                10 => 'EXT:tambored_sitepackage/Resources/Private/Templates',
            ]);
            $templatePaths->setLayoutRootPaths([
                0 => 'EXT:backend/Resources/Private/Layouts',
                10 => 'EXT:tambored_sitepackage/Resources/Private/Layouts',
            ]);
            $templatePaths->setPartialRootPaths([
                0 => 'EXT:backend/Resources/Private/Partials',
                10 => 'EXT:tambored_sitepackage/Resources/Private/Partials',
            ]);
        }

        if ($request->getAttribute('normalizedParams')->isHttps()) {
            $view->assignMultiple([
                'presetUsername' => $request->getParsedBody()['u'] ?? $request->getQueryParams()['u'] ?? null,
                'presetPassword' => $request->getParsedBody()['p'] ?? $request->getQueryParams()['p'] ?? null,
            ]);
        }

        $view->assignMultiple([
            'enablePasswordReset' => $this->passwordReset->isEnabled(),
            'cauceLoginPhoto' => '/fileadmin/cauce/territorio/puerto-maldonado-aerea.jpg',
        ]);

        return 'Login/CauceLoginForm';
    }
}
