<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Ai\Runtime\GeneratedImages;
use Cauce\Ai\Runtime\OperationService;

final class PortalAssistance
{
    private const STYLES = [
        'watercolor' => 'acuarela',
        'illustration' => 'ilustración editorial',
        'retro' => 'cartel turístico retro',
    ];
    private const PORTALS = ['cauce', 'tambopata', 'participa', 'transparencia', 'servicios', 'turismo', 'ambiente'];

    public function __construct(
        private readonly OperationService $operations,
        private readonly ReportWorkflow $workflow,
        private readonly GeneratedImages $images,
    ) {}

    public function guide(mixed $query): array
    {
        $query = is_string($query) ? trim($query) : '';
        if ($query === '' || mb_strlen($query) > 400) {
            throw new WorkflowException('invalid_query');
        }
        $catalog = array_slice($this->workflow->procedures(), 0, 100);
        $candidates = array_map(static fn (array $row): array => [
            'identifier' => $row['identifier'], 'heading' => $row['heading'], 'keywords' => $row['keywords'],
        ], $catalog);
        $result = $this->operations->run('tools.call', ['query' => $query, 'procedures' => $candidates])->toArray();
        if ($result['fallback']) {
            return $result;
        }
        $selected = $result['proposal']['result'][0] ?? null;
        foreach ($catalog as $row) {
            if ($row['identifier'] === $selected) {
                $result['proposal'] = [
                    'identifier' => $row['identifier'],
                    'summary' => $row['heading'],
                    'blocks' => $this->guideBlocks($row['blocks']),
                    'disclaimer' => $row['disclaimer'] ?: 'Orientación general. Confirma la información con la entidad competente.',
                ];
                return $result;
            }
        }
        return $this->unavailable($result, 'no_matching_procedure');
    }

    public function postcard(mixed $identifier, mixed $style): array
    {
        if (!is_string($identifier) || !preg_match('/\A[a-z0-9-]{1,80}\z/', $identifier)
            || !is_string($style) || !isset(self::STYLES[$style])) {
            throw new WorkflowException('invalid_postcard_request');
        }
        foreach ($this->workflow->attractions() as $attraction) {
            if ($attraction['id'] !== $identifier) {
                continue;
            }
            $result = $this->operations->run('image.generate', [
                'attraction' => $identifier,
                'style' => $style,
                'alt' => 'Postal generada por IA inspirada en ' . $attraction['name'],
                'prompt' => 'Crea una postal ilustrada horizontal en estilo ' . self::STYLES[$style]
                    . ' inspirada en ' . $attraction['name']
                    . ', Madre de Dios, Perú. Usa esta ficha solo como contexto: ' . mb_substr($attraction['note'], 0, 400)
                    . '. No incluyas texto, logotipos, personas identificables ni representación documental.',
            ])->toArray();
            if ($result['fallback']) {
                return $result;
            }
            $proposal = $result['proposal'];
            $image = $proposal['simulated'] ? null : $this->images->read($proposal['asset']);
            if (!$proposal['simulated'] && $image === null) {
                return $this->unavailable($result, 'generated_image_unavailable');
            }
            $result['proposal'] = [
                'attraction' => $identifier, 'style' => $style, 'alt' => $proposal['alt'],
                'generatedByAi' => !$proposal['simulated'], 'simulated' => $proposal['simulated'],
                'mime' => $image === null ? null : 'image/jpeg',
                'imageBase64' => $image === null ? null : base64_encode($image),
            ];
            return $result;
        }
        throw new WorkflowException('unknown_attraction');
    }

    private function guideBlocks(array $blocks): array
    {
        $allowed = [];
        foreach ($blocks as $block) {
            $type = $block['type'] ?? null;
            $title = $block['title'] ?? null;
            if (!is_string($title)) {
                continue;
            }
            if (in_array($type, ['checklist', 'steps'], true) && is_array($block['items'] ?? null)) {
                $allowed[] = ['type' => $type, 'title' => $title, 'items' => array_values(array_filter($block['items'], 'is_string'))];
            } elseif ($type === 'portal_redirect' && in_array($block['portal'] ?? null, self::PORTALS, true)
                && is_string($block['body'] ?? null) && is_string($block['label'] ?? null)) {
                $allowed[] = ['type' => $type, 'title' => $title, 'body' => $block['body'], 'portal' => $block['portal'], 'label' => $block['label']];
            }
        }
        return $allowed;
    }

    private function unavailable(array $result, string $reason): array
    {
        return array_replace($result, ['fallback' => true, 'cached' => false, 'accountVerified' => false, 'proposal' => null, 'reason' => $reason]);
    }
}
