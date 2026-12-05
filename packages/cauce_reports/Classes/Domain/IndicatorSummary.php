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
            ReportStatus::PUBLISHED => 0,
            ReportStatus::INTERVENTION => 0,
            ReportStatus::RESOLVED => 0,
            ReportStatus::REJECTED => 0,
        ];
        $byScope = ['participacion' => 0, 'ambiente' => 0];
        $environmentByStatus = array_fill_keys(ReportStatus::PUBLIC_STATUSES, 0);
        $environmentByCategory = [];
        foreach ($rows as $row) {
            $status = $row['status'];
            if (isset($byStatus[$status])) {
                $byStatus[$status]++;
            }
            if (ReportStatus::isPublic($status) && isset($byScope[$row['scope']])) {
                $byScope[$row['scope']]++;
                if ($row['scope'] === 'ambiente') {
                    $environmentByStatus[$status]++;
                    $category = ($row['category'] ?? '') ?: 'sin_categoria';
                    $environmentByCategory[$category] = ($environmentByCategory[$category] ?? 0) + 1;
                }
            }
        }
        ksort($environmentByCategory);
        return [
            'source' => 'tx_caucereports_report',
            'generatedBy' => 'code',
            'countsByStatus' => $byStatus,
            'countsByScope' => $byScope,
            'publicTotal' => $byStatus[ReportStatus::PUBLISHED] + $byStatus[ReportStatus::INTERVENTION] + $byStatus[ReportStatus::RESOLVED],
            'ambiente' => ['total' => $byScope['ambiente']]
                + $environmentByStatus
                + ['byCategory' => (object)$environmentByCategory],
        ];
    }
}
