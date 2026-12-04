import { animateFeedbackReveal } from './motion';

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

function initBulletinFilters(): void {
  const tablist = document.querySelector('[data-tambo-bulletin-filters]');
  const list = document.querySelector('[data-tambo-bulletin-list]');
  if (!tablist || !list) return;

  const tabs = tablist.querySelectorAll<HTMLButtonElement>('[data-tambo-filter]');
  const items = list.querySelectorAll<HTMLElement>('[data-tambo-topic]');

  tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      const topic = tab.getAttribute('data-tambo-filter') || 'all';
      tabs.forEach((t) => t.setAttribute('aria-selected', String(t === tab)));

      items.forEach((item) => {
        const match = topic === 'all' || item.getAttribute('data-tambo-topic') === topic;
        item.hidden = !match;
        if (match) animateFeedbackReveal(item);
      });
    });
  });
}

function initRecentPublicReports(): void {
  const container = document.querySelector<HTMLElement>('[data-tambo-recent-reports]');
  if (!container) return;

  fetch('/cauce/api/reports/public', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : { reports: [] }))
    .then((data) => {
      const reports = Array.isArray(data.reports) ? data.reports.slice(0, 5) : [];
      container.innerHTML = '';

      if (reports.length === 0) {
        const empty = document.createElement('p');
        empty.style.color = 'var(--ink-muted)';
        empty.style.fontSize = '14px';
        empty.textContent = 'Aún no hay reportes públicos publicados en este momento.';
        container.appendChild(empty);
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
      container.textContent = 'No se pudieron cargar los casos recientes en este momento.';
    });
}

export function initTambopataPortal(): void {
  initBulletinFilters();
  initRecentPublicReports();
}
