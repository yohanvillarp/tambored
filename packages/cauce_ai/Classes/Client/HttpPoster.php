<?php

declare(strict_types=1);

namespace Cauce\Ai\Client;

interface HttpPoster
{
    /**
     * @param array<string, string> $headers
     * @return array{status: int, body: string}
     */
    public function post(string $url, array $headers, string $body, int $timeoutSeconds): array;
}
