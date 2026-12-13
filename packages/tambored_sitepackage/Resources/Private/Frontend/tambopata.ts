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
  let allItems: PublishedCommunique[] = [];
  let activeFilter = 'all';

  const render = () => {
    const filtered = allItems.filter((item) => activeFilter === 'all' || item.reportStatus === activeFilter);
    container.innerHTML = '';

    if (filtered.length === 0) {
      renderStateBox(
        container,
        'empty',
        allItems.length === 0 ? 'Aún no hay comunicados publicados' : 'Sin comunicados en este estado',
        allItems.length === 0
          ? 'Cuando el equipo editorial publique comunicados vinculados a reportes verificados, aparecerán automáticamente aquí.'
          : 'Selecciona «Todos» o cambia el filtro para ver otros comunicados publicados.'
      );
      return;
    }

    const [lead, ...rest] = filtered;
    const grid = document.createElement('div');
    grid.className = rest.length > 0 ? 'tambo-bulletin-grid' : '';

    // Comunicado principal destacado
    const leadArticle = document.createElement('article');
    leadArticle.className = 'tambo-lead-story';

    const leadMeta = document.createElement('div');
    leadMeta.className = 'tambo-lead-story__meta';
    const leadCode = document.createElement('span');
    leadCode.className = 'mono';
    leadCode.textContent = `Comunicado · ${lead.publicCode}`;
    const leadTag = document.createElement('span');
    leadTag.className = `status-tag status-tag--${lead.reportStatus}`;
    leadTag.textContent = STATUS_LABELS[lead.reportStatus] || lead.reportStatus;
    leadMeta.appendChild(leadCode);
    leadMeta.appendChild(leadTag);

    leadArticle.id = `comunicado-${lead.publicCode}`;
    const leadLink = document.createElement('a');
    leadLink.href = `#${leadArticle.id}`;
    leadLink.textContent = 'Enlace al comunicado';
    const leadTitle = document.createElement('h3');
    leadTitle.textContent = lead.title;

    const leadBody = document.createElement('p');
    leadBody.textContent = lead.body;

    leadArticle.appendChild(leadMeta);
    leadArticle.appendChild(leadTitle);
    leadArticle.appendChild(leadBody);
    leadArticle.appendChild(leadLink);
    grid.appendChild(leadArticle);

    if (rest.length > 0) {
      const list = document.createElement('ul');
      list.className = 'tambo-dispatch-list';

      rest.forEach((item) => {
        const li = document.createElement('li');
        li.className = 'tambo-dispatch';
        li.id = `comunicado-${item.publicCode}`;
        const link = document.createElement('a');
        link.href = `#${li.id}`;
        link.textContent = 'Enlace al comunicado';

        const meta = document.createElement('div');
        meta.className = 'tambo-dispatch__meta';
        const code = document.createElement('span');
        code.className = 'mono';
        code.textContent = item.publicCode;
        const st = document.createElement('span');
        st.className = `status-tag status-tag--${item.reportStatus}`;
        st.textContent = STATUS_LABELS[item.reportStatus] || item.reportStatus;
        meta.appendChild(code);
        meta.appendChild(st);

        const h4 = document.createElement('h4');
        h4.textContent = item.title;

        const p = document.createElement('p');
        p.textContent = item.body;

        li.appendChild(meta);
        li.appendChild(h4);
        li.appendChild(p);
        li.appendChild(link);
        list.appendChild(li);
      });

      grid.appendChild(list);
    }

    container.appendChild(grid);
    if (location.hash.startsWith('#comunicado-')) document.getElementById(location.hash.slice(1))?.scrollIntoView();
    animateFeedbackReveal(grid);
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
        activeFilter = tab.getAttribute('data-tambo-filter') || 'all';
        tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
        render();
      });
    });
  }

  load();
}

function initPublicationCategoryFilters(): void {
  const section = document.querySelector<HTMLElement>('[data-tambo-pub-section]');
  if (!section) return;

  const filterBar = section.querySelector<HTMLElement>('[data-tambo-pub-filters]');
  const cards = Array.from(section.querySelectorAll<HTMLElement>('[data-pub-category]'));
  if (!filterBar || cards.length === 0) return;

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
    btn.className = 'eco-tab';
    btn.setAttribute('role', 'tab');
    btn.setAttribute('aria-selected', String(idx === 0));
    btn.textContent = opt.label;
    btn.addEventListener('click', () => {
      buttons.forEach((b) => b.setAttribute('aria-selected', String(b === btn)));
      cards.forEach((card) => {
        const match = opt.value === 'all' || (card.getAttribute('data-pub-category') || '').trim() === opt.value;
        card.hidden = !match;
        if (match) animateFeedbackReveal(card);
      });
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
