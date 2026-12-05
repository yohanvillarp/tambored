<?php

declare(strict_types=1);

namespace Cauce\Ai\Client;

use GuzzleHttp\Psr7\MultipartStream;

final class VoiceTranscription
{
    public const MODEL = 'muse-voice-transcribe-1.0';

    public function __construct(private readonly MetaHttpClient $client) {}

    public function transcribe(string $wav): array
    {
        if (!str_starts_with($wav, 'RIFF') || substr($wav, 8, 4) !== 'WAVE') {
            throw new \RuntimeException('invalid_audio');
        }
        $parts = new MultipartStream([
            [
                'name' => 'request',
                'contents' => json_encode([
                    'model' => self::MODEL, 'mode' => 'PUSH_TO_TALK',
                    'audioEncoding' => 'WAV', 'languageBias' => ['Spanish'],
                ], JSON_THROW_ON_ERROR),
                'headers' => ['Content-Type' => 'application/json'],
            ],
            ['name' => 'audio', 'contents' => $wav, 'filename' => 'note.wav', 'headers' => ['Content-Type' => 'audio/wav']],
        ]);
        $response = json_decode($this->client->postBody(
            '/asr/transcribe', (string)$parts, 'multipart/form-data; boundary=' . $parts->getBoundary(), 'application/json',
        ), true);
        if (!is_string($response['transcript'] ?? null)) {
            throw new \RuntimeException('invalid_transcription_response');
        }
        return ['transcript' => trim($response['transcript']), 'language' => 'und'];
    }
}
