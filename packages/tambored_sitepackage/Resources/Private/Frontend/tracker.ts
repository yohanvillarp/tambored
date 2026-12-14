import { animateStageSwap } from './motion';
import { reportStatusView } from './report-status';
import { reportActorLabel } from './report-actors';

const STATUS_LABELS: Record<string, string> = {
  pending_moderation: 'En revisión',
  needs_information: 'Requiere información',
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
  rejected: 'No publicado',
};

const CATEGORY_LABELS: Record<string, string> = {
  bache: 'Bache en vía',
  residuos: 'Residuos sólidos',
  inundacion: 'Inundación o aniego',
  alumbrado: 'Alumbrado público',
  senalizacion: 'Señalización vial',
  espacio_publico: 'Espacio público',
  otro: 'Otro',
};

const SCOPE_LABELS: Record<string, string> = {
  participacion: 'Ciudad y vía pública',
  ambiente: 'Medio ambiente',
};

const STATUS_STEP: Record<string, number> = {
  published: 1,
  in_intervention: 2,
  resolved: 3,
};

function renderState(
  stage: HTMLElement,
  tone: 'loading' | 'empty' | 'error',
  title: string,
  detail: string
): void {
  stage.hidden = false;
  stage.innerHTML = '';

  const box = document.createElement('div');
  box.className = `cauce-state-box cauce-state-box--${tone}`;
  box.setAttribute('role', tone === 'error' ? 'alert' : 'status');

  const strong = document.createElement('strong');
  strong.textContent = title;
  const p = document.createElement('p');
  p.textContent = detail;

  box.appendChild(strong);
  box.appendChild(p);
  stage.appendChild(box);
  animateStageSwap(stage);
}

function renderReportResult(stage: HTMLElement, report: any): void {
  stage.hidden = false;
  stage.innerHTML = '';

  const card = document.createElement('article');
  card.className = 'cauce-tracker__card';

  const head = document.createElement('div');
  head.className = 'cauce-tracker__head';

  const code = document.createElement('span');
  code.className = 'mono cauce-tracker__code';
  code.textContent = String(report.publicCode || '');

  const badge = document.createElement('span');
  badge.className = `status-tag status-tag--${String(report.status || 'published')}`;
  badge.textContent = STATUS_LABELS[String(report.status || '')] || String(report.status || '');

  head.appendChild(code);
  const modes = stage.closest<HTMLElement>('[data-tracking-modes]');
  const visualStatus = modes && reportStatusView(modes, String(report.status || ''));
  if (!visualStatus) head.appendChild(badge);
  card.appendChild(head);
  if (visualStatus) card.appendChild(visualStatus);

  const title = document.createElement('h3');
  title.className = 'cauce-tracker__title';
  title.textContent = String(report.title || '');
  card.appendChild(title);

  const meta = document.createElement('p');
  meta.className = 'mono cauce-tracker__meta';
  const catLabel = CATEGORY_LABELS[String(report.category || '')] || String(report.category || '');
  const scopeLabel = SCOPE_LABELS[String(report.scope || '')] || String(report.scope || '');
  meta.textContent = `${catLabel} · ${scopeLabel} · Tambopata`;
  card.appendChild(meta);

  if (report.description) {
    const desc = document.createElement('p');
    desc.className = 'cauce-tracker__desc';
    desc.textContent = String(report.description);
    card.appendChild(desc);
  }

  // Línea de progreso
  const level = STATUS_STEP[String(report.status || '')] || 1;
  const steps = document.createElement('ol');
  steps.className = 'cauce-tracker__steps';
  [
    { n: 1, label: 'Publicado en mapa' },
    { n: 2, label: 'En intervención' },
    { n: 3, label: 'Resuelto' },
  ].forEach((step) => {
    const li = document.createElement('li');
    li.className = step.n <= level ? 'is-done' : '';
    li.textContent = step.label;
    steps.appendChild(li);
  });
  card.appendChild(steps);

  // Intervención registrada
  if (report.intervention && (report.intervention.summary || report.intervention.status)) {
    const intBox = document.createElement('div');
    intBox.className = 'cauce-tracker__intervention';
    const intLabel = document.createElement('span');
    intLabel.className = 'mono';
    intLabel.textContent = `Intervención · ${STATUS_LABELS[String(report.intervention.status || '')] || String(report.intervention.status || '')}`;
    const intText = document.createElement('p');
    intText.textContent = String(report.intervention.summary || '');
    intBox.appendChild(intLabel);
    intBox.appendChild(intText);
    card.appendChild(intBox);
  }

  // Evidencias antes / después
  const evList = Array.isArray(report.evidence) ? report.evidence : [];
  const before = evList.find((e: any) => e.role === 'before' && e.url);
  const after = evList.find((e: any) => e.role === 'after' && e.url);
  if (before || after) {
    const grid = document.createElement('div');
    grid.className = 'trace-evidence__grid';
    grid.style.marginTop = '18px';

    const addSlot = (label: string, ev: any, emptyMsg: string) => {
      const fig = document.createElement('figure');
      fig.className = 'trace-evidence__item';
      const cap = document.createElement('figcaption');
      cap.className = 'mono';
      cap.textContent = label;
      fig.appendChild(cap);

      if (ev?.url) {
        const img = document.createElement('img');
        img.src = String(ev.url);
        img.alt = `${label} — ${String(report.publicCode || '')}`;
        img.loading = 'lazy';
        fig.appendChild(img);
      } else {
        const p = document.createElement('p');
        p.className = 'trace-evidence__empty';
        p.textContent = emptyMsg;
        fig.appendChild(p);
      }
      grid.appendChild(fig);
    };

    addSlot('Antes · Evidencia inicial', before, 'Sin fotografía inicial pública');
    addSlot('Después · Intervención', after, 'Pendiente de fotografía posterior');
    card.appendChild(grid);
  }

  // Historial verificable
  const history = Array.isArray(report.history) ? report.history : [];
  if (history.length > 0) {
    const histWrap = document.createElement('div');
    histWrap.className = 'trace-history';
    const histTitle = document.createElement('span');
    histTitle.className = 'mono';
    histTitle.style.fontSize = '11.5px';
    histTitle.style.textTransform = 'uppercase';
    histTitle.style.color = 'var(--ink-muted)';
    histTitle.textContent = 'Historial de estados verificable';

    const ul = document.createElement('ul');
    ul.className = 'trace-history__list';
    history.forEach((ev: any) => {
      const li = document.createElement('li');
      const fromLbl = STATUS_LABELS[String(ev.from || '')] || String(ev.from || '');
      const toLbl = STATUS_LABELS[String(ev.to || '')] || String(ev.to || '');
      const actor = reportActorLabel(ev.actor);
      const note = ev.note ? ` — ${String(ev.note)}` : '';
      li.textContent = `${fromLbl ? `${fromLbl} → ` : ''}${toLbl}${actor ? ` · ${actor}` : ''}${note}`;
      ul.appendChild(li);
    });

    histWrap.appendChild(histTitle);
    histWrap.appendChild(ul);
    card.appendChild(histWrap);
  }

  stage.appendChild(card);
  animateStageSwap(stage);
}

export function initReportTracker(): void {
  const trackers = document.querySelectorAll<HTMLElement>('[data-cauce-tracker]');
  if (trackers.length === 0) return;

  const params = new URLSearchParams(window.location.search);
  const urlCode = params.get('codigo')?.trim() || '';
  const simulated = params.get('scenario') === 'synthetic';

  trackers.forEach((tracker) => {
    const form = tracker.querySelector<HTMLFormElement>('[data-tracker-form]');
    const input = tracker.querySelector<HTMLInputElement>('[data-tracker-input]');
    const stage = tracker.querySelector<HTMLElement>('[data-tracker-stage]');
    if (!form || !input || !stage) return;

    const lookup = async (rawCode: string) => {
      const code = rawCode.trim().toUpperCase();
      if (!code) {
        renderState(stage, 'empty', 'Ingresa un código de seguimiento', 'Ejemplo: CAU-20261203-AB12CD.');
        return;
      }

      if (code.length > 32 || !/^CAU-[A-Z0-9]+(?:-[A-Z0-9]+)+$/.test(code)) {
        renderState(
          stage,
          'error',
          `Formato no reconocido: ${code}`,
          'Introduce el código CAU completo tal como aparece en el registro público.'
        );
        return;
      }

      renderState(stage, 'loading', `Buscando ${code}…`, 'Consultando el registro público de reportes en Cauce.');

      try {
        const url = new URL(`/cauce/api/reports/${encodeURIComponent(code)}`, location.origin);
        if (simulated && code === urlCode.toUpperCase()) url.searchParams.set('scenario', 'synthetic');
        const res = await fetch(url, {
          headers: { Accept: 'application/json' },
        });

        if (res.status === 404) {
          renderState(
            stage,
            'empty',
            `Sin registro público para ${code}`,
            'Si acabas de enviar este reporte, permanece en revisión humana antes de aparecer en el registro público. Verifica también que el código esté escrito sin espacios.'
          );
          return;
        }

        if (!res.ok) {
          throw new Error(`HTTP ${res.status}`);
        }

        const data = await res.json();
        const report = data.report || data;
        if (!report || !report.publicCode) {
          renderState(stage, 'empty', `Sin datos públicos para ${code}`, 'El código no devolvió un registro visible.');
          return;
        }

        renderReportResult(stage, report);
        if (report.simulated) {
          const label = document.createElement('p');
          label.className = 'cauce-kpi-provenance';
          label.textContent = 'Caso simulado de demostración';
          stage.prepend(label);
        }
        const transparency = document.querySelector<HTMLAnchorElement>('a[data-cauce-portal="transparencia"][href]');
        const destination = params.get('volver') ?? '';
        const back = URL.canParse(destination) ? new URL(destination) : null;
        if (transparency?.protocol === 'https:' && back?.origin === transparency.origin && !back.username && !back.password
          && back.hash === '#trazabilidad' && back.searchParams.get('caso') === code) {
          const backLink = document.createElement('a');
          backLink.href = back.href;
          backLink.className = 'cta cta--outline';
          backLink.textContent = 'Volver a los indicadores de Transparencia';
          stage.append(backLink);
        }
      } catch {
        renderState(
          stage,
          'error',
          'No se pudo consultar el código en este momento',
          'Ocurrió un problema de conexión con el servicio de seguimiento. Inténtalo de nuevo.'
        );
      }
    };

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      void lookup(input.value);
    });

    window.addEventListener('cauce:track-code', (event: Event) => {
      const code = String((event as CustomEvent<{ code?: string }>).detail?.code || '').trim();
      if (!code) return;
      input.value = code;
      tracker.scrollIntoView({ behavior: 'smooth', block: 'start' });
      void lookup(code);
    });

    if (urlCode) {
      input.value = urlCode;
      void lookup(urlCode);
    }
  });
}
