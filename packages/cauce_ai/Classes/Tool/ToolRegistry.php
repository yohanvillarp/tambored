<?php

declare(strict_types=1);

namespace Cauce\Ai\Tool;

final class ToolRegistry
{
    /** @var array<string, Tool> */
    private array $tools = [];

    /**
     * @param iterable<Tool> $tools
     */
    public function __construct(iterable $tools = [])
    {
        foreach ($tools as $tool) {
            $this->tools[$tool->name()] = $tool;
        }
    }

    /**
     * @param array<string, mixed> $arguments
     * @return list<string>
     */
    public function execute(string $name, array $arguments): array
    {
        $tool = $this->tools[$name] ?? null;
        if ($tool === null) {
            throw new \InvalidArgumentException('Herramienta no registrada: ' . $name);
        }
        return $tool->execute($arguments);
    }
}
