import { animateFeedbackReveal } from './motion';

const STATUS_LABELS: Record<string, string> = {
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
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

interface PublishedCommunique {
  publicCode: string;
  title: string;
  summary: string;
  body: string;
  reportStatus: string;
  category: string;
  provenance: string;
  simulated?: boolean;
  updatedAt?: string;
  report?: {
    code: string;
    title: string;
    description: string;
    scope: string;
    createdAt: string;
  };
  history?: Array<{ fromStatus: string; toStatus: string; note: string; createdAt: string }>;
  interventions?: Array<{ department: string; summary: string; status: string; createdAt: string }>;
  evidence?: Array<{ role: string; url: string }>;
}

const ALL_STATUS_LABELS: Record<string, string> = {
  pending_moderation: 'En revisión',
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
  in_progress: 'En curso',
  completed: 'Completada',
};

function formatDateEs(iso?: string): string {
  if (!iso) return '';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleDateString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function participaPortalBase(): string {
  const { protocol, hostname, port } = window.location;
  const suffix = port ? `:${port}` : '';
  const root = hostname.includes('nikelyh.com') ? 'cauce.nikelyh.com' : 'cauce.ddev.site';
  return `${protocol}//participa.${root}${suffix}`;
}

function renderStateBox(
  container: HTMLElement,
  tone: 'loading' | 'empty' | 'error',
  title: string,
  detail: string,
  onRetry?: () => void
): void {
  container.innerHTML = '';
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

  container.appendChild(box);
}

function initRecentPublicReports(): void {
  const container = document.querySelector<HTMLElement>('[data-tambo-recent-reports]');
  if (!container) return;

  const load = () => {
    renderStateBox(container, 'loading', 'Cargando casos públicos…', 'Consultando reportes verificados de Tambopata.');

    fetch('/cauce/api/reports/public', { headers: { Accept: 'application/json' } })
      .then((r) => {
        if (!r.ok) throw new Error(`HTTP ${r.status}`);
        return r.json();
      })
      .then((data) => {
        const reports = Array.isArray(data.reports) ? data.reports.slice(0, 5) : [];
        container.innerHTML = '';

        if (reports.length === 0) {
          renderStateBox(
            container,
            'empty',
            'Sin reportes públicos recientes',
            'Los reportes ciudadanos aparecerán aquí una vez revisados y publicados.'
          );
          return;
        }

        reports.forEach((report: any) => {
          const article = document.createElement('article');
          article.className = 'report-entry';

          const top = document.createElement('div');
          top.className = 'report-entry__top';

          const code = document.createElement('span');
          code.className = 'mono';
          code.style.fontWeight = '600';
          code.textContent = String(report.publicCode || '');

          const status = document.createElement('span');
          status.className = `status-tag status-tag--${report.status}`;
          status.textContent = STATUS_LABELS[report.status] || String(report.status || '');

          top.appendChild(code);
          top.appendChild(status);

          const title = document.createElement('strong');
          title.style.fontSize = '16px';
          title.textContent = String(report.title || '');

          const desc = document.createElement('p');
          desc.style.margin = '0';
          desc.style.fontSize = '14px';
          desc.style.color = 'var(--ink-secondary)';
          desc.textContent = String(report.description || '');

          const meta = document.createElement('div');
          meta.style.fontSize = '12.5px';
          meta.style.color = 'var(--ink-muted)';
          meta.textContent = `${CATEGORY_LABELS[report.category] || report.category} · Tambopata`;

          article.appendChild(top);
          article.appendChild(title);
          article.appendChild(desc);
          article.appendChild(meta);
          container.appendChild(article);
        });
      })
      .catch(() => {
        renderStateBox(
          container,
          'error',
          'No se pudieron cargar los casos recientes',
          'Ocurrió un problema de conexión al consultar los reportes públicos.',
          load
        );
      });
  };

  load();
}

function initPublishedCommuniques(): void {
  const container = document.querySelector<HTMLElement>('[data-tambo-communiques]');
  if (!container) return;

  const tablist = document.querySelector('[data-tambo-bulletin-filters]');
  const catSelect = document.querySelector<HTMLSelectElement>('[data-tambo-bulletin-category]');
  let allItems: PublishedCommunique[] = [];
  let activeStatus = 'all';
  let activeCategory = 'all';

  const render = () => {
    const filtered = allItems.filter((item) => {
      if (activeStatus !== 'all' && item.reportStatus !== activeStatus) return false;
      if (activeCategory !== 'all' && item.category !== activeCategory) return false;
      return true;
    });
    container.innerHTML = '';

    if (filtered.length === 0) {
      renderStateBox(
        container,
        'empty',
        allItems.length === 0 ? 'Aún no hay comunicados publicados' : 'Sin comunicados para estos filtros',
        allItems.length === 0
          ? 'Cuando el equipo editorial publique comunicados vinculados a reportes verificados, aparecerán automáticamente aquí.'
          : 'Cambia el estado o la categoría seleccionada para ver otros comunicados publicados.'
      );
      return;
    }

    const list = document.createElement('ul');
    list.className = 'tambo-communique-list';
    const targetHash = location.hash.startsWith('#comunicado-') ? location.hash.slice(1) : '';

    filtered.forEach((item) => {
      const li = document.createElement('li');
      li.className = 'tambo-communique-row';
      li.id = `comunicado-${item.publicCode}`;

      const details = document.createElement('details');
      details.className = 'tambo-communique-disclosure';
      if (targetHash === li.id) {
        details.open = true;
      }

      const summaryEl = document.createElement('summary');
      summaryEl.className = 'tambo-communique-summary';

      const meta = document.createElement('div');
      meta.className = 'tambo-communique-row__meta';

      const code = document.createElement('span');
      code.className = 'mono';
      code.textContent = item.publicCode;

      const st = document.createElement('span');
      st.className = `status-tag status-tag--${item.reportStatus}`;
      st.textContent = STATUS_LABELS[item.reportStatus] || item.reportStatus;

      const cat = document.createElement('span');
      cat.className = 'tambo-communique-row__cat';
      cat.textContent = CATEGORY_LABELS[item.category] || item.category;

      meta.append(code, st, cat);

      const dateText = formatDateEs(item.updatedAt);
      if (dateText) {
        const t = document.createElement('time');
        t.textContent = dateText;
        meta.appendChild(t);
      }

      if (item.simulated) {
        const sim = document.createElement('span');
        sim.className = 'srv-badge srv-badge--area';
        sim.textContent = 'Simulado';
        meta.appendChild(sim);
      }

      const titleRow = document.createElement('div');
      titleRow.className = 'tambo-communique-row__head';
      const h3 = document.createElement('h3');
      h3.className = 'tambo-communique-row__title';
      h3.textContent = item.title;

      const toggleLabel = document.createElement('span');
      toggleLabel.className = 'tambo-communique-toggle';
      toggleLabel.textContent = details.open ? 'Ocultar detalle' : 'Ver detalle';
      titleRow.append(h3, toggleLabel);

      summaryEl.append(meta, titleRow);
      if (item.summary) {
        const teaser = document.createElement('p');
        teaser.className = 'tambo-communique-row__teaser';
        teaser.textContent = item.summary;
        summaryEl.appendChild(teaser);
      }

      details.addEventListener('toggle', () => {
        toggleLabel.textContent = details.open ? 'Ocultar detalle' : 'Ver detalle';
        if (details.open) {
          history.replaceState(null, '', `#${li.id}`);
        }
      });

      const panel = document.createElement('div');
      panel.className = 'tambo-communique-detail';

      const bodyP = document.createElement('p');
      bodyP.className = 'tambo-communique-detail__body';
      bodyP.textContent = item.body;
      panel.appendChild(bodyP);

      // Metadata strip
      const dl = document.createElement('dl');
      dl.className = 'tambo-communique-detail__meta';
      const addMeta = (k: string, v: string) => {
        if (!v) return;
        const wrap = document.createElement('div');
        const dt = document.createElement('dt');
        dt.textContent = k;
        const dd = document.createElement('dd');
        dd.textContent = v;
        wrap.append(dt, dd);
        dl.appendChild(wrap);
      };
      addMeta('Categoría', CATEGORY_LABELS[item.category] || item.category);
      addMeta('Estado', STATUS_LABELS[item.reportStatus] || item.reportStatus);
      addMeta('Fecha', dateText);
      addMeta('Procedencia', item.simulated ? 'Registro simulado de demostración' : 'Operativo verificado');
      panel.appendChild(dl);

      // Associated incident (only when title/description exists)
      if (item.report && (item.report.title || item.report.description)) {
        const sec = document.createElement('div');
        sec.className = 'tambo-communique-detail__section';
        const sh = document.createElement('h4');
        sh.textContent = `Incidencia asociada (${item.report.code})`;
        sec.appendChild(sh);
        if (item.report.title && item.report.title !== item.title) {
          const rt = document.createElement('strong');
          rt.textContent = item.report.title;
          sec.appendChild(rt);
        }
        if (item.report.description && item.report.description !== item.body) {
          const rd = document.createElement('p');
          rd.textContent = item.report.description;
          sec.appendChild(rd);
        }
        panel.appendChild(sec);
      }

      // Interventions
      if (item.interventions && item.interventions.length > 0) {
        const sec = document.createElement('div');
        sec.className = 'tambo-communique-detail__section';
        const sh = document.createElement('h4');
        sh.textContent = 'Intervenciones registradas';
        const ul = document.createElement('ul');
        ul.className = 'tambo-communique-timeline';
        item.interventions.forEach((iv) => {
          const row = document.createElement('li');
          const label = [iv.department, ALL_STATUS_LABELS[iv.status] || iv.status, formatDateEs(iv.createdAt)].filter(Boolean).join(' · ');
          row.innerHTML = '';
          const sm = document.createElement('span');
          sm.className = 'tambo-communique-timeline__meta';
          sm.textContent = label;
          const sp = document.createElement('p');
          sp.textContent = iv.summary;
          row.append(sm, sp);
          ul.appendChild(row);
        });
        sec.append(sh, ul);
        panel.appendChild(sec);
      }

      // Public tracking history
      if (item.history && item.history.length > 0) {
        const sec = document.createElement('div');
        sec.className = 'tambo-communique-detail__section';
        const sh = document.createElement('h4');
        sh.textContent = 'Historial público de seguimiento';
        const ol = document.createElement('ol');
        ol.className = 'tambo-communique-timeline';
        item.history.forEach((ev) => {
          const row = document.createElement('li');
          const stLabel = ALL_STATUS_LABELS[ev.toStatus] || ev.toStatus;
          const sm = document.createElement('span');
          sm.className = 'tambo-communique-timeline__meta';
          sm.textContent = [stLabel, formatDateEs(ev.createdAt)].filter(Boolean).join(' · ');
          row.appendChild(sm);
          if (ev.note) {
            const sp = document.createElement('p');
            sp.textContent = ev.note;
            row.appendChild(sp);
          }
          ol.appendChild(row);
        });
        sec.append(sh, ol);
        panel.appendChild(sec);
      }

      // Authorized evidence photos
      if (item.evidence && item.evidence.length > 0) {
        const sec = document.createElement('div');
        sec.className = 'tambo-communique-detail__section';
        const sh = document.createElement('h4');
        sh.textContent = 'Evidencias autorizadas';
        const gallery = document.createElement('div');
        gallery.className = 'tambo-communique-evidence';
        item.evidence.forEach((ev) => {
          const fig = document.createElement('figure');
          const img = document.createElement('img');
          img.src = ev.url;
          img.alt = `Evidencia ${ev.role} del caso ${item.publicCode}`;
          img.loading = 'lazy';
          img.decoding = 'async';
          const cap = document.createElement('figcaption');
          cap.textContent = ev.role === 'before' ? 'Antes' : ev.role === 'after' ? 'Después' : 'Registro inicial';
          fig.append(img, cap);
          gallery.appendChild(fig);
        });
        sec.append(sh, gallery);
        panel.appendChild(sec);
      }

      // Footer actions: link to public case in Participación
      const foot = document.createElement('div');
      foot.className = 'tambo-communique-detail__foot';
      const caseLink = document.createElement('a');
      caseLink.className = 'cta cta--outline';
      caseLink.href = `${participaPortalBase()}/#mapa-publico`;
      caseLink.textContent = `Ver caso ${item.publicCode} en Participación ↗`;
      foot.appendChild(caseLink);
      panel.appendChild(foot);

      details.append(summaryEl, panel);
      li.appendChild(details);
      list.appendChild(li);
    });

    container.appendChild(list);
    if (targetHash) {
      document.getElementById(targetHash)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    animateFeedbackReveal(list);
  };

  const load = () => {
    renderStateBox(container, 'loading', 'Cargando comunicados…', 'Consultando comunicados revisados y publicados.');

    fetch('/cauce/api/communiques', { headers: { Accept: 'application/json' } })
      .then((response) => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
      })
      .then((data) => {
        const items = Array.isArray(data.communiques) ? data.communiques : [];
        allItems = items.map((i: any) => ({
          publicCode: String(i.publicCode || ''),
          title: String(i.title || ''),
          summary: String(i.summary || ''),
          body: String(i.body || ''),
          reportStatus: String(i.reportStatus || 'published'),
          category: String(i.category || 'otro'),
          provenance: String(i.provenance || 'operational'),
          simulated: Boolean(i.simulated),
          updatedAt: String(i.updatedAt || ''),
          report: i.report || undefined,
          history: Array.isArray(i.history) ? i.history : [],
          interventions: Array.isArray(i.interventions) ? i.interventions : [],
          evidence: Array.isArray(i.evidence) ? i.evidence : [],
        }));
        render();
      })
      .catch(() => {
        allItems = [];
        renderStateBox(
          container,
          'error',
          'No se pudieron cargar los comunicados',
          'Ocurrió un error al consultar el registro de comunicados.',
          load
        );
      });
  };

  if (tablist) {
    const tabs = tablist.querySelectorAll<HTMLButtonElement>('[data-tambo-filter]');
    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        activeStatus = tab.getAttribute('data-tambo-filter') || 'all';
        tabs.forEach((t) => {
          const on = t === tab;
          t.classList.toggle('is-active', on);
          t.setAttribute('aria-selected', String(on));
        });
        render();
      });
    });
  }

  catSelect?.addEventListener('change', () => {
    activeCategory = catSelect.value || 'all';
    render();
  });

  load();
}

function isExternalReference(card: HTMLElement): boolean {
  const author = (card.getAttribute('data-pub-author') || '').toLowerCase();
  const cat = (card.getAttribute('data-pub-category') || '').toLowerCase();
  return author.includes('referencia oficial')
    || author.includes('mininter')
    || author.includes('oefa')
    || author.includes('indeci')
    || author.includes('minam')
    || author.includes('mincetur')
    || cat === 'referencia territorial';
}

function initPublicationCategoryFilters(): void {
  const section = document.querySelector<HTMLElement>('[data-tambo-pub-section]');
  if (!section) return;

  const sourceGrid = section.querySelector<HTMLElement>('[data-tambo-pub-grid]');
  const editorialGrid = section.querySelector<HTMLElement>('[data-tambo-pub-editorial]');
  const externalGrid = section.querySelector<HTMLElement>('[data-tambo-pub-external]');
  const editorialGroup = section.querySelector<HTMLElement>('[data-tambo-pub-group="editorial"]');
  const externalGroup = section.querySelector<HTMLElement>('[data-tambo-pub-group="external"]');
  const filterBar = section.querySelector<HTMLElement>('[data-tambo-pub-filters]');
  const cards = Array.from(section.querySelectorAll<HTMLElement>('[data-pub-category]'));
  if (cards.length === 0) return;

  // Dynamically distribute TYPO3 records into Editorial vs Official External References
  if (editorialGrid && externalGrid && sourceGrid) {
    cards.forEach((card) => {
      if (isExternalReference(card)) {
        externalGrid.appendChild(card);
      } else {
        editorialGrid.appendChild(card);
      }
    });
    sourceGrid.remove();
  }

  const syncGroupVisibility = () => {
    if (editorialGroup && editorialGrid) {
      const visibleCount = Array.from(editorialGrid.children).filter((el) => !(el as HTMLElement).hidden).length;
      editorialGroup.hidden = visibleCount === 0;
    }
    if (externalGroup && externalGrid) {
      const visibleCount = Array.from(externalGrid.children).filter((el) => !(el as HTMLElement).hidden).length;
      externalGroup.hidden = visibleCount === 0;
    }
  };
  syncGroupVisibility();

  if (!filterBar) return;
  const categories = Array.from(
    new Set(
      cards
        .map((c) => (c.getAttribute('data-pub-category') || '').trim())
        .filter((val) => val.length > 0)
    )
  );
  if (categories.length < 2) return;

  filterBar.hidden = false;
  filterBar.innerHTML = '';

  const options = [{ label: 'Todas', value: 'all' }, ...categories.map((cat) => ({ label: cat, value: cat }))];
  const buttons: HTMLButtonElement[] = [];

  options.forEach((opt, idx) => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = idx === 0 ? 'srv-filter-btn is-active' : 'srv-filter-btn';
    btn.setAttribute('role', 'tab');
    btn.setAttribute('aria-selected', String(idx === 0));
    btn.textContent = opt.label;
    btn.addEventListener('click', () => {
      buttons.forEach((b) => {
        const on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', String(on));
      });
      cards.forEach((card) => {
        const match = opt.value === 'all' || (card.getAttribute('data-pub-category') || '').trim() === opt.value;
        card.hidden = !match;
        if (match) animateFeedbackReveal(card);
      });
      syncGroupVisibility();
    });
    buttons.push(btn);
    filterBar.appendChild(btn);
  });
}

export function initTambopataPortal(): void {
  initPublishedCommuniques();
  initPublicationCategoryFilters();
  initRecentPublicReports();
}
