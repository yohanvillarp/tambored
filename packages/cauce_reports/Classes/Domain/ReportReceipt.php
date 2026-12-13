<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class ReportReceipt
{
    public const LIFETIME = 180 * 86400;

    public static function issue(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public static function digest(string $token): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_-]{43}$/D', $token)) {
            return null;
        }
        return hash('sha256', $token);
    }

    public static function citizenStatus(string $internalStatus): ?string
    {
        return match ($internalStatus) {
            ReportStatus::PENDING => 'in_review',
            ReportStatus::NEEDS_INFORMATION => 'action_needed',
            ReportStatus::PUBLISHED => 'published',
            ReportStatus::INTERVENTION => 'in_intervention',
            ReportStatus::RESOLVED => 'resolved',
            ReportStatus::REJECTED => 'closed_without_publication',
            default => null,
        };
    }
}
