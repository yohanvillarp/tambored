export interface IndicatorSummary {
  receivedTotal: number;
  publicTotal: number;
  countsByStatus: Record<string, number>;
  countsByScope: Record<string, number>;
  publicByScopeStatus: Record<string, Record<string, number>>;
  publicByCategory: Record<string, Record<string, number>>;
  ambiente?: { total: number; published: number; in_intervention: number; resolved: number };
}

interface PublicIndicators extends IndicatorSummary {
  countsByProvenance: Record<string, number>;
  participationByOrigin: Record<'operational' | 'synthetic', IndicatorSummary>;
  historicalBySource: Record<string, number>;
}

let pending: Promise<PublicIndicators> | undefined;

export function getPublicIndicators(): Promise<PublicIndicators> {
  pending ??= fetch('/cauce/api/indicators', {
    credentials: 'omit',
    headers: { Accept: 'application/json' },
  }).then((response) => {
    if (!response.ok) throw new Error('Indicators unavailable');
    return response.json();
  }).finally(() => {
    pending = undefined;
  });
  return pending;
}
