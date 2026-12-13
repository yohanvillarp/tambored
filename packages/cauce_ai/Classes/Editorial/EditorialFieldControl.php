<?php

declare(strict_types=1);

namespace Cauce\Ai\Editorial;

use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\StringUtility;

final class EditorialFieldControl extends AbstractNode
{
    public function __construct(
        private readonly EditorialAssistant $assistant,
        private readonly EditorialFieldAccess $access,
        private readonly FormProtectionFactory $forms,
        private readonly UriBuilder $uris,
    ) {}

    public function render(): array
    {
        $table = $this->data['tableName'];
        $field = $this->data['fieldName'];
        $uid = (int)($this->data['databaseRow']['uid'] ?? 0);
        $user = $GLOBALS['BE_USER'];
        if ($this->assistant->mode() === 'disabled' || !$this->access->allows($user, $table, $uid, $field)) {
            return [];
        }
        $id = StringUtility::getUniqueId('cauce-editorial-');
        $token = $this->forms->createFromRequest($GLOBALS['TYPO3_REQUEST'])
            ->generateToken('cauceEditorial', 'propose', $table . ':' . $uid . ':' . $field);
        return [
            'iconIdentifier' => 'actions-edit',
            'title' => 'Asistencia editorial',
            'linkAttributes' => ['id' => $id, 'href' => '#'],
            'javaScriptModules' => [
                JavaScriptModuleInstruction::create('@cauce/ai/editorial.js')->instance('#' . $id, [
                    'fieldName' => $this->data['parameterArray']['itemFormElName'],
                    'url' => (string)$this->uris->buildUriFromRoute('ajax_cauce_editorial_propose'),
                    'token' => $token, 'table' => $table, 'uid' => $uid, 'field' => $field,
                    'operations' => EditorialProfile::OPERATIONS,
                    'mode' => $this->assistant->mode(),
                ]),
            ],
        ];
    }
}
