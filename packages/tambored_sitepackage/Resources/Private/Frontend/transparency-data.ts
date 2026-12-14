export interface Finding {
  claim: string;
  page: number;
  quote: string;
}

export interface TerritorialDataset {
  publisher: string;
  historicalPrefix: string | null;
  period: string;
  unit: string;
  coverage: string;
  downloadUrl: string;
  importedOn: string;
  total: number;
  cutoffs?: string[];
  byProvince: Record<string, number>;
  byCategory?: Record<string, number>;
  byMonth?: Record<string, number>;
  characteristics?: { label: string; count: number; recorded: number }[];
  outsideCoverage?: number;
  omitted?: number;
}

export interface PublishedDocument {
  identifier: string;
  title: string;
  summary: string;
  simulated: boolean;
  fileUrl: string | null;
  findings: Finding[];
  issuer: string;
  issuedOn: string | null;
  topic: string;
  documentKind: string;
  sourceUrl: string;
  resourceType: 'dataset' | 'pdf' | 'external';
  dataset: TerritorialDataset | null;
  annexes: { title: string; url: string }[];
}

let documents: Promise<PublishedDocument[]> | undefined;
export function getDocuments(): Promise<PublishedDocument[]> {
  return documents ??= fetch('/cauce/api/documents', { headers: { Accept: 'application/json' } })
    .then(async response => {
      if (!response.ok) throw new Error('Documents unavailable');
      const payload = await response.json() as { documents: PublishedDocument[] };
      return payload.documents;
    })
    .catch(error => {
      documents = undefined;
      throw error;
    });
}

export const number = new Intl.NumberFormat('es-PE');
export const date = (value: string | null) => value && /^\d{4}-\d{2}-\d{2}$/.test(value)
  ? new Intl.DateTimeFormat('es-PE', { dateStyle: 'medium', timeZone: 'UTC' }).format(new Date(value + 'T00:00:00Z'))
  : '';

export function reveal(target: HTMLElement, focus = false): void {
  target.scrollIntoView({ block: 'start', behavior: 'instant' });
  if (focus) target.focus({ preventScroll: true });
}

export function node<K extends keyof HTMLElementTagNameMap>(tag: K, text = '', className = ''): HTMLElementTagNameMap[K] {
  const element = document.createElement(tag);
  if (text) element.textContent = text;
  if (className) element.className = className;
  return element;
}

export function link(url: string | null, text: string, className = 'trans-link'): HTMLAnchorElement | null {
  if (!url) return null;
  const href = new URL(url, location.origin);
  if ((href.protocol !== 'https:' && href.origin !== location.origin) || href.username || href.password) return null;
  const anchor = node('a', text, className);
  anchor.href = href.href;
  return anchor;
}

export function setOptions(select: HTMLSelectElement, values: Iterable<[string, string]>): void {
  const previous = select.value;
  while (select.options.length > 1) select.remove(1);
  for (const [value, title] of values) select.add(new Option(title, value));
  select.value = Array.from(select.options).some(option => option.value === previous) ? previous : '';
}
