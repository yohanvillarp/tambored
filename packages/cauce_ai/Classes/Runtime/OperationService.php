<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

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
        $hash = hash('sha256', $operation . '|' . json_encode($userData, JSON_THROW_ON_ERROR));
        $cached = $this->log->findValidated($operation, $hash);
        if (is_array($cached) && is_string($cached['response_json'] ?? null)) {
            $payload = json_decode($cached['response_json'], true);
            if (is_array($payload)) {
                return OperationResult::proposal($modeName, (int)$cached['uid'], $payload, true);
            }
        }
        if ($this->log->countToday() >= $this->mode->dailyLimit()) {
            return $this->storeFallback($modeName, $operation, $schemaName, $userData, 'daily_limit', $subjectTable, $subjectUid, $hash);
        }
        try {
            $raw = $this->dispatch($operation, $userData);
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
        return OperationResult::proposal($modeName, $uid, $payload);
    }

    /**
     * @param array<string, mixed> $userData
     * @return array<string, mixed>
     */
    private function dispatch(string $operation, array $userData): array
    {
        if (!$this->mode->isLive()) {
            return $this->simulated->complete($operation, $userData);
        }
        if (!$this->mode->hasKey()) {
            throw new \RuntimeException('missing_key');
        }
        throw new \RuntimeException('La llamada en vivo todavía no está autorizada');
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
            'image.segment' => 'sam-3.1',
            'image.generate' => 'muse-image-1.0',
            default => 'muse-spark-1.3',
        };
    }
}
