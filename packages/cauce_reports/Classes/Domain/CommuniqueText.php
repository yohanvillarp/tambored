<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

/**
 * El modelo propone el texto. El código y las cifras los pone el servidor.
 */
final class CommuniqueText
{
    /**
     * @param array{publicCode: string, category: string, territory: string, status: string, title: string, interventionSummary: string} $facts
     * @param array<string, mixed> $indicators
     * @return array{title: string, body: string}
     */
    public static function fromProposal(string $title, string $body, array $facts, array $indicators): array
    {
        CommuniqueFacts::assertAllowed($facts);
        $title = trim($title);
        if ($title === '') {
            $title = 'Comunicado ' . $facts['publicCode'];
        }
        $body = trim($body);
        if (!str_contains($body, $facts['publicCode'])) {
            $body = 'Código ' . $facts['publicCode'] . '. ' . $body;
        }
        $sentence = self::indicatorSentence($indicators);
        if (!str_contains($body, $sentence)) {
            $body = rtrim($body) . ' ' . $sentence;
        }
        return ['title' => $title, 'body' => trim($body)];
    }

    /**
     * @param array{publicCode: string, category: string, territory: string, status: string, title: string, interventionSummary: string} $facts
     * @param array<string, mixed> $indicators
     * @return array{title: string, body: string}
     */
    public static function fallback(array $facts, array $indicators): array
    {
        $summary = trim($facts['interventionSummary']);
        $body = sprintf(
            'Cauce informa sobre el reporte de %s con código %s (%s), %s. %s',
            $facts['territory'] !== '' ? $facts['territory'] : 'Tambopata',
            $facts['publicCode'],
            $facts['category'],
            $facts['status'],
            $summary !== '' ? $summary : 'La intervención todavía no tiene resumen.',
        );
        return self::fromProposal('Comunicado ' . $facts['publicCode'], $body, $facts, $indicators);
    }

    /**
     * @param array<string, mixed> $indicators
     */
    public static function indicatorSentence(array $indicators): string
    {
        $counts = is_array($indicators['countsByStatus'] ?? null) ? $indicators['countsByStatus'] : [];
        $public = (int)($indicators['publicTotal'] ?? 0);
        $intervention = (int)($counts[ReportStatus::INTERVENTION] ?? 0);
        $resolved = (int)($counts[ReportStatus::RESOLVED] ?? 0);
        return sprintf(
            'El registro cuenta %d reportes públicos, %d en intervención y %d resueltos.',
            $public,
            $intervention,
            $resolved,
        );
    }
}
