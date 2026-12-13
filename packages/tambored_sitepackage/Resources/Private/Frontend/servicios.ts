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
  officialUrl?: string;
  responsibleEntity?: string;
  sourceUrl?: string;
  reviewedOn?: string;
  restrictions?: string;
  blocks: AllowedBlock[];
}

interface ProcedureGuideProposal {
  identifier?: string;
  summary: string;
  disclaimer?: string;
  officialUrl?: string;
  blocks: AllowedBlock[];
}

interface ProcedureGuideResponse {
  mode?: string;
  accountVerified?: boolean;
  fallback?: boolean;
  cached?: boolean;
  reason?: string;
  proposal?: ProcedureGuideProposal | null;
}

function resolvePortalHref(portalKey: string): string {
  const { protocol, hostname, port } = window.location;
  const suffix = port ? `:${port}` : '';
  const root = hostname.includes('nikelyh.com') ? 'cauce.nikelyh.com' : 'cauce.ddev.site';
  const host = portalKey === 'cauce' ? root : `${portalKey}.${root}`;
  const hash = portalKey === 'participa' ? '/#estudio-reporte' : '/';
  return `${protocol}//${host}${suffix}${hash}`;
}

function inferServiceGroup(guide: ServiceGuidance): 'comercio' | 'ciudad' | 'certificados' {
  const id = (guide.identifier || '').toLowerCase();
  const hay = `${id} ${guide.heading} ${(guide.keywords || []).join(' ')}`.toLowerCase();
  if (hay.includes('licencia') || hay.includes('comercio') || hay.includes('negocio')) return 'comercio';
  if (hay.includes('constancia') || hay.includes('certificado') || hay.includes('mesa')) return 'certificados';
  return 'ciudad';
}

function groupMetaLabel(group: 'comercio' | 'ciudad' | 'certificados'): string {
  if (group === 'comercio') return 'Comercio local · Guía orientativa';
  if (group === 'certificados') return 'Certificados · Guía orientativa';
  return 'Ciudad y limpieza · Guía orientativa';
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

function appendOfficialLink(container: HTMLElement, url?: string): void {
  if (!url?.startsWith('https://')) return;
  const link = document.createElement('a');
  link.href = url;
  link.className = 'ed-text-link';
  link.textContent = 'Consultar la fuente oficial';
  container.appendChild(link);
}

function renderProposalBlocks(
  stage: HTMLElement,
  query: string,
  proposal: ProcedureGuideProposal,
  mode?: string
): void {
  stage.hidden = false;
  stage.innerHTML = '';

  const head = document.createElement('div');
  head.className = 'srv-gen__head';

  const meta = document.createElement('span');
  meta.className = 'srv-gen__meta';
  meta.textContent =
    mode === 'live'
      ? `Orientación asistida · Consulta: «${query}»`
      : `Orientación referencial · Consulta: «${query}»`;

  const heading = document.createElement('h3');
  heading.textContent = proposal.summary;

  head.appendChild(meta);
  head.appendChild(heading);

  if (proposal.disclaimer) {
    const note = document.createElement('p');
    note.className = 'srv-gen__disclaimer';
    note.textContent = proposal.disclaimer;
    head.appendChild(note);
  }

  stage.appendChild(head);

  const grid = document.createElement('div');
  grid.className = 'srv-gen__blocks';

  // Renderizador estricto por lista blanca de componentes permitidos
  (proposal.blocks || []).forEach((block) => {
    const item = document.createElement('div');
    item.className = 'srv-gen__block';

    const title = document.createElement('strong');
    title.textContent = block.title;
    item.appendChild(title);

    if (block.type === 'checklist' || block.type === 'steps') {
      const list = document.createElement(block.type === 'steps' ? 'ol' : 'ul');
      (block.items || []).forEach((text) => {
        const li = document.createElement('li');
        li.textContent = text;
        list.appendChild(li);
      });
      item.appendChild(list);
    } else if (block.type === 'portal_redirect') {
      const p = document.createElement('p');
      p.textContent = block.body;
      const a = document.createElement('a');
      a.className = 'cta cta--solid';
      a.href = resolvePortalHref(block.portal);
      a.textContent = block.label;
      item.appendChild(p);
      item.appendChild(a);
    }

    grid.appendChild(item);
  });

  stage.appendChild(grid);
  appendOfficialLink(stage, proposal.officialUrl);
  animateStageSwap(stage);
}

let activeGuideRequestId = 0;

async function requestGuidedOrientation(
  stage: HTMLElement,
  query: string,
  controls: HTMLButtonElement[]
): Promise<void> {
  const cleaned = query.trim();
  if (!cleaned) return;

  const requestId = ++activeGuideRequestId;
  stage.hidden = false;
  renderStateNotice(
    stage,
    'loading',
    'Preparando orientación para tu consulta…',
    `Buscando pasos y requisitos vigentes para «${cleaned}».`
  );
  controls.forEach((btn) => {
    btn.disabled = true;
  });

  try {
    const response = await fetch('/cauce/api/procedures/guide', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({ query: cleaned }),
    });

    if (requestId !== activeGuideRequestId) return;

    if (!response.ok) {
      throw new Error(`HTTP ${response.status}`);
    }

    const data: ProcedureGuideResponse = await response.json();
    if (requestId !== activeGuideRequestId) return;

    if (data.fallback && data.reason === 'no_matching_procedure') {
      renderStateNotice(
        stage,
        'empty',
        `Sin coincidencias para «${cleaned}»`,
        'No encontramos una guía publicada con esos términos. Explora el catálogo inferior o prueba con palabras como licencia, residuos, bache o constancia.'
      );
      animateStageSwap(stage);
      return;
    }

    if (data.fallback || !data.proposal || !Array.isArray(data.proposal.blocks)) {
      renderStateNotice(
        stage,
        'error',
        'No se pudo generar la orientación en este momento',
        'Puedes intentarlo nuevamente o revisar las guías completas en el catálogo inferior.',
        () => {
          void requestGuidedOrientation(stage, cleaned, controls);
        }
      );
      animateStageSwap(stage);
      return;
    }

    renderProposalBlocks(stage, cleaned, data.proposal, data.mode);
  } catch {
    if (requestId !== activeGuideRequestId) return;
    renderStateNotice(
      stage,
      'error',
      'No se pudo consultar la orientación guiada',
      'Verifica tu conexión e inténtalo de nuevo, o revisa el catálogo de trámites debajo.',
      () => {
        void requestGuidedOrientation(stage, cleaned, controls);
      }
    );
    animateStageSwap(stage);
  } finally {
    if (requestId === activeGuideRequestId) {
      controls.forEach((btn) => {
        btn.disabled = false;
      });
    }
  }
}

function renderCatalog(
  catalog: HTMLElement,
  guides: ServiceGuidance[],
  activeFilter: string,
  query = ''
): void {
  catalog.innerHTML = '';

  const normalized = (value: string): string => value.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');
  const terms = normalized(query).trim().split(/\s+/).filter(Boolean);
  const filtered = guides.filter((guide) => {
    if (activeFilter !== 'all' && inferServiceGroup(guide) !== activeFilter) return false;
    const contents = normalized([guide.heading, guide.responsibleEntity || '', ...guide.keywords].join(' '));
    return terms.every((term) => contents.includes(term));
  });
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
    details.id = `tramite-${guide.identifier}`;
    details.setAttribute('data-srv-group', group);
    if (idx === 0 || location.hash === `#${details.id}`) details.open = true;

    const summary = document.createElement('summary');
    summary.className = 'srv-entry__summary';

    const info = document.createElement('span');
    const titleEl = document.createElement('strong');
    titleEl.className = 'srv-entry__title';
    titleEl.textContent = guide.heading;

    const metaEl = document.createElement('span');
    metaEl.className = 'srv-entry__meta';
    metaEl.textContent = guide.responsibleEntity || groupMetaLabel(group);

    info.appendChild(titleEl);
    info.appendChild(metaEl);

    const toggleEl = document.createElement('span');
    toggleEl.className = 'srv-entry__toggle';
    toggleEl.textContent = 'Ver guía';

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

    if (guide.restrictions) {
      const notice = document.createElement('p');
      notice.textContent = guide.restrictions;
      body.appendChild(notice);
    }
    if (guide.reviewedOn) {
      const date = document.createElement('small');
      date.textContent = `Revisión de la ficha · ${guide.reviewedOn.split('-').reverse().join('/')}`;
      body.appendChild(date);
    }
    if (guide.sourceUrl?.startsWith('https://') && guide.sourceUrl !== guide.officialUrl) {
      const source = document.createElement('a');
      source.className = 'ed-text-link';
      source.href = guide.sourceUrl;
      source.textContent = 'Consultar fuente de los requisitos';
      body.appendChild(source);
    }

    (guide.blocks || []).forEach((block) => {
      if (block.type === 'checklist' || block.type === 'steps') {
        const label = document.createElement('h4');
        label.textContent = block.title;
        body.appendChild(label);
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

    appendOfficialLink(body, guide.officialUrl);
    details.appendChild(body);
    catalog.appendChild(details);
    animateFeedbackReveal(details);
  });
}

export function initServiciosPortal(): void {
  const root = document.querySelector<HTMLElement>('[data-cauce-servicios]');
  if (!root) return;

  const stage = root.querySelector<HTMLElement>('[data-srv-gen-stage]');
  const presets = root.querySelector<HTMLElement>('[data-srv-presets]');
  const searchForm = document.querySelector<HTMLFormElement>('[data-cauce-service-search]');
  const searchInput = searchForm?.querySelector<HTMLInputElement>('input');
  const tablist = root.querySelector('[data-srv-cat-filters]');
  const catalog = root.querySelector<HTMLElement>('[data-srv-catalog]');
  const catalogQuery = root.querySelector<HTMLInputElement>('[data-srv-catalog-query]');

  let serviceGuides: ServiceGuidance[] = [];
  let loadState: 'loading' | 'ready' | 'error' = 'loading';
  let activeFilter = 'all';

  const loadProcedures = () => {
    loadState = 'loading';
    if (catalog) {
      renderStateNotice(catalog, 'loading', 'Cargando catálogo de trámites…', 'Consultando las guías publicadas en este portal.');
    }

    fetch('/cauce/api/procedures', { headers: { Accept: 'application/json' } })
      .then((response) => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
      })
      .then((data) => {
        serviceGuides = Array.isArray(data?.procedures) ? data.procedures : [];
        loadState = 'ready';
        if (stage && presets) {
          const quickLinks = serviceGuides.slice(0, 4).map((guide) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'eco-tab';
            button.textContent = guide.heading;
            button.addEventListener('click', () => {
              if (searchInput) searchInput.value = guide.heading;
              void requestGuidedOrientation(stage, guide.heading, guideControls());
            });
            return button;
          });
          presets.replaceChildren(...quickLinks);
        }
        if (catalog) {
          renderCatalog(catalog, serviceGuides, activeFilter, catalogQuery?.value);
          if (location.hash.startsWith('#tramite-')) document.getElementById(location.hash.slice(1))?.scrollIntoView();
        }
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

  const submit = searchForm?.querySelector<HTMLButtonElement>('button[type="submit"]');
  const guideControls = (): HTMLButtonElement[] => [
    ...Array.from(presets?.querySelectorAll<HTMLButtonElement>('button') ?? []),
    ...(submit ? [submit] : []),
  ];
  if (stage && searchForm && searchInput) {
    searchForm.addEventListener('submit', (event) => {
      event.preventDefault();
      const query = searchInput.value.trim();
      if (query) void requestGuidedOrientation(stage, query, guideControls());
    });
  }

  if (tablist && catalog) {
    const tabs = tablist.querySelectorAll<HTMLButtonElement>('[data-srv-filter]');
    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        activeFilter = tab.getAttribute('data-srv-filter') || 'all';
        tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
        if (loadState === 'ready') {
          renderCatalog(catalog, serviceGuides, activeFilter, catalogQuery?.value);
        }
      });
    });
  }

  catalogQuery?.addEventListener('input', () => {
    if (catalog && loadState === 'ready') renderCatalog(catalog, serviceGuides, activeFilter, catalogQuery.value);
  });
  loadProcedures();
}
