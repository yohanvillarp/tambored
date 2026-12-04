<?php

declare(strict_types=1);

namespace Cauce\Ai\Client;

/**
 * Respuestas locales marcadas. No abre una conexión con Meta.
 */
final class SimulatedModelClient
{
    private const MARK = 'SIMULATED: respuesta generada localmente, sin llamada a Meta Model API.';

    /**
     * @param array<string, mixed> $userData
     * @return array<string, mixed>
     */
    public function complete(string $operation, array $userData): array
    {
        $scope = ($userData['scope'] ?? '') === 'ambiente' ? 'ambiente' : 'participacion';
        return match ($operation) {
            'image.classify' => [
                'is_valid_urban_incident' => true,
                'category' => $scope === 'ambiente' ? 'residuos' : 'bache',
                'scope' => $scope,
                'suggested_department' => $scope === 'ambiente' ? 'limpieza' : 'obras',
                'suggested_title' => $scope === 'ambiente' ? 'Residuos en el espacio público' : 'Posible bache en la calzada',
                'suggested_description' => 'Propuesta simulada a partir de la imagen. Una persona debe confirmarla.',
                'severity_proposal' => 'media',
                'confidence' => 0.5,
                'privacy_warning' => false,
                'visual_evidence_notes' => [self::MARK],
            ],
            'document.extract' => [
                'document_title' => 'Documento simulado',
                'plain_language_summary' => self::MARK,
                'citations' => [
                    ['page' => 1, 'quote' => 'Cita simulada, no extraída de un archivo real.'],
                ],
            ],
            'audio.transcribe' => [
                'transcript' => self::MARK,
                'language' => 'es',
            ],
            'image.segment' => [
                'prompt' => is_string($userData['prompt'] ?? null) ? $userData['prompt'] : 'incidencia',
                'boxes' => [
                    ['x' => 0.1, 'y' => 0.1, 'width' => 0.2, 'height' => 0.2],
                ],
                'physical_measurement' => false,
            ],
            'image.generate' => [
                'alt' => self::MARK,
                'simulated' => true,
            ],
            'communique.draft' => [
                'title' => 'Comunicado ' . (is_string($userData['publicCode'] ?? null) ? $userData['publicCode'] : 'sin código'),
                'body' => self::MARK . ' Reporte ' . (is_string($userData['publicCode'] ?? null) ? $userData['publicCode'] : '') . '. ' . (is_string($userData['interventionSummary'] ?? null) ? $userData['interventionSummary'] : ''),
            ],
            'tools.call' => [
                'tool' => 'list_categories',
                'arguments' => [],
            ],
            default => throw new \InvalidArgumentException('Operación simulada desconocida: ' . $operation),
        };
    }
}
