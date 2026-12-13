type Resource = {
  title: string;
  text: string;
  url: string;
  page?: number;
  simulated?: boolean;
  durationMinutes?: number | null;
};

function resultItem(resource: Resource): HTMLLIElement {
  const item = document.createElement('li');
  const link = document.createElement('a');
  const url = new URL(resource.url, document.baseURI);
  link.textContent = resource.title;
  if (url.protocol === 'https:' || url.origin === location.origin) link.href = url.href;
  item.appendChild(link);
  if (resource.page) {
    const citation = document.createElement('span');
    citation.className = 'mono';
    citation.textContent = ` · Página ${resource.page}${resource.simulated ? ' · Documento de referencia' : ''}`;
    item.appendChild(citation);
  }
  if (resource.text) {
    const excerpt = document.createElement(resource.page ? 'blockquote' : 'p');
    excerpt.textContent = resource.text;
    item.appendChild(excerpt);
  }
  if (resource.durationMinutes) {
    const duration = document.createElement('small');
    duration.textContent = `Visita documentada: ${resource.durationMinutes} minutos. Confirma el traslado.`;
    item.appendChild(duration);
  }
  return item;
}

export function initResourceSearch(): void {
  document.querySelectorAll<HTMLFormElement>('[data-resource-search]').forEach((form) => {
    const region = form.closest('.resource-search');
    const results = region?.querySelector<HTMLOListElement>('[data-resource-results]');
    const status = region?.querySelector<HTMLElement>('[data-resource-status]');
    const button = form.querySelector<HTMLButtonElement>('button[type="submit"]');
    if (!results || !status || !button) return;

    button.disabled = false;
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (button.disabled) return;
      const data = new FormData(form);
      button.disabled = true;
      status.textContent = 'Buscando en los contenidos publicados…';
      results.replaceChildren();

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({
            scope: form.dataset.resourceSearch,
            query: data.get('query'),
            assisted: data.has('assisted'),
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

        const payload = await response.json() as { mode: string; assistedUnavailable?: boolean; results: Resource[] };
        const count = payload.results.length;
        status.textContent = count === 0
          ? form.dataset.resourceSearch === 'turismo' && Number(data.get('visitMinutes')) > 0
            ? 'No hay opciones con una duración documentada que coincidan. Consulta el catálogo o amplía el tiempo.'
            : 'No encontramos una referencia suficiente para esta consulta.'
          : `${count} ${count === 1 ? 'resultado' : 'resultados'} · ${payload.mode === 'live'
            ? 'Selección asistida'
            : payload.mode === 'test' ? 'Prueba local sin conexión a IA' : 'Búsqueda directa'}`;
        if (payload.assistedUnavailable) {
          status.textContent += ' La selección asistida no está disponible para esta consulta. Se utilizó la búsqueda directa.';
        }
        results.replaceChildren(...payload.results.map(resultItem));
      } catch {
        status.textContent = 'La búsqueda no está disponible. Puedes consultar las secciones y el catálogo del portal.';
      } finally {
        button.disabled = false;
      }
    });
  });
}
