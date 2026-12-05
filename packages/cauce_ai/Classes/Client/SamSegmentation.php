<?php

declare(strict_types=1);

namespace Cauce\Ai\Client;

final class SamSegmentation
{
    public const MODEL = 'sam-3.1';

    public function __construct(private readonly MetaHttpClient $client) {}

    /** @return array{prompt: string, boxes: list<array{x: float, y: float, width: float, height: float}>, physical_measurement: false} */
    public function segment(string $prompt, string $imageBase64): array
    {
        $prompt = trim($prompt);
        if ($imageBase64 === '' || $prompt === '' || mb_strlen($prompt) > 160 || preg_match('/[<>\r\n]/', $prompt)) {
            throw new \RuntimeException('La segmentación requiere una imagen y una frase corta');
        }

        $stream = $this->client->post('/responses', [
            'model' => self::MODEL,
            'input' => [[
                'type' => 'message',
                'role' => 'user',
                'content' => [
                    ['type' => 'input_text', 'text' => $prompt],
                    ['type' => 'input_image', 'image_url' => 'data:image/jpeg;base64,' . $imageBase64],
                ],
            ]],
            'stream' => true,
            'metadata' => ['mask_encoding' => 'one_bit'],
        ], 'text/event-stream');

        return [
            'prompt' => $prompt,
            'boxes' => $this->boxes($this->completedText($stream)),
            'physical_measurement' => false,
        ];
    }

    private function completedText(string $stream): string
    {
        $text = '';
        $finalText = null;
        foreach (preg_split('/\r?\n/', $stream) as $line) {
            if (!str_starts_with($line, 'data:')) {
                continue;
            }
            $data = trim(substr($line, 5));
            if ($data === '[DONE]') {
                break;
            }
            $event = json_decode($data, true);
            if (!is_array($event) || !is_string($event['type'] ?? null)) {
                throw new \RuntimeException('El proveedor devolvió un evento de segmentación inválido');
            }
            switch ($event['type']) {
                case 'response.output_text.delta':
                    if (!is_string($event['delta'] ?? null)) {
                        throw new \RuntimeException('El proveedor devolvió un fragmento de segmentación inválido');
                    }
                    $text .= $event['delta'];
                    break;
                case 'response.output_text.done':
                    if (!is_string($event['text'] ?? null)) {
                        throw new \RuntimeException('El proveedor devolvió un texto final de segmentación inválido');
                    }
                    $finalText = $event['text'];
                    break;
                case 'response.completed':
                    $completedText = trim($this->responseText($event['response']['output'] ?? []));
                    $finalText = trim($finalText ?? '');
                    return $completedText !== '' ? $completedText : ($finalText !== '' ? $finalText : trim($text));
                case 'error':
                case 'response.failed':
                case 'response.incomplete':
                case 'response.refusal.delta':
                case 'response.refusal.done':
                    throw new \RuntimeException('El proveedor no completó la segmentación');
            }
        }
        throw new \RuntimeException('El proveedor no completó la segmentación');
    }

    private function responseText(array $output): string
    {
        $text = '';
        foreach ($output as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }
            foreach ($item['content'] ?? [] as $part) {
                if (($part['type'] ?? null) === 'refusal') {
                    throw new \RuntimeException('El proveedor no completó la segmentación');
                }
                if (($part['type'] ?? null) === 'output_text') {
                    if (!is_string($part['text'] ?? null)) {
                        throw new \RuntimeException('El proveedor devolvió un texto final de segmentación inválido');
                    }
                    $text .= $part['text'];
                }
            }
        }
        return $text;
    }

    /** @return list<array{x: float, y: float, width: float, height: float}> */
    private function boxes(string $text): array
    {
        if ($text === '') {
            return [];
        }
        if (!str_starts_with($text, '<0f>')) {
            throw new \RuntimeException('El proveedor devolvió un fotograma inválido');
        }

        $boxes = [];
        $offset = strlen('<0f>');
        do {
            $pattern = '/\G\d+<\|box;x1=(\d+);y1=(\d+);x2=(\d+);y2=(\d+);w=(\d+);h=(\d+)\|>'
                . '<\|mask;x=0;y=0;data=\d+,\d+,[~!]/';
            if (!preg_match($pattern, $text, $box, 0, $offset)) {
                throw new \RuntimeException('El proveedor devolvió una caja de segmentación inválida');
            }
            [, $left, $top, $right, $bottom, $width, $height] = array_map('intval', $box);
            if ($left > $right || $top > $bottom || $right >= $width || $bottom >= $height) {
                throw new \RuntimeException('El proveedor devolvió coordenadas fuera de la imagen');
            }
            $boxes[] = [
                'x' => (float)$left / $width,
                'y' => (float)$top / $height,
                // SAM reports inclusive pixel corners.
                'width' => (float)($right - $left + 1) / $width,
                'height' => (float)($bottom - $top + 1) / $height,
            ];

            $maskStart = $offset + strlen($box[0]);
            $maskEnd = strpos($text, '|>', $maskStart);
            if ($maskEnd === false || $maskEnd === $maskStart) {
                throw new \RuntimeException('El proveedor devolvió un registro de segmentación incompleto');
            }
            $offset = $maskEnd + 2;
            if ($offset === strlen($text)) {
                return $boxes;
            }
        } while ($text[$offset++] === ',');

        throw new \RuntimeException('El proveedor devolvió un registro de segmentación inválido');
    }
}
