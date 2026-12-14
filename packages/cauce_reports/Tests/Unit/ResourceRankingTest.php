<?php

declare(strict_types=1);

namespace Cauce\Reports\Tests\Unit;

use Cauce\Reports\Service\ResourceRanking;
use PHPUnit\Framework\TestCase;

final class ResourceRankingTest extends TestCase
{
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
        self::assertSame(['lake'], array_column($result['manual'], 'id'));
        self::assertSame('lake', $result['ranked'][0]['id']);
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
