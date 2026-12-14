import { date, getDocuments, link, node, reveal, setOptions, type PublishedDocument } from './transparency-data';
import { animateFeedbackReveal } from './motion';

const formats: Record<string, string> = { dataset: 'Datos abiertos', pdf: 'PDF', external: 'Referencia externa' };
const provenance = (document: PublishedDocument) => document.simulated ? 'Simulado · Cauce' : 'Fuente externa';
const recordLabel = (doc: PublishedDocument) => !doc.simulated && doc.resourceType === 'external'
  ? formats.external
  : `${formats[doc.resourceType]} · ${provenance(doc)}`;
const catalogFields: Record<string, (doc: PublishedDocument) => string> = {
  origin: provenance, issuer: doc => doc.issuer, topic: doc => doc.topic,
  year: doc => doc.issuedOn?.slice(0, 4) ?? '', format: doc => formats[doc.resourceType],
};

const normalize = (text: string) => text.toLocaleLowerCase('es').normalize('NFD').replace(/\p{M}/gu, '');

interface DocumentSelection {
  identifier: string;
  page?: number;
  excerpt?: string;
}

function pdfAt(doc: PublishedDocument, page?: number): string | null {
  if (!doc.fileUrl || !page) return doc.fileUrl;
  const url = new URL(doc.fileUrl, location.origin);
  url.hash = `page=${page}`;
  return url.href;
}

function reading(doc: PublishedDocument, heading = 'h3', selection?: DocumentSelection): HTMLElement {
  const body = node('div', '', 'trans-reading');
  const title = heading === 'h4' ? node('h4', doc.title) : node('h3', doc.title);
  body.append(node('p', recordLabel(doc), 'trans-eyebrow'), title);
  const metadata = node('dl', '', 'trans-document-meta');
  for (const [label, value] of [
    ['Entidad', doc.issuer], ['Tema', doc.topic], ['Tipo', doc.documentKind],
    ['Periodo', doc.dataset?.period], ['Fecha', doc.dataset ? '' : date(doc.issuedOn)],
    ['Corte', doc.dataset?.cutoffs?.map(date).join(', ')],
  ]) {
    if (value) {
      const item = node('div');
      item.append(node('dt', label), node('dd', value));
      metadata.append(item);
    }
  }
  if (metadata.childElementCount) body.append(metadata);
  if (doc.summary) body.append(node('p', doc.summary));

  const pdf = link(pdfAt(doc, selection?.page), selection?.page ? `Abrir PDF en la página ${selection.page} ↗` : 'Abrir archivo PDF ↗');
  const original = link(doc.sourceUrl, 'Consultar fuente original ↗');
  const csv = link(doc.dataset?.downloadUrl ?? null, 'Descargar CSV de la fuente ↗');
  const actions = node('div', '', 'trans-links');
  for (const action of [pdf, original, csv]) if (action) actions.append(action);
  if (actions.childElementCount) body.append(actions);

  if (selection?.page && selection.excerpt && doc.fileUrl) {
    const reference = node('aside', '', 'trans-citation');
    reference.append(node('strong', `Fragmento de la consulta · Página ${selection.page}`), node('blockquote', selection.excerpt));
    body.append(reference);
  }

  if (doc.findings.length && doc.fileUrl) {
    const showingPage = selection?.page ?? doc.findings[0]?.page;
    const findings = node('ol', '', 'trans-findings');
    for (const finding of doc.findings) {
      if (!Number.isInteger(finding.page) || finding.page < 1 || !finding.quote) continue;
      const text = node('details');
      text.open = showingPage === finding.page;
      text.append(node('summary', `Página ${finding.page} · ${finding.claim}`), node('blockquote', finding.quote));
      const pageLink = link(pdfAt(doc, finding.page), `Ver página ${finding.page} ↗`);
      if (pageLink) text.append(pageLink);
      const item = node('li');
      item.append(text);
      findings.append(item);
    }
    if (findings.childElementCount) body.append(node('h4', 'Hallazgos con cita'), findings);
  }

  if (doc.annexes.length) {
    const annexes = node('ul');
    for (const annex of doc.annexes) {
      const item = node('li');
      const anchor = link(annex.url, annex.title);
      if (anchor) { item.append(anchor); annexes.append(item); }
    }
    if (annexes.childElementCount) body.append(node('h4', 'Anexos'), annexes);
  }
  return body;
}

export function initDocumentLibrary(root: HTMLElement): void {
  root.dataset.mobileDetail = 'false';
  const list = root.querySelector<HTMLElement>('[data-doc-list]')!;
  const stage = root.querySelector<HTMLElement>('[data-doc-stage]')!;
  const detail = root.querySelector<HTMLElement>('[data-doc-detail]')!;
  const comparePanel = root.querySelector<HTMLElement>('[data-doc-compare]')!;
  const count = root.querySelector<HTMLElement>('[data-doc-count]')!;
  const query = root.querySelector<HTMLInputElement>('[data-doc-search]')!;
  const filters = [...root.querySelectorAll<HTMLSelectElement>('[data-doc-filter]')];
  const filterCount = root.querySelector<HTMLElement>('[data-doc-filter-count]')!;
  const prev = root.querySelector<HTMLButtonElement>('[data-doc-prev]')!;
  const next = root.querySelector<HTMLButtonElement>('[data-doc-next]')!;
  const size = 6;

  let docs: PublishedDocument[] = [];
  let page = 1;
  let selected = '';
  let opener: HTMLButtonElement | undefined;

  function filtered() {
    const words = normalize(query.value).trim().split(/\s+/).filter(Boolean);
    return docs.filter(doc => {
      const index = normalize([doc.title, doc.summary, doc.topic, doc.issuer, ...doc.findings.flatMap(finding => [finding.claim, finding.quote])].join(' '));
      return filters.every(filter => !filter.value || catalogFields[filter.dataset.docFilter!](doc) === filter.value)
        && words.every(word => index.includes(word));
    });
  }

  function renderList() {
    const results = filtered();
    const pages = Math.max(1, Math.ceil(results.length / size));
    page = Math.min(page, pages);
    count.textContent = results.length
      ? `${results.length} ${results.length === 1 ? 'recurso' : 'recursos'} · Página ${page} de ${pages}`
      : 'Sin resultados para estos filtros.';
    const activeFilters = filters.filter(filter => filter.value).length;
    filterCount.textContent = activeFilters ? `(${activeFilters})` : '';
    prev.disabled = page === 1;
    next.disabled = page === pages;
    list.replaceChildren(...results.slice((page - 1) * size, page * size).map(doc => {
      const row = node('li');
      const button = node('button', '', 'trans-record');
      button.type = 'button';
      button.dataset.documentId = doc.identifier;
      button.setAttribute('aria-pressed', String(selected === doc.identifier));
      button.append(node('span', recordLabel(doc), 'trans-eyebrow'), node('strong', doc.title));
      const meta = [doc.issuer, date(doc.issuedOn)].filter(Boolean).join(' · ');
      if (meta) button.append(node('small', meta));
      button.addEventListener('click', () => open({ identifier: doc.identifier }, true));
      row.append(button);
      return row;
    }));
  }

  function compare(doc: PublishedDocument, trigger: HTMLButtonElement) {
    comparePanel.hidden = false;
    detail.hidden = true;
    const options = node('div', '', 'trans-controls trans-controls--compact');
    const [labelA, labelB] = [node('label', 'Documento A'), node('label', 'Documento B')];
    const [sideA, sideB] = [node('select'), node('select')];
    const display = node('div', '', 'trans-comparison');
    const relation = node('p', '', 'trans-note');
    const close = node('button', 'Volver a lectura', 'cta cta--outline');
    close.type = 'button';
    for (const item of docs) {
      sideA.add(new Option(item.title, item.identifier));
      sideB.add(new Option(item.title, item.identifier));
    }
    sideA.value = doc.identifier;
    sideB.value = docs.find(item => item.identifier !== doc.identifier)!.identifier;
    const render = (changed?: HTMLSelectElement) => {
      const other = changed === sideA ? sideB : sideA;
      if (changed && changed.value === other.value) other.value = docs.find(item => item.identifier !== changed.value)!.identifier;
      const pair = [sideA, sideB].map(select => docs.find(item => item.identifier === select.value)!);
      relation.textContent = pair[0].resourceType === pair[1].resourceType
        ? 'Contrasta el alcance, la procedencia y las referencias de cada fuente.'
        : 'Los recursos tienen formatos diferentes. Contrasta su alcance antes de interpretar las cifras o citas.';
      display.replaceChildren(...pair.map(item => reading(item, 'h4')));
    };
    labelA.append(sideA); labelB.append(sideB);
    options.append(labelA, labelB);
    sideA.addEventListener('change', () => render(sideA));
    sideB.addEventListener('change', () => render(sideB));
    close.addEventListener('click', () => {
      comparePanel.hidden = true;
      detail.hidden = false;
      trigger.focus();
    });
    comparePanel.replaceChildren(close, node('h3', 'Comparar documentos'), options, relation, display);
    render();
    close.focus();
  }

  function open(selection: DocumentSelection, interactive: boolean, initial = false) {
    const doc = docs.find(item => item.identifier === selection.identifier);
    if (!doc) return;
    selected = doc.identifier;
    const index = filtered().findIndex(item => item.identifier === selected);
    if (index < 0) {
      query.value = '';
      filters.forEach(filter => { filter.value = ''; });
    }
    page = Math.floor(filtered().findIndex(item => item.identifier === selected) / size) + 1;
    renderList();
    opener = Array.from(list.querySelectorAll<HTMLButtonElement>('[data-document-id]')).find(button => button.dataset.documentId === selected);
    if (!initial) {
      const url = new URL(location.href);
      url.searchParams.set('documento', selected);
      if (selection.page) url.searchParams.set('pagina', String(selection.page)); else url.searchParams.delete('pagina');
      url.hash = 'lectura-documental';
      history.replaceState(null, '', url);
    }
    detail.hidden = false;
    comparePanel.hidden = true;
    const reader = reading(doc, 'h3', selection);
    if (docs.length > 1) {
      const button = node('button', 'Comparar con otro documento', 'cta cta--outline');
      button.type = 'button';
      button.addEventListener('click', () => compare(doc, button));
      reader.append(button);
    }
    detail.replaceChildren(reader);
    root.dataset.mobileDetail = initial ? 'preview' : 'true';
    if (!initial && (interactive || matchMedia('(max-width: 760px)').matches || location.hash === '#lectura-documental')) reveal(stage, interactive);
    if (interactive) {
      if (!matchMedia('(prefers-reduced-motion: reduce)').matches) animateFeedbackReveal(detail);
    }
  }

  function openFromUrl() {
    const params = new URLSearchParams(location.search);
    const id = params.get('documento') ?? '';
    const page = Number(params.get('pagina'));
    if (id && docs.some(item => item.identifier === id)) open({ identifier: id, page: Number.isSafeInteger(page) && page > 0 ? page : undefined }, false);
    else if (id) {
      root.dataset.mobileDetail = 'true';
      detail.replaceChildren(node('h3', 'Documento sin acceso público'), node('p', 'El recurso ya no está disponible en el catálogo.'));
    } else {
      const featured = docs.find(doc => !doc.simulated && doc.resourceType !== 'dataset'
        && (doc.fileUrl || doc.sourceUrl)) ?? docs.find(doc => !doc.simulated) ?? docs[0];
      if (featured) open({ identifier: featured.identifier }, false, true);
    }
  }

  root.querySelector('[data-doc-back]')!.addEventListener('click', () => {
    root.dataset.mobileDetail = 'false';
    reveal(root.querySelector<HTMLElement>('[data-doc-browser]')!);
    (opener?.isConnected ? opener : query).focus({ preventScroll: true });
  });
  for (const field of [query, ...filters]) field.addEventListener(field === query ? 'input' : 'change', () => {
    page = 1;
    renderList();
  });
  prev.addEventListener('click', () => { page--; renderList(); if (prev.disabled) next.focus(); });
  next.addEventListener('click', () => { page++; renderList(); if (next.disabled) prev.focus(); });
  window.addEventListener('cauce:open-document', event => {
    const selection = (event as CustomEvent<DocumentSelection>).detail;
    if (docs.some(doc => doc.identifier === selection.identifier)) {
      event.preventDefault();
      open(selection, true);
    }
  });
  window.addEventListener('popstate', openFromUrl);
  void getDocuments().then(items => {
    docs = items.sort((a, b) => Number(a.simulated) - Number(b.simulated)
      || Number(a.resourceType === 'dataset') - Number(b.resourceType === 'dataset')
      || (b.issuedOn ?? '').localeCompare(a.issuedOn ?? '') || a.title.localeCompare(b.title, 'es'));
    filters.forEach(filter => {
      const get = catalogFields[filter.dataset.docFilter!];
      const values = Array.from(new Set(docs.map(get))).filter(Boolean).sort((a, b) => a.localeCompare(b, 'es'));
      setOptions(filter, values.map(text => [text, text]));
    });
    const examples = document.querySelector('[data-trans-query-examples]');
    if (examples) {
      examples.dispatchEvent(new CustomEvent('cauce:document-topics', { detail: [...new Set(docs.map(doc => doc.topic).filter(Boolean))].slice(0, 3) }));
    }
    renderList();
    if (!docs.length) detail.replaceChildren(node('h3', 'Biblioteca sin publicaciones'), node('p', 'Los documentos se mostrarán cuando se publiquen en el catálogo.'));
    openFromUrl();
  }).catch(() => { count.textContent = 'La biblioteca no está disponible. Recarga la página para intentarlo de nuevo.'; });
}
