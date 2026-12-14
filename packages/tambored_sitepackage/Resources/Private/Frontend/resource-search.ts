type EasterEgg = {
  key: string;
  illustration: 'map' | 'office' | 'river_rest' | 'theatre' | 'river_float' | string;
  title: string;
  message: string;
  action: string;
};

function ronsocoIllustration(kind: string): string {
  const base = '<ellipse cx="60" cy="68" rx="34" ry="7" fill="#E6E2D6"/>';
  const body = '<path d="M36 58c0-14 10-24 25-24 12 0 21 6 24 15 2 5 0 11-5 13H41c-3 0-5-2-5-4Z" fill="#7A5A43"/><ellipse cx="80" cy="44" rx="11" ry="9" fill="#8B684E"/><circle cx="74" cy="36" r="3" fill="#684B36"/><circle cx="84" cy="43" r="1.6" fill="#0C1210"/><path d="M88 47c1.5.5 2.5.5 3.5 0" stroke="#0C1210" stroke-width="1.3" stroke-linecap="round"/>';
  const scene: Record<string, string> = {
    map: `${base}<path d="M18 62l12-22 14 5 12-5-4 22-12 5-14-5-8 0Z" fill="#FAF9F6" stroke="#1B5E42" stroke-width="1.6"/><path d="M26 52c6-6 12 4 18-3" stroke="#C89B54" stroke-width="1.8" stroke-dasharray="3 2.5" fill="none"/>${body}`,
    office: `${base}<rect x="18" y="48" width="26" height="18" rx="2" fill="#FAF9F6" stroke="#0C1210" stroke-width="1.5"/><path d="M23 54h16M23 59h11" stroke="#1B5E42" stroke-width="1.5" stroke-linecap="round"/>${body}`,
    river_rest: `<path d="M12 68c16-5 32 5 48 0s32 5 48 0" stroke="#1B5E42" stroke-width="2" stroke-linecap="round" fill="none"/><path d="M20 74c14-3 28 3 42 0s28 3 38 0" stroke="#C89B54" stroke-width="1.4" stroke-linecap="round" fill="none"/>${body}`,
    theatre: `${base}<path d="M20 44c5-2 11-2 16 0v18c-5-2-11-2-16 0V44Z" fill="#FAF9F6" stroke="#1B5E42" stroke-width="1.5"/><path d="M36 44c5-2 11-2 16 0v18c-5-2-11-2-16 0V44Z" fill="#FAF9F6" stroke="#1B5E42" stroke-width="1.5"/><circle cx="28" cy="31" r="6" fill="#E3BC84" opacity="0.85"/><path d="M25.5 30h1M30.5 30h1M26 33c1.2 1.2 2.8 1.2 4 0" stroke="#0C1210" stroke-width="1.2" stroke-linecap="round"/>${body}`,
    river_float: `<path d="M10 60c18-6 36 6 54 0s36 6 46 0" stroke="#1B5E42" stroke-width="2.2" stroke-linecap="round" fill="none"/><path d="M16 68c16-4 32 4 48 0s32 4 40 0" stroke="#C89B54" stroke-width="1.5" stroke-linecap="round" fill="none"/>${body}`,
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
  title: string;
  text: string;
  url: string;
  portal?: string;
  category?: string;
  image?: string | null;
  page?: number;
  simulated?: boolean;
  durationMinutes?: number | null;
};

function resultItem(resource: Resource): HTMLLIElement {
  const item = document.createElement('li');
  item.className = 'resource-search__card';
  if (resource.category) {
    item.dataset.category = resource.category.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  }

  const body = document.createElement('div');
  body.className = 'resource-search__card-body';

  const metaParts: string[] = [];
  if (resource.category) metaParts.push(resource.category);
  if (resource.portal) metaParts.push(resource.portal);
  if (resource.page) {
    metaParts.push(`Página ${resource.page}${resource.simulated ? ' · Referencia' : ''}`);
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
  if (url.protocol === 'https:' || url.origin === location.origin) link.href = url.href;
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
    if (event.target === overlay) setOpen(false);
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
    const region = form.closest('.resource-search, [data-cauce-search-overlay]');
    const results = region?.querySelector<HTMLOListElement>('[data-resource-results]');
    const status = region?.querySelector<HTMLElement>('[data-resource-status]');
    const button = form.querySelector<HTMLButtonElement>('button[type="submit"]');
    if (!results || !status || !button) return;

    button.disabled = false;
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
            query,
            assisted: !data.has('directOnly'),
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
        results.replaceChildren(...payload.results.map(resultItem));
      } catch {
        status.textContent = 'La búsqueda no está disponible en este momento. Puedes navegar por las secciones del portal.';
      } finally {
        button.disabled = false;
      }
    });
  });
}
