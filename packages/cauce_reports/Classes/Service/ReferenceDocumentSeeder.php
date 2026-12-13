<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Reports\Domain\PdfCitations;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;

final class ReferenceDocumentSeeder
{
    private const TABLE = 'tx_caucereports_document';
    private const DIRECTORY = __DIR__ . '/../../Resources/Private/Documents';

    public function __construct(
        private readonly ConnectionPool $connections,
        private readonly StorageRepository $storages,
        private readonly ResourceFactory $files,
        private readonly RecordWriter $writer,
        private readonly LockFactory $locks,
        private readonly EditorialCatalog $catalog,
    ) {}

    public function ensure(): int
    {
        $lock = $this->locks->createLocker('cauce:documents:seed-reference');
        if (!$lock->acquire()) {
            throw new \RuntimeException('No se pudo bloquear la semilla documental.');
        }
        try {
            $specs = json_decode(file_get_contents(self::DIRECTORY . '/index.json'), true, flags: JSON_THROW_ON_ERROR);
            $changes = 0;
            foreach ($specs as $identifier => $spec) {
                if ($this->ensureDocument($identifier, $spec)) {
                    $changes++;
                }
            }
            return $changes;
        } finally {
            $lock->release();
        }
    }

    private function ensureDocument(string $identifier, array $spec): bool
    {
        // Include soft-deleted records so a deliberate removal is preserved.
        $record = $this->connections->getConnectionForTable(self::TABLE)
            ->select(['*'], self::TABLE, ['identifier' => $identifier, 't3ver_wsid' => 0])
            ->fetchAssociative();
        if ($record !== false && !$this->isLegacyPlaceholder($identifier, $record)) {
            return false;
        }

        $path = self::DIRECTORY . '/' . $identifier . '.pdf';
        $pdf = file_get_contents($path);
        if ($pdf === false) {
            throw new \RuntimeException('No se pudo leer el PDF de referencia: ' . $identifier);
        }
        PdfCitations::verify($spec, PdfCitations::readPages($pdf));
        $sha1 = sha1($pdf);
        $folder = $this->storageFolder();
        $name = $identifier . '-referencia-' . substr($sha1, 0, 12) . '.pdf';
        // A retry can reuse a file already imported before an interrupted record write.
        $file = $folder->getFile($name) ?? $folder->getStorage()->addFile(
            $path,
            $folder,
            $name,
            DuplicationBehavior::CANCEL,
            removeOriginal: false,
        );
        if (!hash_equals($sha1, sha1($file->getContents()))) {
            throw new \RuntimeException('El PDF en FAL no coincide con la referencia: ' . $identifier);
        }
        $fields = [
            'title' => $spec['title'],
            'summary' => $spec['summary'],
            'file_reference' => $file->getUid(),
            'simulated' => 1,
            'extraction_json' => json_encode([
                'citations' => $spec['citations'],
                'fileUid' => $file->getUid(),
                'fileSha1' => $sha1,
                'fileSha256' => hash('sha256', $pdf),
                'origin' => 'reference',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ];

        if ($record !== false) {
            $this->writer->update([self::TABLE => [(int)$record['uid'] => $fields]]);
        } else {
            $ids = $this->writer->insert([self::TABLE => ['NEWDOCUMENT' => $fields + [
                'identifier' => $identifier,
                'pid' => $this->catalog->folder(self::TABLE),
            ]]]);
            if (!isset($ids['NEWDOCUMENT'])) {
                throw new \RuntimeException('DataHandler no devolvió el UID del documento: ' . $identifier);
            }
        }
        return true;
    }

    private function isLegacyPlaceholder(string $identifier, array $record): bool
    {
        if ($identifier !== 'plan-vial' || (int)$record['pid'] !== ReportWorkflow::FOLDER_UID
            || (int)$record['deleted'] !== 0 || (int)$record['simulated'] !== 1
            || $record['title'] !== 'Plan anual de mantenimiento vial — Tambopata'
            || $record['summary'] !== 'Documento de muestra. La extracción está marcada como simulada y no proviene de una lectura real del PDF.'
            || json_decode((string)$record['extraction_json'], true) !== [
                'simulated' => true,
                'citations' => [[
                    'page' => 1,
                    'quote' => 'SIMULATED: cita de muestra, no extraída del archivo.',
                    'claim' => 'Priorización basada en reportes ciudadanos verificados',
                ]],
            ]
            || (int)$record['file_reference'] < 1
        ) {
            return false;
        }
        $file = $this->files->getFileObject((int)$record['file_reference']);
        return $file->getName() === 'plan-vial-simulado.pdf' && !$file->isMissing()
            && sha1($file->getContents()) === '73f8c166edc2b4b265a32915d6145d4b299199c7';
    }

    private function storageFolder(): Folder
    {
        foreach ($this->storages->findAll() as $storage) {
            if ($storage->getName() === 'cauce-reports-private') {
                return $storage->getRootLevelFolder();
            }
        }
        throw new \RuntimeException('Falta el almacenamiento de Cauce. Ejecuta cauce:reports:ensure para inicializarlo.');
    }
}
