<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[AsCommand(name: 'tambored:editorial:refine', description: 'Ajusta los avisos editoriales y el orden de la guía ciudadana')]
final class RefinePortalCopyCommand extends Command
{
    private const ITEM = 'tx_tamboredsitepackage_item';

    public function __construct(private readonly ConnectionPool $connections)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        Bootstrap::initializeBackendAuthentication();
        $db = $this->connections->getConnectionForTable(self::ITEM);
        $data = [];
        $postal = $db->select(['uid'], self::ITEM, [
            'pid' => 300, 'title' => 'Orientación de trámites y postales territoriales', 'deleted' => 0, 't3ver_wsid' => 0,
            'body' => 'Responde consultas cotidianas usando únicamente guías verificadas y genera postales ilustradas de Tambopata debidamente identificadas como material ilustrativo.',
        ])->fetchOne();
        if ($postal !== false) {
            $data[self::ITEM][(int)$postal] = [
                'title' => 'Orientación sobre trámites',
                'body' => 'Ayuda a encontrar la ficha de un trámite y el canal de la entidad responsable. Los requisitos se consultan en la guía publicada.',
                'link' => 't3://page?uid=231', 'link_label' => 'Consultar guías',
            ];
        }
        $claims = [];
        foreach ([
            'Innovación y Tecnología Aplicada' => ['tecnologia', 231, 'Consultar la orientación de trámites'],
            'Datos Abiertos y Transparencia' => ['transparencia', 221, 'Explorar los indicadores'],
            'Participación y Atención Ciudadana' => ['participacion', 210, 'Registrar o seguir una incidencia'],
            'Dirección Territorial y Editorial' => ['territorio', 9, 'Consultar publicaciones y agenda de Tambopata'],
        ] as $area => [$name, $page, $label]) {
            $key = 'refine/nosotros/recurso/' . $name;
            if ($db->count('seed_key', 'tx_tamboredsitepackage_seed', ['seed_key' => $key]) > 0) {
                continue;
            }
            $item = $db->select(['uid', 'link', 'link_label'], self::ITEM, [
                'pid' => 201, 'title' => $area, 'deleted' => 0, 't3ver_wsid' => 0,
            ])->fetchAssociative();
            if ($item !== false) {
                if ($item['link'] === '' && $item['link_label'] === '') {
                    $data[self::ITEM][(int)$item['uid']] = ['link' => 't3://page?uid=' . $page, 'link_label' => $label];
                }
                $claims[] = $key;
            }
        }

        foreach (['Cifras calculadas directamente a partir de casos reales.', 'Cómo se obtienen las cifras'] as $previousTitle) {
            $intro = $db->select(['uid', 'bodytext'], 'tt_content', [
                'pid' => 220, 'CType' => 'cauce_editorial_band', 'header' => $previousTitle,
                'deleted' => 0, 't3ver_wsid' => 0,
            ])->fetchAssociative();
            if ($intro !== false && str_contains((string)$intro['bodytext'], 'indicadores')
                && ($previousTitle !== 'Cómo se obtienen las cifras' || str_contains((string)$intro['bodytext'], 'incluye casos de referencia'))
            ) {
                $data['tt_content'][(int)$intro['uid']] = [
                    'header' => 'Cómo se obtienen las cifras',
                    'bodytext' => 'Los indicadores se calculan con los reportes operativos y sus estados. Los registros de referencia permanecen separados de la actividad ciudadana.',
                ];
            }
        }

        $parent = $db->select(['uid'], 'tt_content', [
            'pid' => 211, 'CType' => 'cauce_editorial_band', 'header' => 'Cómo enviar un reporte claro y seguir su atención.',
            'deleted' => 0, 't3ver_wsid' => 0,
        ])->fetchOne();
        if ($parent !== false) {
            $items = $db->select(
                ['uid', 'title', 'body'], self::ITEM,
                ['parent_uid' => (int)$parent, 'parent_table' => 'tt_content', 'parent_field' => 'tx_tambored_items', 'deleted' => 0, 't3ver_wsid' => 0],
                orderBy: ['sorting' => 'ASC']
            )->fetchAllAssociative();
            $byStep = [];
            foreach ($items as $item) {
                if (preg_match('/^([1-4])\. /', $item['title'], $match)) {
                    $byStep[(int)$match[1]] = (int)$item['uid'];
                }
                if ($item['title'] === '4. Conserva tu código CAU' && $item['body'] === 'Tras la revisión humana podrás ver tu caso en el mapa, las intervenciones y las cifras públicas.') {
                    $data[self::ITEM][(int)$item['uid']] = [
                        'title' => '4. Guarda tu comprobante privado',
                        'body' => 'Usa el comprobante para saber si el reporte sigue en revisión o requiere información. El código CAU sirve para consultar el caso cuando se publique.',
                    ];
                }
            }
            if (count($items) === 4 && array_keys($byStep) === [4, 3, 2, 1]) {
                ksort($byStep);
                $data['tt_content'][(int)$parent]['tx_tambored_items'] = implode(',', $byStep);
            }
        }

        $db->transactional(static function () use ($db, $data, $claims): void {
            if ($data !== []) {
                $handler = GeneralUtility::makeInstance(DataHandler::class);
                $handler->start($data, []);
                $handler->process_datamap();
                if ($handler->errorLog !== []) {
                    throw new \RuntimeException(implode(' | ', $handler->errorLog));
                }
            }
            foreach ($claims as $claim) {
                $db->insert('tx_tamboredsitepackage_seed', ['seed_key' => $claim]);
            }
        });
        $output->writeln(sprintf('Ajustes en %d registros editoriales.', count($data[self::ITEM] ?? []) + count($data['tt_content'] ?? [])));
        return self::SUCCESS;
    }
}
