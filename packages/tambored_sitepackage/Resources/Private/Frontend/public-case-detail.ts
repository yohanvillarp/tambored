import { CATEGORY_LABELS, type PublicReport } from './public-report-data';

const STATE_LABELS: Record<string, string> = {
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
  active: 'En curso',
  in_progress: 'En curso',
  completed: 'Completada',
  closed: 'Cerrada',
};

interface PublicCaseDetail extends PublicReport {
  history: Array<{ toStatus: string; note: string; createdAt: string }>;
  interventions: Array<{ department: string; summary: string; status: string; createdAt: string }>;
  communiques: Array<{ title: string; updatedAt: string; url: string }>;
}

function element<K extends keyof HTMLElementTagNameMap>(tag: K, text = '', className = ''): HTMLElementTagNameMap[K] {
  const node = document.createElement(tag);
  node.textContent = text;
  node.className = className;
  return node;
}

function date(iso: string): HTMLTimeElement | null {
  const value = new Date(iso);
  if (!iso || Number.isNaN(value.getTime())) return null;
  const node = element('time', value.toLocaleDateString('es-PE', { dateStyle: 'medium', timeZone: 'America/Lima' }));
  node.dateTime = iso;
  return node;
}

function group(parent: HTMLElement, title: string): HTMLElement {
  const section = element('section', '', 'public-case__group');
  section.append(element('h4', title));
  parent.append(section);
  return section;
}

function renderRelations(parent: HTMLElement, detail: PublicCaseDetail): void {
  parent.replaceChildren();
  if (detail.history.length) {
    const list = element('ol', '', 'public-case__timeline');
    for (const event of detail.history) {
      const item = element('li');
      item.append(element('strong', STATE_LABELS[event.toStatus] ?? event.toStatus));
      const time = date(event.createdAt);
      if (time) item.append(time);
      if (event.note) item.append(element('p', event.note));
      list.append(item);
    }
    group(parent, 'Historial público').append(list);
  }
  if (detail.interventions.length || detail.evidence.length) {
    const section = group(parent, 'Intervenciones y evidencias');
    for (const intervention of detail.interventions) {
      const entry = element('div', '', 'public-case__intervention');
      const lead = element('strong', intervention.department || 'Intervención');
      const status = STATE_LABELS[intervention.status];
      const time = date(intervention.createdAt);
      entry.append(lead);
      if (status) entry.append(element('span', status));
      if (time) entry.append(time);
      if (intervention.summary) entry.append(element('p', intervention.summary));
      section.append(entry);
    }
    if (detail.evidence.length) {
      const images = element('div', '', 'public-case__evidence');
      for (const evidence of detail.evidence) {
        const caption = evidence.role === 'before' ? 'Antes de la intervención' : 'Después de la intervención';
        const figure = element('figure');
        const link = element('a');
        link.href = evidence.url;
        const photo = element('img');
        photo.src = evidence.url;
        photo.alt = `Ver fotografía autorizada · ${caption.toLowerCase()}`;
        photo.loading = 'lazy';
        photo.decoding = 'async';
        link.append(photo);
        figure.append(link, element('figcaption', caption));
        images.append(figure);
      }
      section.append(images);
    }
  }
  if (detail.communiques.length) {
    const list = element('ul', '', 'public-case__communiques');
    for (const publication of detail.communiques) {
      const item = element('li');
      const link = element('a', publication.title, 'ed-text-link');
      link.href = publication.url;
      item.append(link);
      const time = date(publication.updatedAt);
      if (time) item.append(time);
      list.append(item);
    }
    group(parent, 'Comunicados de Tambopata').append(list);
  }
}

export function createPublicCaseDetail(section: HTMLElement) {
  const panel = section.querySelector<HTMLElement>('[data-public-case-detail]');
  const browse = section.querySelector<HTMLElement>('[data-public-case-browse]');
  const filters = section.querySelector<HTMLElement>('.filter-strip');
  const summary = panel?.querySelector<HTMLElement>('[data-public-case-summary]');
  const position = panel?.querySelector<HTMLElement>('[data-public-case-position]');
  const status = panel?.querySelector<HTMLElement>('[data-public-case-status]');
  const relations = panel?.querySelector<HTMLElement>('[data-public-case-relations]');
  const back = panel?.querySelector<HTMLButtonElement>('[data-public-case-back]');
  if (!panel || !browse || !filters || !summary || !position || !status || !relations || !back) return null;
  let pending: AbortController | undefined;

  const load = async (report: PublicReport) => {
    pending?.abort();
    const request = new AbortController();
    pending = request;
    status.textContent = 'Cargando historial y publicaciones…';
    try {
      const response = await fetch(`/cauce/api/reports/${encodeURIComponent(report.publicCode)}/consultation`, {
        headers: { Accept: 'application/json' },
        signal: request.signal,
      });
      if (!response.ok) throw new Error(String(response.status));
      const detail = await response.json() as PublicCaseDetail;
      if (request.signal.aborted) return;
      renderRelations(relations, detail);
      status.textContent = '';
    } catch (error) {
      if (request.signal.aborted) return;
      if (error instanceof Error && error.message === '404') {
        summary.replaceChildren();
        position.replaceChildren();
        relations.replaceChildren();
        status.textContent = 'Esta incidencia ya no está disponible.';
        return;
      }
      const retry = element('button', 'Reintentar', 'ed-text-link');
      retry.type = 'button';
      retry.addEventListener('click', () => void load(report));
      status.replaceChildren(element('p', 'No se pudo cargar la información relacionada.'), retry);
    }
  };

  return {
    onBack(callback: () => void) { back.addEventListener('click', callback); },
    focus() { summary.querySelector('h3')?.focus(); },
    open(report: PublicReport) {
      browse.hidden = true;
      filters.hidden = true;
      panel.hidden = false;
      panel.id = `incidencia-${report.publicCode}`;
      const title = element('h3', report.title.replace(/^\[Simulado\]\s*/u, ''));
      title.id = 'public-case-title';
      title.tabIndex = -1;
      const classification = [CATEGORY_LABELS[report.category], STATE_LABELS[report.status]].filter(Boolean).join(' · ');
      summary.replaceChildren(
        element('p', report.publicCode, 'mono public-case__code'),
        title,
        element('p', classification, 'public-case__meta'),
      );
      if (report.simulated) summary.append(element('p', 'Registro simulado · ubicación aproximada', 'public-case__provenance'));
      if (report.description) summary.append(element('p', report.description, 'public-case__summary'));
      relations.replaceChildren();
      title.focus({ preventScroll: true });
      panel.scrollIntoView({ block: 'nearest', behavior: 'instant' });
      void load(report);
    },
    updatePosition(visible: boolean, center?: () => void) {
      const label = visible ? 'Ubicación activa en el mapa' : 'Ubicar en mapa';
      if (position.textContent === label && center) return;
      position.replaceChildren();
      if (!center) return;
      if (visible) {
        position.textContent = label;
        return;
      }
      const button = element('button', label, 'report-entry__action');
      button.type = 'button';
      button.addEventListener('click', () => {
        center();
        position.tabIndex = -1;
        position.focus({ preventScroll: true });
      });
      position.append(button);
    },
    close() {
      pending?.abort();
      panel.hidden = true;
      panel.removeAttribute('id');
      position.replaceChildren();
      browse.hidden = false;
      filters.hidden = false;
    },
  };
}
