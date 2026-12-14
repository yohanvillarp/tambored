import '../../Public/Css/main.css';
import { initIconMicrointeractions, initScrollChoreography } from './motion';
import {
  hydratePortalLinks,
  initAdaptiveHeaderAndPopover,
  initEcosystemFilters,
  initEvidenceComparators,
  initServiceSearchHint,
  initStoryExplorer,
  initTerritoryMap,
  refreshLiveIndicators,
} from './ui';
import { initPublicMapSection, initReportComparison, initReportStudio } from './participa';
import { initTambopataPortal } from './tambopata';
import { initTransparenciaPortal } from './transparencia';
import { initServiciosPortal } from './servicios';
import { initTurismoPortal } from './turismo';
import { initReportTracker } from './tracker';
import { initResourceSearch } from './resource-search';

function onReady(fn: () => void): void {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', fn, { once: true });
  } else {
    fn();
  }
}

onReady(() => {
  hydratePortalLinks();
  initAdaptiveHeaderAndPopover();
  initScrollChoreography();
  initIconMicrointeractions();
  const share = document.querySelector<HTMLButtonElement>('[data-page-share]');
  if (share && (navigator.share || navigator.clipboard)) {
    share.hidden = false;
    share.addEventListener('click', async () => {
      const url = document.querySelector<HTMLLinkElement>('link[rel="canonical"]')?.href ?? window.location.href;
      const status = document.querySelector<HTMLElement>('[data-page-share-status]');
      try {
        if (navigator.share) {
          await navigator.share({ title: document.title, url });
          return;
        }
        await navigator.clipboard.writeText(url);
        if (status) status.textContent = share.dataset.copiedLabel ?? '';
      } catch (error) {
        if (status && !(error instanceof DOMException && error.name === 'AbortError')) {
          status.textContent = share.dataset.errorLabel ?? '';
        }
      }
    });
  }
  initEcosystemFilters();
  initStoryExplorer();
  initTerritoryMap();
  refreshLiveIndicators();
  initEvidenceComparators();
  initReportComparison();
  initServiceSearchHint();
  initReportStudio();
  initPublicMapSection();
  initTambopataPortal();
  initTransparenciaPortal();
  initServiciosPortal();
  initTurismoPortal();
  initReportTracker();
  initResourceSearch();
});
