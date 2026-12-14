<?php

declare(strict_types=1);

namespace Cauce\Reports\Service;

use Cauce\Reports\Domain\Geo;
use Cauce\Reports\Domain\ReportStatus;
use Cauce\Reports\Image\ImageFingerprint;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\Exception\ResourceDoesNotExistException;

final class DuplicateReportCheck
{
    public function __construct(
        private readonly ConnectionPool $connections,
        private readonly ResourceFactory $files,
    ) {}

    /** @return list<int> Internal report UIDs. Never returned to the submitting client. */
    public function candidates(int $territory, int $category, float $lat, float $lon, string $text, array $image): array
    {
        $query = $this->connections->getQueryBuilderForTable('tx_caucereports_report');
        $expr = $query->expr();
        $exact = $expr->eq('e.sha256', $query->createNamedParameter($image['sha256']));
        $query->select('r.uid', 'r.category', 'r.latitude', 'r.longitude', 'r.title', 'r.description',
            'r.status', 'r.tstamp', 'e.sha256', 'e.visual_hash', 'e.file_reference')
            ->from('tx_caucereports_report', 'r')
            ->leftJoin('r', 'tx_caucereports_evidence', 'e', $expr->and(
                $expr->eq('e.report', $query->quoteIdentifier('r.uid')),
                $expr->eq('e.role', $query->createNamedParameter('before')),
            ))
            ->where(
                $expr->eq('r.provenance', $query->createNamedParameter('operational')),
                $expr->eq('r.self_check', 0),
                $expr->eq('r.territory', $query->createNamedParameter($territory, Connection::PARAM_INT)),
                $expr->gte('r.crdate', time() - 120 * 86400),
                $expr->in('r.status', $query->createNamedParameter([
                    ReportStatus::PENDING, ReportStatus::NEEDS_INFORMATION, ...ReportStatus::PUBLIC_STATUSES,
                ], Connection::PARAM_STR_ARRAY)),
                $expr->or($exact, $expr->and(
                    $expr->gte('r.latitude', $query->createNamedParameter($lat - 0.002)),
                    $expr->lte('r.latitude', $query->createNamedParameter($lat + 0.002)),
                    $expr->gte('r.longitude', $query->createNamedParameter($lon - 0.002)),
                    $expr->lte('r.longitude', $query->createNamedParameter($lon + 0.002)),
                )),
            )
            ->addSelectLiteral('CASE WHEN ' . $exact . ' THEN 1 ELSE 0 END AS exact_photo')
            ->orderBy('exact_photo', 'DESC')->addOrderBy('r.crdate', 'DESC')->addOrderBy('r.uid', 'ASC')
            ->setMaxResults(100);
        $found = [];
        $legacyReads = 0;
        $now = time();
        foreach ($query->executeQuery()->fetchAllAssociative() as $row) {
            if ($row['status'] === ReportStatus::RESOLVED && (int)$row['tstamp'] < $now - 14 * 86400) {
                continue;
            }
            $distance = Geo::distanceMeters($lat, $lon, (float)$row['latitude'], (float)$row['longitude']);
            $sameCategory = $category === (int)$row['category'];
            $hash = (string)$row['visual_hash'];
            if (!$row['exact_photo'] && $hash === '' && $image['visualHash'] !== '' && $distance <= 150
                && (int)$row['file_reference'] > 0 && $legacyReads < 12) {
                $legacyReads++;
                try {
                    $file = $this->files->getFileObject((int)$row['file_reference']);
                    if (!$file->isMissing() && $file->getSize() <= 5_000_000) {
                        $hash = ImageFingerprint::visual($file->getContents());
                    }
                } catch (ResourceDoesNotExistException) {
                    // The other signals remain available for a legacy case without its file.
                }
            }
            if (self::matches($distance, $sameCategory, (bool)$row['exact_photo'],
                ImageFingerprint::similar($image['visualHash'], $hash),
                $text, $row['title'] . ' ' . $row['description'])) {
                $found[(int)$row['uid']] = true;
            }
        }
        $uids = array_keys($found);
        sort($uids);
        return $uids;
    }

    public static function matches(float $distance, bool $sameCategory, bool $exactPhoto, bool $similarPhoto, string $text, string $existing): bool
    {
        if ($exactPhoto) {
            return true;
        }
        $terms = ResourceRanking::terms($text);
        $existingTerms = ResourceRanking::terms($existing);
        $shared = count(array_intersect($terms, $existingTerms));
        $union = count(array_unique([...$terms, ...$existingTerms]));
        $similarity = $union > 0 && $shared >= 2 ? $shared / $union : 0.0;
        return ($similarPhoto && $distance <= 150 && ($sameCategory || $similarity >= 0.25))
            || ($sameCategory && $distance <= Geo::DUPLICATE_RADIUS_METERS && $similarity >= 0.40);
    }
}
