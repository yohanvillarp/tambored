<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

final class AiMode
{
    public function isLive(): bool
    {
        return getenv('CAUCE_AI_MODE') === 'live';
    }

    public function hasKey(): bool
    {
        $key = getenv('CAUCE_META_API_KEY');
        return is_string($key) && $key !== '';
    }

    public function dailyLimit(): int
    {
        $value = getenv('CAUCE_AI_DAILY_LIMIT');
        if (is_string($value) && ctype_digit($value) && (int)$value > 0) {
            return (int)$value;
        }
        return 200;
    }

    public function name(): string
    {
        return $this->isLive() ? 'live' : 'simulated';
    }
}
