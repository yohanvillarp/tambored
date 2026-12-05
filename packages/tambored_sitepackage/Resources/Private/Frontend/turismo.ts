import { animateFeedbackReveal, animateStageSwap } from './motion';

interface Attraction {
  id: string;
  name: string;
  tag: 'naturaleza' | 'cultura' | 'gastronomia' | string;
  slot: string;
  note: string;
  coords: [number, number];
}

const TAG_LABELS: Record<string, string> = {
  naturaleza: 'Naturaleza y agua',
  cultura: 'Cultura y ciudad',
  gastronomia: 'Gastronomía y rutas',
};

function formatCoords(coords: [number, number]): string {
  if (!Array.isArray(coords) || coords.length < 2) return '';
  const lat = Number(coords[0]);
  const lon = Number(coords[1]);
  if (Number.isNaN(lat) || Number.isNaN(lon)) return '';
  return `${Math.abs(lat).toFixed(2)}°${lat < 0 ? 'S' : 'N'} · ${Math.abs(lon).toFixed(2)}°${lon < 0 ? 'W' : 'E'}`;
}

function buildItinerary(attractions: Attraction[], duration: string, interest: string): Attraction[] {
  if (attractions.length === 0) return [];

  const maxStops = duration === 'half' ? 2 : duration === 'one' ? 3 : 4;
  let pool = attractions;

  if (interest === 'naturaleza') {
    const preferred = attractions.filter((a) => a.tag === 'naturaleza');
    const rest = attractions.filter((a) => a.tag !== 'naturaleza');
    pool = [...preferred, ...rest];
  } else if (interest === 'cultura') {
    const preferred = attractions.filter((a) => a.tag === 'cultura' || a.tag === 'gastronomia');
    const rest = attractions.filter((a) => a.tag !== 'cultura' && a.tag !== 'gastronomia');
    pool = [...preferred, ...rest];
  }

  return pool.slice(0, Math.min(maxStops, pool.length));
}

function renderTurismoState(
  container: HTMLElement,
  tone: 'loading' | 'empty' | 'error',
  title: string,
  detail: string,
  onRetry?: () => void
): void {
  container.innerHTML = '';
  const li = document.createElement('li');
  li.className = `cauce-state-box cauce-state-box--${tone}`;
  li.setAttribute('role', tone === 'error' ? 'alert' : 'status');

  const heading = document.createElement('strong');
  heading.textContent = title;
  const p = document.createElement('p');
  p.textContent = detail;

  li.appendChild(heading);
  li.appendChild(p);

  if (onRetry) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'cta cta--outline';
    btn.style.marginTop = '12px';
    btn.textContent = 'Reintentar carga';
    btn.addEventListener('click', onRetry);
    li.appendChild(btn);
  }

  container.appendChild(li);
}

export function initTurismoPortal(): void {
  const root = document.querySelector<HTMLElement>('[data-cauce-turismo]');
  const planner = document.querySelector<HTMLElement>('[data-tur-planner]');
  if (!root && !planner) return;

  const list = root?.querySelector<HTMLElement>('[data-tur-list]') || null;
  const tablist = root?.querySelector<HTMLElement>('[data-tur-filters]') || null;
  const durationSel = planner?.querySelector<HTMLSelectElement>('[data-tur-duration]') || null;
  const interestSel = planner?.querySelector<HTMLSelectElement>('[data-tur-interest]') || null;
  const routeTitle = planner?.querySelector<HTMLElement>('[data-tur-route-title]') || null;
  const routeList = planner?.querySelector<HTMLElement>('[data-tur-route-list]') || null;

  let attractions: Attraction[] = [];
  let activeFilter = 'all';
  let loadState: 'loading' | 'ready' | 'error' = 'loading';

  let map: any = null;
  let routeLayer: any = null;

  if (typeof window.L !== 'undefined' && document.getElementById('cauce-turismo-map')) {
    map = window.L.map('cauce-turismo-map', { scrollWheelZoom: false }).setView([-12.64, -69.17], 11);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 18,
    }).addTo(map);
    routeLayer = window.L.layerGroup().addTo(map);
  }

  const renderDirectory = () => {
    if (!list) return;

    const filtered = attractions.filter((a) => activeFilter === 'all' || a.tag === activeFilter);
    if (filtered.length === 0) {
      renderTurismoState(
        list,
        'empty',
        attractions.length === 0 ? 'Sin atractivos publicados' : 'Sin atractivos en esta categoría',
        attractions.length === 0
          ? 'Actualmente no hay atractivos turísticos publicados en el catálogo.'
          : 'Prueba con otro filtro o selecciona «Todos» para ver los lugares disponibles.'
      );
      return;
    }

    list.innerHTML = '';
    filtered.forEach((item) => {
      const li = document.createElement('li');
      li.className = 'tur-item';
      li.setAttribute('data-motion-item', '');
      li.setAttribute('data-tur-tag', item.tag);

      const body = document.createElement('div');
      const meta = document.createElement('span');
      meta.className = 'tur-item__meta';
      meta.textContent = `${TAG_LABELS[item.tag] || item.tag}${item.slot ? ` · ${item.slot}` : ''}`;

      const h3 = document.createElement('h3');
      h3.textContent = item.name;

      const p = document.createElement('p');
      p.textContent = item.note;

      body.appendChild(meta);
      body.appendChild(h3);
      body.appendChild(p);

      const coords = document.createElement('button');
      coords.type = 'button';
      coords.className = 'tur-item__coords tur-item__locate';
      coords.textContent = `${formatCoords(item.coords)} · Ver en mapa`;
      coords.addEventListener('click', () => {
        if (map && Array.isArray(item.coords) && item.coords.length >= 2) {
          document.getElementById('cauce-turismo-map')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
          map.flyTo(item.coords, 13, { duration: 0.85 });
        }
      });

      li.appendChild(body);
      li.appendChild(coords);
      list.appendChild(li);
      animateFeedbackReveal(li);
    });
  };

  const updateRoute = () => {
    if (!durationSel || !interestSel || !routeList) return;
    if (routeLayer) routeLayer.clearLayers();

    if (loadState === 'loading') {
      if (routeTitle) routeTitle.textContent = 'Cargando atractivos…';
      renderTurismoState(routeList, 'loading', 'Preparando planificador…', 'Obteniendo atractivos de Tambopata.');
      return;
    }

    if (loadState === 'error') {
      if (routeTitle) routeTitle.textContent = 'Planificador no disponible';
      renderTurismoState(
        routeList,
        'error',
        'No se pudieron cargar los atractivos',
        'Verifica la conexión para construir tu recorrido.',
        loadAttractions
      );
      return;
    }

    const stops = buildItinerary(attractions, durationSel.value, interestSel.value);
    const durLabel = durationSel.options[durationSel.selectedIndex]?.text || '';

    if (stops.length === 0) {
      if (routeTitle) routeTitle.textContent = 'Sin recorridos disponibles';
      renderTurismoState(
        routeList,
        'empty',
        'Aún no hay atractivos publicados',
        'Cuando se publiquen atractivos aparecerán aquí y en el mapa.'
      );
      return;
    }

    if (routeTitle) routeTitle.textContent = `Recorrido sugerido · ${durLabel} (${stops.length} paradas)`;
    routeList.innerHTML = '';

    const latlngs: [number, number][] = [];

    stops.forEach((stop, idx) => {
      const li = document.createElement('li');
      li.className = 'tur-route-stop';

      const num = document.createElement('span');
      num.className = 'mono tur-route-stop__num';
      num.textContent = `0${idx + 1}`;

      const body = document.createElement('div');
      const strong = document.createElement('strong');
      strong.textContent = `${stop.name}${stop.slot ? ` · ${stop.slot}` : ''}`;
      const p = document.createElement('p');
      p.textContent = stop.note;
      body.appendChild(strong);
      body.appendChild(p);

      li.appendChild(num);
      li.appendChild(body);
      routeList.appendChild(li);

      if (Array.isArray(stop.coords) && stop.coords.length >= 2) {
        latlngs.push(stop.coords);

        if (routeLayer && typeof window.L !== 'undefined') {
          const popup = document.createElement('div');
          const s = document.createElement('strong');
          s.textContent = `${idx + 1}. ${stop.name}`;
          const br = document.createElement('br');
          const slotTxt = document.createTextNode(stop.slot || '');
          popup.appendChild(s);
          popup.appendChild(br);
          popup.appendChild(slotTxt);

          window.L.circleMarker(stop.coords, {
            radius: 9,
            color: '#ffffff',
            weight: 2,
            fillColor: '#0d6b73',
            fillOpacity: 0.95,
          })
            .bindPopup(popup)
            .addTo(routeLayer);
        }
      }
    });

    if (routeLayer && latlngs.length > 1 && typeof window.L !== 'undefined') {
      window.L.polyline(latlngs, { color: '#0d6b73', weight: 2.8, dashArray: '6 6' }).addTo(routeLayer);
      map?.fitBounds(latlngs, { padding: [36, 36], maxZoom: 13 });
    } else if (map && latlngs.length === 1) {
      map.setView(latlngs[0], 12);
    }

    animateStageSwap(routeList);
  };

  const loadAttractions = () => {
    loadState = 'loading';
    if (list) {
      renderTurismoState(list, 'loading', 'Cargando atractivos…', 'Consultando el catálogo turístico de Tambopata.');
    }
    updateRoute();

    fetch('/cauce/api/attractions', { headers: { Accept: 'application/json' } })
      .then((response) => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
      })
      .then((data) => {
        attractions = Array.isArray(data?.attractions) ? data.attractions : [];
        loadState = 'ready';
        renderDirectory();
        updateRoute();
      })
      .catch(() => {
        attractions = [];
        loadState = 'error';
        if (list) {
          renderTurismoState(
            list,
            'error',
            'No se pudo cargar el catálogo de atractivos',
            'Ocurrió un problema de conexión. Inténtalo nuevamente.',
            loadAttractions
          );
        }
        updateRoute();
      });
  };

  if (tablist) {
    const tabs = tablist.querySelectorAll<HTMLButtonElement>('[data-tur-filter]');
    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        activeFilter = tab.getAttribute('data-tur-filter') || 'all';
        tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
        if (loadState === 'ready') renderDirectory();
      });
    });
  }

  durationSel?.addEventListener('change', updateRoute);
  interestSel?.addEventListener('change', updateRoute);

  loadAttractions();
}
