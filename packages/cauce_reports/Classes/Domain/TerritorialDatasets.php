<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class TerritorialDatasets
{
    public const HISTORICAL_PREFIXES = ['OEFA', 'SINPAD'];

    public static function publicSummary(string $editorialSummary, ?array $dataset): string
    {
        if (empty($dataset['outsideCoverage']) && empty($dataset['omitted'])) {
            return $editorialSummary;
        }
        return sprintf(
            'Extracto de %s con %s %s en %s tras validar la cobertura y los identificadores del conjunto.',
            $dataset['publisher'],
            number_format($dataset['total'], 0, ',', ' '),
            $dataset['unit'],
            $dataset['coverage'],
        );
    }

    /** Only public metadata and aggregates from the validated extracts leave this class. */
    public static function bySourceUrl(): array
    {
        $sources = [];
        foreach ([
            ['oefa_residuos_mdd.json', 'OEFA', 'OEFA', 'áreas degradadas'],
            ['indeci_sinpad_mdd.json', 'INDECI', 'SINPAD', 'emergencias registradas'],
            ['mininter_sidpol_mdd.json', 'MININTER', null, 'denuncias registradas'],
        ] as [$file, $publisher, $prefix, $unit]) {
            $extract = json_decode((string)file_get_contents(__DIR__ . '/../../Resources/Private/Datasets/' . $file), true, flags: JSON_THROW_ON_ERROR);
            $summary = match ($publisher) {
                'OEFA' => self::oefa($extract['records']),
                'INDECI' => self::indeci($extract['records']),
                'MININTER' => self::mininter($extract),
            };
            $sources[$extract['sourceUrl']] = [
                'publisher' => $publisher,
                'historicalPrefix' => $prefix,
                'unit' => $unit,
                'coverage' => 'Madre de Dios',
                'downloadUrl' => $extract['downloadUrl'],
                'importedOn' => $extract['importedOn'],
                'byProvince' => (object)$summary['byProvince'],
            ] + $summary;
        }
        return $sources;
    }

    private static function oefa(array $records): array
    {
        $regional = array_filter($records, static fn (array $row): bool => strcasecmp(trim($row['DEPARTAMENTO']), 'Madre de Dios') === 0);
        $areas = self::unique($regional, 'ID_UF');
        $cutoffs = array_values(array_unique(array_filter(array_column($areas, 'FECHA_CORTE'))));
        sort($cutoffs);
        $characteristics = [];
        foreach (['QUEMA_RRSS' => 'Quema de residuos', 'CRIANZA_ANIMAL' => 'Crianza de animales', 'SEGREGACION' => 'Segregación de residuos'] as $field => $label) {
            $answers = array_map(static fn (array $row): string => mb_strtolower(trim($row[$field])), $areas);
            $characteristics[] = [
                'label' => $label,
                'count' => count(array_intersect($answers, ['si', 'sí'])),
                'recorded' => count(array_intersect($answers, ['si', 'sí', 'no'])),
            ];
        }
        return [
            'total' => count($areas),
            'period' => 'Inventario al corte de la fuente',
            'cutoffs' => $cutoffs,
            'byProvince' => self::countBy($areas, 'PROVINCIA'),
            'byCategory' => self::countBy($areas, 'CATEGORIA'),
            'characteristics' => $characteristics,
            'outsideCoverage' => count($records) - count($regional),
            'omitted' => count($regional) - count($areas),
        ];
    }

    private static function indeci(array $records): array
    {
        $regional = array_filter($records, static fn (array $row): bool => strcasecmp(trim($row['DEP']), 'Madre de Dios') === 0);
        $events = self::unique($regional, 'CODIGO EMERGENCIA INPAD');
        $months = array_flip(['', 'ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE']);
        $byMonth = [];
        foreach ($events as $event) {
            $month = $months[trim($event['MES'])] ?? 0;
            if ($month > 0 && preg_match('/^\d{4}$/D', $event['AÑO']) === 1) {
                $key = sprintf('%s-%02d', $event['AÑO'], $month);
                $byMonth[$key] = ($byMonth[$key] ?? 0) + 1;
            }
        }
        ksort($byMonth);
        return [
            'total' => count($events),
            'period' => 'Meses con registros en el extracto SINPAD',
            'byProvince' => self::countBy($events, 'PROV'),
            'byCategory' => self::countBy($events, 'PELIGRO'),
            'byMonth' => (object)$byMonth,
            'outsideCoverage' => count($records) - count($regional),
            'omitted' => count($regional) - count($events),
        ];
    }

    private static function mininter(array $extract): array
    {
        $provinces = self::labels($extract['byProvince']);
        $modalities = [];
        foreach ($extract['topModalities'] as $label => $count) {
            $decoded = str_contains($label, 'Ã') ? mb_convert_encoding($label, 'Windows-1252', 'UTF-8') : $label;
            $modalities[mb_check_encoding($decoded, 'UTF-8') ? $decoded : $label] = $count;
        }
        arsort($modalities);
        return [
            'total' => array_sum($provinces),
            'period' => 'Extracto identificado como 2026, con corte sin precisar',
            'byProvince' => $provinces,
            'byCategory' => (object)$modalities,
        ];
    }

    private static function unique(array $rows, string $field): array
    {
        $byCode = [];
        foreach ($rows as $row) {
            $code = trim($row[$field]);
            if ($code !== '') {
                $byCode[$code] ??= $row;
            }
        }
        return $byCode;
    }

    private static function countBy(array $rows, string $field): object
    {
        return (object)self::labels(array_count_values(array_column($rows, $field)));
    }

    private static function labels(array $counts): array
    {
        $labels = [];
        foreach ($counts as $label => $count) {
            $label = trim($label);
            if ($label === mb_strtoupper($label)) {
                $label = mb_convert_case($label, MB_CASE_TITLE);
            }
            $label = $label ?: 'Sin dato';
            $labels[$label] = ($labels[$label] ?? 0) + $count;
        }
        arsort($labels);
        return $labels;
    }
}
