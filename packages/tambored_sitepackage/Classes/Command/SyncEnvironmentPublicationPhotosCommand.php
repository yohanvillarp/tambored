<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Site\SiteFinder;

#[AsCommand(
    name: 'tambored:environment:sync-publication-photos',
    description: 'Asocia fotografías FAL diferenciadas y con créditos al carrusel de Ambiente /publicaciones de forma idempotente.',
)]
final class SyncEnvironmentPublicationPhotosCommand extends Command
{
    /**
     * Correspondencia temática por orden de publicación en Ambiente (/publicaciones),
     * reutilizando fotografías reales en fileadmin/cauce/territorio/ con licencias CC verificadas.
     *
     * @var list<array{match: string, file: string, title: string, alternative: string, description: string}>
     */
    private const PHOTOS = [
        [
            'match' => 'plan maestro',
            'file' => '/cauce/territorio/lago-sandoval-tambopata.jpg',
            'title' => 'Lago Sandoval, Reserva Nacional Tambopata',
            'alternative' => 'Palmeras de aguaje reflejadas en las aguas tranquilas del Lago Sandoval en la Reserva Nacional Tambopata',
            'description' => 'Lago Sandoval, Reserva Nacional Tambopata. Foto: Ozesama (CC BY-SA 4.0, Wikimedia Commons).',
        ],
        [
            'match' => 'monitoreo de agua',
            'file' => '/cauce/territorio/rio-tambopata.jpg',
            'title' => 'Río Tambopata bajo cielo de tormenta amazónica',
            'alternative' => 'Río Tambopata y ribera boscosa bajo nubes de tormenta en Madre de Dios',
            'description' => 'Río Tambopata, Madre de Dios. Foto: andy_king50 (CC BY-SA 3.0, Wikimedia Commons).',
        ],
        [
            'match' => 'inundaciones',
            'file' => '/cauce/territorio/malecon-puerto-maldonado.jpg',
            'title' => 'Defensa ribereña sobre el Río Madre de Dios en Puerto Maldonado',
            'alternative' => 'Obras de defensa ribereña sobre las barrancas arcillosas del Río Madre de Dios en Puerto Maldonado',
            'description' => 'Defensa ribereña del Río Madre de Dios, Puerto Maldonado. Foto: Adan Smith (CC BY-SA 3.0, Wikimedia Commons).',
        ],
        [
            'match' => 'residuos',
            'file' => '/cauce/territorio/puerto-maldonado-aerea.jpg',
            'title' => 'Vista aérea de Puerto Maldonado y confluencia del Río Madre de Dios',
            'alternative' => 'Fotografía aérea de Puerto Maldonado en la confluencia de los ríos Madre de Dios y Tambopata rodeados de selva amazónica',
            'description' => 'Confluencia de los ríos Madre de Dios y Tambopata, Puerto Maldonado. Foto: Oton Barros (CC BY-SA 2.0, Wikimedia Commons).',
        ],
        [
            'match' => 'reserva nacional tambopata',
            'file' => '/cauce/territorio/collpa-reserva-tambopata.jpg',
            'title' => 'Guacamayos en collpa de la Reserva Nacional Tambopata',
            'alternative' => 'Guacamayos rojos y azul-amarillos sobre una collpa de arcilla en la Reserva Nacional Tambopata',
            'description' => 'Collpa de guacamayos, Reserva Nacional Tambopata. Foto: Brian Ralphs (CC BY 2.0, Wikimedia Commons).',
        ],
    ];

    public function __construct(
        private readonly SiteFinder $sites,
        private readonly ConnectionPool $connections,
        private readonly StorageRepository $storages,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Aplica los cambios en sys_file_reference y tt_content (sin esta opción solo muestra el plan).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $apply = (bool)$input->getOption('apply');
        $site = $this->sites->getSiteByIdentifier('ambiente');
        $rootPid = $site->getRootPageId();

        $pagesConn = $this->connections->getConnectionForTable('pages');
        $pageUid = (int)$pagesConn->fetchOne(
            'SELECT uid FROM pages WHERE pid = ? AND slug = ? AND deleted = 0 AND t3ver_wsid = 0 ORDER BY uid ASC LIMIT 1',
            [$rootPid, '/publicaciones'],
        );
        if ($pageUid <= 0) {
            $output->writeln('<error>No se encontró la página /publicaciones bajo el sitio ambiente.</error>');
            return Command::FAILURE;
        }

        $contentConn = $this->connections->getConnectionForTable('tt_content');
        $band = $contentConn->fetchAssociative(
            'SELECT uid, pid, header, image FROM tt_content WHERE pid = ? AND CType = ? AND deleted = 0 AND hidden = 0 AND t3ver_wsid = 0 ORDER BY sorting ASC LIMIT 1',
            [$pageUid, 'cauce_editorial_band'],
        );
        if ($band === false) {
            $output->writeln('<error>No se encontró un bloque cauce_editorial_band activo en /publicaciones.</error>');
            return Command::FAILURE;
        }
        $contentUid = (int)$band['uid'];

        $itemsConn = $this->connections->getConnectionForTable('tx_tamboredsitepackage_item');
        $items = $itemsConn->fetchAllAssociative(
            'SELECT uid, title FROM tx_tamboredsitepackage_item WHERE parent_uid = ? AND parent_table = ? AND deleted = 0 AND hidden = 0 AND t3ver_wsid = 0 ORDER BY sorting ASC',
            [$contentUid, 'tt_content'],
        );
        if ($items === []) {
            $output->writeln('<comment>El bloque no tiene publicaciones hijas activas.</comment>');
            return Command::SUCCESS;
        }

        $refConn = $this->connections->getConnectionForTable('sys_file_reference');
        $existingRefs = $refConn->fetchAllAssociative(
            'SELECT uid, uid_local, sorting_foreign, title, alternative, description FROM sys_file_reference WHERE tablenames = ? AND fieldname = ? AND uid_foreign = ? AND deleted = 0 AND t3ver_wsid = 0 ORDER BY sorting_foreign ASC, uid ASC',
            ['tt_content', 'image', $contentUid],
        );

        $distinctFiles = array_values(array_unique(array_map(static fn (array $r): int => (int)$r['uid_local'], $existingRefs)));
        if (count($existingRefs) >= count($items) && count($distinctFiles) >= count($items)) {
            $output->writeln(sprintf(
                '<info>Sin cambios: el bloque tt_content:%d ya tiene %d fotografías FAL diferenciadas para %d publicaciones.</info>',
                $contentUid,
                count($distinctFiles),
                count($items),
            ));
            return Command::SUCCESS;
        }

        // Resolver archivos FAL por identificador de almacenamiento por defecto (storage 1)
        $storage = $this->storages->getDefaultStorage();
        if ($storage === null) {
            $output->writeln('<error>No se encontró el almacenamiento FAL por defecto.</error>');
            return Command::FAILURE;
        }
        $resolved = [];
        foreach ($items as $idx => $item) {
            $spec = $this->matchPhoto((string)$item['title'], $idx);
            if ($spec === null || !$storage->hasFile($spec['file'])) {
                $output->writeln(sprintf('<error>Archivo FAL no encontrado: %s</error>', $spec['file'] ?? '(ninguno)'));
                return Command::FAILURE;
            }
            $file = $storage->getFile($spec['file']);
            $resolved[] = [
                'itemTitle' => (string)$item['title'],
                'fileUid' => $file->getUid(),
                'fileIdentifier' => $spec['file'],
                'title' => $spec['title'],
                'alternative' => $spec['alternative'],
                'description' => $spec['description'],
                'sorting' => $idx + 1,
            ];
        }

        $output->writeln(sprintf(
            'Bloque detectado: tt_content:%d (página %d, %d publicaciones, %d referencia(s) FAL actual(es)).',
            $contentUid,
            $pageUid,
            count($items),
            count($existingRefs),
        ));
        foreach ($resolved as $entry) {
            $output->writeln(sprintf(
                '  [%d] %s -> %s (sys_file:%d)',
                $entry['sorting'],
                $entry['itemTitle'],
                $entry['fileIdentifier'],
                $entry['fileUid'],
            ));
        }

        if (!$apply) {
            $output->writeln('<comment>Modo simulación (dry-run). Ejecuta con --apply para guardar las referencias FAL.</comment>');
            return Command::SUCCESS;
        }

        $now = time();
        $refConn->transactional(function () use ($refConn, $contentConn, $existingRefs, $resolved, $contentUid, $pageUid, $now): void {
            // Reutiliza las referencias existentes en orden para no perder UIDs y añade las faltantes.
            foreach ($resolved as $idx => $entry) {
                if (isset($existingRefs[$idx])) {
                    $ref = $existingRefs[$idx];
                    $refConn->update('sys_file_reference', [
                        'uid_local' => $entry['fileUid'],
                        'sorting_foreign' => $entry['sorting'],
                        'title' => $entry['title'],
                        'alternative' => $entry['alternative'],
                        'description' => $entry['description'],
                        'tstamp' => $now,
                    ], ['uid' => (int)$ref['uid']]);
                } else {
                    $refConn->insert('sys_file_reference', [
                        'pid' => $pageUid,
                        'tstamp' => $now,
                        'crdate' => $now,
                        'uid_local' => $entry['fileUid'],
                        'uid_foreign' => $contentUid,
                        'tablenames' => 'tt_content',
                        'fieldname' => 'image',
                        'sorting_foreign' => $entry['sorting'],
                        'title' => $entry['title'],
                        'alternative' => $entry['alternative'],
                        'description' => $entry['description'],
                        'hidden' => 0,
                        'deleted' => 0,
                    ]);
                }
            }
            $contentConn->update('tt_content', [
                'image' => count($resolved),
                'tstamp' => $now,
            ], ['uid' => $contentUid]);
        });

        $output->writeln(sprintf('<info>Actualizado tt_content:%d con %d fotografías FAL diferenciadas.</info>', $contentUid, count($resolved)));
        return Command::SUCCESS;
    }

    /**
     * @return array{match: string, file: string, title: string, alternative: string, description: string}|null
     */
    private function matchPhoto(string $title, int $index): ?array
    {
        $normalized = mb_strtolower($title);
        foreach (self::PHOTOS as $spec) {
            if (str_contains($normalized, $spec['match'])) {
                return $spec;
            }
        }
        return self::PHOTOS[$index % count(self::PHOTOS)] ?? null;
    }
}
