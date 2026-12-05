<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

use Cauce\Ai\Client\ChatCompletion;
use Cauce\Ai\Client\HttpPoster;
use Cauce\Ai\Client\LiveChatClient;
use Cauce\Ai\Client\MetaHttpClient;
use Cauce\Ai\Client\PostcardGeneration;
use Cauce\Ai\Client\SamSegmentation;
use Cauce\Ai\Client\SimulatedModelClient;
use Cauce\Ai\Client\ToolSelection;
use Cauce\Ai\Client\VoiceTranscription;
use Cauce\Ai\Log\OperationLog;
use Cauce\Ai\Schema\SchemaCatalog;
use Cauce\Ai\Schema\SchemaException;
use Cauce\Ai\Tool\ToolRegistry;

final class OperationService
{
    public function __construct(
        private readonly AiMode $mode,
        private readonly SimulatedModelClient $simulated,
        private readonly SchemaCatalog $schemas,
        private readonly SchemaValidatorAdapter $validator,
        private readonly ToolRegistry $tools,
        private readonly OperationLog $log,
        private readonly HttpPoster $http,
        private readonly GeneratedImages $generatedImages = new GeneratedImages(),
    ) {}

    /**
     * @param array<string, mixed> $userData
     */
    public function run(string $operation, array $userData, string $subjectTable = '', int $subjectUid = 0, bool $cacheOnly = false): OperationResult
    {
        $modeName = $this->mode->name();
        try {
            $schemaName = $this->schemas->nameFor($operation);
        } catch (SchemaException $exception) {
            return $this->storeFallback($modeName, $operation, '', $userData, $exception->getMessage(), $subjectTable, $subjectUid);
        }
        // Earlier caches used a different segmentation parser and photo relevance prompt.
        $cacheOperation = match ($operation) {
            'image.segment' => $operation . '|v2|' . $modeName,
            'image.classify' => $operation . '|v3|' . $modeName,
            'audio.transcribe', 'document.extract', 'tools.call', 'image.generate' => $operation . '|live-v1|' . $modeName,
            default => $operation,
        };
        $hash = hash('sha256', $cacheOperation . '|' . json_encode($this->hashable($userData), JSON_THROW_ON_ERROR));
        if ($this->mode->isLive() && !$this->mode->hasKey()) {
            if ($cacheOnly) {
                return OperationResult::fallback($modeName, 0, 'missing_key');
            }
            return $this->storeFallback('simulated', $operation, $schemaName, $userData, 'missing_key', $subjectTable, $subjectUid, $hash);
        }
        $cached = $this->log->findValidated($operation, $hash);
        if (is_array($cached) && is_string($cached['response_json'] ?? null)) {
            $payload = json_decode($cached['response_json'], true);
            $cachedLive = ($cached['run_mode'] ?? '') === 'live';
            if (is_array($payload) && ($modeName === 'live') === $cachedLive
                && ($operation !== 'image.generate' || !$cachedLive || $this->generatedImages->read((string)($payload['asset'] ?? '')) !== null)) {
                return OperationResult::proposal(
                    $modeName,
                    (int)$cached['uid'],
                    $payload,
                    true,
                    $cachedLive,
                );
            }
        }
        if ($cacheOnly) {
            return OperationResult::fallback($modeName, 0, 'not_cached');
        }
        if ($this->log->countToday() >= $this->mode->dailyLimit()) {
            return $this->storeFallback($modeName, $operation, $schemaName, $userData, 'daily_limit', $subjectTable, $subjectUid, $hash);
        }
        try {
            $dispatched = $this->dispatch($operation, $userData);
            $raw = $dispatched['payload'];
            if (!$dispatched['live']) {
                $modeName = 'simulated';
            }
            if ($operation === 'tools.call') {
                $toolName = is_string($raw['tool'] ?? null) ? $raw['tool'] : '';
                $arguments = is_array($raw['arguments'] ?? null) ? $raw['arguments'] : [];
                $payload = [
                    'tool' => $toolName,
                    'result' => $this->tools->execute($toolName, $arguments),
                ];
                if ($toolName === 'select_procedure' && $payload['result'] === []) {
                    throw new \RuntimeException('no_matching_procedure');
                }
            } else {
                $payload = $raw;
            }
            $this->validator->validate($this->schemas->get($schemaName), $payload);
        } catch (\Throwable $exception) {
            if ($exception->getMessage() === 'missing_key') {
                $modeName = 'simulated';
            }
            return $this->storeFallback($modeName, $operation, $schemaName, $userData, $exception->getMessage(), $subjectTable, $subjectUid, $hash);
        }
        $uid = $this->log->append([
            'operation' => $operation,
            'model_name' => $this->modelFor($operation),
            'run_mode' => $modeName,
            'status' => 'validated',
            'schema_name' => $schemaName,
            'input_hash' => $hash,
            'response_json' => json_encode($payload, JSON_THROW_ON_ERROR),
            'error_message' => '',
            'subject_table' => $subjectTable,
            'subject_uid' => $subjectUid,
        ]);
        return OperationResult::proposal($modeName, $uid, $payload, false, $modeName === 'live');
    }

    /**
     * @param array<string, mixed> $userData
     * @return array{payload: array<string, mixed>, live: bool}
     */
    private function dispatch(string $operation, array $userData): array
    {
        if (!$this->mode->isLive()) {
            return ['payload' => $this->simulated->complete($operation, $userData), 'live' => false];
        }
        $key = $this->mode->key();
        $client = new MetaHttpClient($this->http, $key);
        $payload = match ($operation) {
            'image.segment' => (new SamSegmentation($client))->segment(
                is_string($userData['prompt'] ?? null) ? $userData['prompt'] : 'incidencia',
                is_string($userData['imageBase64'] ?? null) ? $userData['imageBase64'] : '',
            ),
            'audio.transcribe' => (new VoiceTranscription($client))->transcribe(base64_decode($userData['wavBase64'] ?? '', true) ?: ''),
            'image.generate' => [
                'alt' => $userData['alt'] ?? 'Postal generada por IA',
                'simulated' => false,
                'asset' => $this->generatedImages->store((new PostcardGeneration($client))->generate($userData['prompt'])),
            ],
            'tools.call' => (new ToolSelection(new LiveChatClient($this->http, $key)))->select(
                $userData['query'] ?? 'Consulta las categorías de reportes.', $userData['procedures'] ?? null,
            ),
            default => (new ChatCompletion($this->http, $this->schemas, $key))->complete($operation, $userData),
        };
        return ['payload' => $payload, 'live' => true];
    }

    /**
     * @param array<string, mixed> $userData
     * @return array<string, mixed>
     */
    private function hashable(array $userData): array
    {
        foreach (['imageBase64' => 'imageSha256', 'wavBase64' => 'audioSha256', 'pdfBase64' => 'pdfSha256'] as $raw => $digest) {
            if (!isset($userData[$digest]) && is_string($userData[$raw] ?? null)) {
                $userData[$digest] = hash('sha256', $userData[$raw]);
            }
            unset($userData[$raw]);
        }
        unset($userData['audioBase64']);
        return $userData;
    }

    /**
     * @param array<string, mixed> $userData
     */
    private function storeFallback(
        string $mode,
        string $operation,
        string $schemaName,
        array $userData,
        string $reason,
        string $subjectTable,
        int $subjectUid,
        string $hash = '',
    ): OperationResult {
        if ($hash === '') {
            $hash = hash('sha256', $operation . '|' . json_encode($userData, JSON_THROW_ON_ERROR));
        }
        $uid = $this->log->append([
            'operation' => $operation,
            'model_name' => $this->modelFor($operation),
            'run_mode' => $mode,
            'status' => 'fallback',
            'schema_name' => $schemaName,
            'input_hash' => $hash,
            'response_json' => '',
            'error_message' => $reason,
            'subject_table' => $subjectTable,
            'subject_uid' => $subjectUid,
        ]);
        return OperationResult::fallback($mode, $uid, $reason);
    }

    private function modelFor(string $operation): string
    {
        return match ($operation) {
            'audio.transcribe' => 'muse-voice-transcribe-1.0',
            'image.segment' => SamSegmentation::MODEL,
            'image.generate' => 'muse-image-1.0',
            default => 'muse-spark-1.3',
        };
    }
}
