<?php

declare(strict_types=1);

namespace Cauce\Reports\Tests\Unit;

use Cauce\Reports\Domain\ReportReceipt;
use Cauce\Reports\Domain\ReportStatus;
use PHPUnit\Framework\TestCase;

final class ReportReceiptTest extends TestCase
{
    public function testPrivateTokenIsDistinctFromThePublicCode(): void
    {
        $token = ReportReceipt::issue();
        self::assertSame(43, strlen($token));
        self::assertNotSame($token, ReportReceipt::issue());
        self::assertSame(hash('sha256', $token), ReportReceipt::digest($token));
        self::assertNull(ReportReceipt::digest('CAU-20261212-0001'));
    }

    public function testRequestedInformationDoesNotMakeAReportPublic(): void
    {
        self::assertSame('action_needed', ReportReceipt::citizenStatus(ReportStatus::NEEDS_INFORMATION));
        self::assertFalse(ReportStatus::isPublic(ReportStatus::NEEDS_INFORMATION));
        self::assertTrue(ReportStatus::canTransition(ReportStatus::NEEDS_INFORMATION, ReportStatus::PENDING));
        self::assertFalse(ReportStatus::canTransition(ReportStatus::NEEDS_INFORMATION, ReportStatus::PUBLISHED));
    }
}
