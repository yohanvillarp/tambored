<?php

declare(strict_types=1);

namespace Cauce\Reports\Tests\Unit;

use Cauce\Ai\Runtime\OperationResult;
use Cauce\Reports\Domain\CommuniqueFacts;
use Cauce\Reports\Domain\CommuniqueText;
use Cauce\Reports\Domain\Geo;
use Cauce\Reports\Domain\IndicatorSummary;
use Cauce\Reports\Domain\PdfCitations;
use Cauce\Reports\Domain\ReportEvidence;
use Cauce\Reports\Domain\ReportStatus;
use Cauce\Reports\Domain\TerritorialDatasets;
use PHPUnit\Framework\TestCase;

final class DomainTest extends TestCase
{
    public function testTerritorialAggregatesRespectCoverageAndUnits(): void
    {
        $datasets = array_column(TerritorialDatasets::bySourceUrl(), null, 'publisher');
        foreach ($datasets as $dataset) {
            self::assertSame($dataset['total'], array_sum((array)$dataset['byProvince']));
        }
        self::assertArrayNotHasKey('Melgar', (array)$datasets['OEFA']['byProvince']);
        self::assertSame($datasets['INDECI']['total'], array_sum((array)$datasets['INDECI']['byMonth']));
        self::assertArrayNotHasKey('byMonth', $datasets['MININTER']);
        self::assertArrayHasKey('Extorsión', (array)$datasets['MININTER']['byCategory']);
    }

    public function testPdfCitationMustMatchItsPhysicalPage(): void
    {
        $citation = ['page' => 2, 'quote' => "Hay 8 tramos\npriorizados"];
        $pages = ['Portada', 'Hay 8 tramos priorizados en el plan.'];
        PdfCitations::verify(['citations' => [$citation]], $pages);
        $this->expectExceptionMessage('unverified_pdf_citation');
        PdfCitations::verify(['citations' => [['page' => 1] + $citation]], $pages);
    }

    public function testOnlyVerifiedAndConfidentIrrelevanceBlocksEvidence(): void
    {
        $unrelated = ['is_valid_urban_incident' => false, 'confidence' => 0.90];
        self::assertTrue(ReportEvidence::isClearlyUnrelated(OperationResult::proposal('live', 1, $unrelated, accountVerified: true)));
        self::assertFalse(ReportEvidence::isClearlyUnrelated(OperationResult::proposal('live', 1, ['confidence' => 0.89] + $unrelated, accountVerified: true)));
        self::assertFalse(ReportEvidence::isClearlyUnrelated(OperationResult::proposal('live', 1, ['is_valid_urban_incident' => true] + $unrelated, accountVerified: true)));
        self::assertFalse(ReportEvidence::isClearlyUnrelated(OperationResult::proposal('live', 1, $unrelated)));
        self::assertFalse(ReportEvidence::isClearlyUnrelated(OperationResult::proposal('simulated', 1, $unrelated)));
        self::assertFalse(ReportEvidence::isClearlyUnrelated(OperationResult::fallback('live', 1, 'daily_limit')));
    }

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
            ['status' => ReportStatus::RESOLVED, 'scope' => 'ambiente', 'category' => 'residuos'],
            ['status' => ReportStatus::INTERVENTION, 'scope' => 'ambiente', 'category' => 'inundacion'],
            ['status' => ReportStatus::REJECTED, 'scope' => 'ambiente', 'category' => 'otro'],
        ]);
        self::assertSame('code', $summary['generatedBy']);
        self::assertSame(3, $summary['publicTotal']);
        self::assertSame(2, $summary['countsByScope']['ambiente']);
        self::assertSame(1, $summary['countsByStatus'][ReportStatus::PENDING]);
        self::assertSame(2, $summary['ambiente']['total']);
        self::assertSame(0, $summary['ambiente'][ReportStatus::PUBLISHED]);
        self::assertSame(1, $summary['ambiente'][ReportStatus::INTERVENTION]);
        self::assertSame(1, $summary['ambiente'][ReportStatus::RESOLVED]);
        self::assertSame(['inundacion' => 1, 'residuos' => 1], (array)$summary['ambiente']['byCategory']);
    }

    public function testCommuniqueFactsRejectCoordinatesAndImages(): void
    {
        $facts = [
            'publicCode' => 'CAU-1',
            'category' => 'bache',
            'territory' => 'Tambopata',
            'status' => 'en intervención',
            'title' => 'Hundimiento',
            'interventionSummary' => 'Se cerró el carril.',
        ];
        CommuniqueFacts::assertAllowed($facts);
        $encoded = json_encode($facts, JSON_THROW_ON_ERROR);
        self::assertStringNotContainsString('latitude', $encoded);
        self::assertStringNotContainsString('image', $encoded);
        $this->expectException(\InvalidArgumentException::class);
        CommuniqueFacts::assertAllowed($facts + ['latitude' => '-12.5']);
    }

    public function testCommuniqueKeepsTheCodeAndTheCountedSentence(): void
    {
        $facts = [
            'publicCode' => 'CAU-1',
            'category' => 'bache',
            'territory' => 'Tambopata',
            'status' => 'resuelto',
            'title' => 'Hundimiento',
            'interventionSummary' => 'Se reparó.',
        ];
        $indicators = IndicatorSummary::fromRows([
            ['status' => ReportStatus::RESOLVED, 'scope' => 'participacion'],
            ['status' => ReportStatus::INTERVENTION, 'scope' => 'participacion'],
        ]);
        $text = CommuniqueText::fromProposal('Aviso', 'La vía quedó abierta.', $facts, $indicators);
        self::assertStringContainsString('CAU-1', $text['body']);
        self::assertStringContainsString('2 reportes públicos, 1 en intervención y 1 resueltos', $text['body']);
        self::assertStringNotContainsString('999 reportes', $text['body']);
    }
}
