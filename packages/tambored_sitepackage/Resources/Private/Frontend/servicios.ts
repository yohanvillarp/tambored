import { animateFeedbackReveal, animateStageSwap } from './motion';

type AllowedBlock =
  | { type: 'checklist'; title: string; items: string[] }
  | { type: 'steps'; title: string; items: string[] }
  | { type: 'portal_redirect'; title: string; body: string; portal: string; label: string };

interface ServiceGuidance {
  keywords: string[];
  heading: string;
  disclaimer: string;
  blocks: AllowedBlock[];
}

let serviceGuides: ServiceGuidance[] = [
  {
    keywords: ['negocio', 'bodega', 'licencia', 'comercio', 'tienda', 'local'],
    heading: 'Guía orientativa: Licencia de funcionamiento para comercio local',
    disclaimer: 'Información de muestra orientativa. Confirma requisitos y tasas vigentes en la entidad municipal.',
    blocks: [
      {
        type: 'checklist',
        title: 'Documentos habituales de referencia',
        items: [
          'Documento de identidad del titular o representante legal.',
          'Dirección exacta y referencia de zonificación del establecimiento.',
          'Declaración básica del giro comercial y condiciones de seguridad.',
        ],
      },
      {
        type: 'steps',
        title: 'Recorrido sugerido',
        items: [
          'Verifica que el giro comercial sea compatible con la zona.',
          'Reúne la documentación básica antes de acudir a mesa de partes.',
          'Conserva el número de expediente para tu seguimiento.',
        ],
      },
    ],
  },
  {
    keywords: ['residuos', 'basura', 'limpieza', 'recojo', 'desmonte'],
    heading: 'Atención de residuos sólidos y limpieza pública',
    disclaimer: 'Esta solicitud se atiende mejor mediante un reporte con fotografía y ubicación en el mapa.',
    blocks: [
      {
        type: 'portal_redirect',
        title: 'Registrar alerta en Participación o Ambiente',
        body: 'Sube una fotografía del punto de acumulación y marca la ubicación en Puerto Maldonado para seguimiento público tras revisión.',
        portal: 'participa',
        label: 'Ir a reportar incidencia',
      },
    ],
  },
  {
    keywords: ['bache', 'pista', 'calle', 'alumbrado', 'poste', 'hueco', 'via', 'vía', 'inundacion'],
    heading: 'Reporte de incidencias en vía pública',
    disclaimer: 'El reporte ciudadano permite adjuntar fotografía, confirmar la ubicación y seguir la atención.',
    blocks: [
      {
        type: 'portal_redirect',
        title: 'Abrir estudio de reportes ciudadanos',
        body: 'El portal de Participación registra baches, alumbrado, señalización e inundaciones en Tambopata.',
        portal: 'participa',
        label: 'Abrir Participación ciudadana',
      },
    ],
  },
  {
    keywords: ['constancia', 'certificado', 'domiciliaria', 'mesa', 'expediente', 'tramite', 'trámite'],
    heading: 'Orientación sobre constancias y mesa de partes',
    disclaimer: 'Guía referencial de preparación documental; no sustituye el TUPA oficial.',
    blocks: [
      {
        type: 'checklist',
        title: 'Preparación recomendada',
        items: [
          'Documento de identidad vigente.',
          'Solicitud clara con asunto, dirección de referencia y teléfono o correo.',
          'Copias de sustento según la constancia solicitada.',
        ],
      },
    ],
  },
];

function resolvePortalHref(portalKey: string): string {
  const { protocol, hostname, port } = window.location;
  const suffix = port ? `:${port}` : '';
  const root = hostname.includes('nikelyh.com') ? 'cauce.nikelyh.com' : 'cauce.ddev.site';
  const host = portalKey === 'cauce' ? root : `${portalKey}.${root}`;
  return `${protocol}//${host}${suffix}/#estudio-reporte`;
}

function renderBoundedUi(stage: HTMLElement, query: string): void {
  const normalized = query.toLowerCase();
  const matched =
    serviceGuides.find((g) => g.keywords.some((kw) => normalized.includes(kw))) || serviceGuides[serviceGuides.length - 1];

  stage.hidden = false;
  stage.innerHTML = '';

  const head = document.createElement('div');
  head.className = 'srv-gen__head';

  const kicker = document.createElement('span');
  kicker.className = 'mono';
  kicker.textContent = `Consulta: «${query}»`;

  const heading = document.createElement('h3');
  heading.textContent = matched.heading;

  const note = document.createElement('p');
  note.className = 'srv-gen__disclaimer';
  note.textContent = matched.disclaimer;

  head.appendChild(kicker);
  head.appendChild(heading);
  head.appendChild(note);
  stage.appendChild(head);

  const grid = document.createElement('div');
  grid.className = 'srv-gen__blocks';

  // Renderizador estricto por lista blanca de componentes permitidos
  matched.blocks.forEach((block) => {
    const card = document.createElement('div');
    card.className = 'srv-gen__block';

    const title = document.createElement('strong');
    title.textContent = block.title;
    card.appendChild(title);

    if (block.type === 'checklist' || block.type === 'steps') {
      const list = document.createElement(block.type === 'steps' ? 'ol' : 'ul');
      block.items.forEach((text) => {
        const li = document.createElement('li');
        li.textContent = text;
        list.appendChild(li);
      });
      card.appendChild(list);
    } else if (block.type === 'portal_redirect') {
      const p = document.createElement('p');
      p.textContent = block.body;
      const a = document.createElement('a');
      a.className = 'cta cta--solid';
      a.href = resolvePortalHref(block.portal);
      a.textContent = block.label;
      card.appendChild(p);
      card.appendChild(a);
    }

    grid.appendChild(card);
  });

  stage.appendChild(grid);
  animateStageSwap(stage);
}

export function initServiciosPortal(): void {
  const root = document.querySelector<HTMLElement>('[data-cauce-servicios]');
  if (!root) return;
  fetch('/cauce/api/procedures', { headers: { Accept: 'application/json' } })
    .then((response) => (response.ok ? response.json() : null))
    .then((data) => {
      if (Array.isArray(data?.procedures) && data.procedures.length > 0) serviceGuides = data.procedures;
    })
    .catch(() => {});

  const stage = root.querySelector<HTMLElement>('[data-srv-gen-stage]');
  const presets = root.querySelectorAll<HTMLButtonElement>('[data-intent-preset]');
  const searchForm = document.querySelector<HTMLFormElement>('[data-cauce-service-search]');
  const searchInput = searchForm?.querySelector<HTMLInputElement>('input');

  if (stage) {
    presets.forEach((btn) => {
      btn.addEventListener('click', () => {
        const q = btn.getAttribute('data-intent-preset') || '';
        if (searchInput) searchInput.value = q;
        renderBoundedUi(stage, q);
      });
    });

    if (searchForm && searchInput) {
      searchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const q = searchInput.value.trim();
        if (q) renderBoundedUi(stage, q);
      });
    }
  }

  // Filtro de catálogo estructurado
  const tablist = root.querySelector('[data-srv-cat-filters]');
  const catalog = root.querySelector('[data-srv-catalog]');
  if (tablist && catalog) {
    const tabs = tablist.querySelectorAll<HTMLButtonElement>('[data-srv-filter]');
    const entries = catalog.querySelectorAll<HTMLElement>('[data-srv-group]');

    tabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const filter = tab.getAttribute('data-srv-filter') || 'all';
        tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
        entries.forEach((entry) => {
          const visible = filter === 'all' || entry.getAttribute('data-srv-group') === filter;
          entry.hidden = !visible;
          if (visible) animateFeedbackReveal(entry);
        });
      });
    });
  }
}
