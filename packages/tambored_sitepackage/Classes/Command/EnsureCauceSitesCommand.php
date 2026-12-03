<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Crea o reconoce las páginas raíz de Cauce en uids estables.
 * No borra contenido ajeno y puede ejecutarse más de una vez.
 */
#[AsCommand(
    name: 'tambored:sites:ensure',
    description: 'Asegura los árboles iniciales de los siete sitios de Cauce',
)]
final class EnsureCauceSitesCommand extends Command
{
    private const SENTINEL_UID = 299;
    private const NEXT_UID = 300;
    private const SITE_KEY_FIELD = 'tx_tambored_sitepackage_sitekey';

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        Bootstrap::initializeBackendAuthentication();

        $created = 0;
        $updated = 0;
        $unchanged = 0;
        foreach ([self::roots(), self::children()] as $batch) {
            $missing = [];
            foreach ($batch as $page) {
                $result = $this->classify($page);
                if ($result === 'missing') {
                    $missing[] = $page;
                    continue;
                }
                if ($result === 'unchanged') {
                    $unchanged++;
                    continue;
                }
                $this->updateOwnedPage($page, $result);
                $updated++;
                $io->writeln(sprintf('Actualizada la página %d (%s).', $page['uid'], $page['title']));
            }
            if ($missing !== []) {
                $this->insertPages($missing);
                $created += count($missing);
                foreach ($missing as $page) {
                    $io->writeln(sprintf('Creada la página %d (%s).', $page['uid'], $page['title']));
                }
            }
        }

        $this->ensureSentinel($io);
        $this->raiseAutoIncrement($io);
        $this->renameLegacyIntroductions($io);
        $io->success(sprintf('Páginas creadas: %d. Actualizadas: %d. Sin cambios: %d.', $created, $updated, $unchanged));

        return Command::SUCCESS;
    }

    /**
     * @param array{uid: int, pid: int, siteKey: string, title: string, slug: string, root: bool, legacyTitles: list<string>} $page
     * @return 'missing'|'unchanged'|array<string, int|string>
     */
    private function classify(array $page): string|array
    {
        $row = $this->findPage($page['uid']);
        if ($row === null) {
            return 'missing';
        }
        if ((int)$row['deleted'] === 1) {
            throw new \RuntimeException(sprintf(
                'La página %d está borrada y no se reutiliza. Restaúrala o elige otro uid antes de repetir el comando.',
                $page['uid'],
            ));
        }
        $siteKey = (string)$row[self::SITE_KEY_FIELD];
        if ($siteKey !== '' && $siteKey !== $page['siteKey']) {
            throw new \RuntimeException(sprintf(
                'La página %d pertenece a "%s" y el manifiesto espera "%s".',
                $page['uid'],
                $siteKey,
                $page['siteKey'],
            ));
        }
        if ((int)$row['pid'] !== $page['pid']) {
            throw new \RuntimeException(sprintf(
                'La página %d tiene pid %d y el manifiesto espera %d.',
                $page['uid'],
                (int)$row['pid'],
                $page['pid'],
            ));
        }

        $changes = [];
        if ($siteKey === '') {
            $changes[self::SITE_KEY_FIELD] = $page['siteKey'];
            if (in_array((string)$row['title'], $page['legacyTitles'], true)) {
                $changes['title'] = $page['title'];
            }
        }
        if ($page['root'] && (int)$row['is_siteroot'] !== 1) {
            $changes['is_siteroot'] = 1;
        }
        if ((string)$row['slug'] === '') {
            $changes['slug'] = $page['slug'];
        }

        return $changes === [] ? 'unchanged' : $changes;
    }

    /**
     * @param array{uid: int, pid: int, siteKey: string, title: string, slug: string, root: bool, legacyTitles: list<string>} $page
     * @param array<string, int|string> $changes
     */
    private function updateOwnedPage(array $page, array $changes): void
    {
        $this->runDataHandler([
            'pages' => [
                $page['uid'] => $changes,
            ],
        ]);
    }

    /**
     * @param list<array{uid: int, pid: int, siteKey: string, title: string, slug: string, root: bool, legacyTitles: list<string>}> $pages
     */
    private function insertPages(array $pages): void
    {
        $data = ['pages' => []];
        $suggested = [];
        foreach ($pages as $page) {
            $suggested['pages:' . $page['uid']] = true;
            $record = [
                'uid' => $page['uid'],
                'pid' => $page['pid'],
                'title' => $page['title'],
                'slug' => $page['slug'],
                'doktype' => 1,
                'hidden' => 0,
                'is_siteroot' => $page['root'] ? 1 : 0,
                self::SITE_KEY_FIELD => $page['siteKey'],
            ];
            if ($page['root']) {
                $record['backend_layout'] = 'pagets__Home';
                $record['backend_layout_next_level'] = 'pagets__default';
            }
            $data['pages']['NEW' . $page['uid']] = $record;
        }
        $dataHandler = $this->runDataHandler($data, $suggested);
        foreach ($pages as $page) {
            $newId = (int)($dataHandler->substNEWwithIDs['NEW' . $page['uid']] ?? 0);
            if ($newId !== $page['uid']) {
                throw new \RuntimeException(sprintf(
                    'La página "%s" se insertó con uid %d y el manifiesto reserva %d.',
                    $page['title'],
                    $newId,
                    $page['uid'],
                ));
            }
        }
    }

    /**
     * @param array<string, array<int|string, array<string, mixed>>> $data
     * @param array<string, true> $suggestedInsertUids
     */
    private function runDataHandler(array $data, array $suggestedInsertUids = []): DataHandler
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        foreach ($suggestedInsertUids as $key => $value) {
            $dataHandler->suggestedInsertUids[$key] = $value;
        }
        $dataHandler->start($data, []);
        $dataHandler->process_datamap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException('DataHandler: ' . implode(' ', $dataHandler->errorLog));
        }

        return $dataHandler;
    }

    private function ensureSentinel(SymfonyStyle $io): void
    {
        $row = $this->findPage(self::SENTINEL_UID);
        if ($row === null) {
            $dataHandler = $this->runDataHandler([
                'pages' => [
                    'NEW' . self::SENTINEL_UID => [
                        'uid' => self::SENTINEL_UID,
                        'pid' => 0,
                        'title' => 'Reservado — banda de uids de Cauce',
                        'slug' => '/reservado-cauce-uids',
                        'doktype' => 254,
                        'hidden' => 1,
                        'is_siteroot' => 0,
                        self::SITE_KEY_FIELD => 'cauce-reserved',
                    ],
                ],
            ], ['pages:' . self::SENTINEL_UID => true]);
            $newId = (int)($dataHandler->substNEWwithIDs['NEW' . self::SENTINEL_UID] ?? 0);
            if ($newId !== self::SENTINEL_UID) {
                throw new \RuntimeException(sprintf('El centinela se insertó con uid %d.', $newId));
            }
            $row = $this->findPage(self::SENTINEL_UID);
            $io->writeln('Creada la página centinela ' . self::SENTINEL_UID . '.');
        }
        if ($row === null) {
            throw new \RuntimeException('No se pudo leer la página centinela.');
        }
        if ((string)$row[self::SITE_KEY_FIELD] !== 'cauce-reserved') {
            throw new \RuntimeException(sprintf(
                'La página %d existe y no es el centinela de Cauce.',
                self::SENTINEL_UID,
            ));
        }
        if ((int)$row['deleted'] === 1) {
            return;
        }
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([], [
            'pages' => [
                self::SENTINEL_UID => [
                    'delete' => 1,
                ],
            ],
        ]);
        $dataHandler->process_cmdmap();
        if ($dataHandler->errorLog !== []) {
            throw new \RuntimeException('DataHandler: ' . implode(' ', $dataHandler->errorLog));
        }
        $io->writeln('La página centinela queda fuera del árbol visible y conserva su uid.');
    }

    private function renameLegacyIntroductions(SymfonyStyle $io): void
    {
        $replacements = [
            51 => [
                'header' => '¿Qué es Cauce?',
                'bodytext' => '<p>Cauce es un prototipo académico de participación ciudadana. Tambopata es su primera implementación. No representa a una entidad gubernamental ni sustituye canales oficiales de información pública.</p>',
                'legacyHeader' => '¿Qué es TamboRed?',
            ],
            53 => [
                'header' => 'Un portal de demostración',
                'bodytext' => '<p>Ambiente es un espacio de demostración académica dentro de Cauce para organizar programas y publicaciones de temática ambiental. No representa a una entidad gubernamental ni sustituye canales oficiales de información pública.</p>',
                'legacyHeader' => 'Un portal temático de demostración',
            ],
        ];
        foreach ($replacements as $uid => $replacement) {
            $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tt_content');
            $row = $queryBuilder
                ->select('uid', 'header', 'bodytext')
                ->from('tt_content')
                ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
                ->executeQuery()
                ->fetchAssociative();
            if ($row === false || (string)$row['header'] !== $replacement['legacyHeader']) {
                continue;
            }
            $this->runDataHandler([
                'tt_content' => [
                    $uid => [
                        'header' => $replacement['header'],
                        'bodytext' => $replacement['bodytext'],
                    ],
                ],
            ]);
            $io->writeln(sprintf('Actualizado el texto de demostración %d.', $uid));
        }
    }

    private function raiseAutoIncrement(SymfonyStyle $io): void
    {
        $connection = $this->connectionPool->getConnectionForTable('pages');
        $autoIncrement = (int)$connection->executeQuery(
            'SELECT AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['pages'],
        )->fetchOne();
        if ($autoIncrement >= self::NEXT_UID) {
            $io->writeln(sprintf('AUTO_INCREMENT de pages ya está en %d.', $autoIncrement));
            return;
        }
        $connection->executeStatement('ALTER TABLE pages AUTO_INCREMENT = ' . self::NEXT_UID);
        $io->writeln(sprintf('AUTO_INCREMENT de pages pasa de %d a %d.', $autoIncrement, self::NEXT_UID));
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findPage(int $uid): ?array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll();
        $row = $queryBuilder
            ->select('uid', 'pid', 'title', 'slug', 'doktype', 'hidden', 'deleted', 'is_siteroot', self::SITE_KEY_FIELD)
            ->from('pages')
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($uid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative();

        return $row === false ? null : $row;
    }

    /**
     * @return list<array{uid: int, pid: int, siteKey: string, title: string, slug: string, root: bool, legacyTitles: list<string>}>
     */
    private static function roots(): array
    {
        return [
            self::page(200, 0, 'cauce', 'Cauce', '/', true),
            self::page(9, 0, 'tambopata', 'Tambopata', '/', true, ['TamboRed']),
            self::page(210, 0, 'participa', 'Participación', '/', true),
            self::page(220, 0, 'transparencia', 'Transparencia', '/', true),
            self::page(230, 0, 'servicios', 'Servicios', '/', true),
            self::page(240, 0, 'turismo', 'Turismo', '/', true),
            self::page(13, 0, 'ambiente', 'Ambiente', '/', true, ['TamboRed Ambiental']),
        ];
    }

    /**
     * @return list<array{uid: int, pid: int, siteKey: string, title: string, slug: string, root: bool, legacyTitles: list<string>}>
     */
    private static function children(): array
    {
        return [
            self::page(201, 200, 'cauce', 'La plataforma', '/la-plataforma', false),
            self::page(202, 200, 'cauce', 'Territorios', '/territorios', false),
            self::page(203, 200, 'cauce', 'Alcance académico', '/alcance-academico', false),
            self::page(10, 9, 'tambopata', 'Gestión Ambiental', '/gestion-ambiental', false),
            self::page(11, 9, 'tambopata', 'Desarrollo Social', '/desarrollo-social', false),
            self::page(12, 9, 'tambopata', 'Seguridad Ciudadana', '/seguridad-ciudadana', false),
            self::page(211, 210, 'participa', 'Cómo participar', '/como-participar', false),
            self::page(212, 210, 'participa', 'Mapa de reportes', '/mapa', false),
            self::page(221, 220, 'transparencia', 'Indicadores', '/indicadores', false),
            self::page(222, 220, 'transparencia', 'Documentos', '/documentos', false),
            self::page(231, 230, 'servicios', 'Catálogo', '/catalogo', false),
            self::page(241, 240, 'turismo', 'Atractivos', '/atractivos', false),
            self::page(14, 13, 'ambiente', 'Publicaciones', '/publicaciones', false),
            self::page(15, 13, 'ambiente', 'Programas ambientales', '/programas-ambientales', false),
        ];
    }

    /**
     * @param list<string> $legacyTitles
     * @return array{uid: int, pid: int, siteKey: string, title: string, slug: string, root: bool, legacyTitles: list<string>}
     */
    private static function page(
        int $uid,
        int $pid,
        string $siteKey,
        string $title,
        string $slug,
        bool $root,
        array $legacyTitles = [],
    ): array {
        return [
            'uid' => $uid,
            'pid' => $pid,
            'siteKey' => $siteKey,
            'title' => $title,
            'slug' => $slug,
            'root' => $root,
            'legacyTitles' => $legacyTitles,
        ];
    }
}
