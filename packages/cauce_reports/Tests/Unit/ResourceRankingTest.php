<?php

declare(strict_types=1);

namespace Cauce\Reports\Tests\Unit;

use Cauce\Reports\Service\ResourceRanking;
use PHPUnit\Framework\TestCase;

final class ResourceRankingTest extends TestCase
{
    public function testOperatingIntentResolvesUsingPublishedProcedureMetadata(): void
    {
        $resources = [
            ['id' => 'road', 'title' => 'Reporte de incidencias en vía pública', 'text' => 'Abrir formulario. Reportar un bache.', 'category' => 'Trámite'],
            ['id' => 'building', 'title' => 'Licencia de edificación', 'text' => '', 'keywords' => 'obra construcción vivienda', 'category' => 'Trámite'],
            ['id' => 'operation', 'title' => 'Licencia de funcionamiento', 'text' => 'Orientación para operar establecimientos.', 'keywords' => 'negocio tienda local comercio', 'category' => 'Trámite'],
        ];
        foreach (['como abrir mi empresa', 'Quiero abrir una tienda en Tambopata', 'necesito licencia para mi local', 'montar un negocio', 'licensia de funsionamiento'] as $query) {
            $result = ResourceRanking::rank($query, $resources);
            self::assertTrue($result['direct'], $query);
            self::assertSame('operation', $result['manual'][0]['id'], $query);
        }
        self::assertSame('building', ResourceRanking::rank('licencia municipal de edificación', $resources)['manual'][0]['id']);
        self::assertSame('road', ResourceRanking::rank('reporte de bache', $resources)['manual'][0]['id']);
        self::assertTrue(ResourceRanking::isFormalizationQuery('¿Cómo constituir legalmente una empresa?'));
        self::assertFalse(ResourceRanking::supportsFormalization($resources[2]));
        self::assertTrue(ResourceRanking::supportsFormalization(['title' => 'Inscripción en el RUC']));
    }

    public function testVisitIntentIsNotDecidedByIncidentalEditorialMatches(): void
    {
        $resources = [
            ['id' => 'environment', 'title' => 'Gestión Ambiental', 'text' => 'Observar un lugar permite registrar problemas de drenaje.', 'category' => 'Página'],
            ['id' => 'legal', 'title' => 'Aviso legal', 'text' => 'Naturaleza de la plataforma y condiciones de uso.', 'category' => 'Página'],
            ['id' => 'lake', 'title' => 'Lago Sandoval', 'text' => 'Fauna amazónica y observación de aves.', 'keywords' => 'naturaleza', 'category' => 'Atractivo'],
        ];
        $result = ResourceRanking::rank(
            'Es mi primera vez en Puerto Maldonado. Tengo una mañana libre y me gustaría observar animales y disfrutar de la naturaleza. ¿Qué lugares me recomiendas?',
            $resources,
        );
        self::assertFalse($result['direct']);
        self::assertNotContains('legal', array_column($result['manual'], 'id'));
        self::assertContains('lake', array_column(ResourceRanking::pool($result['ranked'], 3), 'id'));
    }

    public function testExactPublishedTitleCanResolveWithoutAProvider(): void
    {
        $result = ResourceRanking::rank('¿Lago Sandoval?', [
            ['id' => 'guide', 'title' => 'Atractivos', 'text' => 'Cómo llegar a Lago Sandoval.', 'category' => 'Página'],
            ['id' => 'lake', 'title' => 'Lago Sandoval', 'text' => 'Fauna amazónica.', 'category' => 'Atractivo'],
        ]);
        self::assertTrue($result['direct']);
        self::assertSame(['lake'], array_column($result['manual'], 'id'));
    }

    public function testCorpusRarityBeatsRepeatedCommonWordsAndSamePageFragments(): void
    {
        $ranking = ResourceRanking::rank('certificación sanitaria', [
            ['id' => 'summary', 'group' => 'guide', 'title' => 'Servicios', 'text' => 'Certificación certificación certificación.', 'category' => 'Página'],
            ['id' => 'section', 'group' => 'guide', 'title' => 'Certificación', 'text' => 'Orientación sobre certificación.', 'category' => 'Sección'],
            ['id' => 'health', 'title' => 'Guía sanitaria', 'text' => 'Requisitos de certificación sanitaria.', 'category' => 'Trámite'],
            ['id' => 'other', 'title' => 'Documentos', 'text' => 'Registro de certificación.', 'category' => 'Documento'],
        ]);
        self::assertSame('health', $ranking['manual'][0]['id']);
        self::assertCount(3, $ranking['ranked']);
        self::assertCount(3, ResourceRanking::pool($ranking['ranked'], 10));
    }

    public function testSingleSharedTermDoesNotResolveAmbiguousOrUnsupportedIntent(): void
    {
        $resources = [
            ['id' => 'business', 'title' => 'Licencia comercial', 'text' => 'Apertura de establecimientos.', 'category' => 'Trámite'],
            ['id' => 'construction', 'title' => 'Licencia de construcción', 'text' => 'Orientación para titulares de predios.', 'category' => 'Trámite'],
        ];
        self::assertFalse(ResourceRanking::rank('licencia', $resources)['direct']);
        $ranking = ResourceRanking::rank('¿Cómo solicito una licencia para pilotar helicópteros?', $resources);
        self::assertFalse($ranking['direct']);
        self::assertSame([], $ranking['manual']);
    }

    public function testPassageRetainsTheMostCompleteEvidence(): void
    {
        $page = str_repeat('Resumen de seguimiento de obras del municipio. ', 25)
            . 'La evaluación de drenajes identifica tres puntos críticos.';
        $passage = ResourceRanking::passage('evaluación drenajes puntos críticos', $page);
        self::assertIsString($passage);
        self::assertStringContainsString('evaluación de drenajes identifica tres puntos críticos', $passage);
    }

    public function testPublishedToolSatisfiesAnActionWithoutDiscardingRelevantGuidance(): void
    {
        $tool = [
            'id' => 'tool-a', 'group' => 'request-form', 'title' => 'Formulario de solicitudes',
            'text' => 'Presentación de solicitudes de poda y mantenimiento en parques.',
            'actions' => 'solicitar pedir', 'category' => 'Herramienta',
        ];
        $guide = [
            'id' => 'guide', 'title' => 'Requisitos para solicitar poda en parques',
            'text' => 'Canales oficiales para solicitar poda en parques.', 'category' => 'Trámite',
        ];
        $resources = [$guide, $tool, array_replace($tool, ['id' => 'tool-b'])];

        $action = ResourceRanking::rank('¿Dónde puedo solicitar poda en mi parque?', $resources);
        self::assertTrue($action['directAction']);
        self::assertSame(['tool-a', 'guide'], array_column($action['manual'], 'id'));

        $information = ResourceRanking::rank('¿Qué requisitos hay para solicitar poda en parques?', $resources);
        self::assertFalse($information['directAction']);
        self::assertSame('guide', $information['manual'][0]['id']);

        $unsupported = ResourceRanking::rank('¿Dónde puedo solicitar un pasaporte diplomático?', $resources);
        self::assertFalse($unsupported['directAction']);
        self::assertSame([], $unsupported['manual']);
    }

    public function testCommonSingularAndPluralFormsShareSearchTerms(): void
    {
        self::assertSame(ResourceRanking::terms('detalle de hospitales'), ResourceRanking::terms('detalles de hospital'));
    }

    public function testExactPublicCaseRetainsItsDistinctReportAndCommunique(): void
    {
        $case = ['related' => 'case-1', 'aliases' => ['Limpieza del pasaje', 'CAU-TEST']];
        $rows = [
            ['id' => 'report', 'title' => 'Limpieza del pasaje', 'text' => '', 'category' => 'Incidencia'] + $case,
            ['id' => 'release', 'title' => 'Cierre de la intervención', 'text' => '', 'category' => 'Comunicado'] + $case,
            ['id' => 'guide', 'title' => 'Orientación sobre limpieza', 'text' => 'Limpieza del pasaje', 'category' => 'Trámite'],
        ];
        foreach (['Limpieza del pasaje', 'CAU-TEST', 'Cierre de la intervención'] as $query) {
            $result = ResourceRanking::rank($query, $rows);
            self::assertTrue($result['direct']);
            self::assertEqualsCanonicalizing(['report', 'release'], array_column($result['manual'], 'id'));
        }
    }

    public function testShortlistReservesPlacesForEachCatalogWithoutDuplicates(): void
    {
        $rows = [
            ['id' => 'page-1', 'category' => 'Página'],
            ['id' => 'page-2', 'category' => 'Página'],
            ['id' => 'page-3', 'category' => 'Página'],
            ['id' => 'attraction-1', 'category' => 'Atractivo'],
            ['id' => 'service-1', 'category' => 'Trámite'],
            ['id' => 'publication-1', 'category' => 'Publicación'],
            ['id' => 'document-1', 'category' => 'Documento'],
        ];
        self::assertSame(
            ['page-1', 'attraction-1', 'service-1', 'publication-1', 'document-1', 'page-2'],
            array_column(ResourceRanking::pool($rows, 6), 'id'),
        );
    }
}
