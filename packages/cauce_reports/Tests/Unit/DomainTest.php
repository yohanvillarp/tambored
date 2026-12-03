<?php

declare(strict_types=1);

namespace Cauce\Reports\Tests\Unit;

use Cauce\Reports\Domain\Geo;
use Cauce\Reports\Domain\IndicatorSummary;
use Cauce\Reports\Domain\ReportStatus;
use PHPUnit\Framework\TestCase;

final class DomainTest extends TestCase
{
    public function testTransitionsStayAdjacent(): void
    {
        self::assertTrue(ReportStatus::canTransition(ReportStatus::PENDING, ReportStatus::PUBLISHED));
        self::assertFalse(ReportStatus::canTransition(ReportStatus::PENDING, ReportStatus::RESOLVED));
        self::assertFalse(ReportStatus::canTransition(ReportStatus::REJECTED, ReportStatus::PUBLISHED));
    }

    public function testPuertoMaldonadoIsInsideTheArea(): void
    {
        self::assertTrue(Geo::insideMadreDeDios(-12.593, -69.189));
        self::assertFalse(Geo::insideMadreDeDios(-12.046, -77.043));
    }

    public function testIndicatorsComeFromRowsOnly(): void
    {
        $summary = IndicatorSummary::fromRows([
            ['status' => ReportStatus::PUBLISHED, 'scope' => 'participacion'],
            ['status' => ReportStatus::PENDING, 'scope' => 'participacion'],
            ['status' => ReportStatus::RESOLVED, 'scope' => 'ambiente'],
        ]);
        self::assertSame('code', $summary['generatedBy']);
        self::assertSame(2, $summary['publicTotal']);
        self::assertSame(1, $summary['countsByScope']['ambiente']);
        self::assertSame(1, $summary['countsByStatus'][ReportStatus::PENDING]);
    }
}
