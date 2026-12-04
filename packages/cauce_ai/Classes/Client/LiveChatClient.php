<?php

declare(strict_types=1);

namespace Cauce\Ai\Client;

/**
 * Cliente HTTP del endpoint documentado. No se invoca mientras el modo sea simulado.
 */
final class LiveChatClient
{
    public function __construct(
        private readonly HttpPoster $poster,
        private readonly string $apiKey,
        private readonly string $baseUrl = 'https://api.meta.ai/v1',
    ) {}

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function post(array $payload): array
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
        $attempt = 0;
        while (true) {
            $attempt++;
            $response = $this->poster->post($this->baseUrl . '/chat/completions', $headers, $body, 30);
            if ($response['status'] >= 200 && $response['status'] < 300) {
                $decoded = json_decode($response['body'], true);
                if (!is_array($decoded)) {
                    throw new \RuntimeException('La respuesta del proveedor no es JSON');
                }
                return $decoded;
            }
            if ($attempt === 1 && in_array($response['status'], [429, 503], true)) {
                continue;
            }
            throw new \RuntimeException('El proveedor respondió HTTP ' . $response['status']);
        }
    }
}
