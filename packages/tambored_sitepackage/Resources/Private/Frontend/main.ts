import '../../Public/Css/main.css';
import { initIconMicrointeractions } from './motion';
import {
  hydratePortalLinks,
  initAdaptiveHeaderAndPopover,
  initEcosystemFilters,
  initEvidenceComparators,
  initServiceSearchHint,
  initStoryExplorer,
  refreshLiveIndicators,
} from './ui';
import { initPageShare } from './page-share';
import { initResourceSearch } from './resource-search';

function init(): void {
  const participation = document.querySelector<HTMLElement>('[data-participation-map][data-participation-guide]');
  if (participation) {
    const forwardMovedSection = () => {
      const hash = location.hash;
      const page = /^(#mapa-publico$|#incidencia-[a-z0-9-]{1,32}(?:~comunicado-[1-9][0-9]{0,9})?$)/i.test(hash)
        ? participation.dataset.participationMap
        : ['#como-funciona', '#antes-y-despues'].includes(hash) ? participation.dataset.participationGuide : undefined;
      if (page) {
        const target = new URL(page, location.href);
        target.hash = hash;
        location.replace(target.href);
        return true;
      }
      return false;
    };
    if (forwardMovedSection()) return;
    window.addEventListener('hashchange', forwardMovedSection);
  }
  hydratePortalLinks();
  initAdaptiveHeaderAndPopover();
  initIconMicrointeractions();
  initPageShare();
  initEcosystemFilters();
  initStoryExplorer();
  initEvidenceComparators();
  initServiceSearchHint();
  initResourceSearch();

  if (document.querySelector('[data-scroll-hero], [data-scroll-clip], [data-cauce-scrolly]')) {
    // Apply scroll effects after an initial paint. The server renders the visible content.
    requestAnimationFrame(() => requestAnimationFrame(() => {
      void import('./scroll-motion').then((module) => module.initScrollChoreography());
    }));
  }

  if (document.querySelector('[data-trans-overview], [data-trans-indicators], [data-trans-traceability], [data-trans-doc-room]')) {
    // Start both consumers together so the proportional bars and totals share a request.
    void import('./transparencia').then((module) => {
      void refreshLiveIndicators();
      module.initTransparenciaPortal();
    });
  } else {
    void refreshLiveIndicators();
  }

  if (document.querySelector('[data-cauce-report-studio], [data-receipt-form]')) {
    void import('./participa').then((module) => module.initReportStudio());
  }
  if (document.querySelector('[data-cauce-tracker]')) {
    void import('./tracker').then((module) => module.initReportTracker());
  }
  if (document.querySelector('[data-cauce-public-map-section]')) {
    void import('./public-map').then((module) => module.initPublicMapSection());
  }
  if (document.querySelector('[data-cauce-compare]')) {
    void import('./report-comparison').then((module) => module.initReportComparison());
  }
  if (document.querySelector('[data-cauce-territory-map], #cauce-territory-map')) {
    void import('./territory-map').then((module) => module.initTerritoryMap());
  }
  if (document.querySelector('[data-tambo-recent-reports], [data-tambo-communiques], [data-tambo-pub-section]')) {
    void import('./tambopata').then((module) => module.initTambopataPortal());
  }
  if (document.querySelector('[data-cauce-servicios]')) {
    void import('./servicios').then((module) => module.initServiciosPortal());
  }
  if (document.querySelector('[data-cauce-turismo], [data-tur-planner]')) {
    void import('./turismo').then((module) => module.initTurismoPortal());
  }
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
else init();
