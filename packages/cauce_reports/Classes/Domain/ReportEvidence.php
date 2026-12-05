<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

use Cauce\Ai\Runtime\OperationResult;

final class ReportEvidence
{
    private const MINIMUM_REJECTION_CONFIDENCE = 0.90;

    public static function isClearlyUnrelated(OperationResult $analysis): bool
    {
        $confidence = $analysis->proposal['confidence'] ?? null;
        return $analysis->mode === 'live'
            && $analysis->accountVerified
            && !$analysis->fallback
            && ($analysis->proposal['is_valid_urban_incident'] ?? null) === false
            && (is_float($confidence) || is_int($confidence))
            && $confidence >= self::MINIMUM_REJECTION_CONFIDENCE
            && $confidence <= 1;
    }
}
