<?php

declare(strict_types=1);

namespace Cauce\Ai\Schema;

/**
 * Valida el subconjunto de JSON Schema que usan los contratos de Cauce.
 */
final class SchemaValidator
{
    /**
     * @param array<string, mixed> $schema
     */
    public function validate(array $schema, mixed $value, string $path = '$'): void
    {
        $type = $schema['type'] ?? null;
        if (is_array($type)) {
            foreach ($type as $candidate) {
                if ($candidate === 'null' && $value === null) {
                    return;
                }
                if (is_string($candidate) && $candidate !== 'null' && $this->matchesType($candidate, $value)) {
                    $this->validate(array_merge($schema, ['type' => $candidate]), $value, $path);
                    return;
                }
            }
            throw new SchemaException($path . ' no cumple el tipo');
        }
        if (!is_string($type) || !$this->matchesType($type, $value)) {
            throw new SchemaException($path . ' tiene un tipo distinto al esquema');
        }
        if ($type === 'object') {
            if (!is_array($value) || array_is_list($value)) {
                throw new SchemaException($path . ' debe ser un objeto');
            }
            $properties = $schema['properties'] ?? [];
            if (($schema['additionalProperties'] ?? true) === false) {
                foreach (array_keys($value) as $key) {
                    if (!isset($properties[$key])) {
                        throw new SchemaException($path . '.' . $key . ' no está permitido');
                    }
                }
            }
            foreach ($schema['required'] ?? [] as $required) {
                if (!array_key_exists($required, $value)) {
                    throw new SchemaException($path . '.' . $required . ' es obligatorio');
                }
            }
            foreach ($properties as $name => $propertySchema) {
                if (array_key_exists($name, $value)) {
                    $this->validate($propertySchema, $value[$name], $path . '.' . $name);
                }
            }
        }
        if ($type === 'array') {
            if (!is_array($value) || !array_is_list($value)) {
                throw new SchemaException($path . ' debe ser una lista');
            }
            if (isset($schema['items']) && is_array($schema['items'])) {
                foreach ($value as $index => $item) {
                    $this->validate($schema['items'], $item, $path . '[' . $index . ']');
                }
            }
        }
        if (isset($schema['enum']) && !in_array($value, $schema['enum'], true)) {
            throw new SchemaException($path . ' está fuera del enumerado');
        }
        if (in_array($type, ['number', 'integer'], true) && (!is_finite((float)$value)
            || (isset($schema['minimum']) && $value < $schema['minimum'])
            || (isset($schema['maximum']) && $value > $schema['maximum']))) {
            throw new SchemaException($path . ' está fuera del rango');
        }
    }

    private function matchesType(string $type, mixed $value): bool
    {
        return match ($type) {
            'object' => is_array($value) && !array_is_list($value),
            'array' => is_array($value) && array_is_list($value),
            'string' => is_string($value),
            'boolean' => is_bool($value),
            'number' => is_int($value) || is_float($value),
            'integer' => is_int($value) || (is_float($value) && is_finite($value) && floor($value) === $value),
            'null' => $value === null,
            default => false,
        };
    }
}
