import { animateFeedbackReveal, animatePopoverOpen, animateStageSwap } from './motion';

declare global {
  interface Window {
    L?: any;
  }
}

interface StoryStage {
  meta: string;
  title: string;
  desc: string;
  artifactTitle: string;
  artifactBody: string;
}

const PORTAL_KEYS = ['cauce', 'tambopata', 'participa', 'transparencia', 'servicios', 'turismo', 'ambiente'] as const;

const STORY_STAGES: StoryStage[] = [
  {
    meta: 'Etapa 01 · Captura',
    title: 'Una evidencia clara desde el lugar',
    desc: 'Baches, acumulación de residuos, aniegos, alumbrado o espacios públicos dañados pueden documentarse en segundos desde cualquier teléfono.',
    artifactTitle: 'Cuidado desde el primer paso',
    artifactBody: 'Las fotografías se ajustan automáticamente, protegen tu privacidad y no se publican en abierto hasta pasar por revisión humana.',
  },
  {
    meta: 'Etapa 02 · Lectura asistida',
    title: 'Propuesta rápida, decisión siempre tuya',
    desc: 'Una sugerencia automática propone la categoría, un título claro y el área de atención correspondiente para que no empieces desde cero.',
    artifactTitle: 'Ejemplo de propuesta editable',
    artifactBody: 'Categoría sugerida: Bache en vía · Área: Obras e infraestructura · Prioridad sugerida: Media. Puedes corregir cualquier campo antes de enviar.',
  },
  {
    meta: 'Etapa 03 · Ubicación consentida',
    title: 'El punto exacto en Puerto Maldonado',
    desc: 'Seleccionas la ubicación en el mapa o autorizas tu GPS. Si ya existe un reporte similar a menos de 80 metros, el sistema te avisa.',
    artifactTitle: 'Mapa de Tambopata',
    artifactBody: 'Cada reporte se ubica con consentimiento expreso dentro del territorio de Madre de Dios y ayuda a priorizar zonas con mayor necesidad.',
  },
  {
    meta: 'Etapa 04 · Revisión',
    title: 'Verificación humana antes de publicar',
    desc: 'Los reportes recién enviados permanecen en revisión interna hasta que una persona verifica la evidencia y autoriza su publicación en el mapa.',
    artifactTitle: 'Estado inicial: En revisión',
    artifactBody: 'Recibes un código público (como CAU-20261203-...) para dar seguimiento a tu reporte sin exponer datos personales.',
  },
  {
    meta: 'Etapa 05 · Intervención',
    title: 'Atención en campo con antes y después',
    desc: 'Cuando el área responsable atiende la incidencia, registra la intervención y adjunta evidencia fotográfica del resultado final.',
    artifactTitle: 'Contraste verificable',
    artifactBody: 'El comparador visual permite revisar lado a lado el estado reportado inicialmente y la mejora lograda.',
  },
  {
    meta: 'Etapa 06 · Transparencia',
    title: 'Cifras abiertas e información a la comunidad',
    desc: 'Cada avance actualiza los indicadores de Transparencia en tiempo real y permite preparar comunicados claros para los vecinos.',
    artifactTitle: 'Trazabilidad completa',
    artifactBody: 'Reporte ciudadano → Revisión → Intervención → Indicador actualizado → Comunicado local.',
  },
];

function resolvePortalOrigin(portalKey: string): string {
  const { protocol, hostname, port } = window.location;
  const portSuffix = port ? `:${port}` : '';

  let rootDomain = 'cauce.ddev.site';
  if (hostname === 'cauce.nikelyh.com' || hostname.endsWith('.cauce.nikelyh.com')) {
    rootDomain = 'cauce.nikelyh.com';
  } else if (hostname === 'cauce.ddev.site' || hostname.endsWith('.cauce.ddev.site')) {
    rootDomain = 'cauce.ddev.site';
  } else {
    const matched = PORTAL_KEYS.find((k) => hostname.startsWith(`${k}.`));
    if (matched) rootDomain = hostname.slice(matched.length + 1);
  }

  const host = portalKey === 'cauce' ? rootDomain : `${portalKey}.${rootDomain}`;
  return `${protocol}//${host}${portSuffix}`;
}

export function hydratePortalLinks(): void {
  document.querySelectorAll<HTMLAnchorElement>('a[data-cauce-portal]').forEach((anchor) => {
    const key = anchor.getAttribute('data-cauce-portal');
    if (!key || !(PORTAL_KEYS as readonly string[]).includes(key)) return;
    try {
      const currentUrl = new URL(anchor.getAttribute('href') || '/', window.location.origin);
      const hash = currentUrl.hash || '';
      const pathname = currentUrl.pathname && currentUrl.pathname !== '/' ? currentUrl.pathname : '/';
      anchor.setAttribute('href', `${resolvePortalOrigin(key)}${pathname}${hash}`);
    } catch {
      anchor.setAttribute('href', `${resolvePortalOrigin(key)}/`);
    }
  });
}

export function initAdaptiveHeaderAndPopover(): void {
  const header = document.querySelector<HTMLElement>('[data-cauce-header]');
  const megaToggle = document.querySelector<HTMLButtonElement>('[data-cauce-mega-toggle]');
  const mobileToggle = document.querySelector<HTMLButtonElement>('[data-cauce-mobile-toggle]');
  const panel = document.querySelector<HTMLElement>('[data-cauce-mega-panel]');

  if (document.querySelector('[data-is-home="true"]')) {
    document.body.classList.add('is-home');
  }

  const syncScroll = () => {
    if (!header) return;
    header.classList.toggle('is-scrolled', window.scrollY > 36);
  };
  window.addEventListener('scroll', syncScroll, { passive: true });
  syncScroll();

  if (!panel) return;

  // Sincroniza accesibilidad y aplica Motion como mejora progresiva sobre la Popover API nativa
  panel.addEventListener('toggle', (event) => {
    const toggleEvent = event as ToggleEvent;
    const isOpen = toggleEvent.newState === 'open';
    if (header) header.classList.toggle('is-menu-open', isOpen);
    [megaToggle, mobileToggle].forEach((btn) => {
      if (btn) btn.setAttribute('aria-expanded', String(isOpen));
    });

    if (isOpen) {
      const items = panel.querySelectorAll('[data-mega-item]');
      animatePopoverOpen(panel, items);
    }
  });
}

export function initStoryExplorer(): void {
  const explorer = document.querySelector('[data-cauce-story]');
  if (!explorer) return;

  const buttons = explorer.querySelectorAll<HTMLButtonElement>('[data-story-step]');
  const stage = explorer.querySelector('[data-story-stage]');
  const metaEl = explorer.querySelector('[data-stage-meta]');
  const titleEl = explorer.querySelector('[data-stage-title]');
  const descEl = explorer.querySelector('[data-stage-desc]');
  const artifactEl = explorer.querySelector('[data-stage-artifact]');

  const activate = (index: number) => {
    const data = STORY_STAGES[index];
    if (!data) return;

    buttons.forEach((btn) => {
      const isSelected = Number(btn.getAttribute('data-story-step')) === index;
      btn.setAttribute('aria-selected', String(isSelected));
    });

    if (metaEl) metaEl.textContent = data.meta;
    if (titleEl) titleEl.textContent = data.title;
    if (descEl) descEl.textContent = data.desc;
    if (artifactEl) {
      artifactEl.innerHTML = '';
      const strong = document.createElement('strong');
      strong.style.display = 'block';
      strong.style.marginBottom = '6px';
      strong.style.color = '#ffffff';
      strong.textContent = data.artifactTitle;
      const text = document.createTextNode(data.artifactBody);
      artifactEl.appendChild(strong);
      artifactEl.appendChild(text);
    }

    animateStageSwap(stage);
  };

  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      activate(Number(btn.getAttribute('data-story-step')));
    });
  });
}

export function initTerritoryMap(): void {
  const mapEl = document.getElementById('cauce-territory-map');
  if (!mapEl || typeof window.L === 'undefined') return;

  const map = window.L.map('cauce-territory-map', { scrollWheelZoom: false }).setView([-12.15, -69.95], 8);
  window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 18,
  }).addTo(map);

  const provinces = [
    { name: 'Tambopata — Puerto Maldonado', coords: [-12.5933, -69.1891], active: true, note: 'Territorio activo' },
    { name: 'Manu — Salvación', coords: [-12.8364, -71.3636], active: false, note: 'Próxima etapa' },
    { name: 'Tahuamanu — Iñapari', coords: [-10.945, -69.5767], active: false, note: 'Próxima etapa' },
  ];

  provinces.forEach((prov) => {
    const marker = window.L.circleMarker(prov.coords, {
      radius: prov.active ? 11 : 7,
      color: '#ffffff',
      weight: 2,
      fillColor: prov.active ? '#c84b24' : '#5d6e67',
      fillOpacity: prov.active ? 0.95 : 0.75,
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
  });

  fetch('/cauce/api/reports/public', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : { reports: [] }))
    .then((data) => {
      const reports = Array.isArray(data.reports) ? data.reports : [];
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
    })
    .catch(() => {});
}

export async function refreshLiveIndicators(): Promise<void> {
  const containers = document.querySelectorAll('[data-cauce-live-indicators]');
  if (containers.length === 0) return;

  try {
    const response = await fetch('/cauce/api/indicators', { headers: { Accept: 'application/json' } });
    if (!response.ok) return;
    const data = await response.json();

    const values: Record<string, number> = {
      publicTotal: data.publicTotal ?? 0,
      published: data.countsByStatus?.published ?? 0,
      in_intervention: data.countsByStatus?.in_intervention ?? 0,
      resolved: data.countsByStatus?.resolved ?? 0,
      pending_moderation: data.countsByStatus?.pending_moderation ?? 0,
      scope_participacion: data.countsByScope?.participacion ?? 0,
      scope_ambiente: data.countsByScope?.ambiente ?? 0,
    };

    containers.forEach((container) => {
      Object.entries(values).forEach(([key, value]) => {
        container.querySelectorAll(`[data-kpi="${key}"]`).forEach((el) => {
          el.textContent = String(value);
        });
      });
    });
  } catch {
    // Mantiene estado inicial si el endpoint no responde
  }
}

export function initEvidenceComparators(): void {
  document.querySelectorAll('[data-cauce-compare]').forEach((wrapper) => {
    const range = wrapper.querySelector<HTMLInputElement>('[data-compare-range]');
    const stage = wrapper.querySelector<HTMLElement>('.compare-stage');
    if (!range || !stage) return;

    const update = () => stage.style.setProperty('--compare-pos', `${range.value}%`);
    range.addEventListener('input', update);
    update();
  });
}

export function initEcosystemFilters(): void {
  const tablist = document.querySelector('[data-cauce-ecosystem-filters]');
  const directory = document.querySelector('[data-cauce-portal-directory]');
  if (!tablist || !directory) return;

  const tabs = tablist.querySelectorAll<HTMLButtonElement>('[data-eco-filter]');
  const rows = directory.querySelectorAll<HTMLElement>('[data-eco-group]');

  tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      const filter = tab.getAttribute('data-eco-filter') || 'all';
      tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));

      rows.forEach((row) => {
        const group = row.getAttribute('data-eco-group') || '';
        const visible = filter === 'all' || group === filter;
        row.hidden = !visible;
        if (visible) animateFeedbackReveal(row);
      });
    });
  });
}

export function initServiceSearchHint(): void {
  const form = document.querySelector<HTMLFormElement>('[data-cauce-service-search]');
  const hint = document.querySelector<HTMLElement>('[data-service-search-hint]');
  if (!form || !hint) return;
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const q = form.querySelector<HTMLInputElement>('input')?.value.trim();
    hint.textContent = q
      ? `Búsqueda registrada para «${q}». El catálogo estructurado de trámites se conectará a esta barra de orientación.`
      : 'Escribe una palabra clave o el nombre del trámite que necesitas consultar.';
  });
}
