<?php

declare(strict_types=1);

namespace Cauce\Ai\Editorial;

use Cauce\Ai\Runtime\AiMode;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Locking\LockFactory;

final class EditorialAssistant
{
    private const LEDGER = 'tx_cauceai_editorial_usage';

    public function __construct(
        private readonly OpenAiEditorialClient $client,
        private readonly ConnectionPool $connections,
        private readonly LockFactory $locks,
        AiMode $environment,
    ) {}

    public function mode(): string
    {
        $mode = getenv('CAUCE_EDITORIAL_AI_MODE');
        if ($mode === 'test' && !\TYPO3\CMS\Core\Core\Environment::getContext()->isProduction()) {
            return 'test';
        }
        return $mode === 'live' && trim((string)getenv('CAUCE_OPENAI_API_KEY')) !== '' && $this->model() !== ''
            ? 'live'
            : 'disabled';
    }

    public function propose(int $author, string $operation, string $table, string $text): array
    {
        $mode = $this->mode();
        if ($mode === 'disabled') {
            throw new \DomainException('disabled');
        }
        if (!isset(EditorialProfile::OPERATIONS[$operation]) || $text === '' || !mb_check_encoding($text, 'UTF-8')
            || mb_strlen($text) > 3000 || strlen($text) > 12_000
        ) {
            throw new \DomainException('invalid_input');
        }
        if (preg_match('/[\w.+-]+@[\w.-]+\.[a-z]{2,}|(?<!\d)(?:\+?51[\s-]*)?9(?:[\s-]?\d){8}(?!\d)|\b(?:DNI|CE|pasaporte)\s*[:#-]?\s*\d{6,}/iu', $text)) {
            throw new \DomainException('private_input');
        }
        $model = $mode === 'test' ? 'fixture' : $this->model();
        $uid = $this->reserve($mode, $author, $operation, $model);
        $connection = $this->connections->getConnectionForTable(self::LEDGER);
        try {
            $result = $mode === 'test'
                ? ['proposal' => $text, 'observations' => ['Respuesta de prueba local. El texto no se envió a ningún proveedor.'], 'inputTokens' => 0, 'outputTokens' => 0]
                : $this->client->generate(trim((string)getenv('CAUCE_OPENAI_API_KEY')), $model, $operation, $table, $text);
            $connection->update(self::LEDGER, [
                'outcome' => 'completed', 'input_tokens' => $result['inputTokens'], 'output_tokens' => $result['outputTokens'],
            ], ['uid' => $uid]);
        } catch (\Throwable) {
            $connection->update(self::LEDGER, ['outcome' => 'failed'], ['uid' => $uid]);
            throw new \RuntimeException('provider_unavailable');
        }

        return ['mode' => $mode, 'proposal' => $result['proposal'], 'observations' => $result['observations']];
    }

    private function model(): string
    {
        $model = trim((string)getenv('CAUCE_OPENAI_MODEL'));
        return preg_match('/^[a-z0-9][a-z0-9._-]{0,99}$/i', $model) ? $model : '';
    }

    private function reserve(string $mode, int $author, string $operation, string $model): int
    {
        $lock = $this->locks->createLocker('cauce:editorial-ai:budget');
        if (!$lock->acquire()) {
            throw new \DomainException('limit');
        }
        try {
            $connection = $this->connections->getConnectionForTable(self::LEDGER);
            $day = intdiv(time(), 86400) * 86400;
            $filter = ' FROM ' . self::LEDGER . ' WHERE mode = ? AND created_at >= ?';
            $daily = max(1, min(200, (int)(getenv('CAUCE_OPENAI_DAILY_REQUESTS') ?: 25)));
            if ((int)$connection->fetchOne('SELECT COUNT(*)' . $filter, [$mode, $day]) >= $daily
                || (int)$connection->fetchOne('SELECT COUNT(*)' . $filter . ' AND author_uid = ?', [$mode, $day, $author]) >= 12
                || (int)$connection->fetchOne('SELECT COUNT(*)' . $filter . ' AND author_uid = ? AND operation = ?', [$mode, $day, $author, $operation]) >= 5
            ) {
                throw new \DomainException('limit');
            }
            $connection->insert(self::LEDGER, [
                'author_uid' => $author, 'created_at' => time(), 'provider' => 'openai',
                'model' => $model, 'mode' => $mode, 'operation' => $operation,
            ]);
            return (int)$connection->lastInsertId();
        } finally {
            $lock->release();
        }
    }
}
