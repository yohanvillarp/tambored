import { getPublicIndicators } from './public-indicators';
import { CATEGORY_LABELS } from './public-report-data';
import { date, getDocuments, link, node, number, type PublishedDocument, type TerritorialDataset } from './transparency-data';
import { initTransparencyCases } from './transparency-cases';
import { initDocumentLibrary } from './transparency-library';

export const REPORT_STATES: Record<string, string> = {
  pending_moderation: 'En revisión',
  needs_information: 'Requiere información',
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
  rejected: 'Cerrado sin publicación',
};

const SCOPE: Record<string, string> = { participacion: 'Ciudad y vía pública', ambiente: 'Medio ambiente' };

function countRows(list: HTMLElement, entries: [string, number][]): void {
  list.replaceChildren(...entries.map(([label, count]) => {
    const item = node('div');
    item.append(node('dt', label), node('dd', number.format(count)));
    return item;
  }));
}

function documentLink(document: PublishedDocument, library: string | undefined): HTMLAnchorElement | null {
  if (library) {
    const url = new URL(library, location.origin);
    url.searchParams.set('documento', document.identifier);
    url.hash = 'lectura-documental';
    return link(url.href, document.title);
  }
  return link(document.fileUrl ?? (document.sourceUrl || null), document.title);
}

function initOverview(root: HTMLElement): void {
  const status = root.querySelector<HTMLElement>('[data-overview-status]')!;
  void getPublicIndicators().then(data => {
    root.querySelector('[data-overview-total]')!.textContent = number.format(data.receivedTotal);
    root.querySelector('[data-overview-public]')!.textContent = number.format(data.publicTotal);
    root.querySelector('[data-overview-resolved]')!.textContent = number.format(data.countsByStatus.resolved);
    status.hidden = true;
    const demo = root.querySelector<HTMLElement>('[data-overview-demo]')!;
    if (data.participationByOrigin.synthetic.receivedTotal > 0) {
      demo.hidden = false;
      demo.textContent = `Escenario de demostración · ${number.format(data.participationByOrigin.synthetic.receivedTotal)} reportes simulados consultables en Indicadores.`;
    }
  }).catch(() => { status.textContent = 'Los indicadores están temporalmente fuera de servicio.'; });
  const sources = root.querySelector('[data-overview-sources]')!;
  const recent = root.querySelector('[data-overview-documents]')!;
  const library = root.querySelector<HTMLElement>('[data-trans-library-link]')?.dataset.transLibraryLink;
  const row = (title: string, meta: string, anchor: HTMLAnchorElement | null) => {
    const item = node('li');
    item.append(node('small', meta), anchor ?? node('strong', title));
    return item;
  };
  void getDocuments().then(items => {
    const sourcesFound = items.flatMap(doc => doc.dataset ? [{ doc, dataset: doc.dataset }] : []);
    const recentFound = items.filter(doc => doc.resourceType !== 'dataset')
      .sort((a, b) => Number(a.simulated) - Number(b.simulated) || (b.issuedOn ?? '').localeCompare(a.issuedOn ?? '')).slice(0, 3);
    sources.replaceChildren(...(sourcesFound.length ? sourcesFound.map(({ doc, dataset }) => {
      const item = node('li');
      const figure = node('p', '', 'trans-source-summary');
      figure.append(node('strong', number.format(dataset.total)), node('span', dataset.unit));
      const label = documentLink(doc, library);
      if (label) label.textContent = dataset.publisher;
      item.append(label ?? node('strong', dataset.publisher), figure,
        node('small', dataset.cutoffs?.length ? `Corte: ${dataset.cutoffs.map(date).join(', ')}` : dataset.period));
      return item;
    }) : [node('li', 'Aún no hay fuentes territoriales publicadas.')]));
    recent.replaceChildren(...(recentFound.length ? recentFound.map(doc => row(
      doc.title, date(doc.issuedOn) || (doc.simulated ? 'Documento simulado' : 'Referencia externa'), documentLink(doc, library),
    )) : [node('li', 'Aún no hay documentos publicados.')]));
  }).catch(() => {
    for (const list of [sources, recent]) list.replaceChildren(node('li', 'El repositorio no está disponible en este momento.'));
  });
}

function distribution(el: HTMLElement, rows: [string, number][]): void {
  const total = rows.reduce((sum, [, count]) => sum + count, 0);
  if (!total) {
    el.textContent = 'Sin casos públicos para esta selección.';
    return;
  }
  const showPercentages = total >= 10;
  const list = node('ul', '', 'trans-bars');
  for (const [label, count] of rows) {
    const ratio = count / total * 100;
    const row = node('li');
    const line = node('div');
    line.append(node('span', label), node('strong', number.format(count) + (showPercentages ? ` · ${Math.round(ratio)} %` : '')));
    row.append(line);
    if (showPercentages) {
      const track = node('span', '', 'trans-bars__track');
      track.setAttribute('aria-hidden', 'true');
      const fill = node('span');
      fill.style.inlineSize = `${ratio}%`;
      track.append(fill);
      row.append(track);
    }
    list.append(row);
  }
  const base = total === 1 ? '1 caso público' : `${number.format(total)} casos públicos`;
  el.replaceChildren(node('p', showPercentages ? base : `${base}. Se muestran conteos por el tamaño del conjunto.`, 'trans-note'), list);
}

const month = new Intl.DateTimeFormat('es-PE', { month: 'long', year: 'numeric', timeZone: 'UTC' });

function sourceTable(label: string, rows: [string, number | string][], unit: string): HTMLElement {
  const table = node('table', '', 'trans-data-table');
  table.append(node('caption', label));
  const head = table.createTHead().insertRow();
  for (const label of ['Detalle', unit]) {
    const cell = node('th', label);
    cell.scope = 'col';
    head.append(cell);
  }
  const body = table.createTBody();
  for (const [label, count] of rows) {
    const row = body.insertRow();
    const cell = node('th', label);
    cell.scope = 'row';
    row.append(cell, node('td', typeof count === 'number' ? number.format(count) : count));
  }
  return table;
}

function sourceAnalysis(doc: PublishedDocument, dataset: TerritorialDataset): HTMLElement {
  const section = node('article', '', 'trans-source');
  const heading = node('div', '', 'trans-source-heading');
  const period = dataset.cutoffs?.length ? `Corte: ${dataset.cutoffs.map(date).join(', ')}` : dataset.period;
  const caption = node('div');
  caption.append(node('p', dataset.publisher, 'trans-eyebrow'), node('h4', doc.title),
    node('p', `${dataset.coverage} · ${period}`, 'trans-note'));
  const figure = node('p', '', 'trans-source-summary');
  figure.append(node('strong', number.format(dataset.total)), node('span', dataset.unit));
  heading.append(caption, figure);
  section.append(heading);
  const tables = node('div', '', 'trans-source-tables');
  if (Object.keys(dataset.byProvince).length) {
    tables.append(sourceTable('Distribución por provincia', Object.entries(dataset.byProvince), dataset.unit));
  }
  if (dataset.byCategory && Object.keys(dataset.byCategory).length) {
    const categoryLabel = dataset.publisher === 'MININTER' ? 'Modalidades del agregado' : dataset.publisher === 'INDECI' ? 'Peligros registrados' : 'Categoría del inventario';
    tables.append(sourceTable(categoryLabel, Object.entries(dataset.byCategory), dataset.unit));
  }
  if (dataset.characteristics?.length) {
    tables.append(sourceTable('Características consignadas', dataset.characteristics.map(item => [
      item.label, item.recorded ? `${number.format(item.count)} de ${number.format(item.recorded)}` : 'Sin dato',
    ]), 'Respuestas afirmativas'));
  }
  if (dataset.byMonth && Object.keys(dataset.byMonth).length) {
    tables.append(sourceTable('Meses con registros', Object.entries(dataset.byMonth)
      .map(([value, count]) => [month.format(new Date(`${value}-01T00:00:00Z`)), count]), dataset.unit));
  }
  section.append(tables);
  if (dataset.publisher === 'MININTER') {
    section.append(node('p', 'El extracto contiene totales agregados. Su estructura no permite comprobar duplicados a nivel de denuncia ni reconstruir periodos mensuales.', 'trans-note'));
  }
  if (dataset.outsideCoverage || dataset.omitted) {
    const notes = [];
    if (dataset.outsideCoverage) notes.push(`${number.format(dataset.outsideCoverage)} ${dataset.outsideCoverage === 1 ? 'fila fuera' : 'filas fuera'} de Madre de Dios`);
    if (dataset.omitted) notes.push(`${number.format(dataset.omitted)} ${dataset.omitted === 1 ? 'fila duplicada o sin identificador' : 'filas duplicadas o sin identificador'}`);
    section.append(node('p', `Fuera del cálculo: ${notes.join('; ')}.`, 'trans-note'));
  }
  const original = link(doc.sourceUrl, 'Consultar fuente oficial ↗');
  if (original) section.append(original);
  return section;
}

function initIndicators(root: HTMLElement): void {
  const origin = root.querySelector<HTMLSelectElement>('[data-indicator-origin]')!;
  const scope = root.querySelector<HTMLSelectElement>('[data-indicator-scope]')!;
  const status = root.querySelector<HTMLElement>('[data-indicator-status]')!;
  const description = root.querySelector<HTMLElement>('[data-indicator-description]')!;
  const historical = root.querySelector('[data-indicator-sources]')!;
  const publicData = getPublicIndicators();
  void publicData.then(data => {
    for (const [key, label] of Object.entries(SCOPE)) scope.add(new Option(label, key));
    const render = () => {
      const simulated = origin.value === 'synthetic';
      const stats = data.participationByOrigin[simulated ? 'synthetic' : 'operational'];
      description.hidden = false;
      description.textContent = simulated
        ? 'Escenario simulado. Estas cifras ilustran el recorrido editorial de los casos de demostración.'
        : 'Actividad operativa de Cauce. Los casos de referencia y los históricos oficiales se consultan por separado.';
      countRows(root.querySelector('[data-indicator-kpis]')!, [
        ['Recibidos', stats.receivedTotal], ['En revisión', stats.countsByStatus.pending_moderation],
        ['Requieren información', stats.countsByStatus.needs_information], ['Registros públicos', stats.publicTotal],
        ['Cerrados sin publicación', stats.countsByStatus.rejected],
      ]);
      const selected = scope.value;
      const states = selected ? stats.publicByScopeStatus[selected] : stats.countsByStatus;
      distribution(root.querySelector('[data-indicator-states]')!, ['published', 'in_intervention', 'resolved'].map(key => [REPORT_STATES[key], states?.[key] ?? 0]));
      const combined = new Map<string, number>();
      for (const counts of (selected ? [stats.publicByCategory[selected]] : Object.values(stats.publicByCategory))) {
        for (const [key, count] of Object.entries(counts ?? {})) combined.set(key, (combined.get(key) ?? 0) + count);
      }
      distribution(root.querySelector('[data-indicator-categories]')!, Array.from(combined)
        .sort((a, b) => b[1] - a[1]).map(([key, count]) => [CATEGORY_LABELS[key] ?? 'Sin categoría', count]));
      status.hidden = true;
      root.querySelector<HTMLElement>('[data-indicator-charts]')!.hidden = false;
    };
    origin.addEventListener('change', render);
    scope.addEventListener('change', render);
    render();
  }).catch(() => { status.textContent = 'No se pudieron cargar los indicadores operativos.'; });

  void getDocuments().then(items => {
    const datasets = items.flatMap(doc => doc.dataset ? [sourceAnalysis(doc, doc.dataset)] : []);
    historical.replaceChildren(...(datasets.length ? datasets : [node('p', 'Aún no hay conjuntos oficiales publicados.')]));
  }).catch(() => { historical.textContent = 'No se pudieron consultar los conjuntos oficiales.'; });
}

export function initTransparenciaPortal(): void {
  document.querySelectorAll<HTMLElement>('[data-trans-overview]').forEach(initOverview);
  document.querySelectorAll<HTMLElement>('[data-trans-indicators]').forEach(initIndicators);
  document.querySelectorAll<HTMLElement>('[data-trans-traceability]').forEach(root => initTransparencyCases(root, REPORT_STATES));
  document.querySelectorAll<HTMLElement>('[data-trans-doc-room]').forEach(initDocumentLibrary);
}
