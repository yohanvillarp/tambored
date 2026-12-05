<?php

declare(strict_types=1);

namespace Cauce\Ai\Client;

final class PostcardGeneration
{
    public const MODEL = 'muse-image-1.0';

    public function __construct(private readonly MetaHttpClient $client) {}

    public function generate(string $prompt): string
    {
        $response = json_decode($this->client->post('/images/generations', [
            'model' => self::MODEL, 'prompt' => $prompt, 'n' => 1, 'size' => '1536x1024',
            'response_format' => 'b64_json', 'output_format' => 'jpeg',
            'tool_enablement' => ['enable_web_search' => false, 'enable_image_search' => false, 'enable_shell' => false],
        ], 'application/json'), true);
        $image = $response['data'][0]['b64_json'] ?? null;
        if (!is_string($image) || $image === '') {
            throw new \RuntimeException('invalid_generated_image');
        }
        return $image;
    }
}
