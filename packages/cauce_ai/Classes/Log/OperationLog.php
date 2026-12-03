<?php

declare(strict_types=1);

namespace Cauce\Ai\Log;

interface OperationLog
{
    /**
     * @return array<string, mixed>|null
     */
    public function findValidated(string $operation, string $hash): ?array;

    public function countToday(): int;

    /**
     * @param array<string, mixed> $record
     */
    public function append(array $record): int;
}
