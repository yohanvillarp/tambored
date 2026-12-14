<?php

declare(strict_types=1);

namespace Cauce\Reports\Tests\Unit;

use Cauce\Reports\Image\ImageFingerprint;
use Cauce\Reports\Service\DuplicateReportCheck;
use PHPUnit\Framework\TestCase;

final class DuplicateReportTest extends TestCase
{
    public function testProximityAloneDoesNotTreatDifferentIncidentsAsDuplicates(): void
    {
        self::assertFalse(DuplicateReportCheck::matches(
            12, true, false, false, 'Bolsa junto al mercado', 'Escombros acumulados cerca de una escuela',
        ));
        self::assertTrue(DuplicateReportCheck::matches(
            24, true, false, false, 'Residuos acumulados junto al mercado', 'Residuos acumulados detrás del mercado',
        ));
        self::assertFalse(DuplicateReportCheck::matches(
            500, true, false, true, 'Residuos acumulados junto al mercado', 'Residuos acumulados detrás del mercado',
        ));
    }

    public function testExactAndSimilarPhotographsHaveDifferentWeight(): void
    {
        self::assertTrue(DuplicateReportCheck::matches(20_000, false, true, false, '', ''));
        self::assertTrue(DuplicateReportCheck::matches(110, true, false, true, '', ''));
        self::assertFalse(DuplicateReportCheck::matches(110, false, false, true, '', ''));
        self::assertTrue(ImageFingerprint::similar('0123456789abcdef', '0323456789abcded'));
        self::assertFalse(ImageFingerprint::similar('0123456789abcdef', 'fedcba9876543210'));
        self::assertFalse(ImageFingerprint::similar('', '0123456789abcdef'));
    }
}
