<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class TerritorialDatasets
{
    public const HISTORICAL_PREFIXES = ['OEFA', 'SINPAD'];

    /**
     * The published document's source URL links it to the corresponding validated extract.
     * Only aggregate data and public source metadata leave this method.
     */
    public static function bySourceUrl(): array
    {
        $sources = [];
        foreach ([
            ['oefa_residuos_mdd.json', 'OEFA', 'OEFA', 'áreas degradadas', 'Inventario al corte publicado'],
            ['indeci_sinpad_mdd.json', 'INDECI', 'SINPAD', 'emergencias registradas', 'Primer semestre de 2026'],
            ['mininter_sidpol_mdd.json', 'MININTER', null, 'denuncias registradas', 'Extracto de 2026'],
        ] as [$file, $publisher, $prefix, $unit, $period]) {
            $extract = json_decode((string)file_get_contents(__DIR__ . '/../../Resources/Private/Datasets/' . $file), true, flags: JSON_THROW_ON_ERROR);
            $sources[$extract['sourceUrl']] = [
                'publisher' => $publisher,
                'historicalPrefix' => $prefix,
                'period' => $period,
                'unit' => $unit,
                'coverage' => 'Madre de Dios',
                'downloadUrl' => $extract['downloadUrl'],
                'byProvince' => (object)($extract['byProvince'] ?? []),
            ];
        }
        return $sources;
    }
}
