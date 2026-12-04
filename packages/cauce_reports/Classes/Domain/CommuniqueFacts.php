<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

/**
 * Ficha que puede viajar al modelo. No incluye foto, coordenadas ni la nota original.
 */
final class CommuniqueFacts
{
    /** @var list<string> */
    public const KEYS = ['publicCode', 'category', 'territory', 'status', 'title', 'interventionSummary'];

    /**
     * @param array{publicCode: string, category: string, territory: string, status: string, title: string, interventionSummary: string} $facts
     */
    public static function assertAllowed(array $facts): void
    {
        $extra = array_diff(array_keys($facts), self::KEYS);
        if ($extra !== [] || array_keys($facts) !== self::KEYS) {
            throw new \InvalidArgumentException('La ficha del comunicado tiene campos no permitidos');
        }
        foreach ($facts as $value) {
            if (!is_string($value)) {
                throw new \InvalidArgumentException('La ficha del comunicado solo admite texto');
            }
        }
    }
}
