<?php

declare(strict_types=1);

namespace Cauce\Reports\Command;

use Cauce\Ai\Runtime\AiMode;
use Cauce\Ai\Runtime\OperationService;
use Cauce\Reports\Domain\PdfCitations;
use Cauce\Reports\Service\RecordWriter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Database\ConnectionPool;
use Cauce\Reports\Service\EditorialCatalog;

#[AsCommand(name: 'cauce:documents:extract', description: 'Prepara citas verificadas de un PDF de Transparencia o acepta una propuesta revisada')]
final class ExtractDocumentCommand extends Command
{
    private const TABLE = 'tx_caucereports_document';
    private const MAX_SIZE = 12_000_000;

    public function __construct(
        private readonly ConnectionPool $connections,
        private readonly EditorialCatalog $catalog,
        private readonly OperationService $operations,
        private readonly RecordWriter $writer,
        private readonly AiMode $mode,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('identifier', InputArgument::REQUIRED, 'Identificador del registro de Transparencia')
            ->addOption('accept', null, InputOption::VALUE_REQUIRED, 'UID de operación previamente revisada');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $accept = $input->getOption('accept');
        if (!$this->mode->isLive() || !$this->mode->hasKey()
            || ($accept !== null && (!ctype_digit($accept) || (int)$accept < 1))) {
            $output->writeln('Se requiere modo live, clave configurada y, si corresponde, un UID válido de revisión.');
            return self::INVALID;
        }

        Bootstrap::initializeBackendAuthentication();
        try {
            $record = $this->catalog->liveRecords(self::TABLE, ['identifier' => $input->getArgument('identifier')])[0] ?? null;
            $file = $record === null ? null : $this->catalog->documentFile($record);
            if ($file === null || $file->isMissing() || $file->getSize() > self::MAX_SIZE) {
                throw new \RuntimeException('unusable_document');
            }
            $pdf = $file->getContents();
            if (strlen($pdf) > self::MAX_SIZE || !str_starts_with($pdf, '%PDF-')) {
                throw new \RuntimeException('invalid_pdf');
            }
            $pages = PdfCitations::readPages($pdf);
            $sha = hash('sha256', $pdf);
            $uid = (int)$record['uid'];
            $result = $this->operations->run('document.extract', [
                'pdfSha256' => $sha, 'pdfBase64' => base64_encode($pdf),
            ], self::TABLE, $uid, cacheOnly: $accept !== null);
            if ($result->fallback || !$result->accountVerified || $result->proposal === null) {
                throw new \RuntimeException($result->reason ?: 'live_extraction_required');
            }
            PdfCitations::verify($result->proposal, $pages);
            if ($accept === null) {
                $output->writeln(json_encode([
                    'operationUid' => $result->operationUid, 'proposal' => $result->proposal,
                ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                return self::SUCCESS;
            }
            if ((int)$accept !== $result->operationUid) {
                throw new \RuntimeException('reviewed_operation_does_not_match_pdf');
            }

            // The public summary is extractive. Preserve the editorial title and the source PDF.
            $citations = $result->proposal['citations'];
            $summary = implode(' ', array_column($citations, 'quote'));
            $extraction = [
                'document_title' => $record['title'],
                'plain_language_summary' => $summary,
                'citations' => $citations,
                'fileSha256' => $sha,
                'fileSha1' => sha1($pdf),
                'fileUid' => (int)$record['file_reference'],
                'operationUid' => $result->operationUid,
            ];
            $this->connections->getConnectionForTable(self::TABLE)->transactional(function () use ($record, $uid, $extraction, $citations): void {
                $data = [self::TABLE => [$uid => [
                    'extraction_json' => json_encode($extraction, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ]]];
                if ((int)$record['structured_document'] === 1 || (int)$record['findings'] > 0) {
                    $existing = $this->catalog->liveRecords(EditorialCatalog::FINDING, ['document' => $uid], 'sorting');
                    $list = array_column($existing, 'uid');
                    foreach ($citations as $index => $citation) {
                        $alreadySaved = array_filter($existing, static fn (array $finding): bool =>
                            (int)$finding['page_number'] === (int)$citation['page'] && $finding['quote'] === $citation['quote']
                        );
                        if ($alreadySaved !== []) {
                            continue;
                        }
                        $item = 'NEWcitation' . $index;
                        $data[EditorialCatalog::FINDING][$item] = [
                            'pid' => $record['pid'], 'page_number' => $citation['page'],
                            'quote' => $citation['quote'], 'claim' => $citation['quote'], 'verified' => 1,
                        ];
                        $list[] = $item;
                    }
                    if (isset($data[EditorialCatalog::FINDING])) {
                        $data[self::TABLE][$uid]['findings'] = implode(',', $list);
                    }
                }
                $this->writer->insert($data);
            });
            $output->writeln('Extracción revisada publicada.');
            return self::SUCCESS;
        } catch (\RuntimeException $exception) {
            $output->writeln('Extracción no publicada: ' . $exception->getMessage());
            return self::FAILURE;
        }
    }
}
