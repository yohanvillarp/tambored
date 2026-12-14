import { animateFeedbackReveal } from './motion';
import { reportActorLabel } from './report-actors';

const STATUS_LABELS: Record<string, string> = {
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
};

const CATEGORY_LABELS: Record<string, string> = {
  bache: 'Bache en vía',
  residuos: 'Residuos sólidos',
  inundacion: 'Inundación o aniego',
  alumbrado: 'Alumbrado público',
  senalizacion: 'Señalización vial',
  espacio_publico: 'Espacio público',
  otro: 'Otro',
};

interface PublishedCommunique {
  uid: number;
  publicCode: string;
  title: string;
  summary: string;
  body: string;
  reportStatus: string;
  category: string;
  provenance: string;
  simulated?: boolean;
  updatedAt?: string;
  report?: {
    code: string;
    title: string;
    description: string;
    scope: string;
    createdAt: string;
  };
  history?: Array<{ fromStatus: string; toStatus: string; actor?: string; note: string; createdAt: string }>;
  interventions?: Array<{ department: string; summary: string; status: string; createdAt: string }>;
  evidence?: Array<{ role: string; url: string }>;
}

const ALL_STATUS_LABELS: Record<string, string> = {
  pending_moderation: 'En revisión',
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
  in_progress: 'En curso',
  completed: 'Completada',
};

function formatDateEs(iso?: string): string {
  if (!iso) return '';
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return '';
  return d.toLocaleDateString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function categoryEditorialArt(category: string): string {
  const grid = '<defs><pattern id="tg" width="16" height="16" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="0.8" fill="#121C17" fill-opacity="0.12"/></pattern></defs><rect width="320" height="168" fill="#F2EFE8"/><rect width="320" height="168" fill="url(#tg)"/>';
  const scenes: Record<string, string> = {
    // Infraestructura vial: sección longitudinal y curvas de nivel
    bache: `${grid}<path d="M0 118 Q85 96 165 112 T320 98 L320 168 L0 168 Z" fill="#E6E1D5"/><path d="M0 118 Q85 96 165 112 T320 98" stroke="#154734" stroke-width="2" fill="none"/><path d="M40 132 L280 132" stroke="#0C1210" stroke-width="1.2" stroke-dasharray="10 7" opacity="0.45"/><path d="M126 108 C142 122 178 122 194 109" stroke="#C89B54" stroke-width="2.5" fill="none"/><circle cx="160" cy="116" r="4" fill="#C89B54"/><path d="M160 54 V104" stroke="#154734" stroke-width="1.2" stroke-dasharray="3 3"/><rect x="140" y="34" width="40" height="20" rx="2" fill="#154734"/><path d="M148 44 H172" stroke="#FAF9F6" stroke-width="1.6"/>`,

    // Residuos sólidos: retícula catastral y circuito de recolección
    residuos: `${grid}<rect x="34" y="34" width="76" height="44" rx="2" fill="#E8E3D8" stroke="#154734" stroke-width="1.2"/><rect x="124" y="34" width="84" height="44" rx="2" fill="#E8E3D8" stroke="#154734" stroke-width="1.2"/><rect x="222" y="34" width="64" height="44" rx="2" fill="#E8E3D8" stroke="#154734" stroke-width="1.2"/><rect x="34" y="96" width="112" height="42" rx="2" fill="#E8E3D8" stroke="#154734" stroke-width="1.2"/><rect x="160" y="96" width="126" height="42" rx="2" fill="#E8E3D8" stroke="#154734" stroke-width="1.2"/><path d="M22 87 H298 M117 24 V148" stroke="#1B5E42" stroke-width="2.2" stroke-linecap="round"/><circle cx="117" cy="87" r="6" fill="#C89B54"/><circle cx="215" cy="87" r="4.5" fill="#154734"/>`,

    // Drenaje e inundaciones: curvas hidrográficas y canal fluvial
    inundacion: `${grid}<path d="M0 78 C64 56 128 102 192 80 C248 60 288 86 320 74" stroke="#1B5E42" stroke-width="2.2" fill="none"/><path d="M0 100 C64 78 128 124 192 102 C248 82 288 108 320 96" stroke="#1B5E42" stroke-width="1.6" opacity="0.65" fill="none"/><path d="M0 122 C64 100 128 146 192 124 C248 104 288 130 320 118" stroke="#C89B54" stroke-width="1.8" fill="none"/><path d="M0 144 C64 126 128 162 192 144 C248 128 288 148 320 140" stroke="#0C1210" stroke-width="1" opacity="0.28" fill="none"/><circle cx="192" cy="102" r="5" fill="#C89B54"/>`,

    // Alumbrado público: conos de luz arquitectónicos sobre eje nocturno
    alumbrado: '<rect width="320" height="168" fill="#131F1B"/><path d="M0 132 H320" stroke="#E3BC84" stroke-opacity="0.32" stroke-width="1.5"/><path d="M90 132 V52 H112" stroke="#FAF9F6" stroke-width="2" fill="none"/><path d="M210 132 V52 H232" stroke="#FAF9F6" stroke-width="2" fill="none"/><polygon points="112,56 76,132 148,132" fill="#E3BC84" fill-opacity="0.18"/><polygon points="232,56 196,132 268,132" fill="#E3BC84" fill-opacity="0.28"/><circle cx="112" cy="54" r="3.5" fill="#E3BC84"/><circle cx="232" cy="54" r="4" fill="#FAF9F6"/>',

    // Señalización vial: geometría de cruce peatonal y orientación
    senalizacion: `${grid}<rect x="28" y="110" width="264" height="32" fill="#154734" fill-opacity="0.12"/><path d="M44 126 H76 M94 126 H126 M144 126 H176 M194 126 H226 M244 126 H276" stroke="#154734" stroke-width="4"/><path d="M160 110 V42" stroke="#0C1210" stroke-width="2"/><polygon points="160,26 196,46 160,66 124,46" fill="#C89B54" stroke="#0C1210" stroke-width="1.5"/><path d="M150 46 H170 M164 40 L170 46 L164 52" stroke="#0C1210" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" fill="none"/>`,

    // Espacios públicos: plano de parque, senderos y copa arbórea
    espacio_publico: `${grid}<path d="M20 148 Q160 92 300 148" stroke="#C89B54" stroke-width="2.2" fill="none"/><path d="M160 22 V148" stroke="#154734" stroke-width="1.4" stroke-dasharray="4 4"/><circle cx="96" cy="72" r="26" fill="#1B5E42" fill-opacity="0.18" stroke="#1B5E42" stroke-width="1.5"/><circle cx="222" cy="78" r="32" fill="#154734" fill-opacity="0.14" stroke="#154734" stroke-width="1.5"/><circle cx="160" cy="96" r="14" fill="#FAF9F6" stroke="#C89B54" stroke-width="2"/>`,

    // Territorial general: confluencia fluvial de Tambopata
    otro: `${grid}<path d="M0 54 C90 54 124 94 176 94 C228 94 260 64 320 64" stroke="#154734" stroke-width="2.4" fill="none"/><path d="M0 124 C90 124 124 94 176 94" stroke="#1B5E42" stroke-width="1.8" opacity="0.7" fill="none"/><circle cx="176" cy="94" r="5.5" fill="#C89B54"/>`,
  };
  return `<svg viewBox="0 0 320 168" preserveAspectRatio="xMidYMid slice" aria-hidden="true">${scenes[category] ?? scenes.otro}</svg>`;
}

function renderStateBox(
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

  const strong = document.createElement('strong');
  strong.textContent = title;
  const p = document.createElement('p');
  p.textContent = detail;

  box.appendChild(strong);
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

function initRecentPublicReports(): void {
  const container = document.querySelector<HTMLElement>('[data-tambo-recent-reports]');
  if (!container) return;

  const load = () => {
    renderStateBox(container, 'loading', 'Cargando casos públicos…', 'Consultando reportes verificados de Tambopata.');

    fetch('/cauce/api/reports/public', { headers: { Accept: 'application/json' } })
      .then((r) => {
        if (!r.ok) throw new Error(`HTTP ${r.status}`);
        return r.json();
      })
      .then((data) => {
        const reports = Array.isArray(data.reports) ? data.reports.slice(0, 5) : [];
        container.innerHTML = '';

        if (reports.length === 0) {
          renderStateBox(
            container,
            'empty',
            'Sin reportes públicos recientes',
            'Los reportes ciudadanos aparecerán aquí una vez revisados y publicados.'
          );
          return;
        }

        reports.forEach((report: any) => {
          const article = document.createElement('article');
          article.className = 'report-entry';

          const top = document.createElement('div');
          top.className = 'report-entry__top';

          const code = document.createElement('span');
          code.className = 'mono';
          code.style.fontWeight = '600';
          code.textContent = String(report.publicCode || '');

          const status = document.createElement('span');
          status.className = `status-tag status-tag--${report.status}`;
          status.textContent = STATUS_LABELS[report.status] || String(report.status || '');

          top.appendChild(code);
          top.appendChild(status);

          const title = document.createElement('strong');
          title.style.fontSize = '16px';
          title.textContent = String(report.title || '');

          const desc = document.createElement('p');
          desc.style.margin = '0';
          desc.style.fontSize = '14px';
          desc.style.color = 'var(--ink-secondary)';
          desc.textContent = String(report.description || '');

          const meta = document.createElement('div');
          meta.style.fontSize = '12.5px';
          meta.style.color = 'var(--ink-muted)';
          meta.textContent = `${CATEGORY_LABELS[report.category] || report.category} · Tambopata`;

          article.appendChild(top);
          article.appendChild(title);
          article.appendChild(desc);
          article.appendChild(meta);
          container.appendChild(article);
        });
      })
      .catch(() => {
        renderStateBox(
          container,
          'error',
          'No se pudieron cargar los casos recientes',
          'Ocurrió un problema de conexión al consultar los reportes públicos.',
          load
        );
      });
  };

  load();
}

function initPublishedCommuniques(): void {
  const container = document.querySelector<HTMLElement>('[data-tambo-communiques]');
  if (!container) return;

  const tablist = document.querySelector('[data-tambo-bulletin-filters]');
  const catSelect = document.querySelector<HTMLSelectElement>('[data-tambo-bulletin-category]');
  let allItems: PublishedCommunique[] = [];
  let activeStatus = 'all';
  let activeCategory = 'all';

  // Ensure single shared editorial reading drawer in document
  let backdrop = document.querySelector<HTMLElement>('[data-tambo-drawer-backdrop]');
  if (!backdrop) {
    backdrop = document.createElement('div');
    backdrop.className = 'tambo-drawer-backdrop';
    backdrop.setAttribute('data-tambo-drawer-backdrop', '');
    backdrop.hidden = true;
    backdrop.innerHTML = '<div class="tambo-drawer" role="dialog" aria-modal="true" aria-labelledby="tambo-drawer-title" data-tambo-drawer></div>';
    document.body.appendChild(backdrop);
  }
  const drawer = backdrop.querySelector<HTMLElement>('[data-tambo-drawer]')!;
  let lastTrigger: HTMLElement | null = null;

  const closeDrawer = () => {
    if (!backdrop || backdrop.hidden) return;
    backdrop.hidden = true;
    document.body.classList.remove('is-drawer-open');
    if (location.hash.startsWith('#comunicado-')) {
      history.replaceState(null, '', location.pathname + location.search);
    }
    if (lastTrigger) {
      lastTrigger.focus();
      lastTrigger = null;
    }
  };

  backdrop.addEventListener('click', (e) => {
    if (e.target === backdrop) closeDrawer();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && backdrop && !backdrop.hidden) closeDrawer();
  });

  const openDrawer = (item: PublishedCommunique, trigger?: HTMLElement | null) => {
    if (trigger) lastTrigger = trigger;
    const dateText = formatDateEs(item.updatedAt);
    const catLabel = CATEGORY_LABELS[item.category] || item.category;
    const statusLabel = STATUS_LABELS[item.reportStatus] || item.reportStatus;
    const leadPhoto = item.evidence?.[0];

    drawer.innerHTML = '';

    const topBar = document.createElement('div');
    topBar.className = 'tambo-drawer__bar';
    const topMeta = document.createElement('span');
    topMeta.className = 'tambo-drawer__eyebrow';
    topMeta.textContent = [catLabel, dateText, statusLabel].filter(Boolean).join(' · ');
    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'search-sheet__close';
    closeBtn.setAttribute('aria-label', 'Cerrar lectura del comunicado');
    closeBtn.innerHTML = '<span aria-hidden="true">×</span>';
    closeBtn.addEventListener('click', closeDrawer);
    topBar.append(topMeta, closeBtn);
    drawer.appendChild(topBar);

    const scrollArea = document.createElement('div');
    scrollArea.className = 'tambo-drawer__scroll';

    // Visual header: authorized photo if available, otherwise category architectural SVG
    const media = document.createElement('figure');
    media.className = 'tambo-drawer__visual';
    if (leadPhoto?.url) {
      const img = document.createElement('img');
      img.src = leadPhoto.url;
      img.alt = `Evidencia autorizada del caso ${item.publicCode}`;
      const cap = document.createElement('figcaption');
      cap.textContent = 'Evidencia fotográfica autorizada';
      media.append(img, cap);
    } else {
      media.innerHTML = categoryEditorialArt(item.category);
      const cap = document.createElement('figcaption');
      cap.textContent = 'Ilustración editorial referencial';
      media.appendChild(cap);
    }
    scrollArea.appendChild(media);

    // Header: provenance pill + Title
    const header = document.createElement('header');
    header.className = 'tambo-drawer__header';
    const provPill = document.createElement('span');
    provPill.className = item.simulated ? 'srv-badge srv-badge--area' : 'srv-badge srv-badge--cauce';
    provPill.textContent = item.simulated ? `Registro simulado · ${item.publicCode}` : `Caso verificado · ${item.publicCode}`;
    const h2 = document.createElement('h2');
    h2.id = 'tambo-drawer-title';
    h2.textContent = item.title;
    header.append(provPill, h2);
    scrollArea.appendChild(header);

    // Full communique body
    const bodyP = document.createElement('p');
    bodyP.className = 'tambo-communique-detail__body';
    bodyP.textContent = item.body;
    scrollArea.appendChild(bodyP);

    // Associated incident (only non-redundant details)
    if (item.report?.description && item.report.description !== item.body) {
      const sec = document.createElement('section');
      sec.className = 'tambo-communique-detail__section';
      const sh = document.createElement('h4');
      sh.textContent = 'Incidencia relacionada';
      const rd = document.createElement('p');
      rd.textContent = item.report.description;
      sec.append(sh, rd);
      scrollArea.appendChild(sec);
    }

    // Interventions
    if (item.interventions && item.interventions.length > 0) {
      const sec = document.createElement('section');
      sec.className = 'tambo-communique-detail__section';
      const sh = document.createElement('h4');
      sh.textContent = 'Intervenciones registradas';
      const ul = document.createElement('ul');
      ul.className = 'tambo-communique-timeline';
      item.interventions.forEach((iv) => {
        const row = document.createElement('li');
        const sm = document.createElement('span');
        sm.className = 'tambo-communique-timeline__meta';
        sm.textContent = [iv.department, ALL_STATUS_LABELS[iv.status] || iv.status, formatDateEs(iv.createdAt)].filter(Boolean).join(' · ');
        const sp = document.createElement('p');
        sp.textContent = iv.summary;
        row.append(sm, sp);
        ul.appendChild(row);
      });
      sec.append(sh, ul);
      scrollArea.appendChild(sec);
    }

    // Public tracking history
    if (item.history && item.history.length > 0) {
      const sec = document.createElement('section');
      sec.className = 'tambo-communique-detail__section';
      const sh = document.createElement('h4');
      sh.textContent = 'Seguimiento público';
      const ol = document.createElement('ol');
      ol.className = 'tambo-communique-timeline';
      item.history.forEach((ev) => {
        const row = document.createElement('li');
        const sm = document.createElement('span');
        sm.className = 'tambo-communique-timeline__meta';
        sm.textContent = [ALL_STATUS_LABELS[ev.toStatus] || ev.toStatus, reportActorLabel(ev.actor), formatDateEs(ev.createdAt)].filter(Boolean).join(' · ');
        row.appendChild(sm);
        if (ev.note) {
          const sp = document.createElement('p');
          sp.textContent = ev.note;
          row.appendChild(sp);
        }
        ol.appendChild(row);
      });
      sec.append(sh, ol);
      scrollArea.appendChild(sec);
    }

    // Direct exact-case link to Participación map
    const foot = document.createElement('footer');
    foot.className = 'tambo-communique-detail__foot';
    const caseLink = document.createElement('a');
    caseLink.className = 'cta cta--solid';
    const participa = document.querySelector<HTMLAnchorElement>('a[data-cauce-portal="participa"][href]');
    if (participa?.protocol === 'https:') {
      const destination = new URL(participa.href);
      destination.hash = `incidencia-${encodeURIComponent(item.publicCode)}~comunicado-${item.uid}`;
      caseLink.href = destination.href;
      caseLink.textContent = `Localizar ${item.publicCode} en Participación ↗`;
      foot.appendChild(caseLink);
    }
    scrollArea.appendChild(foot);

    drawer.appendChild(scrollArea);
    backdrop!.hidden = false;
    document.body.classList.add('is-drawer-open');
    history.replaceState(null, '', `#comunicado-${encodeURIComponent(item.publicCode)}~${item.uid}`);
    requestAnimationFrame(() => closeBtn.focus());
  };

  const render = () => {
    const filtered = allItems.filter((item) => {
      if (activeStatus !== 'all' && item.reportStatus !== activeStatus) return false;
      if (activeCategory !== 'all' && item.category !== activeCategory) return false;
      return true;
    });
    container.innerHTML = '';

    if (filtered.length === 0) {
      renderStateBox(
        container,
        'empty',
        allItems.length === 0 ? 'Aún no hay comunicados publicados' : 'Sin comunicados para estos filtros',
        allItems.length === 0
          ? 'Cuando el equipo editorial publique comunicados vinculados a reportes verificados, aparecerán automáticamente aquí.'
          : 'Cambia el estado o la categoría seleccionada para ver otros comunicados publicados.'
      );
      return;
    }

    const grid = document.createElement('div');
    grid.className = 'tambo-dispatch-grid';

    filtered.forEach((item) => {
      const card = document.createElement('article');
      card.className = 'tambo-dispatch-card';
      card.id = `comunicado-${item.publicCode}`;

      const artWrap = document.createElement('div');
      artWrap.className = 'tambo-dispatch-art';
      const leadPhoto = item.evidence?.[0];
      if (leadPhoto?.url) {
        const img = document.createElement('img');
        img.src = leadPhoto.url;
        img.alt = `Evidencia de ${item.publicCode}`;
        img.loading = 'lazy';
        img.decoding = 'async';
        artWrap.appendChild(img);
      } else {
        artWrap.innerHTML = categoryEditorialArt(item.category);
      }

      const body = document.createElement('div');
      body.className = 'tambo-dispatch-card__body';

      const meta = document.createElement('div');
      meta.className = 'tambo-communique-row__meta';
      const cat = document.createElement('span');
      cat.className = 'tambo-communique-row__cat';
      cat.textContent = CATEGORY_LABELS[item.category] || item.category;

      const st = document.createElement('span');
      st.className = `status-tag status-tag--${item.reportStatus}`;
      st.textContent = STATUS_LABELS[item.reportStatus] || item.reportStatus;

      meta.append(cat, st);
      if (item.simulated) {
        const sim = document.createElement('span');
        sim.className = 'srv-badge srv-badge--area';
        sim.textContent = 'Simulado';
        meta.appendChild(sim);
      }

      const h3 = document.createElement('h3');
      h3.className = 'tambo-dispatch-card__title';
      h3.textContent = item.title;

      const excerpt = document.createElement('p');
      excerpt.className = 'tambo-dispatch-card__excerpt';
      excerpt.textContent = item.summary || item.body;

      const foot = document.createElement('div');
      foot.className = 'tambo-dispatch-card__foot';
      const dateEl = document.createElement('time');
      dateEl.textContent = formatDateEs(item.updatedAt);
      const readBtn = document.createElement('button');
      readBtn.type = 'button';
      readBtn.className = 'ed-text-link tambo-dispatch-card__btn';
      readBtn.textContent = 'Leer comunicado →';
      readBtn.addEventListener('click', () => openDrawer(item, readBtn));
      foot.append(dateEl, readBtn);

      body.append(meta, h3, excerpt, foot);
      card.append(artWrap, body);
      grid.appendChild(card);
    });

    container.appendChild(grid);
    animateFeedbackReveal(grid);
  };

  const parseCommunique = (i: any): PublishedCommunique => ({
    uid: Number(i.uid),
    publicCode: String(i.publicCode || ''),
    title: String(i.title || ''),
    summary: String(i.summary || ''),
    body: String(i.body || ''),
    reportStatus: String(i.reportStatus || 'published'),
    category: String(i.category || 'otro'),
    provenance: String(i.provenance || 'operational'),
    simulated: Boolean(i.simulated),
    updatedAt: String(i.updatedAt || ''),
    report: i.report || undefined,
    history: Array.isArray(i.history) ? i.history : [],
    interventions: Array.isArray(i.interventions) ? i.interventions : [],
    evidence: Array.isArray(i.evidence) ? i.evidence : [],
  });

  const openLinkedCommunique = async () => {
    const hash = location.hash;
    const [, code, uid] = /^#comunicado-([a-z0-9-]{1,32})(?:~([1-9][0-9]{0,9}))?$/i.exec(hash) ?? [];
    if (!code) return;
    const listed = allItems.find((item) => item.publicCode === code && (!uid || item.uid === Number(uid)));
    if (listed) {
      openDrawer(listed, document.getElementById(`comunicado-${code}`)?.querySelector('button'));
      return;
    }
    try {
      const endpoint = `/cauce/api/communiques/${encodeURIComponent(code)}${uid ? `/${uid}` : ''}`;
      const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('communique-unavailable');
      const { communique } = await response.json();
      if (location.hash === hash) openDrawer(parseCommunique(communique));
    } catch {
      if (location.hash === hash) {
        const notice = document.createElement('p');
        notice.setAttribute('role', 'status');
        notice.textContent = 'Este comunicado no está disponible.';
        container.prepend(notice);
      }
    }
  };
  window.addEventListener('hashchange', () => void openLinkedCommunique());

  const load = () => {
    renderStateBox(container, 'loading', 'Cargando comunicados…', 'Consultando comunicados revisados y publicados.');

    fetch('/cauce/api/communiques', { headers: { Accept: 'application/json' } })
      .then((response) => {
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
      })
      .then((data) => {
        const items = Array.isArray(data.communiques) ? data.communiques : [];
        allItems = items.map(parseCommunique);
        render();
        void openLinkedCommunique();
      })
      .catch(() => {
        allItems = [];
        renderStateBox(
          container,
          'error',
          'No se pudieron cargar los comunicados',
          'Ocurrió un error al consultar el registro de comunicados.',
          load
        );
      });
  };

  if (tablist) {
    const tabs = tablist.querySelectorAll<HTMLButtonElement>('[data-tambo-filter]');
    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        activeStatus = tab.getAttribute('data-tambo-filter') || 'all';
        tabs.forEach((t) => {
          const on = t === tab;
          t.classList.toggle('is-active', on);
          t.setAttribute('aria-selected', String(on));
        });
        render();
      });
    });
  }

  catSelect?.addEventListener('change', () => {
    activeCategory = catSelect.value || 'all';
    render();
  });

  load();
}

function isExternalReference(card: HTMLElement): boolean {
  const author = (card.getAttribute('data-pub-author') || '').toLowerCase();
  const cat = (card.getAttribute('data-pub-category') || '').toLowerCase();
  return author.includes('referencia oficial')
    || author.includes('mininter')
    || author.includes('oefa')
    || author.includes('indeci')
    || author.includes('minam')
    || author.includes('mincetur')
    || cat === 'referencia territorial';
}

function initPublicationCategoryFilters(): void {
  const section = document.querySelector<HTMLElement>('[data-tambo-pub-section]');
  if (!section) return;

  const sourceGrid = section.querySelector<HTMLElement>('[data-tambo-pub-grid]');
  const editorialGrid = section.querySelector<HTMLElement>('[data-tambo-pub-editorial]');
  const externalGrid = section.querySelector<HTMLElement>('[data-tambo-pub-external]');
  const editorialGroup = section.querySelector<HTMLElement>('[data-tambo-pub-group="editorial"]');
  const externalGroup = section.querySelector<HTMLElement>('[data-tambo-pub-group="external"]');
  const filterBar = section.querySelector<HTMLElement>('[data-tambo-pub-filters]');
  const cards = Array.from(section.querySelectorAll<HTMLElement>('[data-pub-category]'));
  if (cards.length === 0) return;

  // Dynamically distribute TYPO3 records into Editorial vs Official External References
  if (editorialGrid && externalGrid && sourceGrid) {
    cards.forEach((card) => {
      if (isExternalReference(card)) {
        externalGrid.appendChild(card);
      } else {
        editorialGrid.appendChild(card);
      }
    });
    sourceGrid.remove();
  }

  const syncGroupVisibility = () => {
    if (editorialGroup && editorialGrid) {
      const visibleCount = Array.from(editorialGrid.children).filter((el) => !(el as HTMLElement).hidden).length;
      editorialGroup.hidden = visibleCount === 0;
    }
    if (externalGroup && externalGrid) {
      const visibleCount = Array.from(externalGrid.children).filter((el) => !(el as HTMLElement).hidden).length;
      externalGroup.hidden = visibleCount === 0;
    }
  };
  syncGroupVisibility();

  if (!filterBar) return;
  const categories = Array.from(
    new Set(
      cards
        .map((c) => (c.getAttribute('data-pub-category') || '').trim())
        .filter((val) => val.length > 0)
    )
  );
  if (categories.length < 2) return;

  filterBar.hidden = false;
  filterBar.innerHTML = '';

  const options = [{ label: 'Todas', value: 'all' }, ...categories.map((cat) => ({ label: cat, value: cat }))];
  const buttons: HTMLButtonElement[] = [];

  options.forEach((opt, idx) => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = idx === 0 ? 'srv-filter-btn is-active' : 'srv-filter-btn';
    btn.setAttribute('role', 'tab');
    btn.setAttribute('aria-selected', String(idx === 0));
    btn.textContent = opt.label;
    btn.addEventListener('click', () => {
      buttons.forEach((b) => {
        const on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', String(on));
      });
      cards.forEach((card) => {
        const match = opt.value === 'all' || (card.getAttribute('data-pub-category') || '').trim() === opt.value;
        card.hidden = !match;
        if (match) animateFeedbackReveal(card);
      });
      syncGroupVisibility();
    });
    buttons.push(btn);
    filterBar.appendChild(btn);
  });
}

export function initTambopataPortal(): void {
  initPublishedCommuniques();
  initPublicationCategoryFilters();
  initRecentPublicReports();
}
