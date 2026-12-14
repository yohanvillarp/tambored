import { loadLeaflet } from './leaflet';

export async function initTerritoryMap(): Promise<void> {
  const mapNodes = Array.from(document.querySelectorAll<HTMLElement>('[data-cauce-territory-map], #cauce-territory-map'));
  if (mapNodes.length === 0 || !await loadLeaflet()) return;

  const provinces = [
    { key: 'tambopata', name: 'Tambopata — Puerto Maldonado', coords: [-12.5933, -69.1891], zoom: 11, active: true, note: 'Territorio activo' },
    { key: 'manu', name: 'Manu — Salvación', coords: [-12.8364, -71.3636], zoom: 10, active: false, note: 'Próxima etapa' },
    { key: 'tahuamanu', name: 'Tahuamanu — Iñapari', coords: [-10.945, -69.5767], zoom: 10, active: false, note: 'Próxima etapa' },
  ];

  const maps = mapNodes.map((mapEl) => {
    const map = window.L.map(mapEl, { scrollWheelZoom: false }).setView([-12.15, -69.95], 8);
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 18,
    }).addTo(map);

    const markerByKey = new Map<string, any>();

    provinces.forEach((prov) => {
      const marker = window.L.circleMarker(prov.coords, {
        radius: prov.active ? 11 : 8,
        color: '#ffffff',
        weight: 2.2,
        fillColor: prov.active ? '#0a664f' : '#506b64',
        fillOpacity: prov.active ? 0.95 : 0.78,
      }).addTo(map);

      const popup = document.createElement('div');
      const strong = document.createElement('strong');
      strong.textContent = prov.name;
      const sub = document.createElement('div');
      sub.style.fontSize = '12px';
      sub.textContent = prov.note;
      popup.appendChild(strong);
      popup.appendChild(sub);
      marker.bindPopup(popup);
      markerByKey.set(prov.key, marker);
    });

    // Conectar la lista de provincias con vuelo suave (flyTo) sobre el mapa
    const section = mapEl.closest('section');
    const triggers = section ? Array.from(section.querySelectorAll<HTMLButtonElement>('[data-territory-focus]')) : [];
    triggers.forEach((btn) => {
      btn.addEventListener('click', () => {
        const label = (btn.getAttribute('data-territory-focus') || '').toLowerCase();
        const match = provinces.find((p) => label.includes(p.key));
        if (!match) return;

        triggers.forEach((b) => {
          const isCurrent = b === btn;
          b.setAttribute('aria-pressed', String(isCurrent));
          b.closest('.territory-province')?.classList.toggle('is-active', isCurrent);
        });

        map.flyTo(match.coords, match.zoom, { duration: 0.85 });
        markerByKey.get(match.key)?.openPopup();
      });
    });

    return map;
  });

  fetch('/cauce/api/reports/public', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : { reports: [] }))
    .then((data) => {
      const reports = Array.isArray(data.reports) ? data.reports : [];
      maps.forEach((map) => {
        reports.forEach((rep: any) => {
          window.L.circleMarker([rep.latitude, rep.longitude], {
            radius: 6,
            color: '#0a1512',
            weight: 1.5,
            fillColor: '#156b45',
            fillOpacity: 0.9,
          })
            .bindPopup(() => {
              const popup = document.createElement('div');
              const title = document.createElement('strong');
              title.textContent = `${rep.publicCode} — ${rep.title}`;
              popup.appendChild(title);
              const photo = Array.isArray(rep.evidence) ? rep.evidence.find((item: { role?: string }) => item.role === 'before') : null;
              if (photo?.url) {
                const image = document.createElement('img');
                image.src = photo.url;
                image.alt = 'Evidencia inicial del reporte';
                image.style.width = '180px';
                image.style.marginTop = '8px';
                popup.appendChild(image);
              }
              return popup;
            })
            .addTo(map);
        });
      });
    })
    .catch(() => {});
}
