<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class IndicatorSummary
{
    /**
     * @param list<array{status: string, scope: string, category?: string}> $rows
     * @return array<string, mixed>
     */
    public static function fromRows(array $rows): array
    {
        $byStatus = [
            ReportStatus::PENDING => 0,
            ReportStatus::NEEDS_INFORMATION => 0,
            ReportStatus::PUBLISHED => 0,
            ReportStatus::INTERVENTION => 0,
            ReportStatus::RESOLVED => 0,
            ReportStatus::REJECTED => 0,
        ];
        $byScope = ['participacion' => 0, 'ambiente' => 0];
        $publicByScopeStatus = array_fill_keys(array_keys($byScope), array_fill_keys(ReportStatus::PUBLIC_STATUSES, 0));
        $environmentByCategory = [];
        $publicByCategory = array_fill_keys(array_keys($byScope), []);
        foreach ($rows as $row) {
            $status = $row['status'];
            if (isset($byStatus[$status])) {
                $byStatus[$status]++;
            }
            if (ReportStatus::isPublic($status) && isset($byScope[$row['scope']])) {
                $byScope[$row['scope']]++;
                $publicByScopeStatus[$row['scope']][$status]++;
                $category = ($row['category'] ?? '') ?: 'sin_categoria';
                $publicByCategory[$row['scope']][$category] = ($publicByCategory[$row['scope']][$category] ?? 0) + 1;
                if ($row['scope'] === 'ambiente') {
                    $environmentByCategory[$category] = ($environmentByCategory[$category] ?? 0) + 1;
                }
            }
        }
        ksort($environmentByCategory);
        return [
            'source' => 'tx_caucereports_report',
            'generatedBy' => 'code',
            'receivedTotal' => count($rows),
            'countsByStatus' => $byStatus,
            'countsByScope' => $byScope,
            'publicByScopeStatus' => $publicByScopeStatus,
            'publicByCategory' => array_map(static fn (array $counts): object => (object)$counts, $publicByCategory),
            'publicTotal' => $byStatus[ReportStatus::PUBLISHED] + $byStatus[ReportStatus::INTERVENTION] + $byStatus[ReportStatus::RESOLVED],
            'ambiente' => ['total' => $byScope['ambiente']]
                + $publicByScopeStatus['ambiente']
                + ['byCategory' => (object)$environmentByCategory],
        ];
    }
}
