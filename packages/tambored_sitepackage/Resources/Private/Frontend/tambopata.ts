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
  body: string;
  reportStatus: string;
  category: string;
  simulated?: boolean;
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

    filtered.forEach((item) => {
      const li = document.createElement('li');
      li.className = 'tambo-communique-row';
      li.id = `comunicado-${item.publicCode}`;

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

      if (item.simulated) {
        const sim = document.createElement('span');
        sim.className = 'srv-badge srv-badge--area';
        sim.textContent = 'Simulado';
        meta.appendChild(sim);
      }

      const h3 = document.createElement('h3');
      h3.className = 'tambo-communique-row__title';
      const anchor = document.createElement('a');
      anchor.href = `#${li.id}`;
      anchor.textContent = item.title;
      h3.appendChild(anchor);

      const p = document.createElement('p');
      p.className = 'tambo-communique-row__body';
      p.textContent = item.body;

      li.append(meta, h3, p);
      list.appendChild(li);
    });

    container.appendChild(list);
    if (location.hash.startsWith('#comunicado-')) document.getElementById(location.hash.slice(1))?.scrollIntoView();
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
          body: String(i.body || ''),
          reportStatus: String(i.reportStatus || 'published'),
          category: String(i.category || 'otro'),
          simulated: Boolean(i.simulated),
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
