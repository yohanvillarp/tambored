<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Ai\Runtime\OperationService;
use Cauce\Reports\Domain\ReportStatus;
use Cauce\Reports\Service\CatalogSeeder;
use Cauce\Reports\Service\ReportWorkflow;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'cauce:reports:self-check', description: 'Recorre alta, moderación, indicador y clasificación simulada')]
final class SelfCheckCommand extends Command
{
    public function __construct(
        private readonly CatalogSeeder $seeder,
        private readonly ReportWorkflow $workflow,
        private readonly OperationService $operations,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->seeder->ensure();
        $image = base64_encode($this->png());
        $analysis = $this->operations->run('image.classify', [
            'scope' => 'participacion',
            'note' => 'SELF-CHECK',
            'imageSha256' => hash('sha256', $image),
        ]);
        if ($analysis->fallback || $analysis->mode !== 'simulated' || ($analysis->proposal['category'] ?? '') !== 'bache') {
            $output->writeln('La clasificación simulada no devolvió la propuesta esperada.');
            return Command::FAILURE;
        }
        if (!in_array('SIMULATED: respuesta generada localmente, sin llamada a Meta Model API.', $analysis->proposal['visual_evidence_notes'] ?? [], true)) {
            $output->writeln('Falta la marca SIMULATED.');
            return Command::FAILURE;
        }
        $created = $this->workflow->submit([
            'scope' => 'participacion',
            'territory' => 'tambopata',
            'category' => 'bache',
            'department' => 'obras',
            'title' => 'Reporte de comprobación',
            'description' => 'Registro ficticio creado por cauce:reports:self-check.',
            'latitude' => -12.593,
            'longitude' => -69.189,
            'locationConsent' => true,
            'imageBase64' => $image,
            'selfCheck' => true,
        ]);
        $published = $this->workflow->transition($created['publicCode'], 'publish', 'Comprobación');
        $intervention = $this->workflow->transition($created['publicCode'], 'intervene', 'Cuadrilla ficticia');
        $resolved = $this->workflow->transition($created['publicCode'], 'resolve', 'Cierre de comprobación');
        $indicators = $this->workflow->indicators();
        $visible = array_column($this->workflow->publicReports(), 'publicCode');
        if ($published !== ReportStatus::PUBLISHED || $intervention !== ReportStatus::INTERVENTION || $resolved !== ReportStatus::RESOLVED) {
            $output->writeln('La transición de estados no siguió el recorrido esperado.');
            return Command::FAILURE;
        }
        if (($indicators['generatedBy'] ?? '') !== 'code' || (int)$indicators['publicTotal'] < 1 || !in_array($created['publicCode'], $visible, true)) {
            $output->writeln('El indicador o el listado público no reflejan el reporte.');
            return Command::FAILURE;
        }
        $tools = $this->operations->run('tools.call', ['purpose' => 'self-check']);
        if ($tools->fallback || !in_array('bache', $tools->proposal['result'] ?? [], true)) {
            $output->writeln('La herramienta list_categories no devolvió el catálogo.');
            return Command::FAILURE;
        }
        $detail = $this->workflow->publicDetail($created['publicCode']);
        $documents = $this->workflow->documents();
        if (count($detail['history'] ?? []) < 4 || ($documents[0]['simulated'] ?? false) !== true) {
            $output->writeln('El detalle público o los documentos de muestra no quedaron listos.');
            return Command::FAILURE;
        }
        $output->writeln('self-check ok ' . $created['publicCode']);
        return Command::SUCCESS;
    }

    private function png(): string
    {
        $binary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', true);
        if ($binary === false) {
            throw new \RuntimeException('PNG de comprobación inválido.');
        }
        return $binary;
    }
}
