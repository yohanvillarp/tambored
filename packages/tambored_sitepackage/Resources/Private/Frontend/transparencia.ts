import { animateFeedbackReveal, animateStageSwap } from './motion';

interface SampleFinding {
  claim: string;
  page: number;
  quote: string;
}

interface SampleDoc {
  title: string;
  meta: string;
  date: string;
  summary: string;
  findings: SampleFinding[];
}

const SAMPLE_DOCS: SampleDoc[] = [
  {
    title: 'Plan anual de mantenimiento vial — Tambopata',
    meta: 'Documento de muestra · Extracción verificable',
    date: 'Referencia 2026',
    summary:
      'Establece criterios de priorización para el bacheo y mantenimiento de vías urbanas en Puerto Maldonado, integrando reportes ciudadanos validados con inspecciones técnicas en campo.',
    findings: [
      {
        claim: 'Priorización basada en tránsito y reportes ciudadanos verificados',
        page: 2,
        quote:
          '«Las intervenciones de mantenimiento vial priorizan los corredores de mayor tránsito y los reportes ciudadanos verificados con evidencia fotográfica.»',
      },
      {
        claim: 'Registro obligatorio de fotografía antes y después de cada intervención',
        page: 5,
        quote:
          '«Toda cuadrilla debe documentar el estado previo y el resultado final para habilitar el cierre del caso en el registro público.»',
      },
      {
        claim: 'Actualización abierta de indicadores sin edición manual de totales',
        page: 9,
        quote:
          '«Los indicadores publicados reflejan el conteo automático de casos validados, en intervención y resueltos.»',
      },
    ],
  },
  {
    title: 'Informe trimestral de gestión de residuos sólidos',
    meta: 'Documento de muestra · Extracción verificable',
    date: 'Referencia 2026',
    summary:
      'Detalla el monitoreo de puntos críticos de acumulación de residuos en sectores urbanos de Tambopata y la articulación con alertas ciudadanas del portal ambiental.',
    findings: [
      {
        claim: 'Unificación de alertas urbanas y ambientales en un solo registro',
        page: 3,
        quote:
          '«Los reportes de residuos sólidos ingresados desde Participación o Ambiente comparten un único historial para evitar duplicación de operativos.»',
      },
      {
        claim: 'Detección de reportes cercanos en un radio de 80 metros',
        page: 6,
        quote:
          '«Cuando se registran alertas de la misma categoría dentro de 80 metros, el sistema advierte posibles duplicados para consolidar la atención.»',
      },
    ],
  },
];

const STATUS_LABELS: Record<string, string> = {
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
};

const STATUS_LEVEL: Record<string, number> = {
  published: 2,
  in_intervention: 3,
  resolved: 4,
};

function initProportionalBars(): void {
  const container = document.querySelector<HTMLElement>('[data-trans-bars]');
  if (!container) return;

  fetch('/cauce/api/indicators', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : null))
    .then((data) => {
      if (!data) return;

      const pub = Number(data.countsByStatus?.published ?? 0);
      const interv = Number(data.countsByStatus?.in_intervention ?? 0);
      const res = Number(data.countsByStatus?.resolved ?? 0);
      const total = Math.max(0, pub + interv + res);

      const totalLabel = container.querySelector<HTMLElement>('[data-trans-total-label]');
      if (totalLabel) totalLabel.textContent = `${total} casos públicos`;

      const setBar = (key: string, count: number, denom: number) => {
        const pct = denom > 0 ? Math.round((count / denom) * 100) : 0;
        const seg = container.querySelector<HTMLElement>(`[data-seg="${key}"]`);
        const pctEl = container.querySelector<HTMLElement>(`[data-pct="${key}"]`);
        if (seg) seg.style.width = `${pct}%`;
        if (pctEl) pctEl.textContent = `${pct}% (${count})`;
      };

      setBar('published', pub, total);
      setBar('in_intervention', interv, total);
      setBar('resolved', res, total);

      const urban = Number(data.countsByScope?.participacion ?? 0);
      const env = Number(data.countsByScope?.ambiente ?? 0);
      const scopeTotal = urban + env;

      setBar('participacion', urban, scopeTotal);
      setBar('ambiente', env, scopeTotal);
    })
    .catch(() => {});
}

function initTraceabilityExplorer(): void {
  const root = document.querySelector<HTMLElement>('[data-trans-traceability]');
  if (!root) return;

  const listEl = root.querySelector<HTMLElement>('[data-trace-list]');
  const stageEl = root.querySelector<HTMLElement>('[data-trace-stage]');
  const codeEl = root.querySelector<HTMLElement>('[data-trace-code]');
  const statusEl = root.querySelector<HTMLElement>('[data-trace-status]');
  const titleEl = root.querySelector<HTMLElement>('[data-trace-title]');
  const descEl = root.querySelector<HTMLElement>('[data-trace-desc]');
  const stepItems = root.querySelectorAll<HTMLElement>('[data-trace-steps] .trace-step');

  if (!listEl) return;

  const selectReport = (report: any, buttons: HTMLButtonElement[], activeBtn: HTMLButtonElement) => {
    buttons.forEach((b) => b.setAttribute('aria-selected', String(b === activeBtn)));

    if (codeEl) codeEl.textContent = String(report.publicCode || '—');
    if (statusEl) {
      statusEl.textContent = STATUS_LABELS[report.status] || String(report.status || '');
      statusEl.className = `status-tag status-tag--${report.status}`;
    }
    if (titleEl) titleEl.textContent = String(report.title || '');
    if (descEl) descEl.textContent = String(report.description || '');

    const reached = STATUS_LEVEL[report.status] || 2;
    stepItems.forEach((step) => {
      const n = Number(step.getAttribute('data-step') || 0);
      step.classList.toggle('is-reached', n <= reached);
      step.classList.toggle('is-current', n === reached);
    });

    animateStageSwap(stageEl);
  };

  fetch('/cauce/api/reports/public', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : { reports: [] }))
    .then((data) => {
      const reports = Array.isArray(data.reports) ? data.reports : [];
      listEl.innerHTML = '';

      if (reports.length === 0) {
        const empty = document.createElement('p');
        empty.style.color = 'var(--ink-muted)';
        empty.style.fontSize = '14px';
        empty.textContent = 'No hay casos públicos disponibles para trazabilidad todavía.';
        listEl.appendChild(empty);
        return;
      }

      const buttons: HTMLButtonElement[] = [];
      reports.forEach((report: any, idx: number) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'trace-btn';
        btn.setAttribute('role', 'option');
        btn.setAttribute('aria-selected', String(idx === 0));

        const top = document.createElement('span');
        top.className = 'trace-btn__top';

        const code = document.createElement('span');
        code.className = 'mono';
        code.textContent = String(report.publicCode || '');

        const tag = document.createElement('span');
        tag.className = `status-tag status-tag--${report.status}`;
        tag.textContent = STATUS_LABELS[report.status] || String(report.status || '');

        top.appendChild(code);
        top.appendChild(tag);

        const title = document.createElement('strong');
        title.textContent = String(report.title || '');

        btn.appendChild(top);
        btn.appendChild(title);
        buttons.push(btn);
        listEl.appendChild(btn);

        btn.addEventListener('click', () => selectReport(report, buttons, btn));
      });

      selectReport(reports[0], buttons, buttons[0]);
    })
    .catch(() => {
      listEl.textContent = 'No se pudo cargar la trazabilidad de casos.';
    });
}

function initDocReadingRoom(): void {
  fetch('/cauce/api/documents', { headers: { Accept: 'application/json' } })
    .then((response) => (response.ok ? response.json() : null))
    .then((data) => {
      const documents = Array.isArray(data?.documents) ? data.documents : [];
      if (documents.length === 0) return;
      documents.forEach((doc: { title?: string; summary?: string; simulated?: boolean; findings?: SampleFinding[] }, index: number) => {
        const button = document.querySelector<HTMLButtonElement>(`[data-doc-index="${index}"]`);
        const title = button?.querySelector('.doc-item__title');
        if (title && doc.title) title.textContent = doc.title;
        if (SAMPLE_DOCS[index]) {
          SAMPLE_DOCS[index] = {
            title: String(doc.title || SAMPLE_DOCS[index].title),
            meta: doc.simulated ? 'Documento de muestra · Extracción simulada' : 'Documento · Extracción verificable',
            date: 'Registro del sistema',
            summary: String(doc.summary || ''),
            findings: Array.isArray(doc.findings) && doc.findings.length > 0 ? doc.findings : SAMPLE_DOCS[index].findings,
          };
        }
      });
      const first = document.querySelector<HTMLButtonElement>('[data-doc-index="0"]');
      first?.click();
    })
    .catch(() => {});

  const room = document.querySelector<HTMLElement>('[data-trans-doc-room]');
  if (!room) return;

  const docBtns = room.querySelectorAll<HTMLButtonElement>('[data-doc-index]');
  const stageEl = room.querySelector<HTMLElement>('[data-doc-stage]');
  const metaEl = room.querySelector<HTMLElement>('[data-doc-meta]');
  const dateEl = room.querySelector<HTMLElement>('[data-doc-date]');
  const titleEl = room.querySelector<HTMLElement>('[data-doc-title]');
  const summaryEl = room.querySelector<HTMLElement>('[data-doc-summary]');
  const findingsEl = room.querySelector<HTMLElement>('[data-doc-findings]');
  const quoteBox = room.querySelector<HTMLElement>('[data-doc-quote-box]');
  const quotePageEl = room.querySelector<HTMLElement>('[data-doc-quote-page]');
  const quoteTextEl = room.querySelector<HTMLElement>('[data-doc-quote-text]');
  const downloadEl = room.querySelector<HTMLAnchorElement>('[data-doc-download]');

  let activeDocs: Array<SampleDoc & { fileUrl?: string }> = SAMPLE_DOCS;

  const showFinding = (finding: SampleFinding) => {
    if (quotePageEl) quotePageEl.textContent = `Página ${finding.page} · Cita textual`;
    if (quoteTextEl) quoteTextEl.textContent = finding.quote;
    animateFeedbackReveal(quoteBox);
  };

  const renderDoc = (index: number) => {
    const doc = activeDocs[index];
    if (!doc || !findingsEl) return;

    room.querySelectorAll<HTMLButtonElement>('[data-doc-index]').forEach((btn) => {
      btn.setAttribute('aria-selected', String(Number(btn.getAttribute('data-doc-index')) === index));
    });

    if (metaEl) metaEl.textContent = doc.meta;
    if (dateEl) dateEl.textContent = doc.date;
    if (titleEl) titleEl.textContent = doc.title;
    if (summaryEl) summaryEl.textContent = doc.summary;
    if (downloadEl) {
      if (doc.fileUrl) {
        downloadEl.href = doc.fileUrl;
        downloadEl.hidden = false;
      } else {
        downloadEl.hidden = true;
      }
    }

    findingsEl.innerHTML = '';
    doc.findings.forEach((finding, idx) => {
      const li = document.createElement('li');
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'doc-finding-btn';
      btn.setAttribute('aria-pressed', String(idx === 0));

      const pageBadge = document.createElement('span');
      pageBadge.className = 'mono doc-finding-btn__page';
      pageBadge.textContent = `Pág. ${finding.page}`;

      const claimSpan = document.createElement('span');
      claimSpan.textContent = finding.claim;

      btn.appendChild(pageBadge);
      btn.appendChild(claimSpan);
      li.appendChild(btn);
      findingsEl.appendChild(li);

      btn.addEventListener('click', () => {
        findingsEl.querySelectorAll('.doc-finding-btn').forEach((b) => b.setAttribute('aria-pressed', 'false'));
        btn.setAttribute('aria-pressed', 'true');
        showFinding(finding);
      });
    });

    if (doc.findings[0]) showFinding(doc.findings[0]);
    animateStageSwap(stageEl);
  };

  const bindButtons = () => {
    room.querySelectorAll<HTMLButtonElement>('[data-doc-index]').forEach((btn) => {
      btn.addEventListener('click', () => renderDoc(Number(btn.getAttribute('data-doc-index'))));
    });
  };

  fetch('/cauce/api/documents', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : null))
    .then((data) => {
      const docs = Array.isArray(data?.documents) ? data.documents : [];
      const sidebar = room.querySelector<HTMLElement>('.doc-room__sidebar');
      if (docs.length > 0 && sidebar) {
        activeDocs = docs.map((d: any) => ({
          title: String(d.title || ''),
          meta: d.simulated ? 'Extracción simulada · PDF en TYPO3' : 'Extracción verificada · PDF en TYPO3',
          date: String(d.identifier || 'Documento'),
          summary: String(d.summary || ''),
          fileUrl: d.fileUrl ? String(d.fileUrl) : undefined,
          findings: Array.isArray(d.findings)
            ? d.findings.map((f: any) => ({
                claim: String(f.claim || ''),
                page: Number(f.page || 1),
                quote: String(f.quote || ''),
              }))
            : [],
        }));

        sidebar.innerHTML = '';
        activeDocs.forEach((doc, idx) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'doc-item';
          btn.setAttribute('role', 'tab');
          btn.setAttribute('aria-selected', String(idx === 0));
          btn.setAttribute('data-doc-index', String(idx));

          const num = document.createElement('span');
          num.className = 'mono';
          num.style.color = 'var(--laterite)';
          num.textContent = `0${idx + 1}`;

          const wrap = document.createElement('span');
          const strong = document.createElement('strong');
          strong.className = 'doc-item__title';
          strong.textContent = doc.title;
          const meta = document.createElement('span');
          meta.className = 'mono doc-item__meta';
          meta.textContent = doc.meta;
          wrap.appendChild(strong);
          wrap.appendChild(meta);

          btn.appendChild(num);
          btn.appendChild(wrap);
          sidebar.appendChild(btn);
        });
      }
      bindButtons();
      renderDoc(0);
    })
    .catch(() => {
      bindButtons();
      renderDoc(0);
    });
}

export function initTransparenciaPortal(): void {
  initProportionalBars();
  initTraceabilityExplorer();
  initDocReadingRoom();
}
