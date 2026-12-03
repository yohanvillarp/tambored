<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Reports\Service\ReportWorkflow;
use Cauce\Reports\Service\WorkflowException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'cauce:reports:transition', description: 'Cambia el estado de un reporte: publish, reject, intervene o resolve')]
final class TransitionCommand extends Command
{
    public function __construct(private readonly ReportWorkflow $workflow)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('publicCode', InputArgument::REQUIRED)
            ->addArgument('action', InputArgument::REQUIRED)
            ->addArgument('note', InputArgument::OPTIONAL, '', '');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $status = $this->workflow->transition(
                (string)$input->getArgument('publicCode'),
                (string)$input->getArgument('action'),
                (string)$input->getArgument('note'),
            );
        } catch (WorkflowException $exception) {
            $output->writeln($exception->getMessage());
            return Command::FAILURE;
        }
        $output->writeln($status);
        return Command::SUCCESS;
    }
}
