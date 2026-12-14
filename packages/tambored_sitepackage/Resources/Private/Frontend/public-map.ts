import { loadLeaflet } from './leaflet';
import { CATEGORY_LABELS, PUERTO_MALDONADO, publicReportSnapshot } from './public-report-data';

const STATUS_COLORS: Record<string, string> = {
  published: '#0f3d4c',
  in_intervention: '#c84b24',
  resolved: '#156b45',
};

const STATUS_LABELS: Record<string, string> = {
  pending_moderation: 'En revisión',
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
};

export async function initPublicMapSection(): Promise<void> {
  const section = document.querySelector<HTMLElement>('[data-cauce-public-map-section]');
  if (!section) return;

  const listEl = section.querySelector<HTMLElement>('[data-public-report-list]');
  const countEl = section.querySelector<HTMLElement>('[data-public-count]');
  const filterScope = section.querySelector<HTMLSelectElement>('[data-filter-scope]');
  const filterCategory = section.querySelector<HTMLSelectElement>('[data-filter-category]');
  const filterStatus = section.querySelector<HTMLSelectElement>('[data-filter-status]');
  const filterQuery = section.querySelector<HTMLInputElement>('[data-filter-query]');
  const filterReset = section.querySelector<HTMLButtonElement>('[data-filter-reset]');
  const initialScope = section.getAttribute('data-initial-scope') || 'all';
  if (!listEl) return;

  const openReportTracking = (code: string) => {
    const tracker = document.querySelector<HTMLElement>('[data-cauce-tracker]');
    if (tracker) {
      window.dispatchEvent(new CustomEvent('cauce:track-code', { detail: { code } }));
      return;
    }
    const { protocol, hostname, port } = window.location;
    const suffix = port ? `:${port}` : '';
    const root = hostname.includes('nikelyh.com') ? 'cauce.nikelyh.com' : 'cauce.ddev.site';
    window.location.href = `${protocol}//participa.${root}${suffix}/?codigo=${encodeURIComponent(code)}#seguimiento`;
  };

  let publicMap: any = null;
  let markersLayer: any = null;

  if (document.getElementById('cauce-public-map') && await loadLeaflet()) {
    publicMap = window.L.map('cauce-public-map', { scrollWheelZoom: false }).setView(
      [PUERTO_MALDONADO.lat, PUERTO_MALDONADO.lng],
      13
    );
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 19,
    }).addTo(publicMap);
    markersLayer = window.L.layerGroup().addTo(publicMap);
  }

  let allReports: any[] = [];
  let selectedCode = '';
  let locatedCode = '';
  let returnLink: { hash: string; url: URL } | undefined;
  const markersByCode = new Map<string, { marker: any; report: any; locate?: HTMLButtonElement }>();

  const updateLocateActions = () => {
    for (const [code, entry] of markersByCode) {
      if (entry.locate) {
        entry.locate.hidden = code === locatedCode && publicMap.getBounds().contains(entry.marker.getLatLng());
      }
    }
  };
  publicMap?.on('moveend', updateLocateActions);

  const appendReturnLink = (card: HTMLElement) => {
    const actions = card.querySelector('.report-entry__actions');
    if (!actions || card.id !== `incidencia-${selectedCode}` || returnLink?.hash !== location.hash
      || actions.querySelector('[data-return-to-communique]')) return;
    const link = document.createElement('a');
    link.href = returnLink.url.href;
    link.className = 'report-entry__action report-entry__action--primary';
    link.textContent = 'Volver al comunicado';
    link.setAttribute('data-return-to-communique', '');
    actions.append(link);
  };

  const verifyReturnLink = async (code: string, uid: string, hash: string) => {
    const tambopata = document.querySelector<HTMLAnchorElement>('a[data-cauce-portal="tambopata"][href]');
    if (tambopata?.protocol !== 'https:' || tambopata.username || tambopata.password) return;
    try {
      const response = await fetch(`/cauce/api/communiques/${encodeURIComponent(code)}/${uid}`, {
        headers: { Accept: 'application/json' },
      });
      if (!response.ok || location.hash !== hash) return;
      const { communique } = await response.json();
      if (location.hash !== hash || communique?.uid !== Number(uid) || communique?.publicCode?.toUpperCase() !== code) return;
      const url = new URL(tambopata.href);
      url.search = '';
      url.hash = `comunicado-${encodeURIComponent(code)}~${uid}`;
      returnLink = { hash, url };
      const card = document.getElementById(`incidencia-${code}`);
      if (card) appendReturnLink(card);
    } catch {
      // La consulta del caso sigue disponible si el comunicado no se puede verificar.
    }
  };

  const render = () => {
    const scopeVal = filterScope?.value || 'all';
    const catVal = filterCategory?.value || 'all';
    const statusVal = filterStatus?.value || 'all';
    const queryVal = (filterQuery?.value || '').trim().toLowerCase();
    markersByCode.clear();

    if (filterReset) {
      const hasCustom =
        scopeVal !== initialScope ||
        catVal !== 'all' ||
        statusVal !== 'all' ||
        queryVal !== '';
      filterReset.hidden = !hasCustom;
    }

    const filtered = allReports.filter((r) => {
      if (scopeVal !== 'all' && r.scope !== scopeVal) return false;
      if (catVal !== 'all' && r.category !== catVal) return false;
      if (statusVal !== 'all' && r.status !== statusVal) return false;
      if (queryVal) {
        if (selectedCode && queryVal === selectedCode.toLowerCase()) {
          return String(r.publicCode).toUpperCase() === selectedCode;
        }
        const hay = `${r.publicCode || ''} ${r.title || ''} ${r.description || ''}`.toLowerCase();
        if (!hay.includes(queryVal)) return false;
      }
      return true;
    });

    if (countEl) countEl.textContent = String(filtered.length);
    listEl.innerHTML = '';
    if (markersLayer) markersLayer.clearLayers();

    if (filtered.length === 0) {
      const box = document.createElement('div');
      box.className = 'cauce-state-box cauce-state-box--empty';
      box.setAttribute('role', 'status');
      const strong = document.createElement('strong');
      strong.textContent = 'Sin reportes con estos filtros';
      const p = document.createElement('p');
      p.textContent = 'No hay reportes públicos que coincidan con los criterios seleccionados.';
      box.appendChild(strong);
      box.appendChild(p);
      listEl.appendChild(box);
      return;
    }

    filtered.forEach((report) => {
      const card = document.createElement('article');
      card.className = 'report-entry';
      card.id = `incidencia-${report.publicCode}`;
      card.tabIndex = -1;

      const top = document.createElement('div');
      top.className = 'report-entry__top';

      const code = document.createElement('span');
      code.className = 'mono';
      code.style.fontWeight = '600';
      code.textContent = report.publicCode;

      const badge = document.createElement('span');
      badge.className = `status-tag status-tag--${report.status}`;
      badge.textContent = STATUS_LABELS[report.status] || report.status;

      top.appendChild(code);
      top.appendChild(badge);
      if (report.simulated) {
        const provenance = document.createElement('span');
        provenance.className = 'status-tag';
        provenance.textContent = 'Simulado · ubicación aproximada';
        top.appendChild(provenance);
      }

      const title = document.createElement('strong');
      title.style.fontSize = '16px';
      title.textContent = report.title;

      const desc = document.createElement('p');
      desc.style.margin = '0';
      desc.style.fontSize = '14px';
      desc.style.color = 'var(--ink-secondary)';
      desc.textContent = report.description;

      const meta = document.createElement('div');
      meta.style.fontSize = '12.5px';
      meta.style.color = 'var(--ink-muted)';
      meta.textContent = `${CATEGORY_LABELS[report.category] || report.category} · ${report.scope === 'ambiente' ? 'Medio ambiente' : 'Ciudad y vía pública'}`;

      card.appendChild(top);
      card.appendChild(title);
      card.appendChild(desc);
      card.appendChild(meta);

      const beforeEv = Array.isArray(report.evidence)
        ? report.evidence.find((ev: any) => ev.role === 'before' && ev.url)
        : null;
      if (beforeEv) {
        const thumb = document.createElement('img');
        thumb.src = String(beforeEv.url);
        thumb.alt = `Evidencia de ${report.publicCode}`;
        thumb.loading = 'lazy';
        thumb.className = 'report-entry__thumb';
        card.appendChild(thumb);
      }

      let markerRef: any = null;
      if (markersLayer && typeof window.L !== 'undefined') {
        markerRef = window.L.circleMarker([report.latitude, report.longitude], {
          radius: 9,
          color: '#ffffff',
          weight: 2,
          fillColor: STATUS_COLORS[report.status] || '#0f3d4c',
          fillOpacity: 0.92,
        });
        const popupEl = document.createElement('div');
        popupEl.className = 'cauce-map-popup';
        const pCode = document.createElement('strong');
        pCode.textContent = `${report.publicCode} — ${report.title}`;
        const pMeta = document.createElement('div');
        pMeta.style.fontSize = '12px';
        pMeta.style.marginTop = '4px';
        pMeta.textContent = `${CATEGORY_LABELS[report.category] || report.category} · ${STATUS_LABELS[report.status] || report.status}`;
        const pTrack = document.createElement('button');
        pTrack.type = 'button';
        pTrack.className = 'cauce-map-popup__btn';
        pTrack.textContent = 'Ver seguimiento completo →';
        pTrack.addEventListener('click', () => openReportTracking(String(report.publicCode || '')));

        popupEl.appendChild(pCode);
        popupEl.appendChild(pMeta);
        if (!report.simulated) popupEl.appendChild(pTrack);
        markerRef.bindPopup(popupEl);
        markerRef.addTo(markersLayer);
        if (report.publicCode) markersByCode.set(String(report.publicCode).toUpperCase(), { marker: markerRef, report });
      }

      const actions = document.createElement('div');
      actions.className = 'report-entry__actions';

      if (publicMap && markerRef) {
        const btnLocate = document.createElement('button');
        btnLocate.type = 'button';
        btnLocate.className = 'report-entry__action';
        btnLocate.textContent = 'Ubicar en mapa';
        const reportCode = String(report.publicCode).toUpperCase();
        const entry = markersByCode.get(reportCode);
        if (entry) entry.locate = btnLocate;
        btnLocate.addEventListener('click', () => {
          locatedCode = reportCode;
          publicMap.setView([report.latitude, report.longitude], 16, { animate: true });
          markerRef.openPopup();
          updateLocateActions();
        });
        actions.appendChild(btnLocate);
      }

      const btnTrack = document.createElement('button');
      btnTrack.type = 'button';
      btnTrack.className = 'report-entry__action report-entry__action--primary';
      btnTrack.textContent = 'Ver seguimiento';
      btnTrack.addEventListener('click', () => openReportTracking(String(report.publicCode || '')));
      if (!report.simulated) actions.appendChild(btnTrack);

      card.appendChild(actions);
      appendReturnLink(card);
      listEl.appendChild(card);
    });
    updateLocateActions();
  };

  [filterScope, filterCategory, filterStatus].forEach((el) => {
    if (el) el.addEventListener('change', render);
  });
  if (filterQuery) {
    filterQuery.addEventListener('input', render);
  }
  if (filterReset) {
    filterReset.addEventListener('click', () => {
      if (filterScope) filterScope.value = initialScope;
      if (filterCategory) filterCategory.value = 'all';
      if (filterStatus) filterStatus.value = 'all';
      if (filterQuery) filterQuery.value = '';
      render();
    });
  }

  const openLinkedReport = () => {
    const hash = location.hash;
    const [, hashCode, communiqueUid] = /^#incidencia-([a-z0-9-]{1,32})(?:~comunicado-([1-9][0-9]{0,9}))?$/i.exec(hash) ?? [];
    const legacyCode = new URLSearchParams(window.location.search).get('caso');
    selectedCode = (hashCode ?? legacyCode ?? '').trim().toUpperCase();
    if (selectedCode && filterQuery) {
      if (filterScope) filterScope.value = initialScope;
      if (filterCategory) filterCategory.value = 'all';
      if (filterStatus) filterStatus.value = 'all';
      filterQuery.value = selectedCode;
    }
    render();
    if (!selectedCode) return;
    const card = document.getElementById(`incidencia-${selectedCode}`);
    card?.focus({ preventScroll: true });
    if (publicMap) {
      section.scrollIntoView({ block: 'start' });
      const entry = markersByCode.get(selectedCode);
      if (entry) {
        locatedCode = selectedCode;
        publicMap.setView([entry.report.latitude, entry.report.longitude], 16);
        entry.marker.openPopup();
        updateLocateActions();
      }
    } else {
      card?.scrollIntoView({ block: 'nearest' });
    }
    if (communiqueUid && card) void verifyReturnLink(selectedCode, communiqueUid, hash);
  };
  window.addEventListener('hashchange', openLinkedReport);

  fetch('/cauce/api/reports/public', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : { reports: [] }))
    .then((data) => {
      allReports = Array.isArray(data.reports) ? data.reports : [];
      publicReportSnapshot.reports = allReports;
      openLinkedReport();
    })
    .catch(() => {
      listEl.textContent = 'No se pudo cargar el listado de reportes públicos.';
    });
}
