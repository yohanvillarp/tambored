<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class ReportStatus
{
    public const PENDING = 'pending_moderation';
    public const NEEDS_INFORMATION = 'needs_information';
    public const PUBLISHED = 'published';
    public const INTERVENTION = 'in_intervention';
    public const RESOLVED = 'resolved';
    public const REJECTED = 'rejected';
    public const PUBLIC_STATUSES = [self::PUBLISHED, self::INTERVENTION, self::RESOLVED];

    /** @var array<string, list<string>> */
    private const ALLOWED = [
        self::PENDING => [self::PUBLISHED, self::REJECTED, self::NEEDS_INFORMATION],
        self::NEEDS_INFORMATION => [self::PENDING, self::REJECTED],
        self::PUBLISHED => [self::INTERVENTION],
        self::INTERVENTION => [self::RESOLVED],
        self::RESOLVED => [],
        self::REJECTED => [],
    ];

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::ALLOWED[$from] ?? [], true);
    }

    public static function isPublic(string $status): bool
    {
        return in_array($status, self::PUBLIC_STATUSES, true);
    }
}
