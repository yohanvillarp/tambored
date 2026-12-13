<?php

declare(strict_types=1);

namespace Cauce\Ai\Editorial;

use Cauce\Ai\Client\HttpPoster;

final class OpenAiEditorialClient
{
    private const URL = 'https://api.openai.com/v1/responses';

    public function __construct(private readonly HttpPoster $http) {}

    public function generate(string $key, string $model, string $operation, string $table, string $text): array
    {
        $request = [
            'model' => $model,
            'store' => false,
            'max_output_tokens' => 900,
            'instructions' => EditorialProfile::instructions($operation, $table),
            'input' => $text,
            'text' => ['format' => [
                'type' => 'json_schema',
                'name' => 'cauce_editorial_proposal',
                'strict' => true,
                'schema' => EditorialProfile::SCHEMA,
            ]],
        ];
        $response = $this->http->post(self::URL, [
            'Authorization' => 'Bearer ' . $key,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ], json_encode($request, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 30);
        if ($response['status'] !== 200 || strlen($response['body']) > 100_000) {
            throw new \RuntimeException('provider_unavailable');
        }
        $body = json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
        if (($body['status'] ?? null) !== 'completed' || !is_array($body['output'] ?? null)) {
            throw new \RuntimeException('provider_incomplete');
        }
        $texts = [];
        foreach ($body['output'] as $item) {
            if (($item['type'] ?? null) !== 'message' || ($item['role'] ?? null) !== 'assistant') {
                continue;
            }
            foreach ($item['content'] ?? [] as $entry) {
                if (($entry['type'] ?? null) === 'refusal') {
                    throw new \RuntimeException('proposal_refused');
                }
                if (($entry['type'] ?? null) === 'output_text' && is_string($entry['text'] ?? null)) {
                    $texts[] = $entry['text'];
                }
            }
        }
        $proposal = count($texts) === 1 ? json_decode($texts[0], true, flags: JSON_THROW_ON_ERROR) : null;
        if (!is_array($proposal) || count($proposal) !== 2 || !is_string($proposal['proposal'] ?? null)
            || !is_array($proposal['observations'] ?? null) || !array_is_list($proposal['observations'])
            || count($proposal['observations']) > 8
        ) {
            throw new \RuntimeException('invalid_proposal');
        }
        return [
            'proposal' => self::plainText($proposal['proposal'], 4000),
            'observations' => array_map(static function (mixed $observation): string {
                if (!is_string($observation)) {
                    throw new \RuntimeException('invalid_proposal');
                }
                return self::plainText($observation, 500);
            }, $proposal['observations']),
            'inputTokens' => min(100_000, max(0, (int)($body['usage']['input_tokens'] ?? 0))),
            'outputTokens' => min(100_000, max(0, (int)($body['usage']['output_tokens'] ?? 0))),
        ];
    }

    private static function plainText(string $value, int $limit): string
    {
        $value = trim($value);
        if ($value === '' || strip_tags($value) !== $value || mb_strlen($value) > $limit || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value)) {
            throw new \RuntimeException('invalid_proposal');
        }
        return $value;
    }
}
