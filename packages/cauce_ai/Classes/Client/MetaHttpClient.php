<?php

declare(strict_types=1);

namespace Cauce\Ai\Client;

final class MetaHttpClient
{
    public function __construct(
        private readonly HttpPoster $poster,
        private readonly string $apiKey,
        private readonly string $baseUrl = 'https://api.meta.ai/v1',
    ) {}

    /** @param array<string, mixed> $payload */
    public function post(string $path, array $payload, string $accept): string
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $this->postBody($path, $body, 'application/json', $accept);
    }

    public function postBody(string $path, string $body, string $contentType, string $accept): string
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => $contentType,
            'Accept' => $accept,
        ];
        $response = $this->poster->post($this->baseUrl . $path, $headers, $body, 30);
        if (in_array($response['status'], [429, 503], true)) {
            $response = $this->poster->post($this->baseUrl . $path, $headers, $body, 30);
        }
        if ($response['status'] < 200 || $response['status'] >= 300) {
            throw new \RuntimeException('El proveedor respondió HTTP ' . $response['status']);
        }
        return $response['body'];
    }
}
