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
        $body = (new MetaHttpClient($this->poster, $this->apiKey, $this->baseUrl))
            ->post('/chat/completions', $payload, 'application/json');
        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('La respuesta del proveedor no es JSON');
        }
        return $decoded;
    }
}
