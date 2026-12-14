<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsCommand(name: 'tambored:participation:reorganize', description: 'Reubica los componentes existentes de Participación en Layout')]
final class ReorganizeParticipationCommand extends Command
{
    private const LEDGER = 'tx_tamboredsitepackage_seed';
    private const MIGRATION = 'participa/migration/navigation-v1';
    private const CONTENT = 'tt_content';
    private const ITEMS = 'tx_tamboredsitepackage_item';

    public function __construct(private readonly ConnectionPool $connections)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Aplica la reorganización en LIVE');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $db = $this->connections->getConnectionForTable(self::LEDGER);
        foreach ([self::CONTENT, self::ITEMS] as $table) {
            if ($db !== $this->connections->getConnectionForTable($table)) {
                throw new \RuntimeException('La reorganización requiere una conexión común.');
            }
        }
        if ($db->count('seed_key', self::LEDGER, ['seed_key' => self::MIGRATION]) > 0) {
            $output->writeln('La reorganización ya está registrada.');
            return self::SUCCESS;
        }

        $db->transactional(function () use ($db, $input, $output): void {
            if ($input->getOption('apply')) {
                Bootstrap::initializeBackendAuthentication();
                if ((int)$GLOBALS['BE_USER']->workspace !== 0) {
                    throw new \RuntimeException('Ejecuta la reorganización en LIVE.');
                }
                $db->insert(self::LEDGER, ['seed_key' => self::MIGRATION]);
            }
            [$moves, $updates] = $this->plan($db);
            $output->writeln(sprintf('%s%d movimientos, %d ajustes editoriales.',
                $input->getOption('apply') ? '' : 'Vista previa: ', count($moves), array_sum(array_map('count', $updates))));
            if (!$input->getOption('apply')) {
                return;
            }
            foreach ($moves as $uid => $target) {
                self::write([], [self::CONTENT => [$uid => ['move' => $target]]]);
            }
            if ($updates !== []) {
                self::write($updates, []);
            }
        });
        return self::SUCCESS;
    }

    private function plan(Connection $db): array
    {
        if ($db->count('uid', 'pages', [
            'uid' => 212, 'pid' => 210, 'tx_tambored_sitepackage_sitekey' => 'participa', 'deleted' => 0, 'hidden' => 0, 't3ver_wsid' => 0,
        ]) !== 1 || !$this->block($db, 'map/composition/map', 'cauce_public_map', 212, visible: true)) {
            throw new \RuntimeException('No se encontró el mapa público de Participación en su página especializada.');
        }

        $home = [];
        foreach (['heading' => 'cauce_participa_heading', 'report-form' => 'cauce_report_form',
            'tracking' => 'cauce_private_tracking', 'pulse' => 'cauce_participa_pulse'] as $key => $type) {
            $row = $this->block($db, 'composition/' . $key, $type, 210);
            if ($row !== false) {
                $home[] = $row;
            }
        }
        $moves = [];
        $updates = [];
        $ordered = $home;
        usort($ordered, static fn (array $a, array $b): int => [$a['sorting'], $a['uid']] <=> [$b['sorting'], $b['uid']]);
        if ($home !== $ordered) {
            // Skip the prefix that already has the intended relative order.
            $previousSorting = null;
            $needsMove = false;
            foreach ($home as $i => $row) {
                if ($previousSorting !== null && $row['sorting'] <= $previousSorting) {
                    $needsMove = true;
                }
                if ($needsMove) {
                    $moves[(int)$row['uid']] = -(int)$home[$i - 1]['uid'];
                }
                $previousSorting = $row['sorting'];
            }
        }

        $guide = $this->block($db, 'como-participar/intro', 'cauce_editorial_band', 211);
        $story = $this->block($db, 'composition/story', 'cauce_participation_story', 210);
        $comparison = $this->block($db, 'composition/comparison', 'cauce_evidence_comparison', 210);
        if ($story !== false) {
            $moves[(int)$story['uid']] = 211;
        }
        if ($comparison !== false) {
            $anchor = $guide ?: $story;
            $moves[(int)$comparison['uid']] = $anchor ? -(int)$anchor['uid'] : 211;
        }
        $intro = $this->block($db, 'home/intro', 'cauce_editorial_band', 210);
        if ($intro !== false) {
            if ($intro['header'] === 'Tu reporte pasa por revisión humana antes de ser público.'
                && $intro['bodytext'] === 'La asistencia con IA propone categoría y redacción para ahorrarte tiempo, pero tú confirmas cada campo y el equipo editorial revisa la evidencia antes de publicarla en el mapa.'
                && $intro['tx_tambored_primary_link'] === 't3://page?uid=211'
                && $intro['tx_tambored_secondary_link'] === 't3://page?uid=220'
                && (int)$intro['tx_tambored_items'] === 0 && (int)$intro['image'] === 0) {
                $updates[self::CONTENT][(int)$intro['uid']] = ['hidden' => 1];
            } else {
                $anchor = $comparison ?: $guide ?: $story;
                $moves[(int)$intro['uid']] = $anchor ? -(int)$anchor['uid'] : 211;
            }
        }
        $duplicateMap = $this->block($db, 'composition/map', 'cauce_public_map', 210, visible: true);
        if ($duplicateMap !== false) {
            $updates[self::CONTENT][(int)$duplicateMap['uid']] = ['hidden' => 1];
        }
        if ($guide !== false) {
            $this->updateGuide($db, $guide, $updates);
        }

        $this->checkWorkspaces($db, self::CONTENT, array_unique([...array_keys($moves), ...array_keys($updates[self::CONTENT] ?? [])]));
        $this->checkWorkspaces($db, self::ITEMS, array_keys($updates[self::ITEMS] ?? []));
        return [$moves, $updates];
    }

    private function updateGuide(Connection $db, array $guide, array &$updates): void
    {
        $copy = require __DIR__ . '/../../Configuration/Seed/ParticipationGuide.php';
        if ($guide['header'] === 'Cómo enviar un reporte claro y seguir su atención.'
            && $guide['bodytext'] === 'Sigue cuatro pasos simples para registrar una incidencia en Puerto Maldonado y recibir tu código de seguimiento.') {
            $updates[self::CONTENT][(int)$guide['uid']] = ['header' => $copy['header'], 'bodytext' => $copy['bodytext']];
        }
        $steps = [
            '1. Sube una fotografía real' => 'Procura enfocar el problema urbano o ambiental evitando rostros y placas visibles.',
            '2. Revisa y corrige la propuesta' => 'Ajusta la categoría, el título y el resumen con tus propias palabras.',
            '3. Ubica el punto en el mapa' => 'Confirma la ubicación aproximada en Tambopata y marca tu consentimiento.',
            '4. Guarda tu comprobante privado' => 'Usa el comprobante para saber si el reporte sigue en revisión o requiere información. El código CAU sirve para consultar el caso cuando se publique.',
            '4. Conserva tu código CAU' => 'Tras la revisión humana podrás ver tu caso en el mapa, las intervenciones y las cifras públicas.',
        ];
        foreach ($db->select(['uid', 'title', 'body', 'link'], self::ITEMS, [
            'parent_uid' => (int)$guide['uid'], 'parent_table' => self::CONTENT, 'parent_field' => 'tx_tambored_items',
            'deleted' => 0, 'hidden' => 0, 't3ver_wsid' => 0,
        ])->fetchAllAssociative() as $item) {
            if ($item['link'] === '' && ($steps[$item['title']] ?? null) === $item['body']) {
                $updates[self::ITEMS][(int)$item['uid']] = ['hidden' => 1];
            }
        }
    }

    private function block(Connection $db, string $key, string $type, int $page, bool $visible = false): array|false
    {
        $uid = $db->select(['content_uid'], self::LEDGER, ['seed_key' => 'participa/' . $key])->fetchOne();
        if (!$uid) {
            return false;
        }
        $criteria = ['uid' => (int)$uid, 'pid' => $page, 'CType' => $type, 'colPos' => 0,
            'sys_language_uid' => 0, 'deleted' => 0, 't3ver_wsid' => 0, 't3ver_state' => 0];
        return $db->select(['*'], self::CONTENT, $criteria + ($visible ? ['hidden' => 0] : []))->fetchAssociative();
    }

    private function checkWorkspaces(Connection $db, string $table, array $uids): void
    {
        if ($uids !== [] && $db->fetchOne(
            'SELECT uid FROM ' . $table . ' WHERE t3ver_oid IN (?) AND t3ver_wsid > 0 AND deleted = 0 LIMIT 1',
            [array_values($uids)], [Connection::PARAM_INT_ARRAY],
        ) !== false) {
            throw new \RuntimeException('Publica o descarta los borradores de los componentes afectados antes de reorganizar Layout.');
        }
    }

    private static function write(array $data, array $commands): void
    {
        $handler = GeneralUtility::makeInstance(DataHandler::class);
        $handler->start($data, $commands);
        $commands === [] ? $handler->process_datamap() : $handler->process_cmdmap();
        if ($handler->errorLog !== []) {
            throw new \RuntimeException(implode(' | ', $handler->errorLog));
        }
    }
}
