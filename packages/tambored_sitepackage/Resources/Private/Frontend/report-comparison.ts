type ComparisonReport = {
  publicCode: string;
  title: string;
  description?: string;
  evidence: Array<{ role: string; url: string }>;
  credit?: { label: string; url: string; license: string; licenseUrl: string; changes: string };
};

export function initReportComparison(): void {
  const wrappers = document.querySelectorAll<HTMLElement>('[data-cauce-compare]');
  if (wrappers.length === 0) return;
  fetch('/cauce/api/reports/comparison', { headers: { Accept: 'application/json' } })
    .then((response) => {
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      return response.json();
    })
    .then((data) => {
      const reports: ComparisonReport[] = Array.isArray(data?.reports) ? data.reports : [];
      wrappers.forEach((wrapper) => hydrateBeforeAfterComparator(wrapper, reports));
    })
    .catch(() => wrappers.forEach((wrapper) => {
      const status = wrapper.querySelector<HTMLElement>('[data-compare-code]');
      if (status) status.textContent = 'No se pudo cargar la comparación de fotografías.';
    }));
}

function hydrateBeforeAfterComparator(wrapper: HTMLElement, reports: ComparisonReport[]): void {
  const codeEl = wrapper.querySelector<HTMLElement>('[data-compare-code]');
  const selectEl = wrapper.querySelector<HTMLSelectElement>('[data-compare-select]');
  const beforeImg = wrapper.querySelector<HTMLImageElement>('[data-compare-before-img]');
  const beforeEmpty = wrapper.querySelector<HTMLElement>('[data-compare-before-empty]');
  const afterImg = wrapper.querySelector<HTMLImageElement>('[data-compare-after-img]');
  const afterEmpty = wrapper.querySelector<HTMLElement>('[data-compare-after-empty]');
  const description = wrapper.querySelector<HTMLElement>('[data-compare-description]');
  const credit = wrapper.querySelector<HTMLElement>('[data-compare-credit]');
  const source = wrapper.querySelector<HTMLAnchorElement>('[data-compare-source]');
  const license = wrapper.querySelector<HTMLAnchorElement>('[data-compare-license]');
  const changes = wrapper.querySelector<HTMLElement>('[data-compare-changes]');

  const withEvidence = reports.filter((r) => Array.isArray(r.evidence) && r.evidence.length > 0);
  if (withEvidence.length === 0) {
    if (codeEl) codeEl.textContent = 'Sin reportes públicos con evidencia fotográfica aún.';
    return;
  }

  withEvidence.sort((a, b) => {
    return b.evidence.length - a.evidence.length;
  });

  const paintReport = (report: ComparisonReport) => {
    const before = report.evidence.find((e) => e.role === 'before' && e.url);
    const after = report.evidence.find((e) => e.role === 'after' && e.url);

    if (codeEl) codeEl.textContent = `${report.credit ? 'Referencia documental' : report.publicCode} · ${report.title}`;
    if (description) {
      description.textContent = report.credit ? report.description ?? '' : '';
      description.hidden = !description.textContent;
    }
    if (credit && source && license && changes) {
      const attribution = report.credit;
      credit.hidden = !attribution;
      if (attribution) {
        source.href = attribution.url;
        source.textContent = attribution.label;
        license.href = attribution.licenseUrl;
        license.textContent = attribution.license;
        changes.textContent = ` · ${attribution.changes}`;
      }
    }

    if (before && beforeImg && beforeEmpty) {
      beforeImg.src = String(before.url);
      beforeImg.alt = report.credit ? 'Residuos dispersos junto al sendero de Pariaman antes de la limpieza' : `Evidencia inicial de ${report.publicCode}`;
      beforeImg.hidden = false;
      beforeEmpty.hidden = true;
    } else if (beforeImg && beforeEmpty) {
      beforeImg.hidden = true;
      beforeEmpty.hidden = false;
    }

    if (after && afterImg && afterEmpty) {
      afterImg.src = String(after.url);
      afterImg.alt = report.credit ? 'El mismo terreno junto al sendero de Pariaman tras el retiro de residuos' : `Evidencia posterior de ${report.publicCode}`;
      afterImg.hidden = false;
      afterEmpty.hidden = true;
    } else if (afterImg && afterEmpty) {
      afterImg.hidden = true;
      afterEmpty.hidden = false;
    }
  };

  if (selectEl && withEvidence.length > 1) {
    selectEl.innerHTML = '';
    withEvidence.forEach((rep, idx) => {
      const opt = document.createElement('option');
      opt.value = String(idx);
      opt.textContent = `${rep.publicCode} — ${rep.title}`;
      selectEl.appendChild(opt);
    });
    selectEl.hidden = false;
    selectEl.addEventListener('change', () => {
      const chosen = withEvidence[Number(selectEl.value)];
      if (chosen) paintReport(chosen);
    });
  }

  paintReport(withEvidence[0]);
}
