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
import { initPageShare } from './page-share';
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
  initPageShare();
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
