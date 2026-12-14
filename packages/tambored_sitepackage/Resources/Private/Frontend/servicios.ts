import { animateStageSwap } from './motion';

type AllowedBlock =
  | { type: 'checklist'; title: string; items: string[] }
  | { type: 'steps'; title: string; items: string[] }
  | { type: 'portal_redirect'; title: string; body: string; portal: string; label: string };

interface ServiceGuidance {
  identifier: string;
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

interface ProcedureSearchResponse {
  mode: string;
  selectionSource: string;
  results: { procedureIdentifier?: string }[];
}

function procedureUrl(identifier: string): URL {
  const url = new URL(location.href);
  url.searchParams.set('tramite', identifier);
  url.hash = '';
  return url;
}

export function requestedProcedure(url: URL): string | null {
  const parameter = url.searchParams.get('tramite');
  if (parameter !== null) return parameter;
  const legacy = url.hash.match(/^#tramite-(.+)$/);
  try {
    return legacy ? decodeURIComponent(legacy[1]) : null;
  } catch {
    return null;
  }
}

type GroupKey = 'all' | 'comercio' | 'ciudad' | 'certificados';

function resolvePortalHref(portalKey: string): string {
  const { protocol, hostname, port } = window.location;
  const suffix = port ? `:${port}` : '';
  const root = hostname.includes('nikelyh.com') ? 'cauce.nikelyh.com' : 'cauce.ddev.site';
  const host = portalKey === 'cauce' ? root : `${portalKey}.${root}`;
  const hash = portalKey === 'participa' ? '/#estudio-reporte' : '/';
  return `${protocol}//${host}${suffix}${hash}`;
}

function normalize(text: string): string {
  return text
    .toLowerCase()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/\s+/g, ' ')
    .trim();
}

function inferGroup(guide: ServiceGuidance): Exclude<GroupKey, 'all'> {
  const hay = normalize(`${guide.identifier} ${guide.heading} ${(guide.keywords || []).join(' ')}`);
  if (hay.includes('licencia') || hay.includes('comercio') || hay.includes('negocio')) return 'comercio';
  if (hay.includes('constancia') || hay.includes('certificado') || hay.includes('acta') || hay.includes('mesa')) return 'certificados';
  return 'ciudad';
}

function groupLabel(group: Exclude<GroupKey, 'all'>): string {
  if (group === 'comercio') return 'Comercio local';
  if (group === 'certificados') return 'Certificados y actas';
  return 'Ciudad y entorno';
}

function isOfficialProcedure(guide: ServiceGuidance): boolean {
  const entity = normalize(guide.responsibleEntity || '');
  if (entity !== '' && !entity.includes('cauce')) return true;
  return Boolean(guide.officialUrl && guide.officialUrl.startsWith('https://'));
}

function renderDetail(
  container: HTMLElement,
  guide: ServiceGuidance | null,
  assistNote?: string
): void {
  container.innerHTML = '';

  if (!guide) {
    const empty = document.createElement('div');
    empty.className = 'cauce-state-box cauce-state-box--empty';
    empty.innerHTML = '<strong>Sin ficha seleccionada</strong><p>Selecciona un trámite o servicio del listado para consultar sus requisitos, pasos y fuente oficial.</p>';
    container.appendChild(empty);
    return;
  }

  const official = isOfficialProcedure(guide);
  const group = inferGroup(guide);

  const backBtn = document.createElement('button');
  backBtn.type = 'button';
  backBtn.className = 'srv-detail__back';
  backBtn.textContent = '← Volver al listado';
  backBtn.addEventListener('click', () => {
    document.querySelector<HTMLElement>('[data-srv-catalog]')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
  container.appendChild(backBtn);

  if (assistNote) {
    const note = document.createElement('div');
    note.className = 'srv-detail__assist-note';
    note.textContent = assistNote;
    container.appendChild(note);
  }

  const head = document.createElement('header');
  head.className = 'srv-detail__head';

  const badges = document.createElement('div');
  badges.className = 'srv-detail__badges';

  const originBadge = document.createElement('span');
  originBadge.className = official ? 'srv-badge srv-badge--official' : 'srv-badge srv-badge--cauce';
  originBadge.textContent = official ? 'Trámite ante entidad oficial' : 'Servicio de Cauce';

  const areaBadge = document.createElement('span');
  areaBadge.className = 'srv-badge srv-badge--area';
  areaBadge.textContent = groupLabel(group);

  badges.append(originBadge, areaBadge);

  const title = document.createElement('h2');
  title.className = 'srv-detail__title';
  title.textContent = guide.heading;

  head.append(badges, title);

  if (guide.disclaimer) {
    const desc = document.createElement('p');
    desc.className = 'srv-detail__desc';
    desc.textContent = guide.disclaimer;
    head.appendChild(desc);
  }

  container.appendChild(head);

  // Structured metadata strip (only when real data exists)
  const metaItems: Array<{ label: string; value: string }> = [];
  if (guide.responsibleEntity) metaItems.push({ label: 'Entidad responsable', value: guide.responsibleEntity });
  if (guide.reviewedOn) metaItems.push({ label: 'Última revisión', value: guide.reviewedOn });
  if (guide.restrictions) metaItems.push({ label: 'Alcance y restricciones', value: guide.restrictions });

  if (metaItems.length > 0) {
    const dl = document.createElement('dl');
    dl.className = 'srv-detail__meta';
    metaItems.forEach((m) => {
      const wrap = document.createElement('div');
      const dt = document.createElement('dt');
      dt.textContent = m.label;
      const dd = document.createElement('dd');
      dd.textContent = m.value;
      wrap.append(dt, dd);
      dl.appendChild(wrap);
    });
    container.appendChild(dl);
  }

  // Blocks: checklist (Requisitos), steps (Instrucciones), portal_redirect (Acciones)
  const body = document.createElement('div');
  body.className = 'srv-detail__sections';

  (guide.blocks || []).forEach((block) => {
    const sec = document.createElement('section');
    sec.className = `srv-detail__section srv-detail__section--${block.type}`;

    const h3 = document.createElement('h3');
    h3.textContent = block.title;
    sec.appendChild(h3);

    if (block.type === 'checklist') {
      const ul = document.createElement('ul');
      ul.className = 'srv-checklist';
      (block.items || []).forEach((item) => {
        const li = document.createElement('li');
        li.textContent = item;
        ul.appendChild(li);
      });
      sec.appendChild(ul);
    } else if (block.type === 'steps') {
      const ol = document.createElement('ol');
      ol.className = 'srv-steps';
      (block.items || []).forEach((item) => {
        const li = document.createElement('li');
        li.textContent = item;
        ol.appendChild(li);
      });
      sec.appendChild(ol);
    } else if (block.type === 'portal_redirect') {
      const p = document.createElement('p');
      p.textContent = block.body;
      const a = document.createElement('a');
      a.href = resolvePortalHref(block.portal);
      a.className = 'cta cta--solid';
      a.textContent = block.label;
      sec.append(p, a);
    }

    body.appendChild(sec);
  });

  container.appendChild(body);

  // Actions & official sources footer
  const foot = document.createElement('footer');
  foot.className = 'srv-detail__foot';

  const sourceHref = guide.officialUrl?.startsWith('https://')
    ? guide.officialUrl
    : guide.sourceUrl?.startsWith('https://')
      ? guide.sourceUrl
      : '';

  if (sourceHref) {
    const ext = document.createElement('a');
    ext.href = sourceHref;
    ext.target = '_blank';
    ext.rel = 'noopener noreferrer';
    ext.className = 'cta cta--outline';
    ext.textContent = 'Consultar fuente oficial ↗';
    foot.appendChild(ext);
  }

  const copyBtn = document.createElement('button');
  copyBtn.type = 'button';
  copyBtn.className = 'srv-link-copy';
  copyBtn.textContent = 'Copiar enlace a esta ficha';
  copyBtn.addEventListener('click', () => {
    const permalink = procedureUrl(guide.identifier).href;
    if (!navigator.clipboard) {
      history.replaceState(null, '', permalink);
      return;
    }
    navigator.clipboard.writeText(permalink).then(() => {
      copyBtn.textContent = 'Enlace copiado';
      window.setTimeout(() => { copyBtn.textContent = 'Copiar enlace a esta ficha'; }, 1800);
    }).catch(() => {
      history.replaceState(null, '', permalink);
    });
  });
  foot.appendChild(copyBtn);

  container.appendChild(foot);
  animateStageSwap(container);
}

export function initServiciosPortal(): void {
  const root = document.querySelector<HTMLElement>('[data-cauce-servicios]');
  if (!root) return;

  const catalogEl = root.querySelector<HTMLElement>('[data-srv-catalog]');
  const detailEl = root.querySelector<HTMLElement>('[data-srv-detail]');
  const searchForm = root.querySelector<HTMLFormElement>('[data-cauce-service-search]');
  const queryInput = root.querySelector<HTMLInputElement>('[data-srv-catalog-query]');
  const directToggle = root.querySelector<HTMLInputElement>('[data-srv-direct-only]');
  const presetsEl = root.querySelector<HTMLElement>('[data-srv-presets]');
  const statusEl = root.querySelector<HTMLElement>('[data-srv-status]');
  const filterBtns = root.querySelectorAll<HTMLButtonElement>('[data-srv-filter]');
  if (!catalogEl || !detailEl) return;

  let allGuides: ServiceGuidance[] = [];
  let activeGroup: GroupKey = 'all';
  let selectedId = '';
  let searchOrder: string[] | null = null;
  let request: AbortController | undefined;
  let timer: number | undefined;

  const setGroup = (group: GroupKey): void => {
    activeGroup = group;
    filterBtns.forEach((button) => {
      const active = button.dataset.srvFilter === group;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', String(active));
    });
  };

  const selectGuide = (id: string, updateUrl = true, reveal = false, assistNote = ''): void => {
    const found = allGuides.find((g) => g.identifier === id) || null;
    if (!found) return;
    selectedId = found.identifier;
    if (updateUrl) history.replaceState(null, '', procedureUrl(found.identifier));
    catalogEl.querySelectorAll<HTMLButtonElement>('[data-srv-item]').forEach((btn) => {
      const isSelected = btn.dataset.srvItem === selectedId;
      btn.classList.toggle('is-selected', isSelected);
      btn.setAttribute('aria-current', isSelected ? 'true' : 'false');
    });
    renderDetail(detailEl, found, assistNote);
    if (reveal) {
      detailEl.scrollIntoView({ behavior: 'instant', block: 'start' });
      detailEl.focus({ preventScroll: true });
    }
  };

  const renderList = (): ServiceGuidance[] => {
    const byId = new Map(allGuides.map(guide => [guide.identifier, guide]));
    const ranked = searchOrder === null ? allGuides : searchOrder.flatMap(id => {
      const guide = byId.get(id);
      return guide ? [guide] : [];
    });
    const filtered = ranked.filter(guide => activeGroup === 'all' || inferGroup(guide) === activeGroup);

    catalogEl.innerHTML = '';

    if (filtered.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'cauce-state-box cauce-state-box--empty';
      empty.innerHTML = '<strong>Sin coincidencias directas</strong><p>Prueba con otro término o cambia el filtro de área.</p>';
      catalogEl.appendChild(empty);
      selectedId = '';
      renderDetail(detailEl, null);
      return [];
    }

    const list = document.createElement('div');
    list.className = 'srv-list__items';

    filtered.forEach((guide) => {
      const official = isOfficialProcedure(guide);
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'srv-list-item';
      btn.dataset.srvItem = guide.identifier;
      const isSelected = guide.identifier === selectedId;
      btn.classList.toggle('is-selected', isSelected);
      btn.setAttribute('aria-current', isSelected ? 'true' : 'false');

      const meta = document.createElement('span');
      meta.className = 'srv-list-item__meta';
      meta.textContent = `${official ? 'Entidad oficial' : 'Cauce'} · ${groupLabel(inferGroup(guide))}`;

      const name = document.createElement('span');
      name.className = 'srv-list-item__title';
      name.textContent = guide.heading;

      btn.append(meta, name);
      btn.addEventListener('click', () => selectGuide(guide.identifier, true, true, ''));
      list.appendChild(btn);
    });

    catalogEl.appendChild(list);

    if (!filtered.some((g) => g.identifier === selectedId)) {
      selectGuide(filtered[0].identifier, false, false, '');
    }

    return filtered;
  };

  const renderPresets = (): void => {
    if (!presetsEl) return;
    presetsEl.innerHTML = '';
    allGuides.slice(0, 4).forEach((guide) => {
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'srv-preset-chip';
      chip.textContent = guide.heading;
      chip.addEventListener('click', () => {
        setGroup('all');
        if (queryInput) queryInput.value = '';
        cancelSearch();
        searchOrder = null;
        renderList();
        selectGuide(guide.identifier, true, true, '');
        if (statusEl) statusEl.textContent = '';
      });
      presetsEl.appendChild(chip);
    });
  };

  const cancelSearch = (): void => {
    window.clearTimeout(timer);
    request?.abort();
  };

  const runUnifiedSearch = async (rawQuery: string, submitted: boolean): Promise<void> => {
    cancelSearch();
    const q = rawQuery.trim();
    if (!q) {
      searchOrder = null;
      if (statusEl) statusEl.textContent = '';
      renderList();
      return;
    }
    const controller = new AbortController();
    request = controller;
    if (statusEl) statusEl.textContent = 'Buscando en las fichas publicadas…';
    try {
      const res = await fetch('/cauce/api/assist', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ scope: 'servicios', query: q, assisted: submitted && !directToggle?.checked }),
        signal: controller.signal,
      });
      if (res.status === 429) {
        searchOrder = null;
        renderList();
        if (statusEl) statusEl.textContent = 'Espera un minuto antes de repetir la búsqueda. Puedes seguir usando el catálogo.';
        return;
      }
      if (!res.ok) throw new Error('search_error');
      const data = await res.json() as ProcedureSearchResponse;
      if (controller.signal.aborted) return;
      searchOrder = data.results.flatMap(result => result.procedureIdentifier ? [result.procedureIdentifier] : []);
      const visible = renderList();
      const assisted = data.mode === 'live' && ['meta', 'meta-cache'].includes(data.selectionSource);
      if (submitted && visible[0]) {
        selectGuide(visible[0].identifier, true, true, assisted ? 'Selección asistida por IA.' : '');
      }
      if (statusEl) {
        statusEl.textContent = visible.length
          ? `${visible.length} ${visible.length === 1 ? 'ficha encontrada' : 'fichas encontradas'}.`
          : 'No encontramos una ficha publicada para esta consulta. Prueba con otros términos o cambia el área.';
      }
    } catch {
      if (!controller.signal.aborted) {
        searchOrder = null;
        renderList();
        if (statusEl) statusEl.textContent = 'La búsqueda no está disponible. Puedes seguir recorriendo el catálogo por área.';
      }
    }
  };

  filterBtns.forEach(btn => btn.addEventListener('click', () => {
    setGroup((btn.dataset.srvFilter as GroupKey) || 'all');
    renderList();
  }));

  queryInput?.addEventListener('input', () => {
    cancelSearch();
    const value = queryInput.value;
    if (!value.trim()) void runUnifiedSearch('', false);
    else timer = window.setTimeout(() => void runUnifiedSearch(value, false), 500);
  });

  searchForm?.addEventListener('submit', event => {
    event.preventDefault();
    void runUnifiedSearch(queryInput?.value || '', true);
  });

  const openLinkedProcedure = (): void => {
    cancelSearch();
    const identifier = requestedProcedure(new URL(location.href));
    searchOrder = null;
    selectedId = '';
    if (statusEl) statusEl.textContent = '';
    if (queryInput) queryInput.value = '';
    setGroup('all');
    renderList();
    if (identifier === null) return;
    if (allGuides.some(guide => guide.identifier === identifier)) {
      selectGuide(identifier, false, true);
    } else if (statusEl) {
      statusEl.textContent = 'La ficha solicitada no está disponible en el catálogo publicado.';
    }
  };

  const loadCatalog = async (): Promise<void> => {
    try {
      const res = await fetch('/cauce/api/procedures', { headers: { Accept: 'application/json' } });
      if (!res.ok) throw new Error('procedures_error');
      const payload = await res.json() as { procedures: ServiceGuidance[] };
      if (!Array.isArray(payload?.procedures)) throw new Error('procedures_contract');
      allGuides = payload.procedures;
      renderPresets();

      openLinkedProcedure();
      window.addEventListener('hashchange', openLinkedProcedure);
      window.addEventListener('popstate', openLinkedProcedure);
    } catch {
      catalogEl.innerHTML = '<div class="cauce-state-box cauce-state-box--error" role="alert"><strong>No se pudo cargar el catálogo</strong><p>Intenta recargar la página en unos momentos.</p></div>';
    }
  };

  void loadCatalog();
}
