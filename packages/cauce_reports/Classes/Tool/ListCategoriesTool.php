<?php

declare(strict_types=1);

namespace Cauce\Reports\Tool;

use Cauce\Ai\Tool\Tool;
use Cauce\Reports\Domain\CatalogDefinition;

final class ListCategoriesTool implements Tool
{
    public function name(): string
    {
        return 'list_categories';
    }

    public function execute(array $arguments): array
    {
        return array_column(CatalogDefinition::categories(), 'identifier');
    }
}
