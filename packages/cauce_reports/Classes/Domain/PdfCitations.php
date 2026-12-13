<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

use Symfony\Component\Process\Process;

final class PdfCitations
{
    public static function readPages(string $pdf): array
    {
        $process = new Process(['pdftotext', '-f', '1', '-l', '51', '-layout', '-enc', 'UTF-8', '-', '-'],
            env: ['CAUCE_META_API_KEY' => false, 'CAUCE_OPENAI_API_KEY' => false], input: $pdf, timeout: 15);
        try {
            $process->run();
        } catch (\Symfony\Component\Process\Exception\ExceptionInterface) {
            throw new \RuntimeException('pdf_verification_unavailable');
        }
        if (!$process->isSuccessful()) {
            throw new \RuntimeException($process->getExitCode() === 127 ? 'pdf_verification_unavailable' : 'invalid_pdf');
        }
        $pages = explode("\f", $process->getOutput());
        if (end($pages) === '') {
            array_pop($pages);
        }
        $pages = array_map(self::normalize(...), $pages);
        if (count($pages) > 50 || array_filter($pages, static fn (string $page) => $page !== '') === []) {
            throw new \RuntimeException('pdf_requires_searchable_text_and_at_most_50_pages');
        }
        return $pages;
    }

    public static function verify(array $extraction, array $pages): void
    {
        if ($extraction['citations'] === []) {
            throw new \RuntimeException('missing_pdf_citations');
        }
        foreach ($extraction['citations'] as $citation) {
            $page = $citation['page'];
            $quote = self::normalize($citation['quote']);
            if ($page < 1 || (float)(int)$page !== (float)$page) {
                throw new \RuntimeException('unverified_pdf_citation');
            }
            if (!isset($pages[(int)$page - 1]) || $quote === '' || !str_contains($pages[(int)$page - 1], $quote)) {
                throw new \RuntimeException('unverified_pdf_citation');
            }
        }
    }

    private static function normalize(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
