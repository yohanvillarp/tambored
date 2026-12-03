<?php

declare(strict_types=1);

namespace Cauce\Reports\Domain;

final class IndicatorSummary
{
    /**
     * @param list<array{status: string, scope: string}> $rows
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
        foreach ($rows as $row) {
            $status = $row['status'];
            if (isset($byStatus[$status])) {
                $byStatus[$status]++;
            }
            if (ReportStatus::isPublic($status) && isset($byScope[$row['scope']])) {
                $byScope[$row['scope']]++;
            }
        }
        return [
            'source' => 'tx_caucereports_report',
            'generatedBy' => 'code',
            'countsByStatus' => $byStatus,
            'countsByScope' => $byScope,
            'publicTotal' => $byStatus[ReportStatus::PUBLISHED] + $byStatus[ReportStatus::INTERVENTION] + $byStatus[ReportStatus::RESOLVED],
        ];
    }
}
