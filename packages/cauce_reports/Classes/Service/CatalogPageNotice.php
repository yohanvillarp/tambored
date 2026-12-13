<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use TYPO3\CMS\Backend\Controller\Event\ModifyPageLayoutContentEvent;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Attribute\AsEventListener;

#[AsEventListener]
final class CatalogPageNotice
{
    private const PAGES = [
        222 => EditorialCatalog::DOCUMENT,
        231 => EditorialCatalog::PROCEDURE,
        241 => EditorialCatalog::ATTRACTION,
    ];

    public function __construct(private readonly UriBuilder $uris, private readonly EditorialCatalog $catalog) {}

    public function __invoke(ModifyPageLayoutContentEvent $event): void
    {
        $page = $event->getPageContext();
        if (!$page->isAccessible() || !isset(self::PAGES[$page->pageId])) {
            return;
        }
        $table = self::PAGES[$page->pageId];
        $folder = $this->catalog->folder($table);
        $user = $GLOBALS['BE_USER'];
        $message = 'Organiza los componentes en Contenido principal. Las fichas que se muestran provienen de Registros.';
        if ($user->check('modules', 'records') && $user->check('tables_select', $table) && $user->isInWebMount($folder)) {
            $uri = htmlspecialchars((string)$this->uris->buildUriFromRoute('records', ['id' => $folder]), ENT_QUOTES, 'UTF-8');
            $message .= ' <a href="' . $uri . '">Abrir catálogo en Registros</a>.';
        }
        $event->addHeaderContent('<p class="alert alert-info">' . $message . '</p>');
    }
}
