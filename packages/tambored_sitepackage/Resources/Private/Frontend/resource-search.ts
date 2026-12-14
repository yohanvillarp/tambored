type EasterEgg = {
  key: string;
  illustration: 'map' | 'office' | 'river_rest' | 'theatre' | 'river_float' | string;
  title: string;
  message: string;
  action: string;
};

function ronsocoIllustration(kind: string): string {
  const scene: Record<string, string> = {
    // 1. Leaning forward inspecting a folded map with a gold detour
    map: '<ellipse cx="62" cy="72" rx="38" ry="6" fill="#E6E2D6"/>'
      + '<path d="M12 67l12-20 14 5 11-5-4 20-11 5-14-5-8 0Z" fill="#FAF9F6" stroke="#1B5E42" stroke-width="1.5"/>'
      + '<path d="M19 57c5-5 10 4 16-3" stroke="#C89B54" stroke-width="1.8" stroke-dasharray="3 2" fill="none"/>'
      + '<path d="M52 67c0-15 11-26 26-26 11 0 18 7 18 17 0 6-3 9-8 9H52Z" fill="#7A5A43"/>'
      + '<path d="M55 46c-8-1-15 3-18 9-1.5 3 .5 7 4 8l14 1" fill="#8B684E"/>'
      + '<circle cx="53" cy="40" r="3" fill="#684B36"/>'
      + '<path d="M43 52l3.5 1" stroke="#0C1210" stroke-width="1.5" stroke-linecap="round"/>'
      + '<circle cx="40" cy="57" r="1.2" fill="#0C1210"/>',

    // 2. Seated upright at a desk with small glasses reviewing documents
    office: '<rect x="14" y="64" width="92" height="5" rx="2.5" fill="#D9D4C7"/>'
      + '<path d="M44 64c0-17 9-29 22-29s22 12 22 29H44Z" fill="#7A5A43"/>'
      + '<ellipse cx="66" cy="31" rx="14" ry="11" fill="#8B684E"/>'
      + '<circle cx="55" cy="22" r="3.2" fill="#684B36"/><circle cx="77" cy="22" r="3.2" fill="#684B36"/>'
      + '<circle cx="61" cy="31" r="3.6" stroke="#0C1210" stroke-width="1.3" fill="#FAF9F6" fill-opacity="0.35"/>'
      + '<circle cx="71" cy="31" r="3.6" stroke="#0C1210" stroke-width="1.3" fill="#FAF9F6" fill-opacity="0.35"/>'
      + '<path d="M64.6 31h2.8" stroke="#0C1210" stroke-width="1.2"/>'
      + '<rect x="20" y="48" width="22" height="16" rx="2" fill="#FAF9F6" stroke="#1B5E42" stroke-width="1.4"/>'
      + '<path d="M25 54h12M25 58h8" stroke="#1B5E42" stroke-width="1.4" stroke-linecap="round"/>',

    // 3. Curled calmly on the riverbank with closed serene eyes
    river_rest: '<path d="M10 69c18-5 36 5 54 0s34 5 46 0" stroke="#1B5E42" stroke-width="2" stroke-linecap="round" fill="none"/>'
      + '<path d="M22 76c14-3 28 3 42 0s24 3 34 0" stroke="#C89B54" stroke-width="1.4" stroke-linecap="round" fill="none"/>'
      + '<path d="M28 62c0-13 14-21 31-21 15 0 27 7 29 17 1 4-2 7-6 7H34c-4 0-6-1-6-3Z" fill="#7A5A43"/>'
      + '<ellipse cx="83" cy="54" rx="12" ry="8.5" fill="#8B684E"/>'
      + '<circle cx="76" cy="46" r="2.8" fill="#684B36"/>'
      + '<path d="M82 53c1.8 1.4 3.8 1.4 5.5 0" stroke="#0C1210" stroke-width="1.4" stroke-linecap="round"/>',

    // 4. Holding an open book with a subtle theatre mask motif
    theatre: '<ellipse cx="60" cy="72" rx="34" ry="6" fill="#E6E2D6"/>'
      + '<path d="M46 68c0-16 8-28 20-28 11 0 19 10 20 24 0 3-2 4-5 4H46Z" fill="#7A5A43"/>'
      + '<ellipse cx="63" cy="34" rx="12" ry="10" fill="#8B684E"/>'
      + '<circle cx="55" cy="25" r="3" fill="#684B36"/><circle cx="71" cy="25" r="3" fill="#684B36"/>'
      + '<circle cx="59" cy="34" r="1.4" fill="#0C1210"/><path d="M57 30.5c1.5-1.2 3.5-1.2 5 0" stroke="#0C1210" stroke-width="1.2" stroke-linecap="round"/>'
      + '<path d="M24 47c5-2 11-2 16 0v17c-5-2-11-2-16 0V47Z" fill="#FAF9F6" stroke="#1B5E42" stroke-width="1.4"/>'
      + '<path d="M40 47c5-2 11-2 16 0v17c-5-2-11-2-16 0V47Z" fill="#FAF9F6" stroke="#1B5E42" stroke-width="1.4"/>'
      + '<circle cx="92" cy="28" r="7" fill="#E3BC84" opacity="0.88"/>'
      + '<path d="M89.5 27h1M94.5 27h1M90 30.2c1.2 1.2 2.8 1.2 4 0" stroke="#0C1210" stroke-width="1.2" stroke-linecap="round"/>',

    // 5. Floating serenely half-submerged in the river current
    river_float: '<path d="M36 53c5-11 16-16 29-16 11 0 19 5 23 14" fill="#7A5A43"/>'
      + '<ellipse cx="83" cy="46" rx="12" ry="8.5" fill="#8B684E"/>'
      + '<circle cx="75" cy="38" r="2.8" fill="#684B36"/>'
      + '<path d="M83 44.5h4" stroke="#0C1210" stroke-width="1.5" stroke-linecap="round"/>'
      + '<path d="M8 54c14-5 28 5 42 0s28 5 42 0 16 3 20 1" stroke="#1B5E42" stroke-width="2.4" stroke-linecap="round" fill="none"/>'
      + '<path d="M16 64c16-4 32 4 48 0s30 4 40 0" stroke="#C89B54" stroke-width="1.5" stroke-linecap="round" fill="none"/>'
      + '<path d="M28 73c14-2.5 28 2.5 42 0s22 2.5 30 0" stroke="#1B5E42" stroke-opacity="0.45" stroke-width="1.3" stroke-linecap="round" fill="none"/>',
  };
  return `<svg viewBox="0 0 120 84" width="120" height="84" fill="none" aria-hidden="true">${scene[kind] ?? scene.river_rest}</svg>`;
}

function renderEasterEgg(egg: EasterEgg, onReset: () => void): HTMLLIElement {
  const item = document.createElement('li');
  item.className = 'resource-search__egg';

  const art = document.createElement('div');
  art.className = 'resource-search__egg-art';
  art.innerHTML = ronsocoIllustration(egg.illustration);

  const title = document.createElement('h3');
  title.className = 'resource-search__egg-title';
  title.textContent = egg.title;

  const msg = document.createElement('p');
  msg.className = 'resource-search__egg-msg';
  msg.textContent = egg.message;

  const btn = document.createElement('button');
  btn.type = 'button';
  btn.className = 'srv-filter-btn';
  btn.textContent = egg.action || 'Volver al cauce';
  btn.addEventListener('click', onReset);

  item.append(art, title, msg, btn);
  return item;
}

type Resource = {
  id: string;
  title: string;
  text: string;
  url: string;
  portal?: string;
  category?: string;
  image?: string | null;
  page?: number;
  documentIdentifier?: string;
  simulated?: boolean;
  durationMinutes?: number | null;
};

function resultItem(resource: Resource, inLibrary: boolean, featured: boolean): HTMLLIElement {
  const item = document.createElement('li');
  item.className = 'resource-search__card';
  if (featured) item.classList.add('resource-search__card--featured');
  if (resource.category) {
    item.dataset.category = resource.category.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  const body = document.createElement('div');
  body.className = 'resource-search__card-body';

  const metaParts: string[] = [];
  if (featured) metaParts.push('Coincidencia principal');
  if (resource.category) metaParts.push(resource.category);
  if (resource.portal) metaParts.push(resource.portal);
  if (resource.simulated) metaParts.push(resource.category === 'Documento' ? 'Documento de referencia' : 'Registro simulado');
  if (resource.page) {
    metaParts.push(`Página ${resource.page}`);
  }
  if (metaParts.length > 0) {
    const meta = document.createElement('div');
    meta.className = 'resource-search__card-meta';
    meta.textContent = metaParts.join(' · ');
    body.appendChild(meta);
  }

  const link = document.createElement('a');
  link.className = 'resource-search__card-title';
  const url = new URL(resource.url, document.baseURI);
  link.textContent = resource.title;
  if (featured) {
    const arrow = document.createElement('span');
    arrow.setAttribute('aria-hidden', 'true');
    arrow.textContent = ' ↗';
    link.appendChild(arrow);
  }
  if (url.protocol === 'https:' || url.origin === location.origin) link.href = url.href;
  if (inLibrary && resource.documentIdentifier) {
    const library = new URL(location.href);
    library.searchParams.set('documento', resource.documentIdentifier);
    if (resource.page) library.searchParams.set('pagina', String(resource.page)); else library.searchParams.delete('pagina');
    library.hash = 'lectura-documental';
    link.href = library.href;
    link.addEventListener('click', event => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      const opened = !window.dispatchEvent(new CustomEvent('cauce:open-document', {
        cancelable: true,
        detail: {
          identifier: resource.documentIdentifier, page: resource.page, excerpt: resource.page ? resource.text : undefined,
        },
      }));
      if (opened) event.preventDefault();
    });
  }
  body.appendChild(link);

  if (resource.text) {
    const excerpt = document.createElement(resource.page ? 'blockquote' : 'p');
    excerpt.className = 'resource-search__card-desc';
    excerpt.textContent = resource.text;
    body.appendChild(excerpt);
  }

  if (resource.durationMinutes) {
    const duration = document.createElement('small');
    duration.className = 'resource-search__card-note';
    duration.textContent = `Visita documentada: ${resource.durationMinutes} min. Confirma el traslado.`;
    body.appendChild(duration);
  }

  if (resource.image) {
    const imgUrl = new URL(resource.image, document.baseURI);
    if (imgUrl.protocol === 'https:' || imgUrl.origin === location.origin) {
      item.classList.add('resource-search__card--media');
      const img = document.createElement('img');
      img.className = 'resource-search__card-thumb';
      img.src = imgUrl.href;
      img.alt = '';
      img.loading = 'lazy';
      img.decoding = 'async';
      item.appendChild(img);
    }
  }

  item.appendChild(body);
  return item;
}

function initSearchOverlay(): void {
  const overlay = document.querySelector<HTMLElement>('[data-cauce-search-overlay]');
  const triggers = document.querySelectorAll<HTMLButtonElement>('[data-cauce-search-toggle]');
  if (!overlay || triggers.length === 0) return;

  const input = overlay.querySelector<HTMLInputElement>('input[name="query"]');
  const closeBtns = overlay.querySelectorAll<HTMLButtonElement>('[data-cauce-search-close]');
  let lastTrigger: HTMLElement | null = null;

  const setOpen = (open: boolean): void => {
    overlay.hidden = !open;
    overlay.classList.toggle('is-open', open);
    document.body.classList.toggle('is-search-open', open);
    triggers.forEach((btn) => btn.setAttribute('aria-expanded', open ? 'true' : 'false'));
    if (open) {
      requestAnimationFrame(() => input?.focus());
    } else if (lastTrigger) {
      lastTrigger.focus();
      lastTrigger = null;
    }
  };

  triggers.forEach((btn) => {
    btn.addEventListener('click', () => {
      const opening = Boolean(overlay.hidden);
      if (opening) lastTrigger = btn;
      setOpen(opening);
    });
  });

  closeBtns.forEach((btn) => btn.addEventListener('click', () => setOpen(false)));

  overlay.addEventListener('click', (event) => {
    if (event.target === overlay || (event.target instanceof Element
      && event.target.closest('.resource-search__card-title[href]')
      && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey)) {
      setOpen(false);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !overlay.hidden) {
      event.preventDefault();
      setOpen(false);
      return;
    }
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
      event.preventDefault();
      if (overlay.hidden) {
        lastTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : triggers[0];
        setOpen(true);
      } else {
        setOpen(false);
      }
    }
  });
}

export function initResourceSearch(): void {
  initSearchOverlay();

  document.querySelectorAll<HTMLFormElement>('[data-resource-search]').forEach((form) => {
    if (form.dataset.resourceSearch === 'turismo' && document.querySelector('[data-cauce-turismo]')) return;
    const region = form.closest('.resource-search, [data-cauce-search-overlay]');
    const results = region?.querySelector<HTMLOListElement>('[data-resource-results]');
    const status = region?.querySelector<HTMLElement>('[data-resource-status]');
    const button = form.querySelector<HTMLButtonElement>('button[type="submit"]');
    if (!results || !status || !button) return;

    button.disabled = false;
    form.querySelector('[data-trans-query-examples]')?.addEventListener('cauce:document-topics', event => {
      const container = event.currentTarget;
      if (!(container instanceof HTMLElement)) return;
      const input = form.querySelector<HTMLInputElement>('input[name="query"]');
      const topics = (event as CustomEvent<string[]>).detail;
      container.replaceChildren(...topics.map(topic => {
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.className = 'trans-topic';
        chip.textContent = topic;
        chip.addEventListener('click', () => { if (input) { input.value = topic; input.focus(); } });
        return chip;
      }));
    });
    form.querySelectorAll<HTMLButtonElement>('[data-resource-example]').forEach((chip) => {
      chip.addEventListener('click', () => {
        const inputEl = form.querySelector<HTMLInputElement>('input[name="query"]');
        if (!inputEl) return;
        inputEl.value = chip.dataset.resourceExample || chip.textContent || '';
        inputEl.focus();
      });
    });
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (button.disabled) return;
      const data = new FormData(form);
      const query = String(data.get('query') ?? '').trim();
      if (!query) return;

      button.disabled = true;
      status.textContent = 'Buscando en los contenidos publicados…';
      results.replaceChildren();

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({
            scope: form.dataset.resourceSearch,
            portalOnly: data.get('portalOnly') === 'current',
            query,
            assisted: form.dataset.resourceSearch === 'transparencia' ? data.has('allowAssistance') : !data.has('directOnly'),
            visitMinutes: Number(data.get('visitMinutes') || 0),
            landOnly: data.has('landOnly'),
          }),
        });
        if (response.status === 429) {
          status.textContent = 'Espera un minuto antes de volver a consultar.';
          return;
        }
        if (response.status === 400) {
          status.textContent = 'Escribe una consulta breve sin datos personales.';
          return;
        }
        if (!response.ok) throw new Error('resource-search');

        const payload = await response.json() as {
          mode: string;
          selectionSource?: string;
          easterEgg?: EasterEgg | null;
          featuredId?: string | null;
          results: Resource[];
        };
        const count = payload.results.length;
        if (count === 0 && payload.easterEgg) {
          status.textContent = '';
          const inputEl = form.querySelector<HTMLInputElement>('input[name="query"]');
          results.replaceChildren(
            renderEasterEgg(payload.easterEgg, () => {
              if (inputEl) {
                inputEl.value = '';
                inputEl.focus();
              }
              results.replaceChildren();
              status.textContent = '';
            })
          );
          return;
        }
        status.replaceChildren();
        if (count === 0) {
          status.textContent = form.dataset.resourceSearch === 'turismo' && Number(data.get('visitMinutes')) > 0
            ? 'No hay opciones con una duración documentada que coincidan. Consulta el catálogo o amplía el tiempo.'
            : 'No encontramos contenidos publicados que respondan a esta consulta. Prueba con otras palabras.';
        } else {
          const text = document.createElement('span');
          text.textContent = `${count} ${count === 1 ? 'resultado encontrado' : 'resultados encontrados'}`;
          const badge = document.createElement('span');
          const usedAi = payload.mode === 'live' && ['meta', 'meta-cache'].includes(payload.selectionSource ?? '');
          badge.className = usedAi ? 'cauce-ai-badge cauce-ai-badge--live' : 'cauce-ai-badge cauce-ai-badge--direct';
          badge.textContent = usedAi ? 'Selección asistida' : 'Búsqueda directa';
          status.append(text, badge);
        }
        const inLibrary = form.dataset.resourceSearch === 'transparencia' && Boolean(document.querySelector('[data-trans-doc-room]'));
        results.replaceChildren(...payload.results.map(resource => resultItem(resource, inLibrary, region?.matches('[data-cauce-search-overlay]') === true && resource.id === payload.featuredId)));
      } catch {
        status.textContent = 'La búsqueda no está disponible en este momento. Puedes navegar por las secciones del portal.';
      } finally {
        button.disabled = false;
      }
    });
  });
}
