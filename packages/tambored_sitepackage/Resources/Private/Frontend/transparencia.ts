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
  sourceUrl?: string;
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

      const setBar = (key: string, count: number, denom: number) => {
        const pct = denom > 0 ? Math.round((count / denom) * 100) : 0;
        const seg = container.querySelector<HTMLElement>(`[data-seg="${key}"]`);
        const pctEl = container.querySelector<HTMLElement>(`[data-pct="${key}"]`);
        if (seg) seg.style.width = `${pct}%`;
        if (pctEl) pctEl.textContent = `${pct}% (${count})`;
      };

      const filter = container.querySelector<HTMLSelectElement>('[data-indicator-scope]');
      const renderByState = () => {
        const scope = filter?.value || 'all';
        const counts = scope === 'all' ? data.countsByStatus : data.publicByScopeStatus?.[scope];
        const pub = Number(counts?.published || 0);
        const active = Number(counts?.in_intervention || 0);
        const closed = Number(counts?.resolved || 0);
        const total = pub + active + closed;
        const totalLabel = container.querySelector<HTMLElement>('[data-trans-total-label]');
        if (totalLabel) totalLabel.textContent = `${total} casos públicos`;
        setBar('published', pub, total);
        setBar('in_intervention', active, total);
        setBar('resolved', closed, total);
      };
      filter?.addEventListener('change', renderByState);
      renderByState();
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
  const searchInput = room.querySelector<HTMLInputElement>('[data-doc-search]');
  const modeTabs = room.querySelector<HTMLElement>('[data-doc-mode-tabs]');
  const singleView = room.querySelector<HTMLElement>('[data-doc-single-view]');
  const compareView = room.querySelector<HTMLElement>('[data-doc-compare-view]');
  const selectA = room.querySelector<HTMLSelectElement>('[data-doc-select-a]');
  const selectB = room.querySelector<HTMLSelectElement>('[data-doc-select-b]');
  const compareGrid = room.querySelector<HTMLElement>('[data-doc-compare-grid]');

  let activeDocs: PublishedDocument[] = [];
  let filteredIndices: number[] = [];

  const renderCompareCard = (doc: PublishedDocument): HTMLElement => {
    const col = document.createElement('article');
    col.className = 'doc-compare__card';

    const meta = document.createElement('span');
    meta.className = 'mono doc-compare__meta';
    meta.textContent = `${doc.date} · ${doc.meta}`;

    const h3 = document.createElement('h3');
    h3.textContent = doc.title;

    const summary = document.createElement('p');
    summary.className = 'doc-compare__summary';
    summary.textContent = doc.summary;

    col.appendChild(meta);
    col.appendChild(h3);
    col.appendChild(summary);

    if (doc.findings.length > 0) {
      const ul = document.createElement('ul');
      ul.className = 'doc-compare__findings';
      doc.findings.forEach((f) => {
        const li = document.createElement('li');
        const pBadge = document.createElement('span');
        pBadge.className = 'mono doc-compare__page';
        pBadge.textContent = `Pág. ${f.page}`;
        const claim = document.createElement('strong');
        claim.textContent = f.claim;
        const quote = document.createElement('p');
        quote.textContent = `«${f.quote}»`;
        li.appendChild(pBadge);
        li.appendChild(claim);
        li.appendChild(quote);
        ul.appendChild(li);
      });
      col.appendChild(ul);
    }

    if (doc.fileUrl || doc.sourceUrl) {
      const a = document.createElement('a');
      a.className = 'cta cta--outline';
      a.href = doc.fileUrl || doc.sourceUrl || '';
      if (!doc.fileUrl) a.textContent = 'Consultar fuente oficial';
      a.target = '_blank';
      a.rel = 'noopener';
      a.textContent = 'Abrir PDF original';
      col.appendChild(a);
    }

    return col;
  };

  const renderCompare = () => {
    if (!compareGrid || !selectA || !selectB || activeDocs.length < 2) return;
    const idxA = Number(selectA.value) || 0;
    const idxB = Number(selectB.value) || 1;
    compareGrid.innerHTML = '';
    if (activeDocs[idxA]) compareGrid.appendChild(renderCompareCard(activeDocs[idxA]));
    if (activeDocs[idxB]) compareGrid.appendChild(renderCompareCard(activeDocs[idxB]));
    animateStageSwap(compareGrid);
  };

  const populateCompareSelectors = () => {
    if (!selectA || !selectB) return;
    if (modeTabs) modeTabs.hidden = activeDocs.length < 2;
    if (activeDocs.length < 2) return;

    [selectA, selectB].forEach((sel, selIdx) => {
      sel.innerHTML = '';
      activeDocs.forEach((doc, idx) => {
        const opt = document.createElement('option');
        opt.value = String(idx);
        opt.textContent = doc.title;
        if (idx === Math.min(selIdx, activeDocs.length - 1)) opt.selected = true;
        sel.appendChild(opt);
      });
    });

    renderCompare();
  };

  const renderSidebarList = (indices: number[]) => {
    if (!sidebar) return;
    sidebar.innerHTML = '';
    if (indices.length === 0) {
      setSidebarState('empty', 'Sin coincidencias', 'Prueba con otra palabra clave para encontrar documentos o hallazgos.');
      return;
    }

    indices.forEach((docIdx, pos) => {
      const doc = activeDocs[docIdx];
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'doc-item';
      btn.setAttribute('role', 'tab');
      btn.setAttribute('aria-selected', String(pos === 0));
      btn.setAttribute('data-doc-index', String(docIdx));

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
      btn.addEventListener('click', () => renderDoc(docIdx));
      sidebar.appendChild(btn);
    });
  };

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
      if (doc.fileUrl || doc.sourceUrl) {
        downloadEl.href = doc.fileUrl || doc.sourceUrl || '';
        downloadEl.textContent = doc.fileUrl ? 'Descargar PDF' : 'Consultar fuente oficial';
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
          meta: d.simulated ? 'Documento de referencia' : [d.issuer || 'Documento oficial', d.issuedOn].filter(Boolean).join(' · '),
          date: String(d.identifier || 'Documento'),
          summary: String(d.summary || ''),
          fileUrl: d.fileUrl ? String(d.fileUrl) : undefined,
          sourceUrl: String(d.sourceUrl || '').startsWith('https://') ? String(d.sourceUrl) : undefined,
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

        filteredIndices = activeDocs.map((_, i) => i);
        renderSidebarList(filteredIndices);
        populateCompareSelectors();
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

  searchInput?.addEventListener('input', () => {
    const q = searchInput.value.trim().toLowerCase();
    filteredIndices = activeDocs
      .map((doc, idx) => ({ doc, idx }))
      .filter(({ doc }) => {
        if (!q) return true;
        const hay = `${doc.title} ${doc.summary} ${doc.date} ${doc.findings.map((f) => `${f.claim} ${f.quote}`).join(' ')}`.toLowerCase();
        return hay.includes(q);
      })
      .map(({ idx }) => idx);

    renderSidebarList(filteredIndices);
    if (filteredIndices.length > 0) renderDoc(filteredIndices[0]);
  });

  if (modeTabs && singleView && compareView) {
    const tabs = Array.from(modeTabs.querySelectorAll<HTMLButtonElement>('[data-doc-mode]'));
    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const mode = tab.getAttribute('data-doc-mode') || 'single';
        tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
        const isCompare = mode === 'compare';
        singleView.hidden = isCompare;
        compareView.hidden = !isCompare;
        if (isCompare) renderCompare();
      });
    });
  }

  selectA?.addEventListener('change', renderCompare);
  selectB?.addEventListener('change', renderCompare);

  loadDocuments();
}

export function initTransparenciaPortal(): void {
  initProportionalBars();
  initTraceabilityExplorer();
  initDocReadingRoom();
}
