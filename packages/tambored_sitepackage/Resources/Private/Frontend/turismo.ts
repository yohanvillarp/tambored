import { loadLeaflet } from './leaflet';
import { animateStageSwap } from './motion';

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
  photos?: Array<{ url: string; alt: string; credit: string; creditUrl?: string; srcset?: string; width?: number; height?: number }>;
  activities?: string;
  accessDetails?: string;
  documentedDuration?: string;
  durationMinutes?: number;
  accessType?: string;
  restrictions?: string;
}

const TAG_LABELS: Record<string, string> = {
  naturaleza: 'Naturaleza y agua',
  cultura: 'Cultura y ciudad',
  gastronomia: 'Gastronomía y rutas',
};

function normalize(text: string): string {
  return text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
}

function selectVisitOptions(attractions: Attraction[], minutes: number, interest: string, landOnly: boolean): Attraction[] {
  return attractions.filter((attraction) => {
    if (landOnly && attraction.accessType !== 'land') return false;
    if (minutes > 0 && (!attraction.durationMinutes || attraction.durationMinutes > minutes)) return false;
    if (interest === 'naturaleza') return attraction.tag === 'naturaleza';
    if (interest === 'cultura') return attraction.tag === 'cultura' || attraction.tag === 'gastronomia';
    return true;
  }).slice(0, 4);
}

export function initTurismoPortal(): void {
  const root = document.querySelector<HTMLElement>('[data-cauce-turismo]');
  const planner = document.querySelector<HTMLElement>('[data-tur-planner]');
  if (!root && !planner) return;

  const list = root?.querySelector<HTMLElement>('[data-tur-list]') || null;
  const tablist = root?.querySelector<HTMLElement>('[data-tur-filters]') || null;
  const searchInput = root?.querySelector<HTMLInputElement>('[data-tur-search]') || null;
  const durationSel = planner?.querySelector<HTMLSelectElement>('[data-tur-duration]') || null;
  const landOnly = planner?.querySelector<HTMLInputElement>('[data-tur-land-only]') || null;
  const interestSel = planner?.querySelector<HTMLSelectElement>('[data-tur-interest]') || null;
  const routeTitle = planner?.querySelector<HTMLElement>('[data-tur-route-title]') || null;
  const routeList = planner?.querySelector<HTMLElement>('[data-tur-route-list]') || null;
  const clearBtn = planner?.querySelector<HTMLButtonElement>('[data-tur-clear]') || null;

  let attractions: Attraction[] = [];
  let activeFilter = 'all';
  let searchQuery = '';
  let visibleLimit = 12;
  const pinnedIds = new Set<string>();

  let map: any = null;
  let routeLayer: any = null;
  const markers = new Map<string, any>();

  const setupMap = async () => {
    const mapElement = planner?.querySelector<HTMLElement>('#cauce-turismo-map');
    if (!mapElement || !await loadLeaflet()) return;
    map = window.L.map(mapElement, { scrollWheelZoom: false }).setView([-12.64, -69.17], 11);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 18,
    }).addTo(map);
    routeLayer = window.L.layerGroup().addTo(map);
    renderPlanner();
  };

  const addMarker = (item: Attraction) => {
    if (!routeLayer || !item.coords) return;
    const label = document.createElement('strong');
    label.textContent = item.name;
    const popup = document.createElement('div');
    popup.append(label, document.createElement('br'), TAG_LABELS[item.tag] || item.tag);
    const marker = window.L.marker(item.coords).bindPopup(popup).addTo(routeLayer);
    markers.set(item.id, marker);
    return marker;
  };

  const focusOnMap = async (item: Attraction): Promise<void> => {
    const mapEl = document.getElementById('cauce-turismo-map');
    if (mapEl) mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    await mapReady;
    if (map && item.coords) {
      map.setView(item.coords, 13, { animate: true });
      const marker = markers.get(item.id) ?? addMarker(item);
      marker?.openPopup();
    }
  };

  const renderPlanner = (): void => {
    if (!routeList || !routeTitle) return;

    const pinned = attractions.filter((a) => pinnedIds.has(a.id));
    const minutes = Number(durationSel?.value || 0);
    const interest = interestSel?.value || 'mixto';
    const onlyLand = Boolean(landOnly?.checked);

    const active = pinned.length > 0
      ? pinned
      : selectVisitOptions(attractions, minutes, interest, onlyLand);

    if (clearBtn) clearBtn.hidden = pinned.length === 0;

    const totalMins = active.reduce((sum, a) => sum + (a.durationMinutes || 0), 0);
    const durSuffix = totalMins > 0 ? ` · ~${Math.round((totalMins / 60) * 10) / 10} h documentadas` : '';
    routeTitle.textContent = pinned.length > 0
      ? `Tu itinerario (${pinned.length})${durSuffix}`
      : `Lugares sugeridos (${active.length})${durSuffix}`;

    routeList.innerHTML = '';
    if (active.length === 0) {
      const li = document.createElement('li');
      li.className = 'cauce-state-box cauce-state-box--empty';
      const title = document.createElement('strong');
      title.textContent = 'Sin coincidencias';
      const note = document.createElement('p');
      note.textContent = minutes > 0 && !attractions.some((item) => item.durationMinutes)
        ? 'El catálogo aún no tiene duraciones confirmadas. Elige «Sin filtro de duración» para explorar los lugares publicados.'
        : 'Prueba con otro interés, amplía el tiempo disponible o quita el filtro de acceso terrestre.';
      li.append(title, note);
      routeList.appendChild(li);
    } else {
      active.forEach((item, idx) => {
        const li = document.createElement('li');
        li.className = 'tur-route-item';

        const num = document.createElement('span');
        num.className = 'tur-route-item__num';
        num.textContent = String(idx + 1).padStart(2, '0');

        const info = document.createElement('div');
        info.className = 'tur-route-item__info';
        const link = document.createElement('a');
        link.href = `#atractivo-${encodeURIComponent(item.id)}`;
        link.textContent = item.name;
        const meta = document.createElement('small');
        meta.textContent = [TAG_LABELS[item.tag] || item.tag, item.documentedDuration || item.slot].filter(Boolean).join(' · ');
        info.append(link, meta);

        li.append(num, info);
        if (item.coords && planner) {
          const locBtn = document.createElement('button');
          locBtn.type = 'button';
          locBtn.className = 'srv-link-copy';
          locBtn.textContent = 'Mapa';
          locBtn.addEventListener('click', () => focusOnMap(item));
          li.appendChild(locBtn);
        }
        routeList.appendChild(li);
      });
    }

    if (map && routeLayer) {
      routeLayer.clearLayers();
      markers.clear();
      const coordsList: Array<[number, number]> = [];
      const toPlot = active.length > 0 ? active : attractions;
      toPlot.forEach((item) => {
        if (!item.coords) return;
        coordsList.push(item.coords);
        addMarker(item);
      });
      if (coordsList.length > 1) {
        map.fitBounds(coordsList, { padding: [36, 36], maxZoom: 13 });
      } else if (coordsList.length === 1) {
        map.setView(coordsList[0], 13);
      }
    }
  };

  const renderDirectory = (): void => {
    if (!list) return;
    const q = normalize(searchQuery);
    const filtered = attractions
      .filter((a) => {
        if (activeFilter !== 'all' && a.tag !== activeFilter) return false;
        if (!q) return true;
        return normalize(`${a.name} ${a.slot || ''} ${a.note} ${a.activities || ''} ${a.accessDetails || ''}`).includes(q);
      })
      .sort((a, b) => {
        const photoDiff = (b.photos?.length ? 1 : 0) - (a.photos?.length ? 1 : 0);
        if (photoDiff !== 0) return photoDiff;
        const tamboA = normalize(a.slot || '').includes('tambopata') ? 1 : 0;
        const tamboB = normalize(b.slot || '').includes('tambopata') ? 1 : 0;
        return tamboB - tamboA;
      });

    list.innerHTML = '';
    if (filtered.length === 0) {
      const li = document.createElement('li');
      li.className = 'cauce-state-box cauce-state-box--empty';
      li.innerHTML = '<strong>Sin atractivos coincidentes</strong><p>Prueba con otro término o selecciona «Todos».</p>';
      list.appendChild(li);
      return;
    }

    const slice = filtered.slice(0, visibleLimit);
    slice.forEach((item) => {
      const li = document.createElement('li');
      const photo = item.photos?.[0];
      li.className = photo?.url ? 'tur-editorial-item' : 'tur-editorial-item tur-editorial-item--no-media';
      li.id = `atractivo-${item.id}`;

      if (photo?.url) {
        const fig = document.createElement('figure');
        fig.className = 'tur-editorial-item__media';
        const img = document.createElement('img');
        img.alt = photo.alt || item.name;
        img.loading = 'lazy';
        img.decoding = 'async';
        if (photo.width && photo.height) {
          img.width = photo.width;
          img.height = photo.height;
        }
        if (photo.srcset) {
          img.sizes = '(max-width: 820px) calc(100vw - 40px), 380px';
          img.srcset = photo.srcset;
        }
        img.src = photo.url;
        fig.appendChild(img);
        if (photo.credit) {
          const cap = document.createElement('figcaption');
          cap.textContent = photo.credit;
          fig.appendChild(cap);
        }
        li.appendChild(fig);
      }

      const body = document.createElement('div');
      body.className = 'tur-editorial-item__body';

      const meta = document.createElement('span');
      meta.className = 'tur-editorial-item__meta';
      const originLabel = item.id.startsWith('mincetur-') ? 'Referencia oficial MINCETUR' : 'Ficha curada';
      meta.textContent = [originLabel, TAG_LABELS[item.tag] || item.tag, item.documentedDuration || item.slot].filter(Boolean).join(' · ');

      const h3 = document.createElement('h3');
      h3.textContent = item.name;

      const p = document.createElement('p');
      p.textContent = item.note;

      body.append(meta, h3, p);

      if (item.visitDetails || item.accessDetails || item.activities || item.restrictions || item.officialUrl) {
        const details = document.createElement('details');
        details.className = 'tur-item__visit';
        const summary = document.createElement('summary');
        summary.textContent = 'Condiciones de visita y acceso';
        details.appendChild(summary);

        const dl = document.createElement('dl');
        dl.className = 'tur-visit-dl';
        const addRow = (k: string, v?: string) => {
          if (!v) return;
          const wrap = document.createElement('div');
          const dt = document.createElement('dt');
          dt.textContent = k;
          const dd = document.createElement('dd');
          dd.textContent = v;
          wrap.append(dt, dd);
          dl.appendChild(wrap);
        };
        addRow('Acceso', item.accessDetails);
        addRow('Actividades', item.activities);
        addRow('Restricciones', item.restrictions);
        addRow('Revisión', item.reviewedOn);
        if (dl.children.length > 0) details.appendChild(dl);

        if (item.officialUrl?.startsWith('https://')) {
          const ext = document.createElement('a');
          ext.href = item.officialUrl;
          ext.target = '_blank';
          ext.rel = 'noopener noreferrer';
          ext.className = 'ed-text-link';
          ext.textContent = 'Consultar información oficial ↗';
          details.appendChild(ext);
        }
        body.appendChild(details);
      }

      const actions = document.createElement('div');
      actions.className = 'tur-editorial-item__actions';

      const pinBtn = document.createElement('button');
      pinBtn.type = 'button';
      const isPinned = pinnedIds.has(item.id);
      pinBtn.className = isPinned ? 'srv-filter-btn is-active' : 'srv-filter-btn';
      pinBtn.textContent = isPinned ? 'En tu itinerario ✓' : '+ Añadir al itinerario';
      pinBtn.addEventListener('click', () => {
        if (pinnedIds.has(item.id)) pinnedIds.delete(item.id);
        else pinnedIds.add(item.id);
        renderDirectory();
        renderPlanner();
      });
      actions.appendChild(pinBtn);

      if (item.coords && planner) {
        const mapBtn = document.createElement('button');
        mapBtn.type = 'button';
        mapBtn.className = 'srv-link-copy';
        mapBtn.textContent = 'Ver en el mapa';
        mapBtn.addEventListener('click', () => focusOnMap(item));
        actions.appendChild(mapBtn);
      }

      body.appendChild(actions);
      li.appendChild(body);
      list.appendChild(li);
    });

    if (filtered.length > slice.length) {
      const pager = document.createElement('li');
      pager.className = 'tur-pager';
      const info = document.createElement('span');
      info.textContent = `Mostrando ${slice.length} de ${filtered.length} atractivos`;
      const moreBtn = document.createElement('button');
      moreBtn.type = 'button';
      moreBtn.className = 'cta cta--outline';
      moreBtn.textContent = 'Mostrar más atractivos';
      moreBtn.addEventListener('click', () => {
        visibleLimit += 12;
        renderDirectory();
      });
      pager.append(info, moreBtn);
      list.appendChild(pager);
    }

    animateStageSwap(list);
  };

  tablist?.querySelectorAll<HTMLButtonElement>('[data-tur-filter]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activeFilter = btn.dataset.turFilter || 'all';
      visibleLimit = 12;
      tablist.querySelectorAll<HTMLButtonElement>('[data-tur-filter]').forEach((b) => {
        const on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      renderDirectory();
    });
  });

  searchInput?.addEventListener('input', () => {
    searchQuery = searchInput.value;
    visibleLimit = 12;
    renderDirectory();
  });

  durationSel?.addEventListener('change', renderPlanner);
  interestSel?.addEventListener('change', renderPlanner);
  landOnly?.addEventListener('change', renderPlanner);
  clearBtn?.addEventListener('click', () => {
    pinnedIds.clear();
    renderDirectory();
    renderPlanner();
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
      renderDirectory();
      renderPlanner();
      const target = attractions.find((item) => window.location.hash === `#atractivo-${item.id}`);
      if (target) document.getElementById(`atractivo-${target.id}`)?.scrollIntoView();
    })
    .catch(() => {
      if (list) {
        list.innerHTML = '<li class="cauce-state-box cauce-state-box--error" role="alert"><strong>No se pudo cargar el catálogo turístico</strong><p>Intenta recargar la página en unos momentos.</p></li>';
      }
    });
}
