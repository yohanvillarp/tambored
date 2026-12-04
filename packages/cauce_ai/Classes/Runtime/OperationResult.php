<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

final class OperationResult
{
    /**
     * @param array<string, mixed>|null $proposal
     */
    private function __construct(
        public readonly string $mode,
        public readonly bool $accountVerified,
        public readonly bool $fallback,
        public readonly bool $cached,
        public readonly int $operationUid,
        public readonly ?array $proposal,
        public readonly string $reason,
    ) {}

    /**
     * @param array<string, mixed> $proposal
     */
    public static function proposal(string $mode, int $uid, array $proposal, bool $cached = false, bool $accountVerified = false): self
    {
        return new self($mode, $accountVerified, false, $cached, $uid, $proposal, '');
    }

    public static function fallback(string $mode, int $uid, string $reason): self
    {
        return new self($mode, false, true, false, $uid, null, $reason);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'accountVerified' => $this->accountVerified,
            'fallback' => $this->fallback,
            'cached' => $this->cached,
            'operationUid' => $this->operationUid,
            'proposal' => $this->proposal,
            'reason' => $this->reason,
        ];
    }
}
