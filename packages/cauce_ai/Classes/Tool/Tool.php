<?php

declare(strict_types=1);

namespace Cauce\Ai\Tool;

interface Tool
{
    public function name(): string;

    /**
     * @param array<string, mixed> $arguments
     * @return list<string>
     */
    public function execute(array $arguments): array;
}
