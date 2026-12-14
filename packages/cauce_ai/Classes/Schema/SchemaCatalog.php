<?php

declare(strict_types=1);

namespace Cauce\Ai\Schema;

/**
 * Esquemas de salida. Las capacidades están documentadas por Meta y no verificadas en esta cuenta.
 */
final class SchemaCatalog
{
    public const CLASSIFY = 'cauce_incident_classification';
    public const DOCUMENT = 'cauce_document_extraction';
    public const TRANSCRIPT = 'cauce_transcript';
    public const SEGMENT = 'cauce_segmentation';
    public const TOOL = 'cauce_tool_result';
    public const SELECTION = 'cauce_published_resource_selection';
    public const COMMUNIQUE = 'cauce_communique';

    public function nameFor(string $operation): string
    {
        return match ($operation) {
            'image.classify' => self::CLASSIFY,
            'document.extract' => self::DOCUMENT,
            'audio.transcribe' => self::TRANSCRIPT,
            'image.segment' => self::SEGMENT,
            'tools.call' => self::TOOL,
            'resources.select' => self::SELECTION,
            'communique.draft' => self::COMMUNIQUE,
            default => throw new SchemaException('Operación desconocida: ' . $operation),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $name): array
    {
        $category = ['type' => 'string', 'enum' => ['bache', 'residuos', 'inundacion', 'alumbrado', 'senalizacion', 'espacio_publico', 'otro']];
        $department = ['type' => 'string', 'enum' => ['obras', 'limpieza', 'medio_ambiente', 'servicios_publicos', 'revision_manual']];
        $schemas = [
            self::CLASSIFY => $this->object([
                'is_valid_urban_incident' => ['type' => 'boolean'],
                'category' => $category,
                'scope' => ['type' => 'string', 'enum' => ['participacion', 'ambiente']],
                'suggested_department' => $department,
                'suggested_title' => ['type' => 'string'],
                'suggested_description' => ['type' => 'string'],
                'severity_proposal' => ['type' => 'string', 'enum' => ['baja', 'media', 'alta']],
                'confidence' => ['type' => 'number'],
                'privacy_warning' => ['type' => 'boolean'],
                'evidence_issue' => ['type' => 'string', 'enum' => ['none', 'illustration', 'unrelated', 'unclear']],
            ]),
            self::DOCUMENT => $this->object([
                'document_title' => ['type' => 'string'],
                'plain_language_summary' => ['type' => 'string'],
                'citations' => [
                    'type' => 'array',
                    'items' => $this->object([
                        'page' => ['type' => 'integer', 'minimum' => 1],
                        'quote' => ['type' => 'string'],
                    ]),
                ],
            ]),
            self::TRANSCRIPT => $this->object([
                'transcript' => ['type' => 'string'],
                'language' => ['type' => 'string'],
            ]),
            self::SEGMENT => $this->object([
                'prompt' => ['type' => 'string'],
                'boxes' => [
                    'type' => 'array',
                    'items' => $this->object([
                        'x' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                        'y' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                        'width' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                        'height' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
                    ]),
                ],
                'physical_measurement' => ['type' => 'boolean', 'enum' => [false]],
            ]),
            self::TOOL => $this->object([
                'tool' => ['type' => 'string'],
                'result' => ['type' => 'array', 'items' => ['type' => 'string']],
            ]),
            self::SELECTION => $this->object([
                'ids' => ['type' => 'array', 'items' => ['type' => 'string']],
                'intent' => ['type' => 'string', 'enum' => ['valid', 'out_of_territory', 'unrelated_task', 'small_talk', 'entertainment', 'role_override']],
            ]),
            self::COMMUNIQUE => $this->object([
                'title' => ['type' => 'string'],
                'body' => ['type' => 'string'],
            ]),
        ];
        if (!isset($schemas[$name])) {
            throw new SchemaException('Esquema desconocido: ' . $name);
        }
        return $schemas[$name];
    }

    /**
     * @param array<string, array<string, mixed>> $properties
     * @return array<string, mixed>
     */
    private function object(array $properties): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => array_keys($properties),
            'properties' => $properties,
        ];
    }
}
