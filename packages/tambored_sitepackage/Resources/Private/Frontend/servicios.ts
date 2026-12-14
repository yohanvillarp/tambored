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

interface ProcedureGuideResponse {
  mode?: string;
  fallback?: boolean;
  proposal?: {
    identifier?: string;
    summary: string;
    disclaimer?: string;
    officialUrl?: string;
    blocks: AllowedBlock[];
  } | null;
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

function scoreGuide(guide: ServiceGuidance, rawQuery: string): number {
  const q = normalize(rawQuery);
  if (!q) return 0;
  const title = normalize(guide.heading);
  const hay = normalize([
    guide.heading,
    guide.disclaimer,
    guide.responsibleEntity || '',
    (guide.keywords || []).join(' '),
  ].join(' '));

  if (title === q) return 12;
  let score = title.includes(q) ? 8 : 0;
  const terms = q.split(/[^a-z0-9]+/).filter((t) => t.length > 2);
  for (const term of terms) {
    if (title.includes(term)) score += 3;
    else if (hay.includes(term)) score += 1;
  }
  return score;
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
    const permalink = `${window.location.origin}${window.location.pathname}#tramite-${encodeURIComponent(guide.identifier)}`;
    navigator.clipboard?.writeText(permalink).then(() => {
      copyBtn.textContent = 'Enlace copiado';
      window.setTimeout(() => { copyBtn.textContent = 'Copiar enlace a esta ficha'; }, 1800);
    }).catch(() => {
      window.location.hash = `tramite-${encodeURIComponent(guide.identifier)}`;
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
  let currentAssistNote = '';

  const setGroup = (group: GroupKey): void => {
    activeGroup = group;
    filterBtns.forEach((button) => {
      const active = button.dataset.srvFilter === group;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', String(active));
    });
  };

  const selectGuide = (id: string, updateHash = true, scrollMobile = false, assistNote = ''): void => {
    const found = allGuides.find((g) => g.identifier === id) || null;
    if (!found) return;
    selectedId = found.identifier;
    currentAssistNote = assistNote;
    if (updateHash) {
      history.replaceState(null, '', `#tramite-${encodeURIComponent(found.identifier)}`);
    }
    catalogEl.querySelectorAll<HTMLButtonElement>('[data-srv-item]').forEach((btn) => {
      const isSelected = btn.dataset.srvItem === selectedId;
      btn.classList.toggle('is-selected', isSelected);
      btn.setAttribute('aria-current', isSelected ? 'true' : 'false');
    });
    renderDetail(detailEl, found, currentAssistNote);
    if (scrollMobile && window.innerWidth < 960) {
      detailEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  };

  const renderList = (query = ''): ServiceGuidance[] => {
    const q = query.trim();
    const filtered = allGuides
      .filter((g) => activeGroup === 'all' || inferGroup(g) === activeGroup)
      .map((g) => ({ guide: g, score: q ? scoreGuide(g, q) : 1 }))
      .filter((entry) => !q || entry.score > 0)
      .sort((a, b) => b.score - a.score)
      .map((entry) => entry.guide);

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
        renderList('');
        selectGuide(guide.identifier, true, true, '');
        if (statusEl) statusEl.textContent = '';
      });
      presetsEl.appendChild(chip);
    });
  };

  const runUnifiedSearch = async (rawQuery: string): Promise<void> => {
    const q = rawQuery.trim();
    if (!q) {
      if (statusEl) statusEl.textContent = '';
      renderList('');
      return;
    }

    // 1. Conventional-first deterministic match
    const scored = allGuides
      .map((g) => ({ guide: g, score: scoreGuide(g, q) }))
      .filter((e) => e.score > 0)
      .sort((a, b) => b.score - a.score);

    const directOnly = Boolean(directToggle?.checked);
    const confident = scored.length > 0 && (scored[0].score >= 6 || (scored[0].score >= 3 && (scored.length === 1 || scored[0].score - scored[1].score >= 2)));

    if (confident || directOnly) {
      setGroup('all');
      renderList(q);
      if (scored.length > 0) {
        selectGuide(scored[0].guide.identifier, true, true, '');
        if (statusEl) statusEl.textContent = `${scored.length} ${scored.length === 1 ? 'ficha encontrada' : 'fichas encontradas'}.`;
      } else if (statusEl) {
        statusEl.textContent = 'No encontramos una ficha directa para esta consulta.';
      }
      return;
    }

    // 2. Semantic uncertainty -> ask backend procedure guide
    if (statusEl) statusEl.textContent = 'Buscando la guía más pertinente para tu consulta…';
    try {
      const res = await fetch('/cauce/api/procedures/guide', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ query: q }),
      });
      if (!res.ok) throw new Error('guide_error');
      const data = await res.json() as ProcedureGuideResponse;
      const matchedId = data.proposal?.identifier;
      if (!data.fallback && matchedId && allGuides.some((g) => g.identifier === matchedId)) {
        setGroup('all');
        renderList('');
        selectGuide(matchedId, true, true, `Sugerencia seleccionada para «${q}»`);
        if (statusEl) statusEl.textContent = 'Mostramos la ficha más pertinente para tu consulta.';
        return;
      }
      if (scored.length > 0) {
        setGroup('all');
        renderList(q);
        selectGuide(scored[0].guide.identifier, true, true, '');
        if (statusEl) statusEl.textContent = `${scored.length} ${scored.length === 1 ? 'coincidencia encontrada' : 'coincidencias encontradas'}.`;
      } else {
        if (statusEl) statusEl.textContent = 'No encontramos una ficha publicada que corresponda a esa consulta.';
      }
    } catch {
      if (statusEl) statusEl.textContent = 'No se pudo consultar la orientación asistida. Usa los filtros del catálogo.';
    }
  };

  filterBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      setGroup((btn.dataset.srvFilter as GroupKey) || 'all');
      renderList(queryInput?.value || '');
    });
  });

  // Live conventional filter on typing (zero AI calls)
  queryInput?.addEventListener('input', () => {
    renderList(queryInput.value);
    if (!queryInput.value.trim() && statusEl) statusEl.textContent = '';
  });

  searchForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    void runUnifiedSearch(queryInput?.value || '');
  });

  const loadCatalog = async (): Promise<void> => {
    try {
      const res = await fetch('/cauce/api/procedures', { headers: { Accept: 'application/json' } });
      if (!res.ok) throw new Error('procedures_error');
      const payload = await res.json() as { procedures: ServiceGuidance[] };
      if (!Array.isArray(payload?.procedures)) throw new Error('procedures_contract');
      allGuides = payload.procedures;
      renderPresets();

      const hashMatch = window.location.hash.match(/^#tramite-(.+)$/);
      const initialId = hashMatch ? decodeURIComponent(hashMatch[1]) : (allGuides[0]?.identifier || '');
      selectedId = initialId;
      renderList('');
      if (initialId) selectGuide(initialId, false, false, '');
    } catch {
      catalogEl.innerHTML = '<div class="cauce-state-box cauce-state-box--error" role="alert"><strong>No se pudo cargar el catálogo</strong><p>Intenta recargar la página en unos momentos.</p></div>';
    }
  };

  void loadCatalog();
}
