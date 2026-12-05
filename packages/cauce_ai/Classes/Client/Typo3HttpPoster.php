<?php

declare(strict_types=1);

namespace Cauce\Ai\Client;

use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Envía la petición al proveedor. No registra cabeceras ni el cuerpo.
 */
final class Typo3HttpPoster implements HttpPoster
{
    public function __construct(private readonly RequestFactory $requests) {}

    public function post(string $url, array $headers, string $body, int $timeoutSeconds): array
    {
        try {
            $response = $this->requests->request($url, 'POST', [
                'headers' => $headers,
                'body' => $body,
                'timeout' => $timeoutSeconds,
                'http_errors' => false,
                'allow_redirects' => false,
            ]);
        } catch (\Throwable) {
            throw new \RuntimeException('No se pudo contactar al proveedor');
        }
        return [
            'status' => $response->getStatusCode(),
            'body' => (string)$response->getBody(),
        ];
    }
}
