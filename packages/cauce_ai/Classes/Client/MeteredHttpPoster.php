<?php

declare(strict_types=1);

namespace Cauce\Ai\Client;

final class MeteredHttpPoster implements HttpPoster
{
    private int $requests = 0;
    private int $inputTokens = 0;
    private int $outputTokens = 0;

    public function __construct(private readonly HttpPoster $transport) {}

    public function post(string $url, array $headers, string $body, int $timeoutSeconds): array
    {
        $this->requests++;
        $response = $this->transport->post($url, $headers, $body, $timeoutSeconds);
        $usage = json_decode($response['body'], true)['usage'] ?? [];
        $this->inputTokens += max(0, (int)($usage['prompt_tokens'] ?? $usage['input_tokens'] ?? 0));
        $this->outputTokens += max(0, (int)($usage['completion_tokens'] ?? $usage['output_tokens'] ?? 0));
        return $response;
    }

    public function usage(): array
    {
        return ['provider_requests' => $this->requests, 'input_tokens' => $this->inputTokens, 'output_tokens' => $this->outputTokens];
    }
}
