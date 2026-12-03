<?php

declare(strict_types=1);

namespace Cauce\Ai\Runtime;

use Cauce\Ai\Schema\SchemaValidator;

/**
 * Alias inyectable para no confundir el validador con el catálogo en el contenedor.
 */
final class SchemaValidatorAdapter
{
    public function __construct(private readonly SchemaValidator $validator) {}

    /**
     * @param array<string, mixed> $schema
     */
    public function validate(array $schema, mixed $value): void
    {
        $this->validator->validate($schema, $value);
    }
}
