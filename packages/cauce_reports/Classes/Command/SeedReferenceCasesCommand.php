<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Domain\CommuniqueText;
use Cauce\Reports\Service\CommuniqueService;
use Cauce\Reports\Service\ReportWorkflow;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Locking\LockFactory;

#[AsCommand(name: 'cauce:reports:seed-reference', description: 'Instala casos y comunicados simulados de Tambopata')]
final class SeedReferenceCasesCommand extends Command
{
    private const CASES = [
        'CAU-20261205-REF001' => [
            'scope' => 'ambiente',
            'category' => 'residuos',
            'latitude' => -12.583257,
            'longitude' => -69.197334,
            'title' => 'Residuos en el entorno del Mercado Mayorista 3 de Mayo',
            'description' => 'La ficha representa un aviso de bolsas y cartones acumulados cerca del acceso peatonal al mercado.',
        ],
        'CAU-20261205-REF002' => [
            'scope' => 'ambiente',
            'category' => 'inundacion',
            'latitude' => -12.60167,
            'longitude' => -69.18706,
            'title' => 'Acumulación de agua en el entorno del estadio Madre de Dios',
            'description' => 'La ficha representa un aniego tras lluvias que dificulta el paso por un acceso peatonal.',
            'intervention' => 'Avance simulado: se despejó el primer punto de drenaje. Queda por revisar la evacuación de agua cuando vuelvan las lluvias.',
            'communique' => [
                'Avance de drenaje en el entorno del estadio Madre de Dios',
                'Cauce registra un avance de referencia en el drenaje del acceso peatonal. La intervención simulada permanece abierta hasta completar la revisión.',
            ],
        ],
        'CAU-20261205-REF003' => [
            'scope' => 'ambiente',
            'category' => 'espacio_publico',
            'latitude' => -12.59399697,
            'longitude' => -69.18915,
            'title' => 'Recuperación del entorno peatonal del Obelisco',
            'description' => 'La ficha representa un aviso sobre ramas y material suelto que reducían el espacio de paso cerca del mirador.',
            'intervention' => 'Avance simulado: se retiraron las ramas y el material suelto del sendero.',
            'resolution' => 'Cierre simulado: se comprobó que el paso representado en la ficha quedó despejado.',
            'communique' => [
                'Cierre de la intervención peatonal en el entorno del Obelisco',
                'Cauce registra el cierre del caso de referencia tras la intervención simulada de retiro de ramas y material suelto.',
            ],
        ],
        'CAU-20261205-REF004' => [
            'scope' => 'ambiente',
            'category' => 'residuos',
            'latitude' => -12.59421659,
            'longitude' => -69.176529,
            'title' => 'Residuos ligeros en el entorno de la Plaza de Armas',
            'description' => 'La ficha representa un aviso para incorporar a revisión la acumulación de envases y papeles junto a una zona de paso.',
        ],
        'CAU-20261205-REF005' => [
            'scope' => 'participacion',
            'category' => 'bache',
            'latitude' => -12.593858,
            'longitude' => -69.187002,
            'title' => 'Hundimiento de calzada en el entorno de la Plaza Bolognesi',
            'description' => 'La ficha representa un aviso urbano sobre un deterioro localizado del pavimento en el entorno de la plaza.',
            'intervention' => 'Avance simulado: se delimitó el tramo y se registró la reparación localizada.',
            'resolution' => 'Cierre simulado: la ficha deja constancia de la revisión del tramo reparado.',
            'communique' => [
                'Cierre del caso vial en el entorno de la Plaza Bolognesi',
                'Cauce registra el cierre del caso de referencia tras la reparación localizada y la revisión simulada del tramo.',
            ],
        ],
    ];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly LockFactory $lockFactory,
        private readonly ReportWorkflow $workflow,
        private readonly CommuniqueService $communiques,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $connection = $this->connectionPool->getConnectionForTable('tx_caucereports_report');
        foreach (['tx_caucereports_status_event', 'tx_caucereports_intervention', 'tx_caucereports_communique'] as $table) {
            if ($this->connectionPool->getConnectionForTable($table) !== $connection) {
                throw new \RuntimeException('La semilla requiere una sola conexión para reportes, historial, intervenciones y comunicados.');
            }
        }
        $lock = $this->lockFactory->createLocker('cauce:reports:seed-reference');
        if (!$lock->acquire()) {
            throw new \RuntimeException('No se pudo bloquear la ejecución de la semilla.');
        }
        try {
            [$reports, $published] = $connection->transactional(fn (): array => $this->seed());
        } finally {
            $lock->release();
        }
        $output->writeln(sprintf('Casos de referencia instalados: %d. Comunicados publicados: %d.', $reports, $published));
        return Command::SUCCESS;
    }

    /** @return array{int, int} */
    private function seed(): array
    {
        $reports = 0;
        $pendingPublications = [];
        foreach (self::CASES as $code => $case) {
            if (!$this->workflow->registerReference($code, $case)) {
                continue;
            }
            $reports++;
            $this->workflow->transition($code, 'publish', 'Cauce publicó esta ficha como caso simulado.');
            if (isset($case['intervention'])) {
                $this->workflow->transition($code, 'intervene', publicSummary: $case['intervention']);
            }
            if (isset($case['resolution'])) {
                $this->workflow->transition($code, 'resolve', $case['resolution']);
            }
            if (isset($case['communique'])) {
                $pendingPublications[$code] = $case['communique'];
            }
        }
        if ($pendingPublications !== []) {
            $counts = CommuniqueText::indicatorSentence($this->workflow->indicators());
            foreach ($pendingPublications as $code => [$title, $summary]) {
                $body = "Caso simulado de Cauce. $summary\n\nRegistro $code. $counts";
                $this->communiques->save($code, 'Caso simulado · ' . $title, $body, true);
            }
        }
        return [$reports, count($pendingPublications)];
    }
}
