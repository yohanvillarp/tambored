<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsCommand(
    name: 'tambored:editorial:seed',
    description: 'Instala el contenido editorial inicial de Cauce en tt_content y FAL sin pisar ediciones',
)]
final class SeedCauceEditorialCommand extends Command
{
    private const LEDGER = 'tx_tamboredsitepackage_seed';
    private const ITEMS = 'tx_tamboredsitepackage_item';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly StorageRepository $storageRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('adopt', null, InputOption::VALUE_REQUIRED, 'JSON revisado: clave de semilla a UID existente (o null para omitir)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        Bootstrap::initializeBackendAuthentication();
        if ((int)$GLOBALS['BE_USER']->workspace !== 0) {
            throw new \RuntimeException('La semilla inicial debe ejecutarse en LIVE.');
        }

        $blueprint = $this->editorialBlueprint();
        $adoptions = $this->readAdoptions($input->getOption('adopt'), $blueprint);
        $connection = $this->connectionPool->getConnectionForTable(self::LEDGER);
        foreach (['pages', 'tt_content', self::ITEMS, 'sys_file_reference'] as $table) {
            if ($connection !== $this->connectionPool->getConnectionForTable($table)) {
                throw new \RuntimeException('La semilla editorial y sus relaciones requieren la misma conexión de escritura.');
            }
        }

        $failures = 0;
        foreach ($blueprint as $pid => $blocks) {
            $previousUid = 0;
            foreach ($blocks as $key => $block) {
                try {
                    [$status, $uid] = $connection->transactional(
                        fn () => $this->seedBlock($connection, $pid, $previousUid, $key, $block, $adoptions),
                    );
                    if ($uid !== null) {
                        $previousUid = $uid;
                    }
                    $io->writeln(sprintf('%s: %s.', $key, $status));
                } catch (\RuntimeException | \Doctrine\DBAL\Exception $exception) {
                    $io->error($key . ': ' . $exception->getMessage());
                    $failures++;
                    // Preserve the order on retry and continue on independent pages.
                    break;
                }
            }
        }

        return $failures === 0 ? Command::SUCCESS : Command::FAILURE;
    }

    private function readAdoptions(?string $path, array $blueprint): array
    {
        if ($path === null) {
            return [];
        }

        $json = is_readable($path) ? file_get_contents($path) : false;
        $adoptions = $json === false ? null : json_decode($json, false, flags: JSON_THROW_ON_ERROR);
        if (!$adoptions instanceof \stdClass) {
            throw new \RuntimeException('Se esperaba un objeto JSON con claves de semilla y UIDs.');
        }

        $knownKeys = array_merge(...array_map('array_keys', array_values($blueprint)));
        foreach ((array)$adoptions as $key => $uid) {
            if (!in_array($key, $knownKeys, true) || ($uid !== null && (!is_int($uid) || $uid < 1))) {
                throw new \RuntimeException('Adopción editorial inválida: ' . $key);
            }
        }

        return (array)$adoptions;
    }

    /**
     * @return array{string, ?int} Status and anchor on the original page, when still present.
     */
    private function seedBlock(Connection $connection, int $pid, int $previousUid, string $key, array $block, array $adoptions): array
    {
        $entry = $connection->select(['content_uid'], self::LEDGER, ['seed_key' => $key])->fetchAssociative();
        if ($entry !== false) {
            $uid = $entry['content_uid'] === null ? null : (int)$entry['content_uid'];
            if (array_key_exists($key, $adoptions) && $adoptions[$key] !== $uid) {
                throw new \RuntimeException('La adopción contradice el registro de inicialización.');
            }
            return ['registrado', $this->sortingAnchor($connection, $uid, $pid)];
        }

        // Claim the key before writing. The unique constraint also protects concurrent invocations.
        $connection->insert(self::LEDGER, ['seed_key' => $key]);
        if (array_key_exists($key, $adoptions)) {
            $uid = $adoptions[$key];
            if ($uid === null) {
                return ['omisión registrada', null];
            }
            $query = $connection->createQueryBuilder();
            $query->getRestrictions()->removeAll();
            $record = $query->select('uid')->from('tt_content')
                ->where('uid = :uid', 't3ver_wsid = 0', 'sys_language_uid = 0', 't3ver_state = 0')
                ->setParameter('uid', $uid, Connection::PARAM_INT)
                ->executeQuery()->fetchOne();
            if ($record === false) {
                throw new \RuntimeException('El UID indicado debe corresponder al registro original en LIVE.');
            }
            $connection->update(self::LEDGER, ['content_uid' => $uid], ['seed_key' => $key]);
            return ['adoptado', $this->sortingAnchor($connection, $uid, $pid)];
        }

        $portal = strstr($key, '/', true);
        if ($connection->fetchOne(
            'SELECT uid FROM pages WHERE uid = ? AND tx_tambored_sitepackage_sitekey = ? AND deleted = 0 AND t3ver_wsid = 0',
            [$pid, $portal],
        ) === false) {
            throw new \RuntimeException(sprintf('Falta la página editorial %d. Ejecuta tambored:sites:ensure.', $pid));
        }

        // Include hidden, deleted and workspace rows when detecting old untracked content.
        $query = $connection->createQueryBuilder();
        $query->getRestrictions()->removeAll();
        $untracked = $query->select('c.uid')
            ->from('tt_content', 'c')
            ->leftJoin('c', self::LEDGER, 's', 's.content_uid = c.uid OR s.content_uid = c.t3ver_oid')
            ->where('s.seed_key IS NULL', 'c.pid = :pid', 'c.CType = :type', 'c.sys_language_uid = 0')
            ->setParameter('pid', $pid, Connection::PARAM_INT)
            ->setParameter('type', $block['CType'])
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();
        if ($untracked !== false) {
            throw new \RuntimeException(sprintf('UID %d sin registrar. Revisa su origen y usa --adopt.', $untracked));
        }

        $uid = $this->insertBlock($connection, $pid, $previousUid, $block);
        $connection->update(self::LEDGER, ['content_uid' => $uid], ['seed_key' => $key]);

        return ['creado', $uid];
    }

    private function sortingAnchor(Connection $connection, ?int $uid, int $pid): ?int
    {
        if ($uid === null) {
            return null;
        }

        return $connection->fetchOne(
            'SELECT uid FROM tt_content WHERE uid = ? AND pid = ? AND colPos = 0 AND deleted = 0'
            . ' AND t3ver_wsid = 0 AND t3ver_state = 0 AND sys_language_uid = 0',
            [$uid, $pid],
        ) === false ? null : $uid;
    }

    private function ensureFalImage(string $filename): int
    {
        $storage = $this->storageRepository->getDefaultStorage();
        if ($storage === null || !$storage->isPublic()) {
            throw new \RuntimeException('Configura un almacenamiento FAL predeterminado y público para las imágenes editoriales.');
        }

        $folderIdentifier = '/cauce/editorial/';
        $folder = $storage->hasFolder($folderIdentifier)
            ? $storage->getFolder($folderIdentifier)
            : $storage->createFolder('cauce/editorial', $storage->getRootLevelFolder());
        if ($storage->hasFile($folderIdentifier . $filename)) {
            return $storage->getFile($folderIdentifier . $filename)->getUid();
        }

        $source = Environment::getProjectPath()
            . '/packages/tambored_sitepackage/Resources/Public/Images/' . $filename;
        $temporary = GeneralUtility::tempnam('cauce-editorial-', '.jpg');
        try {
            if (!is_file($source) || !copy($source, $temporary)) {
                throw new \RuntimeException('No se pudo preparar la imagen editorial ' . $filename);
            }
            return $storage->addFile($temporary, $folder, $filename, DuplicationBehavior::CANCEL)->getUid();
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    private function insertBlock(Connection $connection, int $pid, int $previousUid, array $block): int
    {
        $parentKey = 'NEWblock';
        $content = [
            'pid' => $previousUid > 0 ? -$previousUid : $pid,
            'colPos' => 0,
            'CType' => $block['CType'],
            'header' => $block['header'],
            'bodytext' => $block['bodytext'] ?? '',
        ];
        foreach (['kicker', 'headline_accent', 'primary_label', 'primary_link', 'secondary_label', 'secondary_link',
            'coords', 'place', 'anchor', 'surface'] as $field) {
            $content['tx_tambored_' . $field] = $block[$field] ?? ($field === 'surface' ? 'paper' : '');
        }

        $datamap = [];
        $itemKeys = [];
        // DataHandler treats underscores in relation values as table separators.
        foreach ($block['items'] ?? [] as $index => $item) {
            $itemKey = 'NEWitem' . $index;
            $itemKeys[] = $itemKey;
            $datamap[self::ITEMS][$itemKey] = ['pid' => $pid] + $item;
        }
        if ($itemKeys !== []) {
            $content['tx_tambored_items'] = implode(',', $itemKeys);
        }

        $fileUid = null;
        if (isset($block['image'])) {
            $image = $block['image'];
            $fileUid = $this->ensureFalImage($image['file']);
            unset($image['file']);
            $datamap['sys_file_reference']['NEWimage'] = [
                'pid' => $pid,
                'uid_local' => $fileUid,
                'tablenames' => 'tt_content',
                'fieldname' => 'image',
                'table_local' => 'sys_file',
            ] + $image;
            $content['image'] = 'NEWimage';
        }

        $datamap = ['tt_content' => [$parentKey => $content]] + $datamap;
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start($datamap, []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException('DataHandler: ' . implode(' | ', $dataHandler->errorLog));
        }

        $ids = $dataHandler->substNEWwithIDs;
        $uid = (int)($ids[$parentKey] ?? 0);
        $saved = $connection->select(['tx_tambored_items', 'image'], 'tt_content', ['uid' => $uid])->fetchAssociative();
        $items = $connection->select(['uid'], self::ITEMS, [
            'pid' => $pid, 'parent_uid' => $uid, 'parent_table' => 'tt_content',
            'parent_field' => 'tx_tambored_items', 'deleted' => 0, 't3ver_wsid' => 0,
        ], orderBy: ['sorting' => 'ASC'])->fetchFirstColumn();
        $expectedItems = array_map(static fn (string $id): int => (int)($ids[$id] ?? 0), $itemKeys);
        if ($saved === false || (int)$saved['tx_tambored_items'] !== count($itemKeys)
            || array_map('intval', $items) !== $expectedItems
            || (int)$saved['image'] !== (int)($fileUid !== null)
            || ($fileUid !== null && $connection->select(['uid'], 'sys_file_reference', [
                'uid' => (int)($ids['NEWimage'] ?? 0), 'uid_local' => $fileUid, 'uid_foreign' => $uid,
                'tablenames' => 'tt_content', 'fieldname' => 'image',
                'pid' => $pid, 'deleted' => 0, 't3ver_wsid' => 0,
            ])->fetchOne() === false)
        ) {
            throw new \RuntimeException('DataHandler guardó una relación editorial incompleta.');
        }

        return $uid;
    }

    private function editorialBlueprint(): array
    {
        return [
            // Portada principal de Cauce (UID 200)
            200 => [
                'cauce/home/hero' => [
                    'CType' => 'cauce_hero',
                    'kicker' => 'Madre de Dios · Iniciativa cívica territorial',
                    'header' => 'Madre de Dios, conectada',
                    'headline_accent' => 'desde su gente.',
                    'bodytext' => 'Una plataforma independiente que reúne participación ciudadana, información local, transparencia, servicios y territorio. Inicia en Tambopata y Puerto Maldonado.',
                    'primary_label' => 'Explorar los portales',
                    'primary_link' => 't3://page?uid=200#ecosistema',
                    'secondary_label' => 'Conocer los territorios',
                    'secondary_link' => 't3://page?uid=200#territorios',
                    'coords' => '12°35\'S · 69°11\'W',
                    'place' => 'Tambopata · Puerto Maldonado',
                    'image' => [
                        'file' => 'madre-de-dios-hero.jpg',
                        'alternative' => 'Vista aérea del río Madre de Dios y la selva amazónica en Tambopata',
                        'title' => 'Territorio de Madre de Dios — Cauce',
                        'description' => 'Fotografía territorial de portada para Cauce (Tambopata, Madre de Dios).',
                    ],
                    'items' => [
                        [
                            'title' => 'Participación ciudadana',
                            'link' => 't3://page?uid=210',
                            'icon' => 'portal-participa',
                            'portal_key' => 'participa',
                        ],
                        [
                            'title' => 'Transparencia y datos',
                            'link' => 't3://page?uid=220',
                            'icon' => 'portal-transparencia',
                            'portal_key' => 'transparencia',
                        ],
                        [
                            'title' => 'Ambiente y conservación',
                            'link' => 't3://page?uid=13',
                            'icon' => 'portal-ambiente',
                            'portal_key' => 'ambiente',
                        ],
                    ],
                ],
                'cauce/home/ecosistema' => [
                    'CType' => 'cauce_ecosystem',
                    'anchor' => 'ecosistema',
                    'surface' => 'paper',
                    'kicker' => 'Ecosistema de portales',
                    'header' => 'Cada necesidad ciudadana tiene su propio espacio conectado.',
                    'bodytext' => 'Cauce articula seis portales especializados sobre una misma estructura editorial y de datos. Filtra según lo que buscas explorar hoy.',
                    'items' => [
                        [
                            'title' => 'Tambopata',
                            'subtitle' => 'Información local · Tambopata',
                            'body' => 'Comunicados, programas locales y avances territoriales vinculados a las acciones realizadas en la provincia.',
                            'link' => 't3://page?uid=9',
                            'link_label' => 'Entrar',
                            'icon' => 'portal-tambopata',
                            'group_key' => 'institucion',
                            'accent_color' => '#0F3D4C',
                            'portal_key' => 'tambopata',
                        ],
                        [
                            'title' => 'Participación',
                            'subtitle' => 'Reportes y mapa · Activo en Tambopata',
                            'body' => 'Reporta problemas urbanos con fotografía, revisa sugerencias editables, ubica el punto en el mapa y sigue su atención.',
                            'link' => 't3://page?uid=210',
                            'link_label' => 'Entrar',
                            'icon' => 'portal-participa',
                            'group_key' => 'ciudadania',
                            'accent_color' => '#C84B24',
                            'portal_key' => 'participa',
                        ],
                        [
                            'title' => 'Transparencia',
                            'subtitle' => 'Indicadores y registro · Activo en Tambopata',
                            'body' => 'Cifras obtenidas directamente de los registros del sistema, trazabilidad pública y consulta documental con citas verificables.',
                            'link' => 't3://page?uid=220',
                            'link_label' => 'Entrar',
                            'icon' => 'portal-transparencia',
                            'group_key' => 'institucion',
                            'accent_color' => '#1D352D',
                            'portal_key' => 'transparencia',
                        ],
                        [
                            'title' => 'Servicios',
                            'subtitle' => 'Trámites y orientación · Activo en Tambopata',
                            'body' => 'Espacio orientado a trámites claros, requisitos ordenados y guía ciudadana basada en información verificada.',
                            'link' => 't3://page?uid=230',
                            'link_label' => 'Entrar',
                            'icon' => 'portal-servicios',
                            'group_key' => 'guia',
                            'accent_color' => '#1E4E68',
                            'portal_key' => 'servicios',
                        ],
                        [
                            'title' => 'Turismo',
                            'subtitle' => 'Descubrimiento territorial · Activo en Tambopata',
                            'body' => 'Atractivos naturales, ríos, cultura amazónica y rutas curadas de Tambopata y Madre de Dios.',
                            'link' => 't3://page?uid=240',
                            'link_label' => 'Entrar',
                            'icon' => 'portal-turismo',
                            'group_key' => 'guia',
                            'accent_color' => '#B57415',
                            'portal_key' => 'turismo',
                        ],
                        [
                            'title' => 'Ambiente',
                            'subtitle' => 'Monitoreo y conservación · Mapa activo',
                            'body' => 'Comparte la base de reportes para alertas ambientales de residuos e inundaciones junto a programas de conservación.',
                            'link' => 't3://page?uid=13',
                            'link_label' => 'Entrar',
                            'icon' => 'portal-ambiente',
                            'group_key' => 'ciudadania',
                            'accent_color' => '#156B45',
                            'portal_key' => 'ambiente',
                        ],
                    ],
                ],
                'cauce/home/territorios' => [
                    'CType' => 'cauce_territories',
                    'anchor' => 'territorios',
                    'surface' => 'stone',
                    'kicker' => 'Alcance territorial',
                    'header' => 'Pensado desde Tambopata, preparado para Madre de Dios.',
                    'bodytext' => 'Cauce inicia su despliegue en Puerto Maldonado y Tambopata. Manu y Tahuamanu figuran como posibles expansiones futuras del mismo modelo, sin servicios activos por ahora.',
                    'items' => [
                        [
                            'title' => 'Tambopata',
                            'subtitle' => 'Primera implementación',
                            'body' => 'Territorio inicial centrado en Puerto Maldonado. Integra los portales activos, seguimiento ciudadano, mapa e indicadores verificables.',
                        ],
                        [
                            'title' => 'Manu',
                            'subtitle' => 'Expansión posible',
                            'body' => 'Sin servicios activos en esta etapa. Previsto a futuro con énfasis en conservación, información local y territorio.',
                        ],
                        [
                            'title' => 'Tahuamanu',
                            'subtitle' => 'Expansión posible',
                            'body' => 'Sin servicios activos en esta etapa. Previsto para extender la misma base hacia el corredor norte e Iñapari.',
                        ],
                    ],
                ],
                'cauce/home/principios' => [
                    'CType' => 'cauce_principles',
                    'anchor' => 'principios',
                    'surface' => 'night',
                    'kicker' => 'Principios de diseño',
                    'header' => 'Información conectada, datos reales e inteligencia artificial con criterio.',
                    'bodytext' => 'Cauce busca superar la fragmentación habitual entre portales locales: enlaza participación, gestión y rendición de cuentas manteniendo claridad y control humano.',
                    'items' => [
                        [
                            'title' => 'Un solo ecosistema, no sitios aislados',
                            'body' => 'Lo que ocurre en Participación y Ambiente alimenta directamente las cifras de Transparencia y los avances de Tambopata, sin duplicar esfuerzos ni perder trazabilidad.',
                            'icon' => 'portal-cauce',
                        ],
                        [
                            'title' => 'La inteligencia artificial asiste, las personas deciden',
                            'body' => 'La IA ayuda a estructurar propuestas, documentos y orientación, pero ninguna clasificación o publicación se da por definitiva sin confirmación ciudadana o revisión humana.',
                            'icon' => 'ai-sparkle',
                        ],
                        [
                            'title' => 'Cifras verificables, nunca inventadas',
                            'body' => 'Los indicadores se calculan exclusivamente a partir de registros comprobables. Los requisitos y datos de orientación provienen de contenidos curados, no de texto generado.',
                            'icon' => 'scales',
                        ],
                        [
                            'title' => 'Privacidad y trazabilidad por defecto',
                            'body' => 'Cada reporte pasa por revisión antes de publicarse en el mapa, respeta el consentimiento de ubicación y conserva el historial verificable de sus cambios de estado.',
                            'icon' => 'shield-check',
                        ],
                    ],
                ],
            ],

            // Páginas interiores de Cauce (UIDs 201, 202, 203)
            201 => [
                'cauce/la-plataforma/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'paper',
                    'kicker' => 'Arquitectura cívica',
                    'header' => 'Una sola base editorial y operativa para siete portales conectados.',
                    'bodytext' => 'Cauce organiza la información pública y la participación ciudadana sobre un CMS unificado. Los contenidos editoriales se administran en TYPO3, mientras que los reportes, intervenciones, comunicados e indicadores fluyen desde registros verificables.',
                    'primary_label' => 'Ir a Participación',
                    'primary_link' => 't3://page?uid=210',
                    'secondary_label' => 'Ver indicadores',
                    'secondary_link' => 't3://page?uid=220',
                ],
            ],
            202 => [
                'cauce/territorios/intro' => [
                    'CType' => 'cauce_territories',
                    'anchor' => 'territorios',
                    'surface' => 'stone',
                    'kicker' => 'Cobertura en Madre de Dios',
                    'header' => 'Tambopata como punto de partida y crecimiento gradual por provincia.',
                    'bodytext' => 'El modelo territorial de Cauce permite activar provincias de forma independiente compartiendo el mismo catálogo y estándares de transparencia.',
                    'items' => [
                        [
                            'title' => 'Tambopata',
                            'subtitle' => 'Territorio activo',
                            'body' => 'Incluye Puerto Maldonado y su entorno urbano-ambiental con reportes ciudadanos, mapa público, intervenciones e indicadores.',
                        ],
                        [
                            'title' => 'Manu',
                            'subtitle' => 'Próxima expansión',
                            'body' => 'Preparado para activar monitoreo ambiental, información local y rutas culturales sin duplicar infraestructura.',
                        ],
                        [
                            'title' => 'Tahuamanu',
                            'subtitle' => 'Próxima expansión',
                            'body' => 'Preparado para conectar el corredor norte e Iñapari bajo la misma estructura editorial.',
                        ],
                    ],
                ],
            ],
            203 => [
                'cauce/alcance-academico/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'paper',
                    'kicker' => 'Transparencia del proyecto',
                    'header' => 'Prototipo académico independiente de gobierno digital.',
                    'bodytext' => 'Cauce es una iniciativa universitaria independiente diseñada para investigar cómo las arquitecturas web abiertas y la inteligencia artificial responsable pueden mejorar la comunicación cívica en Madre de Dios. No representa a ninguna entidad estatal ni sustituye trámites o canales oficiales.',
                    'primary_label' => 'Volver al inicio de Cauce',
                    'primary_link' => 't3://page?uid=200',
                ],
            ],

            // Turismo (UID 240): Hero fotográfico FAL administrable desde TYPO3
            240 => [
                'turismo/home/hero' => [
                    'CType' => 'cauce_hero',
                    'kicker' => 'Turismo · Tambopata y Madre de Dios',
                    'header' => 'Ríos, selva viva y rutas curadas',
                    'headline_accent' => 'desde Tambopata.',
                    'bodytext' => 'Explora atractivos naturales y culturales verificados, arma tu itinerario de visita y conoce las condiciones reales de acceso en Madre de Dios.',
                    'primary_label' => 'Explorar atractivos',
                    'primary_link' => 't3://page?uid=241',
                    'secondary_label' => 'Ver información local',
                    'secondary_link' => 't3://page?uid=9',
                    'coords' => '12°36\'S · 69°02\'W',
                    'place' => 'Reserva Nacional Tambopata · Lago Sandoval',
                    'image' => [
                        'file' => 'tambopata-canopy.jpg',
                        'alternative' => 'Amanecer en el lago Sandoval y palmeras de aguaje en Tambopata, Madre de Dios',
                        'title' => 'Lago Sandoval y selva amazónica — Tambopata',
                        'description' => 'Fotografía editorial de portada para el portal de Turismo de Cauce.',
                    ],
                ],
            ],

            // Tambopata (UID 9) y sus áreas interiores (UIDs 10, 11, 12)
            9 => [
                'tambopata/home/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'stone',
                    'kicker' => 'Nota editorial de Tambopata',
                    'header' => 'Comunicación territorial enlazada con reportes e indicadores.',
                    'bodytext' => 'Este bloque vive en TYPO3 y permite a los editores publicar avisos territoriales, campañas locales y orientaciones sin alterar los comunicados verificados ni el mapa de casos.',
                    'primary_label' => 'Reportar una incidencia',
                    'primary_link' => 't3://page?uid=210',
                    'secondary_label' => 'Ver indicadores',
                    'secondary_link' => 't3://page?uid=220',
                ],
            ],
            10 => [
                'tambopata/gestion-ambiental/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'paper',
                    'kicker' => 'Área de gestión · Tambopata',
                    'header' => 'Gestión ambiental, limpieza pública y cuidado de cuencas.',
                    'bodytext' => 'Reúne programas de recolección de residuos, sensibilización ambiental y seguimiento de alertas ciudadanas en coordinación con el portal de Ambiente.',
                    'primary_label' => 'Ir al mapa ambiental',
                    'primary_link' => 't3://page?uid=13',
                ],
            ],
            11 => [
                'tambopata/desarrollo-social/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'paper',
                    'kicker' => 'Área de gestión · Tambopata',
                    'header' => 'Desarrollo social, inclusión y acompañamiento vecinal.',
                    'bodytext' => 'Espacio editorial para programas comunitarios, jornadas de atención y articulación con organizaciones vecinales de Puerto Maldonado y Tambopata.',
                    'primary_label' => 'Consultar trámites y servicios',
                    'primary_link' => 't3://page?uid=230',
                ],
            ],
            12 => [
                'tambopata/seguridad-ciudadana/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'paper',
                    'kicker' => 'Área de gestión · Tambopata',
                    'header' => 'Seguridad ciudadana, iluminación y prevención barrial.',
                    'bodytext' => 'Coordina reportes de alumbrado público, señalización vial y puntos críticos urbanos para mejorar la seguridad cotidiana en los barrios.',
                    'primary_label' => 'Reportar un punto crítico',
                    'primary_link' => 't3://page?uid=210',
                ],
            ],

            // Participación (UID 210) y su guía interior (UID 211)
            210 => [
                'participa/home/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'stone',
                    'kicker' => 'Garantías del proceso',
                    'header' => 'Tu reporte pasa por revisión humana antes de ser público.',
                    'bodytext' => 'La asistencia con IA propone categoría y redacción para ahorrarte tiempo, pero tú confirmas cada campo y el equipo editorial revisa la evidencia antes de publicarla en el mapa.',
                    'primary_label' => 'Cómo participar paso a paso',
                    'primary_link' => 't3://page?uid=211',
                    'secondary_label' => 'Ver indicadores en Transparencia',
                    'secondary_link' => 't3://page?uid=220',
                ],
            ],
            211 => [
                'participa/como-participar/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'paper',
                    'kicker' => 'Guía ciudadana',
                    'header' => 'Cómo enviar un reporte claro y seguir su atención.',
                    'bodytext' => 'Sigue cuatro pasos simples para registrar una incidencia en Puerto Maldonado y recibir tu código de seguimiento.',
                    'primary_label' => 'Abrir formulario de reporte',
                    'primary_link' => 't3://page?uid=210#estudio-reporte',
                    'items' => [
                        [
                            'title' => '1. Sube una fotografía real',
                            'body' => 'Procura enfocar el problema urbano o ambiental evitando rostros y placas visibles.',
                            'icon' => 'portal-participa',
                        ],
                        [
                            'title' => '2. Revisa y corrige la propuesta',
                            'body' => 'Ajusta la categoría, el título y el resumen con tus propias palabras.',
                            'icon' => 'ai-sparkle',
                        ],
                        [
                            'title' => '3. Ubica el punto en el mapa',
                            'body' => 'Confirma la ubicación aproximada en Tambopata y marca tu consentimiento.',
                            'icon' => 'map-pin',
                        ],
                        [
                            'title' => '4. Conserva tu código CAU',
                            'body' => 'Tras la revisión humana podrás ver tu caso en el mapa, las intervenciones y las cifras públicas.',
                            'icon' => 'shield-check',
                        ],
                    ],
                ],
            ],

            // Transparencia (UID 220), Servicios (UID 230) y Ambiente (UID 13)
            220 => [
                'transparencia/home/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'stone',
                    'kicker' => 'Metodología abierta',
                    'header' => 'Cada cifra proviene de un registro auditable en el sistema.',
                    'bodytext' => 'Los indicadores de esta página se calculan directamente desde los reportes públicos y sus cambios de estado. Ningún número es redactado manualmente ni generado por IA.',
                    'primary_label' => 'Explorar documentos con citas',
                    'primary_link' => 't3://page?uid=222',
                ],
            ],
            230 => [
                'servicios/home/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'stone',
                    'kicker' => 'Criterio editorial de servicios',
                    'header' => 'Requisitos claros provenientes del catálogo administrado.',
                    'bodytext' => 'La orientación de trámites se basa únicamente en fichas estructuradas mantenidas por editores. Si un trámite no figura aquí, consulta siempre los canales oficiales correspondientes.',
                    'primary_label' => 'Ver catálogo completo',
                    'primary_link' => 't3://page?uid=231',
                ],
            ],
            13 => [
                'ambiente/home/intro' => [
                    'CType' => 'cauce_editorial_band',
                    'surface' => 'paper',
                    'kicker' => 'Monitoreo colaborativo',
                    'header' => 'Alertas ambientales conectadas con programas de conservación.',
                    'bodytext' => 'Los reportes de residuos sólidos e inundaciones registrados por la ciudadanía se integran en este mapa junto a los programas ambientales administrados en TYPO3.',
                    'primary_label' => 'Ver programas ambientales',
                    'primary_link' => 't3://page?uid=15',
                    'secondary_label' => 'Reportar alerta ambiental',
                    'secondary_link' => 't3://page?uid=210#estudio-reporte',
                ],
            ],
        ];
    }
}
