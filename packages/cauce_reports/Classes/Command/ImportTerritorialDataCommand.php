<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Domain\Geo;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

#[AsCommand(
    name: 'cauce:data:import',
    description: 'Importa de forma idempotente datasets oficiales validados de Madre de Dios y el conjunto sintético de demostración.',
)]
final class ImportTerritorialDataCommand extends Command
{
    private const DATASETS_DIR = __DIR__ . '/../../Resources/Private/Datasets/';
    private const PID_DOCUMENTS = 301;
    private const PID_ATTRACTIONS = 303;
    private const PID_ACTIVITIES = 9;
    private const PID_REPORTS = 210;

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('source', null, InputOption::VALUE_REQUIRED, 'Fuente a importar: all, official, mincetur, oefa, indeci, mininter, demo', 'all')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Valida y muestra conteos sin modificar la base de datos')
            ->addOption('remove-demo', null, InputOption::VALUE_NONE, 'Retira exclusivamente los registros sintéticos de demostración (provenance=synthetic)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool)$input->getOption('dry-run');
        $removeDemo = (bool)$input->getOption('remove-demo');
        $source = strtolower(trim((string)$input->getOption('source')));

        if ($removeDemo) {
            $removed = $this->removeSyntheticDemo($dryRun);
            $output->writeln(sprintf(
                '%s[demo] Retirados: %d reportes sintéticos, %d eventos, %d intervenciones, %d comunicados.',
                $dryRun ? '(dry-run) ' : '',
                $removed['reports'],
                $removed['events'],
                $removed['interventions'],
                $removed['communiques'],
            ));
            return Command::SUCCESS;
        }

        $targets = match ($source) {
            'all' => ['mincetur', 'oefa', 'indeci', 'mininter', 'demo'],
            'official' => ['mincetur', 'oefa', 'indeci', 'mininter'],
            'mincetur', 'oefa', 'indeci', 'mininter', 'demo' => [$source],
            default => [],
        };

        if ($targets === []) {
            $output->writeln('<error>Fuente inválida. Usa: all, official, mincetur, oefa, indeci, mininter o demo.</error>');
            return Command::INVALID;
        }

        $output->writeln($dryRun ? 'Modo dry-run activo: no se escribirán cambios.' : 'Ejecutando importación idempotente de Cauce...');

        foreach ($targets as $target) {
            $stats = match ($target) {
                'mincetur' => $this->importMincetur($dryRun),
                'oefa' => $this->importOefa($dryRun),
                'indeci' => $this->importIndeci($dryRun),
                'mininter' => $this->importMininter($dryRun),
                'demo' => $this->importSyntheticDemo($dryRun),
            };
            $output->writeln(sprintf(
                '[%s] insertados=%d actualizados=%d omitidos=%d descartados=%d',
                $target,
                $stats['inserted'],
                $stats['updated'],
                $stats['skipped'],
                $stats['discarded'],
            ));
        }

        return Command::SUCCESS;
    }

    /** @return array{inserted:int,updated:int,skipped:int,discarded:int} */
    private function importMincetur(bool $dryRun): array
    {
        $stats = ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'discarded' => 0];
        $dataset = $this->readDataset('mincetur_turismo_mdd.json');
        if ($dataset === null) {
            return $stats;
        }

        $conn = $this->connectionPool->getConnectionForTable('tx_caucereports_attraction');
        $existingRows = $conn->fetchAllAssociative('SELECT uid, identifier, title FROM tx_caucereports_attraction WHERE deleted = 0');
        $byIdentifier = [];
        $manualTitles = [];
        foreach ($existingRows as $row) {
            $id = (string)$row['identifier'];
            $byIdentifier[$id] = (int)$row['uid'];
            if (!str_starts_with($id, 'mincetur-')) {
                $manualTitles[self::norm((string)$row['title'])] = true;
            }
        }

        $now = time();
        foreach ($dataset['records'] ?? [] as $row) {
            $code = trim((string)($row['CODIGO DEL RECURSO'] ?? ''));
            $name = trim((string)($row['NOMBRE DEL RECURSO'] ?? ''));
            if ($code === '' || $name === '') {
                $stats['discarded']++;
                continue;
            }
            if (isset($manualTitles[self::norm($name)])) {
                $stats['skipped']++;
                continue;
            }

            $identifier = 'mincetur-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $code);
            $catRaw = strtoupper((string)($row['CATEGORÍA'] ?? ''));
            $tag = str_contains($catRaw, 'SITIOS NATURALES') ? 'naturaleza'
                : (str_contains($catRaw, 'FOLCLORE') || str_contains($catRaw, 'ACONTECIMIENTOS') ? 'gastronomia' : 'cultura');

            [$lat, $lon] = self::normalizeCoords($row['LATITUD'] ?? '', $row['LONGITUD'] ?? '');
            $prov = trim((string)($row['PROVINCIA'] ?? 'Madre de Dios'));
            $dist = trim((string)($row['DISTRITO'] ?? ''));
            $subtipo = trim((string)($row['SUB TIPO CATEGORÍA'] ?? $row['TIPO DE CATEGORÍA'] ?? ''));
            $officialUrl = trim((string)($row['URL'] ?? ''));
            $cutRaw = trim((string)($row['FECHA_DE_CORTE'] ?? ''));
            $reviewedOn = preg_match('/^(\d{4})(\d{2})(\d{2})$/', $cutRaw, $m) ? "{$m[1]}-{$m[2]}-{$m[3]}" : '2026-12-13';

            $note = sprintf(
                'Recurso registrado en el Inventario Nacional de Recursos Turísticos de MINCETUR (%s%s). Referencia oficial · Licencia: Datos Abiertos Perú.',
                $dist !== '' ? $dist . ', ' : '',
                $prov
            );
            $payload = [
                'pid' => self::PID_ATTRACTIONS,
                'tstamp' => $now,
                'identifier' => $identifier,
                'title' => mb_substr($name, 0, 255),
                'tag' => $tag,
                'slot' => mb_substr($prov, 0, 64),
                'note' => $note,
                'visit_details' => $subtipo !== '' ? 'Clasificación oficial MINCETUR: ' . $subtipo . '. Confirma condiciones de acceso y horarios en la ficha oficial.' : 'Confirma condiciones de acceso y horarios en la ficha oficial de MINCETUR.',
                'official_url' => str_starts_with($officialUrl, 'https://') ? $officialUrl : 'https://www.datosabiertos.gob.pe/dataset/inventario-nacional-de-recursos-tur%C3%ADsticos',
                'reviewed_on' => $reviewedOn,
                'latitude' => $lat,
                'longitude' => $lon,
                'activities' => $subtipo,
                'access_type' => 'unverified',
                'catalog_metadata_initialized' => 1,
            ];

            if (isset($byIdentifier[$identifier])) {
                if (!$dryRun) {
                    $conn->update('tx_caucereports_attraction', $payload, ['uid' => $byIdentifier[$identifier]]);
                }
                $stats['updated']++;
            } else {
                if (!$dryRun) {
                    $payload['crdate'] = $now;
                    $conn->insert('tx_caucereports_attraction', $payload);
                }
                $stats['inserted']++;
            }
        }

        return $stats;
    }

    /** @return array{inserted:int,updated:int,skipped:int,discarded:int} */
    private function importOefa(bool $dryRun): array
    {
        $stats = ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'discarded' => 0];
        $dataset = $this->readDataset('oefa_residuos_mdd.json');
        if ($dataset === null) {
            return $stats;
        }

        $records = $dataset['records'] ?? [];
        $summary = sprintf(
            'Referencia oficial OEFA: %d áreas degradadas por residuos sólidos municipales registradas en Madre de Dios (fecha de corte 2026-08-27). Fuente: Plataforma Nacional de Datos Abiertos.',
            count($records)
        );
        $this->upsertDocument($dryRun, $stats, [
            'identifier' => 'oefa-areas-degradadas-mdd',
            'title' => 'Inventario Nacional de Áreas Degradadas por Residuos Sólidos — Madre de Dios (OEFA)',
            'summary' => $summary,
            'issuer' => 'OEFA — Organismo de Evaluación y Fiscalización Ambiental',
            'issued_on' => '2026-08-27',
            'topic' => 'Residuos sólidos y gestión ambiental',
            'source_url' => (string)$dataset['sourceUrl'],
            'document_kind' => 'Conjunto de datos abiertos oficial',
            'simulated' => 0,
        ]);

        $reportConn = $this->connectionPool->getConnectionForTable('tx_caucereports_report');
        $now = time();
        foreach ($records as $row) {
            $uf = trim((string)($row['ID_UF'] ?? ''));
            $denom = trim((string)($row['DENOMINACION'] ?? ''));
            if ($uf === '' || $denom === '') {
                $stats['discarded']++;
                continue;
            }
            $code = 'OEFA-' . preg_replace('/[^A-Z0-9-]/', '', strtoupper($uf));
            $prov = trim((string)($row['PROVINCIA'] ?? 'Tambopata'));
            $dist = trim((string)($row['DISTRITO'] ?? ''));
            $cat = trim((string)($row['CATEGORIA'] ?? 'Evaluación'));
            $res = trim((string)($row['DOC_RESOLUCION_INC'] ?? ''));
            $territoryUid = str_contains(strtoupper($prov), 'MANU') ? 2 : (str_contains(strtoupper($prov), 'TAHUAMANU') ? 3 : 1);

            $desc = sprintf(
                'Registro histórico oficial OEFA (Unidad fiscalizable %s · %s, %s). Categoría: %s.%s Fuente: %s',
                $uf,
                $dist,
                $prov,
                $cat,
                $res !== '' ? ' Resolución: ' . $res . '.' : '',
                (string)$dataset['sourceUrl']
            );
            $this->upsertHistoricalReport($reportConn, $dryRun, $stats, [
                'pid' => self::PID_REPORTS,
                'tstamp' => $now,
                'public_code' => mb_substr($code, 0, 32),
                'scope' => 'ambiente',
                'territory' => $territoryUid,
                'category' => 2,
                'department' => 3,
                'title' => mb_substr('OEFA · ' . $denom, 0, 255),
                'description' => $desc,
                'status' => 'published',
                'latitude' => 0.0,
                'longitude' => 0.0,
                'location_consent' => 0,
                'provenance' => 'historical',
            ]);
        }

        return $stats;
    }

    /** @return array{inserted:int,updated:int,skipped:int,discarded:int} */
    private function importIndeci(bool $dryRun): array
    {
        $stats = ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'discarded' => 0];
        $dataset = $this->readDataset('indeci_sinpad_mdd.json');
        if ($dataset === null) {
            return $stats;
        }

        $records = $dataset['records'] ?? [];
        $this->upsertDocument($dryRun, $stats, [
            'identifier' => 'indeci-sinpad-mdd-2026',
            'title' => 'Registro de Emergencias y Daños SINPAD — Madre de Dios (Semestre I 2026)',
            'summary' => sprintf(
                'Referencia oficial INDECI SINPAD: %d emergencias registradas en Madre de Dios durante el primer semestre de 2026 (lluvias intensas, inundaciones, vientos fuertes y otros peligros).',
                count($records)
            ),
            'issuer' => 'INDECI — Instituto Nacional de Defensa Civil (SINPAD)',
            'issued_on' => '2026-06-30',
            'topic' => 'Gestión del riesgo de desastres e inundaciones',
            'source_url' => (string)$dataset['sourceUrl'],
            'document_kind' => 'Conjunto de datos abiertos oficial',
            'simulated' => 0,
        ]);

        $reportConn = $this->connectionPool->getConnectionForTable('tx_caucereports_report');
        $now = time();
        foreach ($records as $row) {
            $cod = trim((string)($row['CODIGO EMERGENCIA INPAD'] ?? ''));
            $peligro = trim((string)($row['PELIGRO'] ?? ''));
            if ($cod === '' || $peligro === '') {
                $stats['discarded']++;
                continue;
            }
            $prov = trim((string)($row['PROV'] ?? 'TAMBOPATA'));
            $dist = trim((string)($row['DIST'] ?? ''));
            $fecha = trim((string)($row['FECHA DE EMERGENCIA'] ?? ''));
            $afectados = (int)($row['AFECTADOS'] ?? 0);
            $damnificados = (int)($row['DAMNIFICADOS'] ?? 0);
            $vivAfect = (int)($row['VIVIENDAS AFECTADAS'] ?? 0);
            $territoryUid = str_contains(strtoupper($prov), 'MANU') ? 2 : (str_contains(strtoupper($prov), 'TAHUAMANU') ? 3 : 1);

            $desc = sprintf(
                'Registro histórico oficial INDECI SINPAD N.° %s (%s · %s, %s). Damnificados: %d · Afectados: %d · Viviendas afectadas: %d. Fuente: %s',
                $cod,
                $fecha,
                $dist,
                $prov,
                $damnificados,
                $afectados,
                $vivAfect,
                (string)$dataset['sourceUrl']
            );
            $this->upsertHistoricalReport($reportConn, $dryRun, $stats, [
                'pid' => self::PID_REPORTS,
                'tstamp' => $now,
                'public_code' => mb_substr('SINPAD-' . $cod, 0, 32),
                'scope' => 'ambiente',
                'territory' => $territoryUid,
                'category' => 3,
                'department' => 3,
                'title' => mb_substr('INDECI · ' . ucfirst(mb_strtolower($peligro)) . ' en ' . ucfirst(mb_strtolower($dist ?: $prov)), 0, 255),
                'description' => $desc,
                'status' => 'published',
                'latitude' => 0.0,
                'longitude' => 0.0,
                'location_consent' => 0,
                'provenance' => 'historical',
            ]);
        }

        return $stats;
    }

    /** @return array{inserted:int,updated:int,skipped:int,discarded:int} */
    private function importMininter(bool $dryRun): array
    {
        $stats = ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'discarded' => 0];
        $dataset = $this->readDataset('mininter_sidpol_mdd.json');
        if ($dataset === null) {
            return $stats;
        }

        $byProv = $dataset['byProvince'] ?? [];
        $provParts = [];
        foreach ($byProv as $p => $cnt) {
            $provParts[] = ucfirst(mb_strtolower((string)$p)) . ': ' . number_format((int)$cnt, 0, ',', '.');
        }
        $summary = 'Consolidado estadístico oficial MININTER SIDPOL 2026 para Madre de Dios (datos agregados sin información personal). Distribución provincial: ' . implode(' · ', $provParts) . '.';

        $this->upsertDocument($dryRun, $stats, [
            'identifier' => 'mininter-sidpol-mdd-2026',
            'title' => 'Estadísticas de Denuncias Policiales SIDPOL — Madre de Dios 2026 (MININTER)',
            'summary' => $summary,
            'issuer' => 'MININTER — Sistema de Denuncias Policiales (SIDPOL)',
            'issued_on' => '2026-12-14',
            'topic' => 'Seguridad ciudadana y estadísticas policiales',
            'source_url' => (string)$dataset['sourceUrl'],
            'document_kind' => 'Resumen estadístico de datos abiertos',
            'simulated' => 0,
        ]);

        // Also publish a clean external reference entry in Tambopata activities
        $actConn = $this->connectionPool->getConnectionForTable('tx_tamboredsitepackage_activity');
        $title = 'Referencia estadística SIDPOL 2026 para Tambopata y Madre de Dios (MININTER)';
        $existingUid = $actConn->fetchOne(
            'SELECT uid FROM tx_tamboredsitepackage_activity WHERE deleted = 0 AND pid = ? AND title = ?',
            [self::PID_ACTIVITIES, $title]
        );
        $now = time();
        $payload = [
            'pid' => self::PID_ACTIVITIES,
            'tstamp' => $now,
            'kind' => 'publication',
            'title' => $title,
            'activity_date' => strtotime('2026-12-14'),
            'author' => 'Referencia oficial · MININTER SIDPOL',
            'summary' => $summary,
            'bodytext' => $summary . ' Consulta el conjunto oficial en ' . (string)$dataset['sourceUrl'],
        ];
        if ($existingUid) {
            if (!$dryRun) {
                $actConn->update('tx_tamboredsitepackage_activity', $payload, ['uid' => (int)$existingUid]);
            }
            $stats['updated']++;
        } else {
            if (!$dryRun) {
                $payload['crdate'] = $now;
                $actConn->insert('tx_tamboredsitepackage_activity', $payload);
            }
            $stats['inserted']++;
        }

        return $stats;
    }

    /**
     * Generates 60 reproducible synthetic citizen reports (provenance = 'synthetic')
     * across all 7 categories, 4 statuses, both scopes, with moderation history,
     * interventions, and clearly marked simulated communiques.
     *
     * @return array{inserted:int,updated:int,skipped:int,discarded:int}
     */
    private function importSyntheticDemo(bool $dryRun): array
    {
        $stats = ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'discarded' => 0];
        $reportConn = $this->connectionPool->getConnectionForTable('tx_caucereports_report');
        $eventConn = $this->connectionPool->getConnectionForTable('tx_caucereports_status_event');
        $intConn = $this->connectionPool->getConnectionForTable('tx_caucereports_intervention');
        $commConn = $this->connectionPool->getConnectionForTable('tx_caucereports_communique');

        $sectors = [
            ['Av. León Velarde', -12.5934, -69.1892],
            ['Jr. Billinghurst', -12.5952, -69.1865],
            ['Av. Fitzcarrald', -12.5918, -69.1935],
            ['Av. 26 de Diciembre', -12.5895, -69.1980],
            ['Barrio Nuevo Milenio', -12.6012, -69.2015],
            ['Sector La Joya', -12.5840, -69.2102],
            ['Malecón Grau', -12.5940, -69.1805],
            ['Av. Circunvalación', -12.5990, -69.1948],
            ['Jr. Piura', -12.5968, -69.1880],
            ['Sector El Triunfo', -12.5785, -69.1760],
        ];

        $templates = [
            [1, 'participacion', 1, 'Bache y deterioro de calzada', 'Hundimiento en la vía vehicular que dificulta el tránsito diario en el sector.'],
            [2, 'ambiente', 2, 'Acumulación de residuos sólidos', 'Presencia de bolsas y desechos domésticos en punto de acopio vecinal.'],
            [3, 'ambiente', 3, 'Obstrucción de drenaje pluvial', 'Aniego tras lluvias intensas por obstrucción de cuneta y alcantarilla.'],
            [4, 'participacion', 4, 'Luminaria pública apagada', 'Poste de alumbrado público sin funcionamiento durante horario nocturno.'],
            [5, 'participacion', 1, 'Señalización peatonal desgastada', 'Cruce peatonal y señal preventiva con visibilidad reducida cerca de vía principal.'],
            [6, 'ambiente', 4, 'Mantenimiento de área verde', 'Parque vecinal requiere poda preventiva y limpieza de mobiliario urbano.'],
            [7, 'participacion', 5, 'Observación de infraestructura urbana', 'Vereda con losas desprendidas que dificulta el paso de personas mayores.'],
        ];

        $statuses = ['published', 'published', 'in_intervention', 'resolved', 'pending_moderation'];
        $now = time();

        for ($i = 1; $i <= 60; $i++) {
            $code = sprintf('CAU-DEMO-%03d', $i);
            $tpl = $templates[($i - 1) % count($templates)];
            $sec = $sectors[($i - 1) % count($sectors)];
            $status = $statuses[($i - 1) % count($statuses)];

            // Deterministic approximate offset inside Puerto Maldonado
            $lat = round($sec[1] + (($i % 7) - 3) * 0.0007, 7);
            $lon = round($sec[2] + (($i % 5) - 2) * 0.0007, 7);
            $createdAt = $now - ($i * 86400);

            $title = sprintf('[Simulado] %s en %s', $tpl[3], $sec[0]);
            $desc = sprintf(
                'Registro sintético de demostración (%s). %s Ubicación referencial aproximada en %s, Tambopata.',
                $code,
                $tpl[4],
                $sec[0]
            );

            $existingUid = $reportConn->fetchOne(
                'SELECT uid FROM tx_caucereports_report WHERE public_code = ? AND provenance = ?',
                [$code, 'synthetic']
            );

            $payload = [
                'pid' => self::PID_REPORTS,
                'tstamp' => $now,
                'deleted' => 0,
                'public_code' => $code,
                'scope' => $tpl[1],
                'territory' => 1,
                'category' => $tpl[0],
                'department' => $tpl[2],
                'title' => $title,
                'description' => $desc,
                'status' => $status,
                'latitude' => $lat,
                'longitude' => $lon,
                'location_consent' => 1,
                'provenance' => 'synthetic',
            ];

            if ($existingUid) {
                $uid = (int)$existingUid;
                if (!$dryRun) {
                    $reportConn->update('tx_caucereports_report', $payload, ['uid' => $uid]);
                }
                $stats['updated']++;
            } else {
                if (!$dryRun) {
                    $payload['crdate'] = $createdAt;
                    $reportConn->insert('tx_caucereports_report', $payload);
                    $uid = (int)$reportConn->lastInsertId();
                    $this->seedDemoChildren($eventConn, $intConn, $commConn, $uid, $code, $tpl[2], $tpl[3], $sec[0], $status, $createdAt, $i);
                }
                $stats['inserted']++;
            }
        }

        return $stats;
    }

    private function seedDemoChildren(
        Connection $eventConn,
        Connection $intConn,
        Connection $commConn,
        int $reportUid,
        string $code,
        int $departmentUid,
        string $topic,
        string $sector,
        string $status,
        int $createdAt,
        int $index,
    ): void {
        $eventConn->insert('tx_caucereports_status_event', [
            'pid' => self::PID_REPORTS,
            'crdate' => $createdAt,
            'tstamp' => $createdAt,
            'report' => $reportUid,
            'from_status' => '',
            'to_status' => 'pending_moderation',
            'actor' => 'demo_seed',
            'note' => 'Registro sintético ingresado para demostración del flujo ciudadano.',
        ]);

        if ($status !== 'pending_moderation') {
            $eventConn->insert('tx_caucereports_status_event', [
                'pid' => self::PID_REPORTS,
                'crdate' => $createdAt + 7200,
                'tstamp' => $createdAt + 7200,
                'report' => $reportUid,
                'from_status' => 'pending_moderation',
                'to_status' => 'published',
                'actor' => 'revisor_demo',
                'note' => 'Validación editorial simulada: caso publicado en el mapa referencial.',
            ]);
        }

        if ($status === 'in_intervention' || $status === 'resolved') {
            $intConn->insert('tx_caucereports_intervention', [
                'pid' => self::PID_REPORTS,
                'crdate' => $createdAt + 43200,
                'tstamp' => $createdAt + 43200,
                'report' => $reportUid,
                'department' => $departmentUid,
                'summary' => sprintf('Intervención simulada de seguimiento para %s en %s.', mb_strtolower($topic), $sector),
                'status' => $status === 'resolved' ? 'completed' : 'in_progress',
            ]);
        }

        if ($status === 'resolved' && $index <= 24) {
            $commConn->insert('tx_caucereports_communique', [
                'pid' => self::PID_REPORTS,
                'crdate' => $createdAt + 86400,
                'tstamp' => $createdAt + 86400,
                'report' => $reportUid,
                'title' => sprintf('[Simulado] Cierre de atención: %s en %s', $topic, $sector),
                'body' => sprintf('Comunicado simulado de demostración asociado al caso %s. Resume el seguimiento territorial registrado en %s.', $code, $sector),
                'status' => 'published',
                'origin' => 'synthetic',
                'source_json' => json_encode(['simulated' => true, 'code' => $code], JSON_THROW_ON_ERROR),
            ]);
        }
    }

    /** @return array{reports:int,events:int,interventions:int,communiques:int} */
    private function removeSyntheticDemo(bool $dryRun): array
    {
        $reportConn = $this->connectionPool->getConnectionForTable('tx_caucereports_report');
        $uids = array_map('intval', $reportConn->fetchFirstColumn(
            'SELECT uid FROM tx_caucereports_report WHERE provenance = ?',
            ['synthetic']
        ));
        if ($uids === []) {
            return ['reports' => 0, 'events' => 0, 'interventions' => 0, 'communiques' => 0];
        }

        $placeholders = implode(',', array_fill(0, count($uids), '?'));
        $events = (int)$this->connectionPool->getConnectionForTable('tx_caucereports_status_event')
            ->fetchOne("SELECT COUNT(*) FROM tx_caucereports_status_event WHERE report IN ($placeholders)", $uids);
        $interventions = (int)$this->connectionPool->getConnectionForTable('tx_caucereports_intervention')
            ->fetchOne("SELECT COUNT(*) FROM tx_caucereports_intervention WHERE report IN ($placeholders)", $uids);
        $communiques = (int)$this->connectionPool->getConnectionForTable('tx_caucereports_communique')
            ->fetchOne("SELECT COUNT(*) FROM tx_caucereports_communique WHERE report IN ($placeholders) OR origin = 'synthetic'", $uids);

        if (!$dryRun) {
            $this->connectionPool->getConnectionForTable('tx_caucereports_status_event')
                ->executeStatement("DELETE FROM tx_caucereports_status_event WHERE report IN ($placeholders)", $uids);
            $this->connectionPool->getConnectionForTable('tx_caucereports_intervention')
                ->executeStatement("DELETE FROM tx_caucereports_intervention WHERE report IN ($placeholders)", $uids);
            $this->connectionPool->getConnectionForTable('tx_caucereports_communique')
                ->executeStatement("DELETE FROM tx_caucereports_communique WHERE report IN ($placeholders) OR origin = 'synthetic'", $uids);
            $reportConn->executeStatement("DELETE FROM tx_caucereports_report WHERE uid IN ($placeholders)", $uids);
        }

        return [
            'reports' => count($uids),
            'events' => $events,
            'interventions' => $interventions,
            'communiques' => $communiques,
        ];
    }

    /** @param array<string, mixed> $doc */
    private function upsertDocument(bool $dryRun, array &$stats, array $doc): void
    {
        $conn = $this->connectionPool->getConnectionForTable('tx_caucereports_document');
        $existingUid = $conn->fetchOne(
            'SELECT uid FROM tx_caucereports_document WHERE deleted = 0 AND identifier = ?',
            [$doc['identifier']]
        );
        $now = time();
        $doc['pid'] = self::PID_DOCUMENTS;
        $doc['tstamp'] = $now;
        if ($existingUid) {
            if (!$dryRun) {
                $conn->update('tx_caucereports_document', $doc, ['uid' => (int)$existingUid]);
            }
            $stats['updated']++;
        } else {
            if (!$dryRun) {
                $doc['crdate'] = $now;
                $conn->insert('tx_caucereports_document', $doc);
            }
            $stats['inserted']++;
        }
    }

    /** @param array<string, mixed> $row */
    private function upsertHistoricalReport(Connection $conn, bool $dryRun, array &$stats, array $row): void
    {
        $existingUid = $conn->fetchOne(
            'SELECT uid FROM tx_caucereports_report WHERE public_code = ? AND provenance = ?',
            [$row['public_code'], 'historical']
        );
        if ($existingUid) {
            if (!$dryRun) {
                $conn->update('tx_caucereports_report', $row, ['uid' => (int)$existingUid]);
            }
            $stats['updated']++;
        } else {
            if (!$dryRun) {
                $row['crdate'] = $row['tstamp'];
                $conn->insert('tx_caucereports_report', $row);
            }
            $stats['inserted']++;
        }
    }

    /** @return array<string, mixed>|null */
    private function readDataset(string $filename): ?array
    {
        $path = self::DATASETS_DIR . $filename;
        if (!is_file($path)) {
            return null;
        }
        $decoded = json_decode((string)file_get_contents($path), true);
        return is_array($decoded) ? $decoded : null;
    }

    /** @return array{0:float,1:float} */
    private static function normalizeCoords(mixed $rawLat, mixed $rawLon): array
    {
        $lat = is_numeric($rawLat) ? (float)$rawLat : 0.0;
        $lon = is_numeric($rawLon) ? (float)$rawLon : 0.0;
        if (Geo::insideMadreDeDios($lat, $lon)) {
            return [round($lat, 7), round($lon, 7)];
        }
        // Handle swapped LAT/LON columns present in official MINCETUR CSV
        if (Geo::insideMadreDeDios($lon, $lat)) {
            return [round($lon, 7), round($lat, 7)];
        }
        return [0.0, 0.0];
    }

    private static function norm(string $text): string
    {
        return strtr(mb_strtolower(trim($text)), [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
    }
}
