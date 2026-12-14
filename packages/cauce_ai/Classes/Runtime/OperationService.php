<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

use Cauce\Ai\Client\ChatCompletion;
use Cauce\Ai\Client\HttpPoster;
use Cauce\Ai\Client\LiveChatClient;
use Cauce\Ai\Client\MetaHttpClient;
use Cauce\Ai\Client\MeteredHttpPoster;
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
    ) {}

    /**
     * @param array<string, mixed> $userData
     */
    public function run(string $operation, array $userData, string $subjectTable = '', int $subjectUid = 0, bool $cacheOnly = false): OperationResult
    {
        $modeName = $this->mode->name();
        if ($modeName === 'disabled') {
            return OperationResult::fallback('disabled', 0, 'provider_disabled');
        }
        try {
            $schemaName = $this->schemas->nameFor($operation);
        } catch (SchemaException $exception) {
            return $this->storeFallback($modeName, $operation, '', $userData, $exception->getMessage(), $subjectTable, $subjectUid);
        }
        // Separate cached results from earlier parsers and prompts.
        $cacheOperation = match ($operation) {
            'image.segment' => $operation . '|v2|' . $modeName,
            'image.classify' => $operation . '|v4|' . $modeName,
            'communique.draft' => $operation . '|positioning-v1|' . $modeName,
            'resources.select' => $operation . '|intent-v2|' . $modeName,
            'audio.transcribe', 'document.extract', 'tools.call' => $operation . '|live-v1|' . $modeName,
            default => $operation,
        };
        $input = $cacheOperation . '|' . json_encode($this->hashable($userData), JSON_THROW_ON_ERROR);
        $hash = $operation === 'resources.select'
            ? hash_hmac('sha256', $input, (string)($GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey'] ?? ''))
            : hash('sha256', $input);
        if ($this->mode->isLive() && !$this->mode->hasKey()) {
            return OperationResult::fallback('live', 0, 'missing_key');
        }
        $cached = $this->log->findValidated($operation, $hash);
        if (is_array($cached) && is_string($cached['response_json'] ?? null)) {
            $payload = json_decode($cached['response_json'], true);
            $cachedLive = ($cached['run_mode'] ?? '') === 'live';
            if (is_array($payload) && ($modeName === 'live') === $cachedLive
                && ($operation !== 'resources.select' || self::validSelection($payload, $userData))) {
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
            return OperationResult::fallback($modeName, 0, 'daily_limit');
        }
        $meter = new MeteredHttpPoster($this->http);
        try {
            $dispatched = $this->dispatch($operation, $userData, $meter);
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
            if ($operation === 'resources.select' && !self::validSelection($payload, $userData)) {
                throw new \RuntimeException('invalid_selection');
            }
            $this->validator->validate($this->schemas->get($schemaName), $payload);
        } catch (\Throwable $exception) {
            $reason = $exception->getMessage();
            if ($operation === 'resources.select' && $reason !== 'invalid_selection') {
                $reason = preg_match('/^El proveedor respondió HTTP ([1-5][0-9]{2})$/D', $reason, $status)
                    ? 'provider_http_' . $status[1]
                    : match ($reason) {
                        'No se pudo contactar al proveedor' => 'provider_transport',
                        'La respuesta se cortó antes de completarse' => 'provider_output_limit',
                        default => 'provider_or_schema_error',
                    };
            }
            return $this->storeFallback($modeName, $operation, $schemaName, $userData, $reason, $subjectTable, $subjectUid, $hash, $meter->usage());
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
        ] + $meter->usage());
        return OperationResult::proposal($modeName, $uid, $payload, false, $modeName === 'live');
    }

    private static function validSelection(array $payload, array $userData): bool
    {
        $ids = $payload['ids'] ?? null;
        if (array_keys($payload) !== ['ids'] || !is_array($ids) || !array_is_list($ids) || count($ids) > 4) {
            return false;
        }
        $allowed = array_column($userData['candidates'] ?? [], 'id');
        $seen = [];
        foreach ($ids as $id) {
            if (!is_string($id) || !in_array($id, $allowed, true) || isset($seen[$id])) {
                return false;
            }
            $seen[$id] = true;
        }
        return true;
    }

    /**
     * @param array<string, mixed> $userData
     * @return array{payload: array<string, mixed>, live: bool}
     */
    private function dispatch(string $operation, array $userData, HttpPoster $http): array
    {
        if (!$this->mode->isLive()) {
            return ['payload' => $this->simulated->complete($operation, $userData), 'live' => false];
        }
        $key = $this->mode->key();
        $client = new MetaHttpClient($http, $key);
        $payload = match ($operation) {
            'image.segment' => (new SamSegmentation($client))->segment(
                is_string($userData['prompt'] ?? null) ? $userData['prompt'] : 'incidencia',
                is_string($userData['imageBase64'] ?? null) ? $userData['imageBase64'] : '',
            ),
            'audio.transcribe' => (new VoiceTranscription($client))->transcribe(base64_decode($userData['wavBase64'] ?? '', true) ?: ''),
            'tools.call' => (new ToolSelection(new LiveChatClient($http, $key)))->select(
                $userData['query'] ?? 'Consulta las categorías de reportes.', $userData['procedures'] ?? null,
            ),
            default => (new ChatCompletion($http, $this->schemas, $key))->complete($operation, $userData),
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
        array $usage = [],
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
        ] + $usage);
        return OperationResult::fallback($mode, $uid, $reason);
    }

    private function modelFor(string $operation): string
    {
        return match ($operation) {
            'audio.transcribe' => 'muse-voice-transcribe-1.0',
            'image.segment' => SamSegmentation::MODEL,
            default => 'muse-spark-1.3',
        };
    }
}
