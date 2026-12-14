import { CATEGORY_LABELS } from './public-report-data';
import { reportActorLabel } from './report-actors';
import { animateFeedbackReveal } from './motion';
import { date, link, node, reveal, setOptions } from './transparency-data';

interface PublicCase {
  publicCode: string;
  title: string;
  description: string;
  status: string;
  category: string;
  scope: string;
  simulated: boolean;
  history?: { from: string; to: string; actor: string; date: string | null }[];
  intervention?: { summary: string; status: string } | null;
}

export function initTransparencyCases(root: HTMLElement, states: Record<string, string>): void {
  root.dataset.mobileDetail = 'false';
  const list = root.querySelector<HTMLElement>('[data-trace-list]')!;
  const stage = root.querySelector<HTMLElement>('[data-trace-stage]')!;
  const content = root.querySelector<HTMLElement>('[data-trace-content]')!;
  const browser = root.querySelector<HTMLElement>('[data-trace-browser]')!;
  const query = root.querySelector<HTMLInputElement>('[data-trace-query]')!;
  const origin = root.querySelector<HTMLSelectElement>('[data-trace-origin]')!;
  const status = root.querySelector<HTMLSelectElement>('[data-trace-status]')!;
  const category = root.querySelector<HTMLSelectElement>('[data-trace-category]')!;
  const prev = root.querySelector<HTMLButtonElement>('[data-trace-prev]')!;
  const next = root.querySelector<HTMLButtonElement>('[data-trace-next]')!;
  const count = root.querySelector<HTMLElement>('[data-trace-count]')!;
  const size = 5;
  const params = new URLSearchParams(location.search);
  let page = Math.max(1, Number(params.get('pagina-casos')) || 1);
  let selected = '';
  let reports: PublicCase[] = [];
  let request: AbortController | undefined;
  let opener: HTMLButtonElement | undefined;
  const title = (text: string) => {
    const heading = node('h3', text);
    heading.id = 'trace-detail-title';
    return heading;
  };

  function filtered() {
    const term = query.value.trim().toUpperCase();
    return reports.filter(report => (!term || report.publicCode.includes(term))
      && (!origin.value || (report.simulated ? 'synthetic' : 'operational') === origin.value)
      && (!status.value || report.status === status.value)
      && (!category.value || report.category === category.value));
  }

  function updateUrl() {
    const url = new URL(location.href);
    for (const [key, value] of Object.entries({
      caso: selected, codigo: '', 'pagina-casos': page > 1 ? String(page) : '', 'buscar-caso': query.value.trim(),
      'origen-caso': origin.value || 'todos', 'estado-caso': status.value, 'categoria-caso': category.value,
    })) {
      if (value) url.searchParams.set(key, value);
      else url.searchParams.delete(key);
    }
    if (selected) url.hash = 'trazabilidad';
    history.replaceState(null, '', url);
  }

  function renderList() {
    const visible = filtered();
    const pages = Math.max(1, Math.ceil(visible.length / size));
    page = Math.min(page, pages);
    prev.disabled = page === 1;
    next.disabled = page === pages;
    count.textContent = visible.length
      ? `${visible.length} ${visible.length === 1 ? 'caso público' : 'casos públicos'} · Página ${page} de ${pages}`
      : 'Sin casos públicos para estos filtros.';
    list.replaceChildren(...visible.slice((page - 1) * size, page * size).map(report => {
      const button = node('button', '', 'trans-record');
      button.type = 'button';
      button.dataset.caseCode = report.publicCode;
      button.setAttribute('aria-pressed', String(selected === report.publicCode));
      button.append(node('span', report.publicCode, 'trans-eyebrow'), node('strong', report.title),
        node('small', `${states[report.status] ?? report.status} · ${report.simulated ? 'Simulado' : 'Operativo'}`));
      button.addEventListener('click', () => void open(report, true));
      const row = node('li');
      row.append(button);
      return row;
    }));
  }

  async function open(report: PublicCase, userAction: boolean) {
    request?.abort();
    request = new AbortController();
    const { signal } = request;
    selected = report.publicCode;
    renderList();
    opener = Array.from(list.querySelectorAll<HTMLButtonElement>('[data-case-code]')).find(button => button.dataset.caseCode === selected);
    updateUrl();
    root.dataset.mobileDetail = 'true';
    content.replaceChildren(title(report.title), node('p', 'Cargando historial público…'));
    if (userAction || location.hash === '#trazabilidad') {
      const mobile = matchMedia('(max-width: 760px)').matches;
      if (mobile) reveal(stage, userAction);
      else if (userAction) stage.focus({ preventScroll: true });
    }
    try {
      const url = new URL(`/cauce/api/reports/${encodeURIComponent(report.publicCode)}`, location.origin);
      if (report.simulated) url.searchParams.set('scenario', 'synthetic');
      const response = await fetch(url, { signal });
      if (!response.ok) throw new Error('Trace unavailable');
      const detail = await response.json() as PublicCase;
      if (signal.aborted) return;
      const tag = node('p', `${detail.publicCode} · ${detail.simulated ? 'Escenario simulado' : 'Actividad operativa'}`, 'trans-eyebrow');
      const summary = node('p', `Este caso aporta una unidad a «${states[detail.status]}» en el registro público ${detail.simulated ? 'simulado' : 'operativo'}.`, 'trans-note');
      content.replaceChildren(tag, title(detail.title), summary, node('p', detail.description));
      const events = detail.history ?? [];
      if (events.length) {
        const history = node('ol', '', 'trans-history');
        for (const event of events) {
          const item = node('li');
          const label = node('strong', states[event.to] ?? event.to);
          const actor = reportActorLabel(event.actor);
          const eventDate = date(event.date);
          if (eventDate && event.date) {
            const time = node('time', eventDate);
            time.dateTime = event.date;
            item.append(time);
          }
          item.append(label);
          if (actor) item.append(node('small', actor));
          history.append(item);
        }
        content.append(node('h4', 'Eventos registrados'), history);
      } else {
        content.append(node('p', 'Este expediente carece de eventos de historial publicados.', 'trans-note'));
      }
      if (detail.intervention) {
        content.append(node('p', 'La intervención registrada se puede consultar en Participación.', 'trans-note'));
      }
      const participation = document.querySelector<HTMLAnchorElement>('a[data-cauce-portal="participa"][href]');
      if (participation) {
        const target = new URL(participation.href);
        target.searchParams.set('codigo', detail.publicCode);
        target.searchParams.set('volver', location.href);
        if (detail.simulated) target.searchParams.set('scenario', 'synthetic');
        target.hash = 'seguimiento';
        const action = link(target.href, 'Consultar seguimiento en Participación ↗', 'trans-link');
        if (action) content.append(action);
      }
      if (userAction) animateFeedbackReveal(content);
    } catch {
      if (signal.aborted) return;
      const retry = node('button', 'Volver a consultar', 'cta cta--outline');
      retry.type = 'button';
      retry.addEventListener('click', () => void open(report, true));
      content.replaceChildren(title(report.title), node('p', 'El expediente cambió de visibilidad o el historial no está disponible.'), retry);
    }
  }

  root.querySelector('[data-trace-back]')!.addEventListener('click', () => {
    root.dataset.mobileDetail = 'false';
    reveal(browser);
    (opener?.isConnected ? opener : query).focus({ preventScroll: true });
  });
  for (const field of [query, origin, status, category]) {
    field.addEventListener(field === query ? 'input' : 'change', () => {
      page = 1;
      if (!filtered().some(report => report.publicCode === selected)) {
        request?.abort();
        selected = '';
        content.replaceChildren(title('Detalle del caso'), node('p', 'Selecciona un caso que coincida con tus filtros.'));
      }
      renderList();
      updateUrl();
    });
  }
  prev.addEventListener('click', () => { page--; renderList(); updateUrl(); if (prev.disabled) next.focus(); });
  next.addEventListener('click', () => { page++; renderList(); updateUrl(); if (next.disabled) prev.focus(); });

  void fetch('/cauce/api/reports/public', { headers: { Accept: 'application/json' } }).then(async response => {
    if (!response.ok) throw new Error('Public reports unavailable');
    const payload = await response.json() as { reports: PublicCase[] };
    reports = payload.reports;
    setOptions(status, Array.from(new Set(reports.map(report => report.status))).map(key => [key, states[key] ?? key]));
    setOptions(category, Array.from(new Set(reports.map(report => report.category))).filter(Boolean).map(key => [key, CATEGORY_LABELS[key] ?? key]));
    query.value = params.get('buscar-caso') ?? '';
    status.value = params.get('estado-caso') ?? '';
    category.value = params.get('categoria-caso') ?? '';
    const code = (params.get('caso') ?? params.get('codigo') ?? '').toUpperCase();
    const report = reports.find(candidate => candidate.publicCode === code);
    origin.value = params.get('origen-caso') === 'todos' ? '' : (params.get('origen-caso') ?? (report?.simulated ? 'synthetic' : 'operational'));
    if (report) {
      let index = filtered().indexOf(report);
      if (index < 0) {
        query.value = status.value = category.value = '';
        origin.value = report.simulated ? 'synthetic' : 'operational';
        index = filtered().indexOf(report);
      }
      page = Math.floor(index / size) + 1;
      void open(report, false);
    } else {
      renderList();
      if (code) {
        root.dataset.mobileDetail = 'true';
        content.replaceChildren(title('Caso sin acceso público'), node('p', 'El código no está en el registro público. Consulta otros casos en el listado.'));
      }
    }
  }).catch(() => { count.textContent = 'No se pudo cargar el registro público. Puedes recargar la página para intentarlo de nuevo.'; });
}
