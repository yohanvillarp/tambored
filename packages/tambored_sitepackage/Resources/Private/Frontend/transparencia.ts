import { animateFeedbackReveal, animateStageSwap } from './motion';

interface DocumentFinding {
  claim: string;
  page: number;
  quote: string;
}

interface PublishedDocument {
  title: string;
  meta: string;
  date: string;
  summary: string;
  fileUrl?: string;
  findings: DocumentFinding[];
}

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

    // Mostrar evidencias antes/después del caso seleccionado también en Transparencia
    if (stageEl) {
      let evBox = stageEl.querySelector<HTMLElement>('[data-trace-evidence]');
      if (!evBox) {
        evBox = document.createElement('div');
        evBox.className = 'trace-evidence';
        evBox.setAttribute('data-trace-evidence', '');
        stageEl.appendChild(evBox);
      }
      evBox.innerHTML = '';

      const evList = Array.isArray(report.evidence) ? report.evidence : [];
      const before = evList.find((e: any) => e.role === 'before' && e.url);
      const after = evList.find((e: any) => e.role === 'after' && e.url);

      if (before && after) {
        const compare = document.createElement('div');
        compare.className = 'trace-compare';

        const compareHead = document.createElement('div');
        compareHead.className = 'trace-compare__head';
        const compareTitle = document.createElement('strong');
        compareTitle.textContent = 'Comparación visual antes y después';
        const compareHint = document.createElement('span');
        compareHint.textContent = 'Desliza para contrastar la evidencia inicial y la intervención';
        compareHead.appendChild(compareTitle);
        compareHead.appendChild(compareHint);

        const stage = document.createElement('div');
        stage.className = 'trace-compare__stage';
        stage.style.setProperty('--compare-pos', '50%');

        const afterImg = document.createElement('img');
        afterImg.src = String(after.url);
        afterImg.alt = `Después · Intervención — ${report.publicCode}`;
        afterImg.className = 'trace-compare__img trace-compare__img--after';

        const beforeLayer = document.createElement('div');
        beforeLayer.className = 'trace-compare__before-clip';
        const beforeImg = document.createElement('img');
        beforeImg.src = String(before.url);
        beforeImg.alt = `Antes · Evidencia inicial — ${report.publicCode}`;
        beforeImg.className = 'trace-compare__img trace-compare__img--before';
        beforeLayer.appendChild(beforeImg);

        const divider = document.createElement('div');
        divider.className = 'trace-compare__divider';
        divider.setAttribute('aria-hidden', 'true');

        const badgeBefore = document.createElement('span');
        badgeBefore.className = 'trace-compare__tag trace-compare__tag--left';
        badgeBefore.textContent = 'Antes';

        const badgeAfter = document.createElement('span');
        badgeAfter.className = 'trace-compare__tag trace-compare__tag--right';
        badgeAfter.textContent = 'Después';

        const range = document.createElement('input');
        range.type = 'range';
        range.min = '0';
        range.max = '100';
        range.value = '50';
        range.className = 'trace-compare__range';
        range.setAttribute('aria-label', `Comparar antes y después del caso ${report.publicCode}`);
        range.addEventListener('input', () => {
          stage.style.setProperty('--compare-pos', `${range.value}%`);
        });

        stage.appendChild(afterImg);
        stage.appendChild(beforeLayer);
        stage.appendChild(divider);
        stage.appendChild(badgeBefore);
        stage.appendChild(badgeAfter);
        stage.appendChild(range);

        compare.appendChild(compareHead);
        compare.appendChild(stage);
        evBox.appendChild(compare);
      } else if (before || after) {
        const grid = document.createElement('div');
        grid.className = 'trace-evidence__grid';

        const addSlot = (label: string, ev: any, emptyMsg: string) => {
          const fig = document.createElement('figure');
          fig.className = 'trace-evidence__item';
          const cap = document.createElement('figcaption');
          cap.textContent = label;
          fig.appendChild(cap);

          if (ev?.url) {
            const img = document.createElement('img');
            img.src = String(ev.url);
            img.alt = `${label} — ${report.publicCode}`;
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
        evBox.appendChild(grid);
      }
    }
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
  const room = document.querySelector<HTMLElement>('[data-trans-doc-room]');
  if (!room) return;

  const sidebar = room.querySelector<HTMLElement>('.doc-room__sidebar');
  const stageEl = room.querySelector<HTMLElement>('[data-doc-stage]');
  const metaEl = room.querySelector<HTMLElement>('[data-doc-meta]');
  const dateEl = room.querySelector<HTMLElement>('[data-doc-date]');
  const titleEl = room.querySelector<HTMLElement>('[data-doc-title]');
  const summaryEl = room.querySelector<HTMLElement>('[data-doc-summary]');
  const findingsWrap = room.querySelector<HTMLElement>('[data-doc-findings-wrap]');
  const findingsEl = room.querySelector<HTMLElement>('[data-doc-findings]');
  const quoteBox = room.querySelector<HTMLElement>('[data-doc-quote-box]');
  const quotePageEl = room.querySelector<HTMLElement>('[data-doc-quote-page]');
  const quoteTextEl = room.querySelector<HTMLElement>('[data-doc-quote-text]');
  const downloadEl = room.querySelector<HTMLAnchorElement>('[data-doc-download]');

  let activeDocs: PublishedDocument[] = [];

  const setSidebarState = (tone: 'loading' | 'empty' | 'error', title: string, detail: string, onRetry?: () => void) => {
    if (!sidebar) return;
    sidebar.innerHTML = '';
    const box = document.createElement('div');
    box.className = `cauce-state-box cauce-state-box--${tone}`;
    box.setAttribute('role', tone === 'error' ? 'alert' : 'status');
    const strong = document.createElement('strong');
    strong.textContent = title;
    const p = document.createElement('p');
    p.textContent = detail;
    box.appendChild(strong);
    box.appendChild(p);
    if (onRetry) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'cta cta--outline';
      btn.style.marginTop = '12px';
      btn.textContent = 'Reintentar carga';
      btn.addEventListener('click', onRetry);
      box.appendChild(btn);
    }
    sidebar.appendChild(box);
  };

  const showFinding = (finding: DocumentFinding) => {
    if (quoteBox) quoteBox.hidden = false;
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
    if (doc.findings.length > 0) {
      if (findingsWrap) findingsWrap.hidden = false;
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
      showFinding(doc.findings[0]);
    } else {
      if (findingsWrap) findingsWrap.hidden = true;
      if (quoteBox) quoteBox.hidden = true;
    }

    animateStageSwap(stageEl);
  };

  const loadDocuments = () => {
    setSidebarState('loading', 'Cargando documentos…', 'Consultando el repositorio documental de Cauce.');

    fetch('/cauce/api/documents', { headers: { Accept: 'application/json' } })
      .then((r) => {
        if (!r.ok) throw new Error(`HTTP ${r.status}`);
        return r.json();
      })
      .then((data) => {
        const docs = Array.isArray(data?.documents) ? data.documents : [];
        activeDocs = docs.map((d: any) => ({
          title: String(d.title || ''),
          meta: d.simulated ? 'Extracción de referencia · PDF original' : 'Extracción verificada · PDF original',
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

        if (activeDocs.length === 0) {
          setSidebarState(
            'empty',
            'Sin documentos publicados',
            'Actualmente no hay documentos públicos disponibles en el repositorio.'
          );
          if (metaEl) metaEl.textContent = 'Repositorio documental';
          if (dateEl) dateEl.textContent = '';
          if (titleEl) titleEl.textContent = 'No hay documentos publicados';
          if (summaryEl) summaryEl.textContent = 'Cuando se publiquen documentos aparecerán aquí junto con su enlace al archivo original.';
          if (findingsWrap) findingsWrap.hidden = true;
          if (quoteBox) quoteBox.hidden = true;
          if (downloadEl) downloadEl.hidden = true;
          return;
        }

        if (sidebar) {
          sidebar.innerHTML = '';
          activeDocs.forEach((doc, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'doc-item';
            btn.setAttribute('role', 'tab');
            btn.setAttribute('aria-selected', String(idx === 0));
            btn.setAttribute('data-doc-index', String(idx));

            const wrap = document.createElement('span');
            const strong = document.createElement('strong');
            strong.className = 'doc-item__title';
            strong.textContent = doc.title;
            const meta = document.createElement('span');
            meta.className = 'doc-item__meta';
            meta.textContent = doc.meta;
            wrap.appendChild(strong);
            wrap.appendChild(meta);

            btn.appendChild(wrap);
            btn.addEventListener('click', () => renderDoc(idx));
            sidebar.appendChild(btn);
          });
        }

        renderDoc(0);
      })
      .catch(() => {
        activeDocs = [];
        setSidebarState(
          'error',
          'No se pudieron cargar los documentos',
          'Ocurrió un error al consultar el repositorio documental.',
          loadDocuments
        );
        if (metaEl) metaEl.textContent = 'Error de conexión';
        if (dateEl) dateEl.textContent = '';
        if (titleEl) titleEl.textContent = 'Sala documental temporalmente no disponible';
        if (summaryEl) summaryEl.textContent = 'Intenta recargar la lista de documentos desde el panel lateral.';
        if (findingsWrap) findingsWrap.hidden = true;
        if (quoteBox) quoteBox.hidden = true;
        if (downloadEl) downloadEl.hidden = true;
      });
  };

  loadDocuments();
}

export function initTransparenciaPortal(): void {
  initProportionalBars();
  initTraceabilityExplorer();
  initDocReadingRoom();
}
