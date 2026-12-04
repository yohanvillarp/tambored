import { animateFeedbackReveal, animateStageSwap } from './motion';

interface Attraction {
  id: string;
  name: string;
  tag: 'naturaleza' | 'cultura' | 'gastronomia';
  slot: string;
  note: string;
  coords: [number, number];
}

const ATTRACTIONS: Attraction[] = [
  {
    id: 'sandoval',
    name: 'Lago Sandoval',
    tag: 'naturaleza',
    slot: 'Mañana',
    note: 'Navegación fluvial y caminata interpretativa entre aguajales en la Reserva Nacional Tambopata.',
    coords: [-12.6061, -69.0442],
  },
  {
    id: 'reserva',
    name: 'Reserva Nacional Tambopata',
    tag: 'naturaleza',
    slot: 'Jornada completa',
    note: 'Observación de fauna silvestre y bosque húmedo con operadores locales autorizados.',
    coords: [-12.8333, -69.2833],
  },
  {
    id: 'malecon',
    name: 'Malecón Grau y confluencia de ríos',
    tag: 'cultura',
    slot: 'Atardecer',
    note: 'Encuentro de los ríos Tambopata y Madre de Dios desde el mirador urbano.',
    coords: [-12.5924, -69.1772],
  },
  {
    id: 'mirador',
    name: 'Mirador de la Biodiversidad',
    tag: 'cultura',
    slot: 'Media mañana o tarde',
    note: 'Vista panorámica de Puerto Maldonado y del dosel amazónico.',
    coords: [-12.6015, -69.1904],
  },
  {
    id: 'mercado',
    name: 'Mercado Modelo y sabores amazónicos',
    tag: 'gastronomia',
    slot: 'Mediodía',
    note: 'Frutas de estación (aguaje, copoazú, castaña) y cocina tradicional local.',
    coords: [-12.5964, -69.1889],
  },
];

function buildItinerary(duration: string, interest: string): Attraction[] {
  const byId = (id: string) => ATTRACTIONS.find((a) => a.id === id)!;

  if (duration === 'half') {
    if (interest === 'naturaleza') return [byId('sandoval')];
    if (interest === 'cultura') return [byId('mercado'), byId('malecon')];
    return [byId('mirador'), byId('malecon')];
  }

  if (duration === 'one') {
    if (interest === 'naturaleza') return [byId('sandoval'), byId('malecon')];
    if (interest === 'cultura') return [byId('mirador'), byId('mercado'), byId('malecon')];
    return [byId('sandoval'), byId('mercado'), byId('malecon')];
  }

  // 2 días
  if (interest === 'naturaleza') return [byId('sandoval'), byId('reserva'), byId('malecon')];
  if (interest === 'cultura') return [byId('mirador'), byId('mercado'), byId('malecon'), byId('sandoval')];
  return [byId('sandoval'), byId('mercado'), byId('reserva'), byId('malecon')];
}

export function initTurismoPortal(): void {
  const root = document.querySelector<HTMLElement>('[data-cauce-turismo]');
  if (root) {
    const tablist = root.querySelector('[data-tur-filters]');
    const list = root.querySelector('[data-tur-list]');
    if (tablist && list) {
      const tabs = tablist.querySelectorAll<HTMLButtonElement>('[data-tur-filter]');
      const items = list.querySelectorAll<HTMLElement>('[data-tur-tag]');

      tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
          const filter = tab.getAttribute('data-tur-filter') || 'all';
          tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
          items.forEach((item) => {
            const visible = filter === 'all' || item.getAttribute('data-tur-tag') === filter;
            item.hidden = !visible;
            if (visible) animateFeedbackReveal(item);
          });
        });
      });
    }
  }

  const planner = document.querySelector<HTMLElement>('[data-tur-planner]');
  if (!planner) return;

  const durationSel = planner.querySelector<HTMLSelectElement>('[data-tur-duration]');
  const interestSel = planner.querySelector<HTMLSelectElement>('[data-tur-interest]');
  const routeTitle = planner.querySelector<HTMLElement>('[data-tur-route-title]');
  const routeList = planner.querySelector<HTMLElement>('[data-tur-route-list]');
  if (!durationSel || !interestSel || !routeList) return;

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

  const updateRoute = () => {
    const stops = buildItinerary(durationSel.value, interestSel.value);
    const durLabel = durationSel.options[durationSel.selectedIndex]?.text || '';
    if (routeTitle) routeTitle.textContent = `Recorrido sugerido · ${durLabel} (${stops.length} paradas)`;

    routeList.innerHTML = '';
    if (routeLayer) routeLayer.clearLayers();

    const latlngs: [number, number][] = [];

    stops.forEach((stop, idx) => {
      const li = document.createElement('li');
      li.className = 'tur-route-stop';

      const num = document.createElement('span');
      num.className = 'mono tur-route-stop__num';
      num.textContent = `0${idx + 1}`;

      const body = document.createElement('div');
      const strong = document.createElement('strong');
      strong.textContent = `${stop.name} · ${stop.slot}`;
      const p = document.createElement('p');
      p.textContent = stop.note;
      body.appendChild(strong);
      body.appendChild(p);

      li.appendChild(num);
      li.appendChild(body);
      routeList.appendChild(li);

      latlngs.push(stop.coords);

      if (routeLayer && typeof window.L !== 'undefined') {
        window.L.circleMarker(stop.coords, {
          radius: 9,
          color: '#ffffff',
          weight: 2,
          fillColor: '#b57415',
          fillOpacity: 0.95,
        })
          .bindPopup(`<strong>${idx + 1}. ${stop.name}</strong><br>${stop.slot}`)
          .addTo(routeLayer);
      }
    });

    if (routeLayer && latlngs.length > 1 && typeof window.L !== 'undefined') {
      window.L.polyline(latlngs, { color: '#b57415', weight: 2.5, dashArray: '6 6' }).addTo(routeLayer);
      map?.fitBounds(latlngs, { padding: [36, 36], maxZoom: 13 });
    } else if (map && latlngs.length === 1) {
      map.setView(latlngs[0], 12);
    }

    animateStageSwap(routeList);
  };

  durationSel.addEventListener('change', updateRoute);
  interestSel.addEventListener('change', updateRoute);
  updateRoute();
  fetch('/cauce/api/attractions', { headers: { Accept: 'application/json' } })
    .then((response) => (response.ok ? response.json() : null))
    .then((data) => {
      if (!Array.isArray(data?.attractions) || data.attractions.length === 0) return;
      ATTRACTIONS.splice(0, ATTRACTIONS.length, ...data.attractions);
      updateRoute();
    })
    .catch(() => {});
}
