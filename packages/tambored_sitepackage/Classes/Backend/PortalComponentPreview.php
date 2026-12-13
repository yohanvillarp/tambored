<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Backend;

use Cauce\Reports\Service\EditorialCatalog;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TamboRed\Sitepackage\Editorial\PortalComponents;
use TYPO3\CMS\Backend\Preview\StandardContentPreviewRenderer;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\View\BackendLayout\Grid\GridColumnItem;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Site\SiteFinder;

#[Autoconfigure(public: true)]
final class PortalComponentPreview extends StandardContentPreviewRenderer
{
    public function __construct(
        private readonly UriBuilder $uris,
        private readonly SiteFinder $sites,
        private readonly ?EditorialCatalog $catalog = null,
    ) {}

    public function renderPageModulePreviewContent(GridColumnItem $item): string
    {
        $type = $item->getRecordType();
        [$label, , $description, , , $table] = PortalComponents::TYPES[$type] + [5 => ''];
        $link = $this->sourceLink($table, $item->getRecord()->getPid());

        return '<div class="py-2"><strong>' . htmlspecialchars($label) . '</strong><p class="mb-1">'
            . htmlspecialchars($description) . '</p>' . $link . '</div>';
    }

    private function sourceLink(string $table, int $page): string
    {
        if ($table === '') {
            return '';
        }

        $user = $this->getBackendUser();
        $route = 'records';
        $label = 'Abrir registros de origen';
        if ($table === 'tx_caucereports_report') {
            $route = 'web_cauce_reports';
            $label = 'Abrir Reportes Cauce';
        } elseif ($table === 'tx_tamboredsitepackage_activity') {
            try {
                $page = $this->sites->getSiteByPageId($page)->getRootPageId();
            } catch (SiteNotFoundException) {
                return '';
            }
        } elseif ($this->catalog !== null) {
            $page = $this->catalog->folder($table);
        }
        if (!$user->check('modules', $route) || !$user->check('tables_select', $table) || !$user->isInWebMount($page)) {
            return '';
        }

        $uri = $this->uris->buildUriFromRoute($route, ['id' => $page]);
        return '<a href="' . htmlspecialchars((string)$uri, ENT_QUOTES, 'UTF-8') . '">' . $label . '</a>';
    }
}
