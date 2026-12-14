import { createKoriMiniSvg, type CauceAlertVariant } from './alerts';

const illustrations: Record<string, { tone: CauceAlertVariant; marker: string }> = {
  received: { tone: 'success', marker: '✓' },
  in_review: { tone: 'info', marker: '…' },
  action_needed: { tone: 'warn', marker: '?' },
  published: { tone: 'success', marker: '↗' },
  in_intervention: { tone: 'info', marker: '↻' },
  resolved: { tone: 'success', marker: '✓' },
  closed_without_publication: { tone: 'info', marker: '–' },
};

export function reportStatusView(root: HTMLElement, state: string, code = ''): HTMLElement | null {
  const artwork = illustrations[state];
  if (!artwork) return null;
  const copy = [...root.querySelectorAll<HTMLTemplateElement>('[data-report-status-copy]')]
    .find((template) => template.dataset.reportStatusCopy === state);
  if (!copy) return null;
  const content = document.createElement('div');
  content.className = 'cauce-report-status';
  content.dataset.reportStatus = state;
  const art = document.createElement('div');
  art.className = 'cauce-report-status__art';
  art.setAttribute('aria-hidden', 'true');
  const mark = document.createElement('span');
  mark.textContent = artwork.marker;
  art.append(createKoriMiniSvg(artwork.tone), mark);
  const text = document.createElement('div');
  if (code) {
    const identity = document.createElement('span');
    identity.className = 'mono';
    identity.textContent = code;
    text.append(identity);
  }
  text.append(copy.content.cloneNode(true));
  content.append(art, text);
  return content;
}
