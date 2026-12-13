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
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\StorageRepository;

#[AsCommand(name: 'cauce:attractions:photos', description: 'Incorpora las fotografías de Turismo con licencia y atribución verificadas')]
final class SeedTourismPhotosCommand extends Command
{
    private const PHOTOS = [
        'sandoval' => [
            'packages/cauce_reports/Resources/Private/Tourism/lago-sandoval.jpg',
            'Una embarcación en el lago Sandoval rodeada de bosque',
            'Alex Guerrero · CC BY-SA 2.0 · Archivo original en Wikimedia Commons',
            'https://commons.wikimedia.org/wiki/File:Lagosandoval.jpg',
        ],
        'reserva' => [
            'packages/cauce_reports/Resources/Private/Tourism/aves-reserva-tambopata.jpg',
            'Guacamayos y loros en una collpa de la Reserva Nacional Tambopata',
            'Brian Ralphs · CC BY 2.0 · Versión reducida del archivo de Wikimedia Commons',
            'https://commons.wikimedia.org/wiki/File:Parrots_at_a_clay_lick_-Tambopata_National_Reserve,_Peru-8b.jpg',
        ],
        'mirador' => [
            'packages/cauce_reports/Resources/Private/Tourism/vista-obelisco.jpg',
            'Panorámica de Puerto Maldonado fotografiada desde el Obelisco de la Biodiversidad',
            'Rheinausox · CC BY-SA 4.0 · Versión reducida del archivo de Wikimedia Commons',
            'https://commons.wikimedia.org/wiki/File:Panorama_Puerto_Maldonado.jpg',
        ],
        'cocococha' => [
            'packages/cauce_reports/Resources/Private/Tourism/lago-cocococha.jpg',
            'Vista del lago Cocococha en la Reserva Nacional Tambopata',
            'Geoff Gallice · CC BY 2.0 · Archivo original en Wikimedia Commons',
            'https://commons.wikimedia.org/wiki/File:Flickr_-_ggallice_-_Cocococha.jpg',
        ],
        'condenado' => [
            'packages/cauce_reports/Resources/Private/Tourism/lago-condenado.jpg',
            'Vista de una cocha del sistema de lagos Condenado',
            'Murray Foubister · CC BY-SA 2.0 · Archivo original en Wikimedia Commons',
            'https://commons.wikimedia.org/wiki/File:On_the_Rio_Tambopata%E2%80%A6Lago_Condenado_(old_oxbow)_(8444746925).jpg',
        ],
        'sachavacayoc' => [
            'packages/cauce_reports/Resources/Private/Tourism/lago-sachavacayoc.jpg',
            'En canoa por el lago Sachavacayoc',
            'Anthony Tong Lee · CC BY-ND 2.0 · Versión publicada en Flickr sin modificaciones',
            'https://www.flickr.com/photos/atonglee/15108100878/',
        ],
        'chuncho' => [
            'packages/cauce_reports/Resources/Private/Tourism/ribera-collpa-chuncho.jpg',
            'Crotalaria en la ribera del Tambopata, cerca de Collpa Chuncho',
            'Alexey Yakovlev · CC BY-SA 2.0 · Versión publicada en Flickr',
            'https://www.flickr.com/photos/botalex/53471982531/',
        ],
        'malecon' => [
            'packages/tambored_sitepackage/Resources/Public/Images/puerto-maldonado-rio.jpg',
            'El río Madre de Dios visto desde el puerto de Puerto Maldonado',
            'Håkan Svensson (Xauxa) · CC BY-SA 3.0 · Archivo original en Wikimedia Commons',
            'https://commons.wikimedia.org/wiki/File:PuertoMaldonado_Rio_Madre_de_Dios.jpg',
        ],
    ];

    public function __construct(
        private readonly EditorialCatalog $catalog,
        private readonly RecordWriter $writer,
        private readonly StorageRepository $storages,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        Bootstrap::initializeBackendAuthentication();
        $table = EditorialCatalog::ATTRACTION;
        $storage = $this->storages->getDefaultStorage();
        if ($storage === null || !$storage->isPublic()) {
            throw new \RuntimeException('Falta el almacenamiento público editorial de Turismo.');
        }
        if (!$storage->hasFolder('/cauce/portales/turismo/')) {
            $storage->createFolder('cauce/portales/turismo');
        }
        $folder = $storage->getFolder('/cauce/portales/turismo/');

        foreach (self::PHOTOS as $identifier => [$path, $alt, $credit, $source]) {
            $row = $this->catalog->liveRecords($table, ['identifier' => $identifier])[0] ?? null;
            if ($row === null || (int)$row['initial_photo_seeded'] === 1) {
                continue;
            }
            $uid = (int)$row['uid'];
            if ((int)$row['photos'] > 0) {
                $this->writer->update([$table => [$uid => ['initial_photo_seeded' => 1]]]);
                continue;
            }
            $filename = basename($path);
            $file = $folder->getFile($filename) ?? $storage->addFile(
                Environment::getProjectPath() . '/' . $path, $folder, $filename, DuplicationBehavior::CANCEL, removeOriginal: false,
            );
            $this->writer->insert([
                $table => [$uid => ['photos' => 'NEWphoto', 'initial_photo_seeded' => 1]],
                'sys_file_reference' => ['NEWphoto' => [
                    'pid' => $row['pid'], 'uid_local' => $file->getUid(), 'uid_foreign' => $uid,
                    'tablenames' => $table, 'fieldname' => 'photos', 'alternative' => $alt,
                    'description' => $credit, 'link' => $source,
                ]],
            ]);
            $output->writeln('Fotografía incorporada: ' . $identifier);
        }
        return self::SUCCESS;
    }
}
