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

        const payload = await response.json() as { mode: string; selectionSource?: string; results: Resource[] };
        const count = payload.results.length;
        status.textContent = count === 0
          ? form.dataset.resourceSearch === 'turismo' && Number(data.get('visitMinutes')) > 0
            ? 'No hay opciones con una duración documentada que coincidan. Consulta el catálogo o amplía el tiempo.'
            : 'No encontramos contenidos publicados que respondan a esta consulta. Prueba con otras palabras.'
          : `${count} ${count === 1 ? 'resultado encontrado' : 'resultados encontrados'}`;
        if (count > 0 && payload.mode === 'live' && ['meta', 'meta-cache'].includes(payload.selectionSource ?? '')) {
          status.append(' · Selección asistida por IA');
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
