import { animateFeedbackReveal, animateStageSwap } from './motion';

type AllowedBlock =
  | { type: 'checklist'; title: string; items: string[] }
  | { type: 'steps'; title: string; items: string[] }
  | { type: 'portal_redirect'; title: string; body: string; portal: string; label: string };

interface ServiceGuidance {
  identifier?: string;
  keywords: string[];
  heading: string;
  disclaimer: string;
  blocks: AllowedBlock[];
}

function resolvePortalHref(portalKey: string): string {
  const { protocol, hostname, port } = window.location;
  const suffix = port ? `:${port}` : '';
  const root = hostname.includes('nikelyh.com') ? 'cauce.nikelyh.com' : 'cauce.ddev.site';
  const host = portalKey === 'cauce' ? root : `${portalKey}.${root}`;
  return `${protocol}//${host}${suffix}/#estudio-reporte`;
}

function inferServiceGroup(guide: ServiceGuidance): 'comercio' | 'ciudad' | 'certificados' {
  const id = (guide.identifier || '').toLowerCase();
  const hay = `${id} ${guide.heading} ${(guide.keywords || []).join(' ')}`.toLowerCase();
  if (hay.includes('licencia') || hay.includes('comercio') || hay.includes('negocio')) return 'comercio';
  if (hay.includes('constancia') || hay.includes('certificado') || hay.includes('mesa')) return 'certificados';
  return 'ciudad';
}

function groupMetaLabel(group: 'comercio' | 'ciudad' | 'certificados'): string {
  if (group === 'comercio') return 'Comercio local · Catálogo TYPO3';
  if (group === 'certificados') return 'Certificados · Catálogo TYPO3';
  return 'Ciudad y limpieza · Catálogo TYPO3';
}

function renderStateNotice(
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

  const heading = document.createElement('strong');
  heading.textContent = title;
  const p = document.createElement('p');
  p.textContent = detail;

  box.appendChild(heading);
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

function renderBoundedUi(
  stage: HTMLElement,
  query: string,
  guides: ServiceGuidance[],
  loadState: 'loading' | 'ready' | 'error'
): void {
  stage.hidden = false;
  stage.innerHTML = '';

  if (loadState === 'loading') {
    renderStateNotice(stage, 'loading', 'Cargando guías de trámites…', 'Consultando el catálogo administrado en TYPO3.');
    return;
  }

  if (loadState === 'error') {
    renderStateNotice(
      stage,
      'error',
      'No se pudo consultar el catálogo de trámites',
      'Verifica la conexión e inténtalo de nuevo en unos momentos.'
    );
    return;
  }

  if (guides.length === 0) {
    renderStateNotice(
      stage,
      'empty',
      'Sin guías publicadas en el catálogo',
      'Aún no hay trámites publicados para orientar esta consulta.'
    );
    return;
  }

  const normalized = query.toLowerCase();
  const matched = guides.find(
    (g) =>
      g.keywords.some((kw) => normalized.includes(kw.toLowerCase())) ||
      g.heading.toLowerCase().includes(normalized)
  );

  if (!matched) {
    renderStateNotice(
      stage,
      'empty',
      `Sin coincidencias para «${query}»`,
      'No encontramos una guía publicada con esos términos. Explora el catálogo inferior o prueba con palabras como licencia, residuos, bache o constancia.'
    );
    animateStageSwap(stage);
    return;
  }

  const head = document.createElement('div');
  head.className = 'srv-gen__head';

  const kicker = document.createElement('span');
  kicker.className = 'mono';
  kicker.textContent = `Consulta: «${query}»`;

  const heading = document.createElement('h3');
  heading.textContent = matched.heading;

  const note = document.createElement('p');
  note.className = 'srv-gen__disclaimer';
  note.textContent = matched.disclaimer;

  head.appendChild(kicker);
  head.appendChild(heading);
  head.appendChild(note);
  stage.appendChild(head);

  const grid = document.createElement('div');
  grid.className = 'srv-gen__blocks';

  // Renderizador estricto por lista blanca de componentes permitidos
  matched.blocks.forEach((block) => {
    const card = document.createElement('div');
    card.className = 'srv-gen__block';

    const title = document.createElement('strong');
    title.textContent = block.title;
    card.appendChild(title);

    if (block.type === 'checklist' || block.type === 'steps') {
      const list = document.createElement(block.type === 'steps' ? 'ol' : 'ul');
      block.items.forEach((text) => {
        const li = document.createElement('li');
        li.textContent = text;
        list.appendChild(li);
      });
      card.appendChild(list);
    } else if (block.type === 'portal_redirect') {
      const p = document.createElement('p');
      p.textContent = block.body;
      const a = document.createElement('a');
      a.className = 'cta cta--solid';
      a.href = resolvePortalHref(block.portal);
      a.textContent = block.label;
      card.appendChild(p);
      card.appendChild(a);
    }

    grid.appendChild(card);
  });

  stage.appendChild(grid);
  animateStageSwap(stage);
}

function renderCatalog(
  catalog: HTMLElement,
  guides: ServiceGuidance[],
  activeFilter: string
): void {
  catalog.innerHTML = '';

  const filtered = guides.filter((g) => activeFilter === 'all' || inferServiceGroup(g) === activeFilter);
  if (filtered.length === 0) {
    renderStateNotice(
      catalog,
      'empty',
      guides.length === 0 ? 'Sin trámites publicados' : 'Sin guías en esta categoría',
      guides.length === 0
        ? 'Actualmente no existen guías publicadas en el catálogo administrado de Servicios.'
        : 'Prueba seleccionando otra categoría o «Todos» para revisar las guías disponibles.'
    );
    return;
  }

  filtered.forEach((guide, idx) => {
    const group = inferServiceGroup(guide);
    const details = document.createElement('details');
    details.className = 'srv-entry';
    details.setAttribute('data-srv-group', group);
    if (idx === 0) details.open = true;

    const summary = document.createElement('summary');
    summary.className = 'srv-entry__summary';

    const badge = document.createElement('span');
    badge.className = 'mono';
    badge.style.color = 'var(--portal-accent)';
    badge.style.fontWeight = '600';
    badge.textContent = `0${idx + 1}`;

    const info = document.createElement('span');
    const titleEl = document.createElement('strong');
    titleEl.className = 'srv-entry__title';
    titleEl.textContent = guide.heading;

    const metaEl = document.createElement('span');
    metaEl.className = 'mono srv-entry__meta';
    metaEl.textContent = groupMetaLabel(group);

    info.appendChild(titleEl);
    info.appendChild(metaEl);

    const toggleEl = document.createElement('span');
    toggleEl.className = 'mono srv-entry__toggle';
    toggleEl.textContent = 'Ver guía';

    summary.appendChild(badge);
    summary.appendChild(info);
    summary.appendChild(toggleEl);
    details.appendChild(summary);

    const body = document.createElement('div');
    body.className = 'srv-entry__body';

    if (guide.disclaimer) {
      const p = document.createElement('p');
      p.textContent = guide.disclaimer;
      body.appendChild(p);
    }

    (guide.blocks || []).forEach((block) => {
      if (block.type === 'checklist' || block.type === 'steps') {
        const list = document.createElement(block.type === 'steps' ? 'ol' : 'ul');
        block.items.forEach((item) => {
          const li = document.createElement('li');
          li.textContent = item;
          list.appendChild(li);
        });
        body.appendChild(list);
      } else if (block.type === 'portal_redirect') {
        const p = document.createElement('p');
        p.textContent = block.body;
        const a = document.createElement('a');
        a.className = 'cta cta--solid';
        a.style.marginTop = '8px';
        a.href = resolvePortalHref(block.portal);
        a.textContent = block.label;
        body.appendChild(p);
        body.appendChild(a);
      }
    });

    details.appendChild(body);
    catalog.appendChild(details);
    animateFeedbackReveal(details);
  });
}

export function initServiciosPortal(): void {
  const root = document.querySelector<HTMLElement>('[data-cauce-servicios]');
  if (!root) return;

  const stage = root.querySelector<HTMLElement>('[data-srv-gen-stage]');
  const presets = root.querySelectorAll<HTMLButtonElement>('[data-intent-preset]');
  const searchForm = document.querySelector<HTMLFormElement>('[data-cauce-service-search]');
  const searchInput = searchForm?.querySelector<HTMLInputElement>('input');
  const tablist = root.querySelector('[data-srv-cat-filters]');
  const catalog = root.querySelector<HTMLElement>('[data-srv-catalog]');

  let serviceGuides: ServiceGuidance[] = [];
  let loadState: 'loading' | 'ready' | 'error' = 'loading';
  let activeFilter = 'all';

  const loadProcedures = () => {
    loadState = 'loading';
    if (catalog) {
      renderStateNotice(catalog, 'loading', 'Cargando catálogo de trámites…', 'Consultando las guías publicadas en TYPO3.');
    }

    fetch('/cauce/api/procedures', { headers: { Accept: 'application/json' } })
      .then((response) => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
      })
      .then((data) => {
        serviceGuides = Array.isArray(data?.procedures) ? data.procedures : [];
        loadState = 'ready';
        if (catalog) renderCatalog(catalog, serviceGuides, activeFilter);
      })
      .catch(() => {
        serviceGuides = [];
        loadState = 'error';
        if (catalog) {
          renderStateNotice(
            catalog,
            'error',
            'No se pudo cargar el catálogo de trámites',
            'Ocurrió un problema al consultar el servicio. Intenta nuevamente.',
            loadProcedures
          );
        }
      });
  };

  if (stage) {
    presets.forEach((btn) => {
      btn.addEventListener('click', () => {
        const q = btn.getAttribute('data-intent-preset') || '';
        if (searchInput) searchInput.value = q;
        renderBoundedUi(stage, q, serviceGuides, loadState);
      });
    });

    if (searchForm && searchInput) {
      searchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const q = searchInput.value.trim();
        if (q) renderBoundedUi(stage, q, serviceGuides, loadState);
      });
    }
  }

  if (tablist && catalog) {
    const tabs = tablist.querySelectorAll<HTMLButtonElement>('[data-srv-filter]');
    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        activeFilter = tab.getAttribute('data-srv-filter') || 'all';
        tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
        if (loadState === 'ready') {
          renderCatalog(catalog, serviceGuides, activeFilter);
        }
      });
    });
  }

  loadProcedures();
}
