<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Service\EditorialCatalog;
use Cauce\Reports\Service\RecordWriter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;

#[AsCommand(name: 'cauce:documents:official-sources', description: 'Registra enlaces oficiales de consulta para Tambopata')]
final class PublishOfficialSourcesCommand extends Command
{
    private const SOURCES = [
        'plan-maestro-reserva-tambopata' => [
            'title' => 'Plan Maestro de la Reserva Nacional Tambopata 2025–2030',
            'issuer' => 'Servicio Nacional de Áreas Naturales Protegidas por el Estado (SERNANP)',
            'issued_on' => '2025-10-13',
            'document_kind' => 'Plan de gestión',
            'topic' => 'Conservación',
            'summary' => 'Consulta el plan que orienta la gestión de la Reserva Nacional Tambopata y la resolución que lo aprueba.',
            'source_url' => 'https://www.gob.pe/institucion/sernanp/normas-legales/7288448-084-2025-sernanp',
        ],
        'prevencion-inundaciones-tambopata' => [
            'title' => 'Plan de prevención y reducción del riesgo de desastres de Tambopata frente a inundación al 2027',
            'issuer' => 'Municipalidad Provincial de Tambopata',
            'document_kind' => 'Plan de prevención',
            'topic' => 'Prevención de riesgos',
            'summary' => 'Identifica el alcance provincial del plan y las medidas previstas para prevenir y reducir el riesgo de inundaciones.',
            'source_url' => 'https://sigrid.cenepred.gob.pe/sigridv3/documento/18835',
        ],
    ];

    public function __construct(
        private readonly EditorialCatalog $catalog,
        private readonly ConnectionPool $connections,
        private readonly RecordWriter $writer,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        Bootstrap::initializeBackendAuthentication();
        $table = EditorialCatalog::DOCUMENT;
        $db = $this->connections->getConnectionForTable($table);
        $rows = [];
        foreach (self::SOURCES as $identifier => $record) {
            if ($db->count('uid', $table, ['identifier' => $identifier, 't3ver_wsid' => 0]) > 0) {
                continue;
            }
            $rows['NEWsource' . count($rows)] = $record + [
                'pid' => $this->catalog->folder($table), 'identifier' => $identifier, 'simulated' => 0, 'structured_document' => 1,
            ];
        }
        if ($rows !== []) {
            $this->writer->insert([$table => $rows]);
        }
        $output->writeln(sprintf('Fuentes oficiales incorporadas: %d.', count($rows)));
        return self::SUCCESS;
    }
}
