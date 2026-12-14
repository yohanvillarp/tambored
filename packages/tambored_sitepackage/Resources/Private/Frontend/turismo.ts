import { loadLeaflet } from './leaflet';
import { animateStageSwap, prefersReducedMotion } from './motion';

interface AttractionPhoto {
  url: string;
  alt: string;
  credit: string;
  creditUrl?: string;
  srcset?: string;
  width?: number;
  height?: number;
}

interface Attraction {
  id: string;
  name: string;
  tag: 'naturaleza' | 'cultura' | 'gastronomia' | string;
  slot: string;
  note: string;
  coords: [number, number] | null;
  visitDetails: string;
  officialUrl: string;
  reviewedOn: string;
  photos?: AttractionPhoto[];
  activities?: string;
  accessDetails?: string;
  documentedDuration?: string;
  durationMinutes?: number;
  accessType?: 'land' | 'boat' | 'unverified' | string;
  restrictions?: string;
}

interface SearchApiResult {
  id: string;
  attractionId?: string;
  title: string;
  text: string;
  url: string;
}

const TAG_LABELS: Record<string, string> = {
  naturaleza: 'Naturaleza y agua',
  cultura: 'Cultura y ciudad',
  gastronomia: 'Gastronomía y rutas',
};

const ACCESS_LABELS: Record<string, string> = {
  land: 'Acceso terrestre documentado',
  boat: 'Incluye navegación fluvial',
  unverified: 'Acceso por confirmar',
};

const DURATION_LABELS: Record<number, string> = {
  120: 'Hasta 2 horas',
  240: 'Medio día (hasta 4 h)',
  480: 'Jornada completa (hasta 8 h)',
};

const STOP_WORDS = new Set([
  'a', 'al', 'con', 'de', 'del', 'donde', 'el', 'en', 'es', 'ir', 'la', 'las', 'lo', 'los',
  'me', 'para', 'por', 'que', 'se', 'sin', 'sobre', 'un', 'una', 'unos', 'unas', 'y', 'hay',
  'puedo', 'ver', 'visitar', 'lugar', 'lugares', 'atractivo', 'atractivos', 'cerca',
]);

const SYNONYM_GROUPS: string[][] = [
  ['agua', 'lago', 'lagos', 'cocha', 'cochas', 'rio', 'rios', 'catarata', 'cataratas', 'caida', 'caidas', 'cascada', 'cascadas', 'aguajal', 'aguajales', 'quebrada', 'quebradas', 'humedal', 'playa', 'fluvial', 'navegacion', 'bote'],
  ['ave', 'aves', 'guacamayo', 'guacamayos', 'collpa', 'collpas', 'fauna', 'avistamiento', 'observacion', 'loro', 'loros', 'caiman', 'caimanes', 'lobo', 'nutria'],
  ['bosque', 'selva', 'reserva', 'parque', 'sendero', 'trocha', 'caminata', 'arbol', 'castana', 'naturaleza'],
  ['ciudad', 'urbano', 'puerto', 'maldonado', 'plaza', 'malecon', 'obelisco', 'mirador', 'museo', 'iglesia', 'cultura', 'paseo'],
  ['comida', 'gastronomia', 'mercado', 'alimentos', 'juane', 'pescado', 'cacao', 'frutas', 'culinaria'],
  ['comunidad', 'nativa', 'indigena', 'ese', 'eja', 'artesania', 'patrimonio', 'historia', 'festividad'],
  ['terrestre', 'tierra', 'carretera', 'caminando'],
];

const SYNONYM_MAP = new Map<string, Set<string>>();
for (const group of SYNONYM_GROUPS) {
  const set = new Set(group);
  for (const term of group) {
    const existing = SYNONYM_MAP.get(term);
    if (existing) {
      group.forEach((t) => existing.add(t));
    } else {
      SYNONYM_MAP.set(term, new Set(set));
    }
  }
}

function normalize(text: string): string {
  return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
}

function tokenize(text: string): string[] {
  return normalize(text)
    .replace(/[^a-z0-9\s]/g, ' ')
    .split(/\s+/)
    .filter((w) => w.length >= 2);
}

function queryTokens(query: string): string[] {
  const raw = tokenize(query);
  const meaningful = raw.filter((w) => !STOP_WORDS.has(w));
  return meaningful.length > 0 ? meaningful : raw;
}

function isMincetur(item: Attraction): boolean {
  return item.id.startsWith('mincetur-');
}

function extractLocationLabel(item: Attraction): string {
  const match = item.note.match(/\(([^)]+)\)/);
  if (match && match[1]) {
    return match[1]
      .split(',')
      .map((part) => part.trim())
      .map((part) => part.charAt(0).toUpperCase() + part.slice(1).toLowerCase())
      .join(', ');
  }
  return item.slot || 'Madre de Dios';
}

function cleanDescription(item: Attraction): string {
  if (!isMincetur(item)) return item.note;
  const parts: string[] = [];
  if (item.activities) parts.push(item.activities);
  const loc = extractLocationLabel(item);
  if (loc) parts.push(loc);
  return parts.length > 0 ? `${parts.join(' · ')}.` : item.note;
}

function durationLabel(item: Attraction): string {
  if (item.documentedDuration) return item.documentedDuration;
  if (item.durationMinutes && item.durationMinutes > 0) {
    return item.durationMinutes >= 60
      ? `~${Math.round((item.durationMinutes / 60) * 10) / 10} h documentadas`
      : `${item.durationMinutes} min documentados`;
  }
  return 'Duración por confirmar';
}

function photoOrientation(photo: AttractionPhoto): 'portrait' | 'panorama' | 'landscape' {
  const w = photo.width || 0;
  const h = photo.height || 0;
  if (w > 0 && h > 0) {
    if (h > w * 1.05) return 'portrait';
    if (w > h * 2.4) return 'panorama';
  }
  return 'landscape';
}

function scoreAttraction(item: Attraction, q: string, tokens: string[]): number {
  if (tokens.length === 0) return 1;
  const titleNorm = normalize(item.name);
  const qNorm = normalize(q);
  const titleTokens = new Set(tokenize(item.name));
  const bodyTokens = new Set(tokenize([
    item.name,
    item.tag,
    TAG_LABELS[item.tag] || '',
    item.slot,
    item.activities || '',
    item.note,
    item.accessDetails || '',
    item.visitDetails || '',
    item.accessType === 'land' ? 'terrestre tierra' : item.accessType === 'boat' ? 'fluvial bote rio navegacion' : '',
  ].join(' ')));

  let score = 0;
  let matchedCount = 0;

  if (qNorm.length >= 3 && titleNorm.includes(qNorm)) {
    score += 18;
  }

  for (const token of tokens) {
    if (titleTokens.has(token)) {
      score += 10;
      matchedCount += 1;
      continue;
    }
    if (bodyTokens.has(token)) {
      score += 6;
      matchedCount += 1;
      continue;
    }
    // Prefix match for stems >= 4 chars (e.g., "catarata" -> "cataratas", "observa" -> "observacion")
    let prefixHit = false;
    if (token.length >= 4) {
      for (const bt of bodyTokens) {
        if (bt.startsWith(token) || (bt.length >= 4 && token.startsWith(bt))) {
          score += titleTokens.has(bt) ? 8 : 4.5;
          matchedCount += 1;
          prefixHit = true;
          break;
        }
      }
    }
    if (prefixHit) continue;

    // Controlled territorial synonym expansion (scores lower than direct literal match)
    const syns = SYNONYM_MAP.get(token);
    if (syns) {
      let synScore = 0;
      for (const syn of syns) {
        if (titleTokens.has(syn)) {
          synScore = Math.max(synScore, 4.5);
        } else if (bodyTokens.has(syn)) {
          synScore = Math.max(synScore, 2.5);
        }
      }
      if (synScore > 0) {
        score += synScore;
        matchedCount += 1;
      }
    }
  }

  if (matchedCount === 0) return 0;
  // Require reasonable coverage on multi-word queries
  const coverage = matchedCount / tokens.length;
  if (tokens.length >= 2 && coverage < 0.5) return 0;
  // Slight editorial boost for photographed curated fichas on ties
  return score * coverage + (item.photos?.length ? 0.4 : 0);
}

export function initTurismoPortal(): void {
  const root = document.querySelector<HTMLElement>('[data-cauce-turismo]');
  const planner = document.querySelector<HTMLElement>('[data-tur-planner]');
  const searchHero = document.querySelector<HTMLElement>('[data-tur-search-hero]');
  if (!root && !planner) return;

  // Catalog DOM
  const showcaseEl = root?.querySelector<HTMLElement>('[data-tur-showcase]') || null;
  const directoryHead = root?.querySelector<HTMLElement>('[data-tur-directory-head]') || null;
  const directoryTitle = root?.querySelector<HTMLElement>('[data-tur-directory-title]') || null;
  const directoryCount = root?.querySelector<HTMLElement>('[data-tur-directory-count]') || null;
  const listEl = root?.querySelector<HTMLOListElement>('[data-tur-list]') || null;
  const catalogSummary = root?.querySelector<HTMLElement>('[data-tur-catalog-summary]') || null;
  const tablist = root?.querySelector<HTMLElement>('[data-tur-filters]') || null;
  const unconfirmedSection = root?.querySelector<HTMLElement>('[data-tur-unconfirmed]') || null;
  const unconfirmedTitle = root?.querySelector<HTMLElement>('[data-tur-unconfirmed-title]') || null;
  const unconfirmedNote = root?.querySelector<HTMLElement>('[data-tur-unconfirmed-note]') || null;
  const unconfirmedList = root?.querySelector<HTMLOListElement>('[data-tur-unconfirmed-list]') || null;
  const dropDurationBtn = root?.querySelector<HTMLButtonElement>('[data-tur-drop-duration]') || null;
  const detailDialog = root?.querySelector<HTMLDialogElement>('[data-tur-detail-dialog]') || null;
  const detailBody = root?.querySelector<HTMLElement>('[data-tur-detail-body]') || null;

  // Search Hero DOM
  const searchForm = searchHero?.querySelector<HTMLFormElement>('[data-resource-search="turismo"]') || null;
  const searchInput = searchForm?.querySelector<HTMLInputElement>('[data-tur-search-input]') || null;
  const searchClearBtn = searchForm?.querySelector<HTMLButtonElement>('[data-tur-search-clear]') || null;
  const searchStatus = searchHero?.querySelector<HTMLElement>('[data-resource-status]') || null;
  const searchResultsList = searchHero?.querySelector<HTMLOListElement>('[data-resource-results]') || null;
  const searchSubmitBtn = searchForm?.querySelector<HTMLButtonElement>('button[type="submit"]') || null;

  // Planner & Map DOM
  const routeTitle = planner?.querySelector<HTMLElement>('[data-tur-route-title]') || null;
  const routeDisclaimer = planner?.querySelector<HTMLElement>('[data-tur-route-disclaimer]') || null;
  const routeList = planner?.querySelector<HTMLOListElement>('[data-tur-route-list]') || null;
  const plannerUnconfirmed = planner?.querySelector<HTMLElement>('[data-tur-planner-unconfirmed]') || null;
  const clearItineraryBtn = planner?.querySelector<HTMLButtonElement>('[data-tur-clear]') || null;
  const mapStatusEl = planner?.querySelector<HTMLElement>('[data-tur-map-status]') || null;

  // Unified State
  let attractions: Attraction[] = [];
  let byId = new Map<string, Attraction>();
  let state = {
    query: '',
    category: 'all',
    durationMinutes: 0,
    landOnly: false,
    visibleLimit: 18,
    selectedId: null as string | null,
    showUnconfirmedOnMap: false,
    aiOverride: null as null | { ids: string[]; usedAi: boolean; query: string },
  };
  const pinnedIds = new Set<string>();
  let lastOpener: HTMLElement | null = null;
  let savedScrollY = 0;

  let map: any = null;
  let markerLayer: any = null;
  const markerById = new Map<string, any>();

  const hasActiveFilters = (): boolean =>
    Boolean(state.query.trim()) || state.category !== 'all' || state.durationMinutes > 0 || state.landOnly;

  const syncControls = (): void => {
    document.querySelectorAll<HTMLSelectElement>('[data-tur-sync="duration"]').forEach((el) => {
      el.value = String(state.durationMinutes);
    });
    document.querySelectorAll<HTMLSelectElement>('[data-tur-sync="category"]').forEach((el) => {
      el.value = state.category;
    });
    document.querySelectorAll<HTMLInputElement>('[data-tur-sync="landOnly"]').forEach((el) => {
      el.checked = state.landOnly;
    });
    tablist?.querySelectorAll<HTMLButtonElement>('[data-tur-filter]').forEach((btn) => {
      const active = (btn.dataset.turFilter || 'all') === state.category;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    if (searchInput && searchInput.value !== state.query) {
      searchInput.value = state.query;
    }
    if (searchClearBtn) {
      searchClearBtn.hidden = state.query.trim().length === 0;
    }
    const active = hasActiveFilters();
    document.querySelectorAll<HTMLButtonElement>('[data-tur-reset-all]').forEach((btn) => {
      btn.hidden = !active;
    });
  };

  const computeSets = () => {
    const q = state.query.trim();
    const tokens = queryTokens(q);

    // Base filter: category + landOnly (strictly verified 'land')
    let base = attractions.filter((item) => {
      if (state.category !== 'all' && item.tag !== state.category) return false;
      if (state.landOnly && item.accessType !== 'land') return false;
      return true;
    });

    // Apply search query (either AI override for exact submitted query, or deterministic scored match)
    let matched: Attraction[];
    if (q && state.aiOverride && state.aiOverride.query === q && state.aiOverride.ids.length > 0) {
      const order = new Map(state.aiOverride.ids.map((id, idx) => [id, idx]));
      matched = base
        .filter((item) => order.has(item.id))
        .sort((a, b) => (order.get(a.id) ?? 999) - (order.get(b.id) ?? 999));
    } else if (q) {
      const scored = base
        .map((item) => ({ item, score: scoreAttraction(item, q, tokens) }))
        .filter((entry) => entry.score > 0)
        .sort((a, b) => b.score - a.score);
      matched = scored.map((entry) => entry.item);
    } else {
      matched = [...base].sort((a, b) => {
        const photoDiff = (b.photos?.length ? 1 : 0) - (a.photos?.length ? 1 : 0);
        if (photoDiff !== 0) return photoDiff;
        const curatedDiff = (isMincetur(a) ? 0 : 1) - (isMincetur(b) ? 0 : 1);
        if (curatedDiff !== 0) return curatedDiff;
        const tamboA = normalize(a.slot || '').includes('tambopata') ? 1 : 0;
        const tamboB = normalize(b.slot || '').includes('tambopata') ? 1 : 0;
        return tamboB - tamboA;
      });
    }

    if (state.durationMinutes <= 0) {
      return {
        verified: matched,
        unconfirmed: [] as Attraction[],
        exceededCount: 0,
      };
    }

    const verified: Attraction[] = [];
    const unconfirmed: Attraction[] = [];
    let exceededCount = 0;

    for (const item of matched) {
      const mins = item.durationMinutes || 0;
      if (mins > 0 && mins <= state.durationMinutes) {
        verified.push(item);
      } else if (mins === 0) {
        unconfirmed.push(item);
      } else {
        exceededCount += 1;
      }
    }

    return { verified, unconfirmed, exceededCount };
  };

  const toggleItinerary = (id: string): void => {
    if (pinnedIds.has(id)) pinnedIds.delete(id);
    else pinnedIds.add(id);
    renderAll();
    if (state.selectedId === id && detailDialog?.open) {
      renderDetailSheet(byId.get(id)!);
    }
  };

  const buildActionButtons = (item: Attraction, compact = false): HTMLElement => {
    const actions = document.createElement('div');
    actions.className = compact ? 'tur-actions tur-actions--compact' : 'tur-actions';

    const openBtn = document.createElement('button');
    openBtn.type = 'button';
    openBtn.className = 'tur-btn tur-btn--detail';
    openBtn.textContent = 'Ver ficha';
    openBtn.addEventListener('click', (e) => {
      openDetail(item.id, e.currentTarget as HTMLElement);
    });
    actions.appendChild(openBtn);

    const isPinned = pinnedIds.has(item.id);
    const pinBtn = document.createElement('button');
    pinBtn.type = 'button';
    pinBtn.className = isPinned ? 'tur-btn tur-btn--itinerary is-active' : 'tur-btn tur-btn--itinerary';
    pinBtn.setAttribute('aria-pressed', isPinned ? 'true' : 'false');
    pinBtn.textContent = isPinned ? 'Quitar del itinerario' : 'Añadir al itinerario';
    pinBtn.addEventListener('click', () => toggleItinerary(item.id));
    actions.appendChild(pinBtn);

    if (item.coords && planner) {
      const mapBtn = document.createElement('button');
      mapBtn.type = 'button';
      mapBtn.className = 'tur-btn tur-btn--map';
      mapBtn.textContent = 'Mapa';
      mapBtn.setAttribute('aria-label', `Ubicar ${item.name} en el mapa`);
      mapBtn.addEventListener('click', () => {
        if (detailDialog?.open) closeDetail(false);
        void focusOnMap(item);
      });
      actions.appendChild(mapBtn);
    }

    return actions;
  };

  const buildFactsStrip = (item: Attraction): HTMLElement => {
    const strip = document.createElement('div');
    strip.className = 'tur-facts';

    const origin = document.createElement('span');
    origin.className = isMincetur(item) ? 'tur-pill tur-pill--mincetur' : 'tur-pill tur-pill--curated';
    origin.textContent = isMincetur(item) ? 'MINCETUR' : 'Ficha curada';
    strip.appendChild(origin);

    const cat = document.createElement('span');
    cat.className = 'tur-pill';
    cat.textContent = TAG_LABELS[item.tag] || item.tag;
    strip.appendChild(cat);

    if (item.accessType === 'land' || item.accessType === 'boat') {
      const acc = document.createElement('span');
      acc.className = item.accessType === 'land' ? 'tur-pill tur-pill--land' : 'tur-pill';
      acc.textContent = item.accessType === 'land' ? 'Terrestre' : 'Con navegación';
      strip.appendChild(acc);
    }

    if (item.documentedDuration || (item.durationMinutes && item.durationMinutes > 0)) {
      const dur = document.createElement('span');
      dur.className = 'tur-pill tur-pill--duration';
      dur.textContent = durationLabel(item);
      strip.appendChild(dur);
    }

    return strip;
  };

  const renderDetailSheet = (item: Attraction): void => {
    if (!detailBody) return;
    detailBody.innerHTML = '';

    const topBar = document.createElement('div');
    topBar.className = 'tur-detail__top';

    const backBtn = document.createElement('button');
    backBtn.type = 'button';
    backBtn.className = 'tur-detail__back';
    backBtn.textContent = '← Volver a los resultados';
    backBtn.addEventListener('click', () => closeDetail(true));

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'tur-detail__close';
    closeBtn.setAttribute('aria-label', 'Cerrar ficha');
    closeBtn.innerHTML = '&times;';
    closeBtn.addEventListener('click', () => closeDetail(true));

    topBar.append(backBtn, closeBtn);
    detailBody.appendChild(topBar);

    const photo = item.photos?.[0];
    if (photo?.url) {
      const orient = photoOrientation(photo);
      const fig = document.createElement('figure');
      fig.className = `tur-detail__media tur-detail__media--${orient}`;
      const img = document.createElement('img');
      img.src = photo.url;
      if (photo.srcset) {
        img.srcset = photo.srcset;
        img.sizes = '(max-width: 720px) 100vw, 720px';
      }
      if (photo.width && photo.height) {
        img.width = photo.width;
        img.height = photo.height;
      }
      img.alt = photo.alt || item.name;
      img.decoding = 'async';
      fig.appendChild(img);
      if (photo.credit) {
        const cap = document.createElement('figcaption');
        if (photo.creditUrl) {
          const a = document.createElement('a');
          a.href = photo.creditUrl;
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
          a.textContent = photo.credit;
          cap.appendChild(a);
        } else {
          cap.textContent = photo.credit;
        }
        fig.appendChild(cap);
      }
      detailBody.appendChild(fig);
    }

    const content = document.createElement('div');
    content.className = 'tur-detail__content';

    content.appendChild(buildFactsStrip(item));

    const title = document.createElement('h2');
    title.id = 'tur-detail-title';
    title.className = 'tur-detail__title';
    title.textContent = item.name;
    content.appendChild(title);

    const desc = document.createElement('p');
    desc.className = 'tur-detail__lead';
    desc.textContent = item.note;
    content.appendChild(desc);

    const actionsRow = document.createElement('div');
    actionsRow.className = 'tur-detail__actions';

    const isPinned = pinnedIds.has(item.id);
    const pinBtn = document.createElement('button');
    pinBtn.type = 'button';
    pinBtn.className = isPinned ? 'tur-btn tur-btn--itinerary is-active' : 'tur-btn tur-btn--itinerary';
    pinBtn.setAttribute('aria-pressed', isPinned ? 'true' : 'false');
    pinBtn.textContent = isPinned ? 'Quitar del itinerario' : 'Añadir al itinerario';
    pinBtn.addEventListener('click', () => toggleItinerary(item.id));
    actionsRow.appendChild(pinBtn);

    if (item.coords && planner) {
      const mapBtn = document.createElement('button');
      mapBtn.type = 'button';
      mapBtn.className = 'tur-btn tur-btn--map';
      mapBtn.textContent = 'Ver en el mapa';
      mapBtn.addEventListener('click', () => {
        closeDetail(false);
        void focusOnMap(item);
      });
      actionsRow.appendChild(mapBtn);
    }

    const copyBtn = document.createElement('button');
    copyBtn.type = 'button';
    copyBtn.className = 'tur-btn tur-btn--ghost';
    copyBtn.textContent = 'Copiar enlace';
    copyBtn.addEventListener('click', async () => {
      const shareUrl = new URL(window.location.href);
      shareUrl.searchParams.set('atractivo', item.id);
      shareUrl.hash = '';
      try {
        await navigator.clipboard.writeText(shareUrl.href);
        copyBtn.textContent = 'Enlace copiado';
        setTimeout(() => { copyBtn.textContent = 'Copiar enlace'; }, 2000);
      } catch {
        copyBtn.textContent = 'Copia desde la barra';
      }
    });
    actionsRow.appendChild(copyBtn);
    content.appendChild(actionsRow);

    const dl = document.createElement('dl');
    dl.className = 'tur-detail__dl';
    const addMeta = (label: string, value?: string) => {
      if (!value) return;
      const box = document.createElement('div');
      const dt = document.createElement('dt');
      dt.textContent = label;
      const dd = document.createElement('dd');
      dd.textContent = value;
      box.append(dt, dd);
      dl.appendChild(box);
    };

    addMeta('Procedencia', isMincetur(item) ? 'Inventario Nacional de Recursos Turísticos (MINCETUR)' : 'Ficha territorial curada por Cauce');
    addMeta('Ubicación / sector', extractLocationLabel(item));
    addMeta('Acceso', item.accessDetails || ACCESS_LABELS[item.accessType || 'unverified']);
    addMeta('Duración de visita', durationLabel(item));
    if (item.slot && !isMincetur(item)) addMeta('Franja o sector', item.slot);
    addMeta('Actividades o clasificación', item.activities);
    addMeta('Condiciones de visita', item.visitDetails);
    addMeta('Restricciones', item.restrictions);
    if (item.coords) {
      addMeta('Coordenadas referenciales', `${item.coords[0].toFixed(5)}, ${item.coords[1].toFixed(5)}`);
    }
    addMeta('Última revisión', item.reviewedOn);
    content.appendChild(dl);

    if (item.officialUrl?.startsWith('https://')) {
      const footer = document.createElement('div');
      footer.className = 'tur-detail__source';
      const link = document.createElement('a');
      link.href = item.officialUrl;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.className = 'ed-text-link';
      link.textContent = isMincetur(item) ? 'Abrir ficha oficial en MINCETUR ↗' : 'Consultar fuente oficial ↗';
      footer.appendChild(link);
      content.appendChild(footer);
    }

    detailBody.appendChild(content);
  };

  const openDetail = (id: string, opener?: HTMLElement | null, updateHistory = true): void => {
    const item = byId.get(id);
    if (!item || !detailDialog) return;
    lastOpener = opener ?? (document.activeElement instanceof HTMLElement ? document.activeElement : null);
    savedScrollY = window.scrollY;
    state.selectedId = id;
    renderDetailSheet(item);

    if (updateHistory) {
      const next = new URL(window.location.href);
      next.searchParams.set('atractivo', id);
      next.hash = '';
      window.history.pushState({ atractivo: id }, '', next.href);
    }

    if (!detailDialog.open) {
      detailDialog.showModal();
    }
    detailBody?.scrollTo({ top: 0 });
    detailDialog.querySelector<HTMLElement>('.tur-detail__back')?.focus();
  };

  const closeDetail = (restoreScrollAndFocus = true, updateHistory = true): void => {
    state.selectedId = null;
    if (detailDialog?.open) {
      detailDialog.close();
    }
    if (updateHistory) {
      const next = new URL(window.location.href);
      if (next.searchParams.has('atractivo') || next.hash.startsWith('#atractivo-')) {
        next.searchParams.delete('atractivo');
        if (next.hash.startsWith('#atractivo-')) next.hash = '';
        window.history.replaceState({}, '', next.href);
      }
    }
    if (restoreScrollAndFocus) {
      window.scrollTo({ top: savedScrollY });
      if (lastOpener?.isConnected) {
        lastOpener.focus();
      }
    }
    lastOpener = null;
  };

  detailDialog?.addEventListener('click', (event) => {
    if (event.target === detailDialog) closeDetail(true);
  });
  detailDialog?.addEventListener('cancel', (event) => {
    event.preventDefault();
    closeDetail(true);
  });

  const renderSearchResults = (verified: Attraction[], unconfirmed: Attraction[]): void => {
    if (!searchResultsList || !searchStatus) return;
    const q = state.query.trim();
    if (!q) {
      searchStatus.replaceChildren();
      searchResultsList.replaceChildren();
      return;
    }

    const total = verified.length;
    searchStatus.replaceChildren();

    if (total === 0) {
      if (state.durationMinutes > 0 && unconfirmed.length > 0) {
        searchStatus.textContent = `No hay coincidencias con duración verificada para «${q}» en ${DURATION_LABELS[state.durationMinutes] || 'ese tiempo'}, pero existen ${unconfirmed.length} atractivos con duración por confirmar.`;
      } else if (state.landOnly) {
        searchStatus.textContent = `Sin coincidencias para «${q}» con acceso terrestre documentado. Prueba quitando ese filtro o revisa el catálogo.`;
      } else {
        searchStatus.textContent = `No encontramos atractivos publicados para «${q}». Prueba con términos como agua, cataratas, collpa, aves o Puerto Maldonado.`;
      }
      searchResultsList.replaceChildren();
      return;
    }

    const countSpan = document.createElement('span');
    countSpan.textContent = `${total} ${total === 1 ? 'atractivo encontrado' : 'atractivos encontrados'} para «${q}»`;
    const badge = document.createElement('span');
    const usedAi = Boolean(state.aiOverride && state.aiOverride.query === q && state.aiOverride.usedAi);
    badge.className = usedAi ? 'cauce-ai-badge cauce-ai-badge--live' : 'cauce-ai-badge cauce-ai-badge--direct';
    badge.textContent = usedAi ? 'Selección asistida' : 'Búsqueda directa';
    searchStatus.append(countSpan, badge);

    const preview = verified.slice(0, 8);
    searchResultsList.replaceChildren(...preview.map((item) => {
      const li = document.createElement('li');
      const photo = item.photos?.[0];
      li.className = photo?.url ? 'tur-search-card tur-search-card--media' : 'tur-search-card';

      if (photo?.url) {
        const media = document.createElement('div');
        media.className = 'tur-search-card__media';
        const img = document.createElement('img');
        img.src = photo.url;
        img.alt = photo.alt || item.name;
        img.loading = 'lazy';
        img.decoding = 'async';
        if (photo.width && photo.height) {
          img.width = photo.width;
          img.height = photo.height;
        }
        media.appendChild(img);
        li.appendChild(media);
      }

      const body = document.createElement('div');
      body.className = 'tur-search-card__body';
      body.appendChild(buildFactsStrip(item));

      const titleBtn = document.createElement('a');
      titleBtn.className = 'tur-search-card__title';
      const href = new URL(window.location.href);
      href.searchParams.set('atractivo', item.id);
      href.hash = '';
      titleBtn.href = href.href;
      titleBtn.textContent = item.name;
      titleBtn.addEventListener('click', (e) => {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        openDetail(item.id, titleBtn);
      });

      const desc = document.createElement('p');
      desc.className = 'tur-search-card__desc';
      desc.textContent = cleanDescription(item);

      body.append(titleBtn, desc, buildActionButtons(item, true));
      li.appendChild(body);
      return li;
    }));
  };

  const renderCompactCard = (item: Attraction, muted = false): HTMLLIElement => {
    const li = document.createElement('li');
    li.className = muted ? 'tur-compact-card tur-compact-card--muted' : 'tur-compact-card';
    li.id = `atractivo-${item.id}`;

    li.appendChild(buildFactsStrip(item));

    const h4 = document.createElement('h4');
    const a = document.createElement('a');
    const href = new URL(window.location.href);
    href.searchParams.set('atractivo', item.id);
    href.hash = '';
    a.href = href.href;
    a.textContent = item.name;
    a.addEventListener('click', (e) => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      e.preventDefault();
      openDetail(item.id, a);
    });
    h4.appendChild(a);

    const p = document.createElement('p');
    p.textContent = cleanDescription(item);

    li.append(h4, p, buildActionButtons(item, true));
    return li;
  };

  const renderEditorialPhotoCard = (item: Attraction, isLead: boolean): HTMLElement => {
    const photo = item.photos![0];
    const orient = photoOrientation(photo);
    const article = document.createElement('article');
    article.id = `atractivo-${item.id}`;
    article.className = isLead
      ? 'tur-feature-lead'
      : `tur-photo-card tur-photo-card--${orient}`;

    const fig = document.createElement('figure');
    fig.className = 'tur-photo-card__media';
    const img = document.createElement('img');
    img.src = photo.url;
    if (photo.srcset) {
      img.srcset = photo.srcset;
      img.sizes = isLead ? '(max-width: 860px) 100vw, 640px' : '(max-width: 860px) 100vw, 420px';
    }
    if (photo.width && photo.height) {
      img.width = photo.width;
      img.height = photo.height;
    }
    img.alt = photo.alt || item.name;
    img.loading = isLead ? 'eager' : 'lazy';
    img.decoding = 'async';
    fig.appendChild(img);
    if (photo.credit) {
      const cap = document.createElement('figcaption');
      cap.textContent = photo.credit;
      fig.appendChild(cap);
    }

    const body = document.createElement('div');
    body.className = 'tur-photo-card__body';
    body.appendChild(buildFactsStrip(item));

    const h3 = document.createElement('h3');
    const a = document.createElement('a');
    const href = new URL(window.location.href);
    href.searchParams.set('atractivo', item.id);
    href.hash = '';
    a.href = href.href;
    a.textContent = item.name;
    a.addEventListener('click', (e) => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      e.preventDefault();
      openDetail(item.id, a);
    });
    h3.appendChild(a);

    const p = document.createElement('p');
    p.textContent = item.note;

    const metaLine = document.createElement('p');
    metaLine.className = 'tur-photo-card__sub';
    metaLine.textContent = [item.accessDetails || ACCESS_LABELS[item.accessType || 'unverified'], durationLabel(item)]
      .filter(Boolean)
      .join(' · ');

    body.append(h3, p, metaLine, buildActionButtons(item, false));
    article.append(fig, body);
    return article;
  };

  const renderCatalog = (verified: Attraction[], unconfirmed: Attraction[]): void => {
    if (!listEl) return;

    const withPhotos = verified.filter((a) => a.photos && a.photos.length > 0);
    const withoutPhotos = verified.filter((a) => !a.photos || a.photos.length === 0);

    if (catalogSummary) {
      const parts: string[] = [];
      if (state.durationMinutes > 0) {
        parts.push(`${verified.length} con duración verificada (${DURATION_LABELS[state.durationMinutes]})`);
        if (unconfirmed.length > 0) parts.push(`${unconfirmed.length} con duración por confirmar`);
      } else {
        parts.push(`${verified.length} ${verified.length === 1 ? 'atractivo publicado' : 'atractivos publicados'}`);
        if (withPhotos.length > 0) parts.push(`${withPhotos.length} con fotografía documental`);
      }
      if (state.landOnly) parts.push('solo accesos terrestres documentados');
      catalogSummary.textContent = parts.join(' · ');
    }

    // Editorial photography showcase
    if (showcaseEl) {
      if (withPhotos.length > 0) {
        showcaseEl.hidden = false;
        showcaseEl.replaceChildren();
        const [lead, ...rest] = withPhotos;
        showcaseEl.appendChild(renderEditorialPhotoCard(lead, true));
        if (rest.length > 0) {
          const mosaic = document.createElement('div');
          mosaic.className = 'tur-photo-mosaic';
          rest.forEach((item) => mosaic.appendChild(renderEditorialPhotoCard(item, false)));
          showcaseEl.appendChild(mosaic);
        }
      } else {
        showcaseEl.hidden = true;
        showcaseEl.replaceChildren();
      }
    }

    // Compact directory (items without photos)
    listEl.replaceChildren();
    if (verified.length === 0) {
      if (directoryHead) directoryHead.hidden = true;
      const li = document.createElement('li');
      li.className = 'cauce-state-box cauce-state-box--empty';
      const strong = document.createElement('strong');
      const p = document.createElement('p');
      if (state.durationMinutes > 0 && unconfirmed.length > 0) {
        strong.textContent = 'Sin atractivos con duración verificada para este intervalo';
        p.textContent = 'Las fichas actuales aún no registran una duración de visita confirmada. Puedes revisar los lugares con duración por confirmar más abajo o quitar el límite de tiempo.';
      } else if (state.landOnly) {
        strong.textContent = 'Sin coincidencias con acceso terrestre documentado';
        p.textContent = 'Solo se incluyen lugares cuyo acceso terrestre está verificado en ficha (los registros sin confirmar no se asumen como terrestres).';
      } else {
        strong.textContent = 'Sin atractivos coincidentes';
        p.textContent = 'Prueba con otro término o limpia los filtros activos.';
      }
      li.append(strong, p);
      listEl.appendChild(li);
    } else if (withoutPhotos.length > 0) {
      if (directoryHead) directoryHead.hidden = false;
      if (directoryTitle) {
        directoryTitle.textContent = withPhotos.length > 0
          ? 'Más lugares y referencias oficiales MINCETUR'
          : 'Atractivos coincidentes';
      }
      if (directoryCount) {
        directoryCount.textContent = `${withoutPhotos.length} ${withoutPhotos.length === 1 ? 'ficha' : 'fichas'}`;
      }
      const slice = withoutPhotos.slice(0, state.visibleLimit);
      slice.forEach((item) => listEl.appendChild(renderCompactCard(item)));
      if (withoutPhotos.length > slice.length) {
        const pager = document.createElement('li');
        pager.className = 'tur-pager';
        const info = document.createElement('span');
        info.textContent = `Mostrando ${slice.length} de ${withoutPhotos.length} referencias`;
        const moreBtn = document.createElement('button');
        moreBtn.type = 'button';
        moreBtn.className = 'cta cta--outline';
        moreBtn.textContent = 'Mostrar más atractivos';
        moreBtn.addEventListener('click', () => {
          state.visibleLimit += 18;
          renderCatalog(verified, unconfirmed);
        });
        pager.append(info, moreBtn);
        listEl.appendChild(pager);
      }
    } else if (directoryHead) {
      directoryHead.hidden = true;
    }

    // Separated "Duración por confirmar" section
    if (unconfirmedSection && unconfirmedList) {
      if (state.durationMinutes > 0 && unconfirmed.length > 0) {
        unconfirmedSection.hidden = false;
        if (unconfirmedTitle) {
          unconfirmedTitle.textContent = `Duración por confirmar (${unconfirmed.length})`;
        }
        if (unconfirmedNote) {
          unconfirmedNote.textContent = `Estos lugares coinciden con tus demás criterios, pero no se cuentan como compatibles con «${DURATION_LABELS[state.durationMinutes]}» porque su duración de visita aún no está verificada en ficha.`;
        }
        unconfirmedList.replaceChildren(...unconfirmed.slice(0, 12).map((item) => renderCompactCard(item, true)));
      } else {
        unconfirmedSection.hidden = true;
        unconfirmedList.replaceChildren();
      }
    }

    animateStageSwap(listEl);
  };

  // Pure-JS zoom-aware clustering for Leaflet (no external unpinned plugin needed)
  const renderMapMarkers = (pinned: Attraction[], verified: Attraction[], unconfirmed: Attraction[]): void => {
    if (!map || !markerLayer) return;
    markerLayer.clearLayers();
    markerById.clear();

    const pinnedSet = new Set(pinned.map((a) => a.id));
    const verifiedSet = new Set(verified.map((a) => a.id));

    // Decide what appears on map honestly:
    // 1. Always show pinned itinerary stops (with coordinates)
    // 2. Show verified matches
    // 3. Only show unconfirmed when duration filter is NOT active OR user explicitly opted in
    const mapPool = new Map<string, { item: Attraction; kind: 'pinned' | 'matched' | 'unconfirmed' }>();
    for (const item of verified) {
      if (item.coords) mapPool.set(item.id, { item, kind: pinnedSet.has(item.id) ? 'pinned' : 'matched' });
    }
    if (state.durationMinutes > 0 && state.showUnconfirmedOnMap) {
      for (const item of unconfirmed) {
        if (item.coords && !mapPool.has(item.id)) {
          mapPool.set(item.id, { item, kind: pinnedSet.has(item.id) ? 'pinned' : 'unconfirmed' });
        }
      }
    }
    for (const item of pinned) {
      if (item.coords) mapPool.set(item.id, { item, kind: 'pinned' });
    }

    const entries = [...mapPool.values()];
    const zoom = map.getZoom();
    const shouldCluster = entries.length > 14 && zoom < 12;

    const makeIcon = (kind: 'pinned' | 'matched' | 'unconfirmed', label?: string) =>
      window.L.divIcon({
        className: `tur-pin tur-pin--${kind}`,
        html: `<span>${label ?? ''}</span>`,
        iconSize: kind === 'unconfirmed' ? [16, 16] : [26, 26],
        iconAnchor: kind === 'unconfirmed' ? [8, 8] : [13, 13],
      });

    const buildPopup = (item: Attraction, kind: 'pinned' | 'matched' | 'unconfirmed') => {
      const wrap = document.createElement('div');
      wrap.className = 'tur-map-popup';
      const title = document.createElement('strong');
      title.textContent = item.name;
      const meta = document.createElement('p');
      meta.textContent = [
        TAG_LABELS[item.tag] || item.tag,
        kind === 'unconfirmed' ? 'Duración por confirmar' : durationLabel(item),
      ].join(' · ');
      const btnRow = document.createElement('div');
      btnRow.className = 'tur-map-popup__actions';
      const openBtn = document.createElement('button');
      openBtn.type = 'button';
      openBtn.className = 'tur-btn tur-btn--detail';
      openBtn.textContent = 'Ver ficha';
      openBtn.addEventListener('click', () => openDetail(item.id));
      const pinBtn = document.createElement('button');
      pinBtn.type = 'button';
      pinBtn.className = pinnedSet.has(item.id) ? 'tur-btn tur-btn--itinerary is-active' : 'tur-btn tur-btn--itinerary';
      pinBtn.textContent = pinnedSet.has(item.id) ? 'Quitar' : '+ Itinerario';
      pinBtn.addEventListener('click', () => toggleItinerary(item.id));
      btnRow.append(openBtn, pinBtn);
      wrap.append(title, meta, btnRow);
      return wrap;
    };

    const pinnedOrder = new Map(pinned.map((item, idx) => [item.id, String(idx + 1)]));

    if (!shouldCluster) {
      for (const { item, kind } of entries) {
        const marker = window.L.marker(item.coords, {
          icon: makeIcon(kind, kind === 'pinned' ? pinnedOrder.get(item.id) : ''),
          title: item.name,
        }).bindPopup(buildPopup(item, kind)).addTo(markerLayer);
        markerById.set(item.id, marker);
      }
    } else {
      // Grid clustering in pixel-like degree buckets based on current zoom
      const cell = zoom <= 8 ? 0.35 : zoom <= 9 ? 0.2 : zoom <= 10 ? 0.11 : 0.055;
      const buckets = new Map<string, Array<{ item: Attraction; kind: 'pinned' | 'matched' | 'unconfirmed' }>>();
      for (const entry of entries) {
        if (entry.kind === 'pinned') {
          // Never hide user's pinned itinerary stops inside a cluster
          const marker = window.L.marker(entry.item.coords, {
            icon: makeIcon('pinned', pinnedOrder.get(entry.item.id)),
            title: entry.item.name,
            zIndexOffset: 500,
          }).bindPopup(buildPopup(entry.item, 'pinned')).addTo(markerLayer);
          markerById.set(entry.item.id, marker);
          continue;
        }
        const [lat, lng] = entry.item.coords!;
        const key = `${Math.floor(lat / cell)}:${Math.floor(lng / cell)}`;
        const bucket = buckets.get(key) || [];
        bucket.push(entry);
        buckets.set(key, bucket);
      }
      for (const bucket of buckets.values()) {
        if (bucket.length === 1) {
          const { item, kind } = bucket[0];
          const marker = window.L.marker(item.coords, {
            icon: makeIcon(kind),
            title: item.name,
          }).bindPopup(buildPopup(item, kind)).addTo(markerLayer);
          markerById.set(item.id, marker);
        } else {
          const avgLat = bucket.reduce((s, e) => s + e.item.coords![0], 0) / bucket.length;
          const avgLng = bucket.reduce((s, e) => s + e.item.coords![1], 0) / bucket.length;
          const clusterIcon = window.L.divIcon({
            className: 'tur-pin tur-pin--cluster',
            html: `<span>${bucket.length}</span>`,
            iconSize: [34, 34],
            iconAnchor: [17, 17],
          });
          const clusterMarker = window.L.marker([avgLat, avgLng], {
            icon: clusterIcon,
            title: `Grupo de ${bucket.length} atractivos; pulsa para acercar`,
          }).addTo(markerLayer);
          clusterMarker.on('click', () => {
            const bounds = bucket.map((e) => e.item.coords!);
            map.fitBounds(bounds, { padding: [48, 48], maxZoom: 13, animate: !prefersReducedMotion() });
          });
        }
      }
    }

    if (mapStatusEl) {
      if (entries.length === 0) {
        mapStatusEl.textContent = state.durationMinutes > 0
          ? '0 atractivos con duración verificada en el mapa para este intervalo.'
          : 'Sin ubicaciones coincidentes con los filtros actuales.';
      } else {
        const parts: string[] = [];
        const matchedCount = entries.filter((e) => verifiedSet.has(e.item.id)).length;
        if (pinned.length > 0) parts.push(`${pinned.length} en tu itinerario`);
        if (matchedCount > 0) parts.push(`${matchedCount} ${matchedCount === 1 ? 'coincidencia' : 'coincidencias'} en el mapa`);
        if (state.durationMinutes > 0 && state.showUnconfirmedOnMap) {
          const uncCount = entries.filter((e) => e.kind === 'unconfirmed').length;
          if (uncCount > 0) parts.push(`${uncCount} con duración por confirmar`);
        }
        mapStatusEl.textContent = parts.join(' · ') || `${entries.length} ubicaciones en el mapa`;
      }
    }
  };

  const fitMapToEntries = (pinned: Attraction[], verified: Attraction[], unconfirmed: Attraction[]): void => {
    if (!map) return;
    const coords: Array<[number, number]> = [];
    const source = pinned.length > 0
      ? pinned
      : verified.length > 0
        ? verified
        : (state.showUnconfirmedOnMap ? unconfirmed : []);
    source.forEach((item) => {
      if (item.coords) coords.push(item.coords);
    });
    const animate = !prefersReducedMotion();
    if (coords.length > 1) {
      map.fitBounds(coords, { padding: [40, 40], maxZoom: 13, animate });
    } else if (coords.length === 1) {
      map.setView(coords[0], 13, { animate });
    } else {
      map.setView([-12.64, -69.17], 9, { animate });
    }
  };

  const renderPlanner = (verified: Attraction[], unconfirmed: Attraction[], refitMap = false): void => {
    if (!routeList || !routeTitle) return;

    const pinned = attractions.filter((a) => pinnedIds.has(a.id));
    const showingItinerary = pinned.length > 0;
    const active = showingItinerary ? pinned : verified.slice(0, 6);

    if (clearItineraryBtn) clearItineraryBtn.hidden = !showingItinerary;
    if (routeDisclaimer) routeDisclaimer.hidden = !showingItinerary;

    const totalMins = active.reduce((sum, a) => sum + (a.durationMinutes || 0), 0);
    const durSuffix = totalMins > 0 ? ` · ~${Math.round((totalMins / 60) * 10) / 10} h documentadas` : '';
    routeTitle.textContent = showingItinerary
      ? `Tu itinerario (${pinned.length})${durSuffix}`
      : `Coincidencias verificadas (${verified.length})${durSuffix}`;

    routeList.replaceChildren();
    if (active.length === 0) {
      const li = document.createElement('li');
      li.className = 'cauce-state-box cauce-state-box--empty';
      const strong = document.createElement('strong');
      const p = document.createElement('p');
      if (state.durationMinutes > 0 && unconfirmed.length > 0) {
        strong.textContent = '0 recomendaciones con duración verificada';
        p.textContent = `Ninguna ficha compatible registra una duración confirmada dentro de «${DURATION_LABELS[state.durationMinutes]}».`;
      } else if (state.landOnly) {
        strong.textContent = 'Sin coincidencias terrestres verificadas';
        p.textContent = 'Prueba ampliando la categoría o quitando el filtro de acceso terrestre.';
      } else {
        strong.textContent = 'Sin coincidencias';
        p.textContent = 'Ajusta tus filtros o limpia la búsqueda para explorar los atractivos publicados.';
      }
      li.append(strong, p);
      routeList.appendChild(li);
    } else {
      active.forEach((item, idx) => {
        const li = document.createElement('li');
        li.className = 'tur-route-item';

        if (showingItinerary) {
          const num = document.createElement('span');
          num.className = 'tur-route-item__num';
          num.textContent = String(idx + 1).padStart(2, '0');
          li.appendChild(num);
        }

        const info = document.createElement('div');
        info.className = 'tur-route-item__info';
        const link = document.createElement('a');
        const href = new URL(window.location.href);
        href.searchParams.set('atractivo', item.id);
        href.hash = '';
        link.href = href.href;
        link.textContent = item.name;
        link.addEventListener('click', (e) => {
          if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
          e.preventDefault();
          openDetail(item.id, link);
        });
        const meta = document.createElement('small');
        meta.textContent = [
          TAG_LABELS[item.tag] || item.tag,
          item.accessType === 'land' ? 'Terrestre' : item.accessType === 'boat' ? 'Fluvial' : 'Acceso por confirmar',
          durationLabel(item),
        ].join(' · ');
        info.append(link, meta);

        const rowActions = document.createElement('div');
        rowActions.className = 'tur-route-item__actions';

        if (item.coords && planner) {
          const locBtn = document.createElement('button');
          locBtn.type = 'button';
          locBtn.className = 'tur-btn tur-btn--map';
          locBtn.textContent = 'Mapa';
          locBtn.addEventListener('click', () => { void focusOnMap(item); });
          rowActions.appendChild(locBtn);
        }

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = pinnedIds.has(item.id) ? 'tur-btn tur-btn--ghost' : 'tur-btn tur-btn--itinerary';
        toggleBtn.textContent = pinnedIds.has(item.id) ? 'Quitar' : '+ Añadir';
        toggleBtn.setAttribute('aria-label', pinnedIds.has(item.id) ? `Quitar ${item.name} del itinerario` : `Añadir ${item.name} al itinerario`);
        toggleBtn.addEventListener('click', () => toggleItinerary(item.id));
        rowActions.appendChild(toggleBtn);

        li.append(info, rowActions);
        routeList.appendChild(li);
      });
    }

    // Honest unconfirmed notice inside planner panel
    if (plannerUnconfirmed) {
      if (state.durationMinutes > 0 && unconfirmed.length > 0) {
        plannerUnconfirmed.hidden = false;
        plannerUnconfirmed.replaceChildren();
        const note = document.createElement('p');
        note.textContent = `Hay ${unconfirmed.length} atractivos compatibles con tu experiencia cuya duración aún está por confirmar.`;
        const btnGroup = document.createElement('div');
        btnGroup.className = 'tur-route-unconfirmed__actions';

        const toggleMapBtn = document.createElement('button');
        toggleMapBtn.type = 'button';
        toggleMapBtn.className = 'tur-btn tur-btn--ghost';
        toggleMapBtn.textContent = state.showUnconfirmedOnMap
          ? 'Ocultar sin duración en el mapa'
          : 'Mostrar en el mapa como «Por confirmar»';
        toggleMapBtn.addEventListener('click', () => {
          state.showUnconfirmedOnMap = !state.showUnconfirmedOnMap;
          renderAll(true);
        });

        const clearDurBtn = document.createElement('button');
        clearDurBtn.type = 'button';
        clearDurBtn.className = 'tur-btn tur-btn--detail';
        clearDurBtn.textContent = 'Quitar límite de duración';
        clearDurBtn.addEventListener('click', () => {
          state.durationMinutes = 0;
          state.showUnconfirmedOnMap = false;
          renderAll(true);
        });

        btnGroup.append(toggleMapBtn, clearDurBtn);
        plannerUnconfirmed.append(note, btnGroup);
      } else {
        plannerUnconfirmed.hidden = true;
        plannerUnconfirmed.replaceChildren();
      }
    }

    renderMapMarkers(pinned, verified, unconfirmed);
    if (refitMap) {
      fitMapToEntries(pinned, verified, unconfirmed);
    }
  };

  const renderAll = (refitMap = false): void => {
    syncControls();
    const { verified, unconfirmed } = computeSets();
    renderSearchResults(verified, unconfirmed);
    renderCatalog(verified, unconfirmed);
    renderPlanner(verified, unconfirmed, refitMap);
  };

  const setupMap = async (): Promise<void> => {
    const mapElement = planner?.querySelector<HTMLElement>('#cauce-turismo-map');
    if (!mapElement || !(await loadLeaflet())) return;
    map = window.L.map(mapElement, { scrollWheelZoom: false, zoomControl: false }).setView([-12.64, -69.17], 10);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 18,
    }).addTo(map);
    markerLayer = window.L.layerGroup().addTo(map);
    map.on('zoomend', () => {
      const { verified, unconfirmed } = computeSets();
      const pinned = attractions.filter((a) => pinnedIds.has(a.id));
      renderMapMarkers(pinned, verified, unconfirmed);
    });

    planner?.querySelector<HTMLButtonElement>('[data-tur-map-zoom-in]')?.addEventListener('click', () => map.zoomIn());
    planner?.querySelector<HTMLButtonElement>('[data-tur-map-zoom-out]')?.addEventListener('click', () => map.zoomOut());
    planner?.querySelector<HTMLButtonElement>('[data-tur-map-reset]')?.addEventListener('click', () => {
      const { verified, unconfirmed } = computeSets();
      const pinned = attractions.filter((a) => pinnedIds.has(a.id));
      fitMapToEntries(pinned, verified, unconfirmed);
    });

    if (attractions.length > 0) {
      renderAll(true);
    }
  };

  const focusOnMap = async (item: Attraction): Promise<void> => {
    const mapEl = document.getElementById('cauce-turismo-map');
    if (mapEl) mapEl.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'center' });
    await mapReady;
    if (!map || !item.coords) return;
    map.setView(item.coords, 13, { animate: !prefersReducedMotion() });
    // After zoomend, open popup on that marker (or create temporary focus marker)
    setTimeout(() => {
      let marker = markerById.get(item.id);
      if (!marker && markerLayer) {
        marker = window.L.marker(item.coords).bindPopup(`<strong>${item.name}</strong>`).addTo(markerLayer);
        markerById.set(item.id, marker);
      }
      marker?.openPopup();
    }, 220);
  };

  // Wire synchronized filter controls across search hero, catalog, and planner
  document.querySelectorAll<HTMLSelectElement>('[data-tur-sync="duration"]').forEach((el) => {
    el.addEventListener('change', () => {
      state.durationMinutes = Number(el.value || 0);
      state.visibleLimit = 18;
      if (state.durationMinutes === 0) state.showUnconfirmedOnMap = false;
      renderAll(true);
    });
  });

  document.querySelectorAll<HTMLSelectElement>('[data-tur-sync="category"]').forEach((el) => {
    el.addEventListener('change', () => {
      state.category = el.value || 'all';
      state.visibleLimit = 18;
      renderAll(true);
    });
  });

  document.querySelectorAll<HTMLInputElement>('[data-tur-sync="landOnly"]').forEach((el) => {
    el.addEventListener('change', () => {
      state.landOnly = el.checked;
      state.visibleLimit = 18;
      renderAll(true);
    });
  });

  tablist?.querySelectorAll<HTMLButtonElement>('[data-tur-filter]').forEach((btn) => {
    btn.addEventListener('click', () => {
      state.category = btn.dataset.turFilter || 'all';
      state.visibleLimit = 18;
      renderAll(true);
    });
  });

  const resetAllFilters = (): void => {
    state.query = '';
    state.category = 'all';
    state.durationMinutes = 0;
    state.landOnly = false;
    state.showUnconfirmedOnMap = false;
    state.aiOverride = null;
    state.visibleLimit = 18;
    renderAll(true);
  };

  document.querySelectorAll<HTMLButtonElement>('[data-tur-reset-all]').forEach((btn) => {
    btn.addEventListener('click', resetAllFilters);
  });

  dropDurationBtn?.addEventListener('click', () => {
    state.durationMinutes = 0;
    state.showUnconfirmedOnMap = false;
    renderAll(true);
  });

  clearItineraryBtn?.addEventListener('click', () => {
    pinnedIds.clear();
    renderAll(true);
  });

  // Search Hero interactions: instant deterministic search + optional Meta assistance on submit
  searchInput?.addEventListener('input', () => {
    state.query = searchInput.value;
    state.aiOverride = null;
    state.visibleLimit = 18;
    renderAll(true);
  });

  searchInput?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && state.query) {
      event.preventDefault();
      state.query = '';
      state.aiOverride = null;
      renderAll(true);
    }
  });

  searchClearBtn?.addEventListener('click', () => {
    state.query = '';
    state.aiOverride = null;
    renderAll(true);
    searchInput?.focus();
  });

  searchHero?.querySelectorAll<HTMLButtonElement>('[data-resource-example]').forEach((chip) => {
    chip.addEventListener('click', () => {
      const example = chip.dataset.resourceExample || chip.textContent || '';
      state.query = example;
      state.aiOverride = null;
      state.visibleLimit = 18;
      renderAll(true);
      searchInput?.focus();
    });
  });

  searchForm?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const q = (searchInput?.value || '').trim();
    state.query = q;
    state.aiOverride = null;
    if (!q) {
      renderAll(true);
      return;
    }

    // 1. Conventional deterministic search first!
    const { verified } = computeSets();
    const directOnly = Boolean(searchForm.querySelector<HTMLInputElement>('input[name="directOnly"]')?.checked);
    const wordCount = queryTokens(q).length;

    // Only invoke /cauce/api/assist when the query is open/ambiguous (e.g., >= 3 words or 0 deterministic hits) and not directOnly
    const needsServerAssist = !directOnly && (verified.length === 0 || (wordCount >= 3 && verified.length <= 2));
    if (!needsServerAssist) {
      renderAll(true);
      return;
    }

    if (searchSubmitBtn) searchSubmitBtn.disabled = true;
    if (searchStatus) searchStatus.textContent = 'Interpretando tu consulta en el catálogo publicado…';

    try {
      const response = await fetch(searchForm.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          scope: 'turismo',
          query: q,
          assisted: true,
          visitMinutes: state.durationMinutes,
          landOnly: state.landOnly,
        }),
      });
      if (response.ok) {
        const payload = await response.json() as {
          mode: string;
          selectionSource?: string;
          results: SearchApiResult[];
        };
        const ids = payload.results
          .map((r) => r.attractionId || (r.id.startsWith('attraction-') ? r.id.slice('attraction-'.length) : ''))
          .filter((id) => Boolean(id) && byId.has(id));
        if (ids.length > 0) {
          state.aiOverride = {
            ids,
            usedAi: payload.mode === 'live' && ['meta', 'meta-cache'].includes(payload.selectionSource ?? ''),
            query: q,
          };
        }
      }
    } catch {
      // Fallback cleanly to deterministic results
    } finally {
      if (searchSubmitBtn) searchSubmitBtn.disabled = false;
      renderAll(true);
    }
  });

  // Persistent deep-link resolution (?atractivo=<id> and legacy #atractivo-<id>)
  const resolveDeepLinkId = (): string | null => {
    const params = new URLSearchParams(window.location.search);
    const fromQuery = params.get('atractivo');
    if (fromQuery && byId.has(fromQuery)) return fromQuery;
    if (window.location.hash.startsWith('#atractivo-')) {
      const fromHash = decodeURIComponent(window.location.hash.slice('#atractivo-'.length));
      if (byId.has(fromHash)) return fromHash;
    }
    return null;
  };

  window.addEventListener('popstate', () => {
    const id = resolveDeepLinkId();
    if (id) openDetail(id, null, false);
    else if (detailDialog?.open) closeDetail(true, false);
  });

  window.addEventListener('hashchange', () => {
    const id = resolveDeepLinkId();
    if (id) openDetail(id, null, false);
  });

  const mapReady = setupMap();

  fetch('/cauce/api/attractions', { headers: { Accept: 'application/json' } })
    .then((res) => {
      if (!res.ok) throw new Error('attractions_error');
      return res.json() as Promise<{ attractions: Attraction[] }>;
    })
    .then((payload) => {
      if (!Array.isArray(payload?.attractions)) throw new Error('attractions_contract');
      attractions = payload.attractions;
      byId = new Map(attractions.map((item) => [item.id, item]));
      renderAll(true);

      const deepId = resolveDeepLinkId();
      if (deepId) {
        openDetail(deepId, null, false);
      }
    })
    .catch(() => {
      if (listEl) {
        listEl.innerHTML = '<li class="cauce-state-box cauce-state-box--error" role="alert"><strong>No se pudo cargar el catálogo turístico</strong><p>Intenta recargar la página en unos momentos.</p></li>';
      }
      if (catalogSummary) {
        catalogSummary.textContent = 'El catálogo no está disponible temporalmente.';
      }
    });
}
