<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

use Cauce\Ai\Client\ChatCompletion;
use Cauce\Ai\Client\HttpPoster;
use Cauce\Ai\Client\MetaHttpClient;
use Cauce\Ai\Client\SamSegmentation;
use Cauce\Ai\Client\SimulatedModelClient;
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
    ) {}

    /**
     * @param array<string, mixed> $userData
     */
    public function run(string $operation, array $userData, string $subjectTable = '', int $subjectUid = 0): OperationResult
    {
        $modeName = $this->mode->name();
        try {
            $schemaName = $this->schemas->nameFor($operation);
        } catch (SchemaException $exception) {
            return $this->storeFallback($modeName, $operation, '', $userData, $exception->getMessage(), $subjectTable, $subjectUid);
        }
        if ($operation === 'image.segment' && !isset($userData['imageSha256']) && is_string($userData['imageBase64'] ?? null)) {
            $userData['imageSha256'] = hash('sha256', $userData['imageBase64']);
        }
        // Earlier caches used a different segmentation parser and photo relevance prompt.
        $cacheOperation = match ($operation) {
            'image.segment' => $operation . '|v2|' . $modeName,
            'image.classify' => $operation . '|v3|' . $modeName,
            default => $operation,
        };
        $hash = hash('sha256', $cacheOperation . '|' . json_encode($this->hashable($userData), JSON_THROW_ON_ERROR));
        if ($operation === 'image.segment' && $this->mode->isLive() && !$this->mode->hasKey()) {
            return $this->storeFallback('simulated', $operation, $schemaName, $userData, 'missing_key', $subjectTable, $subjectUid, $hash);
        }
        $cached = $this->log->findValidated($operation, $hash);
        if (is_array($cached) && is_string($cached['response_json'] ?? null)) {
            $payload = json_decode($cached['response_json'], true);
            $cachedLive = ($cached['run_mode'] ?? '') === 'live';
            if (is_array($payload) && ($modeName === 'live') === $cachedLive) {
                return OperationResult::proposal(
                    $modeName,
                    (int)$cached['uid'],
                    $payload,
                    true,
                    $cachedLive,
                );
            }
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
        $chat = in_array($operation, ['image.classify', 'document.extract', 'communique.draft'], true);
        $segmentation = $operation === 'image.segment';
        if (!$this->mode->isLive() || (!$chat && !$segmentation)) {
            return ['payload' => $this->simulated->complete($operation, $userData), 'live' => false];
        }
        if (!$this->mode->hasKey()) {
            throw new \RuntimeException('missing_key');
        }
        if ($segmentation) {
            $client = new SamSegmentation(new MetaHttpClient($this->http, $this->mode->key()));
            $payload = $client->segment(
                is_string($userData['prompt'] ?? null) ? $userData['prompt'] : 'incidencia',
                is_string($userData['imageBase64'] ?? null) ? $userData['imageBase64'] : '',
            );
        } else {
            $payload = (new ChatCompletion($this->http, $this->schemas, $this->mode->key()))->complete($operation, $userData);
        }
        return ['payload' => $payload, 'live' => true];
    }

    /**
     * @param array<string, mixed> $userData
     * @return array<string, mixed>
     */
    private function hashable(array $userData): array
    {
        unset($userData['imageBase64'], $userData['audioBase64']);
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
