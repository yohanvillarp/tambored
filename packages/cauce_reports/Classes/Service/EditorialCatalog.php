<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Reports\Domain\PdfCitations;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\Imaging\ImageManipulation\CropVariantCollection;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Schema\TcaSchemaFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Service\ImageService;

final class EditorialCatalog
{
    public const DOCUMENT = 'tx_caucereports_document';
    public const PROCEDURE = 'tx_caucereports_procedure';
    public const ATTRACTION = 'tx_caucereports_attraction';
    public const SECTION = 'tx_caucereports_guidesection';
    public const ITEM = 'tx_caucereports_guideitem';
    public const FINDING = 'tx_caucereports_finding';

    public const PORTALS = [
        'transparencia' => [self::DOCUMENT, 'Documentos de Transparencia', self::FINDING],
        'servicios' => [self::PROCEDURE, 'Catálogo de Servicios', self::SECTION, self::ITEM],
        'turismo' => [self::ATTRACTION, 'Catálogo de Turismo'],
    ];

    public function __construct(
        private readonly ConnectionPool $connections,
        private readonly TcaSchemaFactory $schema,
        #[Autowire(service: 'cache.hash')]
        private readonly FrontendInterface $cache,
    ) {}

    public function folder(string $table): int
    {
        foreach (self::PORTALS as $settings) {
            if ($settings[0] === $table) {
                $folder = $this->connections->getConnectionForTable('pages')->select(
                    ['uid'],
                    'pages',
                    ['pid' => ReportWorkflow::FOLDER_UID, 'doktype' => 254, 'title' => $settings[1], 'deleted' => 0, 't3ver_wsid' => 0],
                )->fetchOne();
                return $folder === false ? ReportWorkflow::FOLDER_UID : (int)$folder;
            }
        }
        return ReportWorkflow::FOLDER_UID;
    }

    public function liveRecords(string $table, array $criteria = [], string $order = 'uid'): array
    {
        $query = $this->connections->getQueryBuilderForTable($table);
        $query->getRestrictions()->add(GeneralUtility::makeInstance(WorkspaceRestriction::class, 0));
        $query->select('*')->from($table)->orderBy($order)->addOrderBy('uid');
        if ($this->schema->has($table) && $this->schema->get($table)->isWorkspaceAware()) {
            $query->andWhere($query->expr()->eq('t3ver_state', 0));
        }
        foreach ($criteria as $field => $value) {
            $query->andWhere($query->expr()->eq($field, $query->createNamedParameter($value)));
        }
        return $query->executeQuery()->fetchAllAssociative();
    }

    public function procedureBlocks(array $row): array
    {
        if ((int)$row['structured_guide'] === 0 && $row['blocks_json'] !== null && (int)$row['guide_sections'] === 0) {
            return json_decode((string)$row['blocks_json'], true) ?: [];
        }

        $blocks = [];
        foreach ($this->liveRecords(self::SECTION, ['procedure' => (int)$row['uid']], 'sorting') as $section) {
            $base = ['type' => $section['kind'], 'title' => $section['title']];
            if ($section['kind'] === 'portal_redirect') {
                $blocks[] = $base + ['body' => $section['body'], 'portal' => $section['portal'], 'label' => $section['link_label']];
            } else {
                $blocks[] = $base + ['items' => array_column(
                    $this->liveRecords(self::ITEM, ['section' => (int)$section['uid']], 'sorting'),
                    'label',
                )];
            }
        }
        return $blocks;
    }

    public function references(array $row, string $table, string $field): array
    {
        return $this->liveRecords('sys_file_reference', [
            'tablenames' => $table, 'fieldname' => $field, 'uid_foreign' => (int)$row['uid'],
        ], 'sorting_foreign');
    }

    public function publishedFileReference(array $row, string $table, string $field, int $referenceUid): ?File
    {
        $reference = $this->liveRecords('sys_file_reference', [
            'tablenames' => $table, 'fieldname' => $field, 'uid_foreign' => (int)$row['uid'], 'uid' => $referenceUid,
        ])[0] ?? null;
        return $reference === null ? null : GeneralUtility::makeInstance(ResourceFactory::class)->getFileObject((int)$reference['uid_local']);
    }

    public function attractionPhotos(array $row): array
    {
        $photos = [];
        $factory = GeneralUtility::makeInstance(ResourceFactory::class);
        $imageService = GeneralUtility::makeInstance(ImageService::class);
        foreach ($this->references($row, self::ATTRACTION, 'photos') as $reference) {
            try {
                $file = $factory->getFileReferenceObject((int)$reference['uid']);
            } catch (\TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException) {
                continue;
            }
            if ($file->isMissing() || !$file->getStorage()->isPublic()) {
                continue;
            }
            $url = $file->getPublicUrl();
            if ($url === null) {
                continue;
            }

            $photo = [
                'url' => $url,
                'alt' => $reference['alternative'] ?: $row['title'],
                'credit' => $reference['description'] ?? '',
                'creditUrl' => str_starts_with((string)$reference['link'], 'https://') ? $reference['link'] : '',
            ];
            if (in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $crop = CropVariantCollection::create((string)($reference['crop'] ?? ''))->getCropArea();
                $sources = [];
                foreach ([384, 640, 800] as $size) {
                    $variant = $imageService->applyProcessingInstructions($file, [
                        'width' => $size,
                        'crop' => $crop->isEmpty() ? null : $crop->makeAbsoluteBasedOnFile($file),
                        'fileExtension' => 'webp',
                    ]);
                    $width = (int)$variant->getProperty('width');
                    $height = (int)$variant->getProperty('height');
                    if ($variant->isProcessed() && $width > 0 && $height > 0) {
                        $src = $imageService->getImageUri($variant);
                        $sources[$width] = $src . ' ' . $width . 'w';
                        if ($size === 640) {
                            $photo['url'] = $src;
                            $photo['width'] = $width;
                            $photo['height'] = $height;
                        }
                    }
                }
                if ($sources !== []) {
                    $photo['srcset'] = implode(', ', $sources);
                }
            }
            $photos[] = $photo;
        }
        return $photos;
    }

    public function verifiedFindings(array $row): array
    {
        $findings = array_map(
            static fn (array $finding): array => [
                'page' => (int)$finding['page_number'], 'quote' => $finding['quote'], 'claim' => $finding['claim'],
            ],
            $this->liveRecords(self::FINDING, ['document' => (int)$row['uid'], 'verified' => 1], 'sorting'),
        );
        try {
            $file = $this->documentFile($row);
        } catch (\TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException) {
            return [];
        }
        if ($findings === [] || $file === null || $file->isMissing() || $file->getSize() > 12_000_000) {
            return [];
        }
        $key = 'cauce_citations_' . hash('sha256', $file->getSha1() . json_encode($findings, JSON_THROW_ON_ERROR));
        $cached = $this->cache->get($key);
        if ($cached !== false) {
            return $cached === 1 ? $findings : [];
        }
        try {
            PdfCitations::verify(['citations' => $findings], PdfCitations::readPages($file->getContents()));
        } catch (\RuntimeException) {
            return [];
        }
        $this->cache->set($key, 1, [], 3600);
        return $findings;
    }

    public function documentFile(array $row): ?File
    {
        $references = $this->references($row, self::DOCUMENT, 'pdf');
        $uid = (int)($references[0]['uid_local'] ?? ((int)$row['structured_document'] === 0 ? $row['file_reference'] : 0));
        if ($uid < 1) {
            return null;
        }
        return GeneralUtility::makeInstance(ResourceFactory::class)->getFileObject($uid);
    }
}
