<?php

declare(strict_types=1);

namespace Cauce\Ai\Editorial;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\RteCKEditor\Form\Element\Event\AfterPrepareConfigurationForEditorEvent;

#[AsEventListener]
final class EditorialRichText
{
    public function __construct(private readonly EditorialAssistant $assistant) {}

    public function __invoke(AfterPrepareConfigurationForEditorEvent $event): void
    {
        $data = $event->getData();
        if ($this->assistant->mode() !== 'live'
            || !in_array($data['fieldName'] ?? '', EditorialProfile::FIELDS[$data['tableName'] ?? ''] ?? [], true)
        ) {
            return;
        }
        $configuration = $event->getConfiguration();
        $configuration['importModules'][] = '@cauce/ai/editorial-rte.js';
        $event->setConfiguration($configuration);
    }
}
