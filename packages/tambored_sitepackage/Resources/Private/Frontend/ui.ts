import { getPublicIndicators } from './public-indicators';
import {
  animateFeedbackReveal,
  animateNavOverlayClose,
  animateNavOverlayOpen,
  animateNavSceneSwap,
  animateStageSwap,
} from './motion';

declare global {
  interface Window {
    L?: any;
  }
}

const PORTAL_KEYS = ['cauce', 'tambopata', 'participa', 'transparencia', 'servicios', 'turismo', 'ambiente'] as const;

function resolvePortalOrigin(portalKey: string): string {
  const { protocol, hostname, port } = window.location;
  const portSuffix = port ? `:${port}` : '';

  let rootDomain = 'cauce.ddev.site';
  if (hostname === 'cauce.nikelyh.com' || hostname.endsWith('.cauce.nikelyh.com')) {
    rootDomain = 'cauce.nikelyh.com';
  } else if (hostname === 'cauce.ddev.site' || hostname.endsWith('.cauce.ddev.site')) {
    rootDomain = 'cauce.ddev.site';
  } else {
    const matched = PORTAL_KEYS.find((k) => hostname.startsWith(`${k}.`));
    if (matched) rootDomain = hostname.slice(matched.length + 1);
  }

  const host = portalKey === 'cauce' ? rootDomain : `${portalKey}.${rootDomain}`;
  return `${protocol}//${host}${portSuffix}`;
}

export function hydratePortalLinks(): void {
  document.querySelectorAll<HTMLAnchorElement>('a[data-cauce-portal]').forEach((anchor) => {
    const key = anchor.getAttribute('data-cauce-portal');
    if (!key || !(PORTAL_KEYS as readonly string[]).includes(key)) return;
    try {
      const currentUrl = new URL(anchor.getAttribute('href') || '/', window.location.origin);
      const hash = currentUrl.hash || '';
      const pathname = currentUrl.pathname && currentUrl.pathname !== '/' ? currentUrl.pathname : '/';
      anchor.setAttribute('href', `${resolvePortalOrigin(key)}${pathname}${hash}`);
    } catch {
      anchor.setAttribute('href', `${resolvePortalOrigin(key)}/`);
    }
  });
}

export function initAdaptiveHeaderAndPopover(): void {
  const header = document.querySelector<HTMLElement>('[data-cauce-header]');
  const toggles = Array.from(document.querySelectorAll<HTMLButtonElement>('[data-cauce-nav-toggle]'));
  const overlay = document.querySelector<HTMLElement>('[data-cauce-nav-overlay]');

  if (header) {
    let scrollFrame = 0;
    const syncScroll = () => {
      scrollFrame = 0;
      header.classList.toggle('is-scrolled', window.scrollY > 36);
    };
    window.addEventListener('scroll', () => {
      if (!scrollFrame) scrollFrame = requestAnimationFrame(syncScroll);
    }, { passive: true });
    syncScroll();
  }

  if (!overlay || toggles.length === 0) return;

  const portalList = overlay.querySelector<HTMLElement>('[data-nav-portal-list]');
  const previewLinks = Array.from(overlay.querySelectorAll<HTMLAnchorElement>('[data-nav-preview]'));
  const scenes = Array.from(overlay.querySelectorAll<HTMLElement>('[data-nav-scene]'));
  const insets = Array.from(overlay.querySelectorAll<HTMLElement>('[data-nav-inset]'));
  const metaBlock = overlay.querySelector<HTMLElement>('[data-nav-meta]');
  const labelOut = overlay.querySelector<HTMLElement>('[data-nav-label-out]');
  const descOut = overlay.querySelector<HTMLElement>('[data-nav-desc-out]');
  const creditOut = overlay.querySelector<HTMLElement>('[data-nav-credit-out]');
  const defaultPortal = overlay.getAttribute('data-active-portal') || 'cauce';
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
  const showsPhotos = window.matchMedia('(min-width: 921px)');
  const imageLoads = new WeakMap<HTMLImageElement, Promise<boolean>>();

  let isOpen = false;
  let activePreview = defaultPortal;
  let activeIndex = 0;
  let lastTrigger: HTMLButtonElement | null = null;
  let pendingPreview: { portalKey: string; animate: boolean } | null = null;
  let updatingPreview = false;

  const findScene = (portalKey: string) =>
    scenes.find((scene) => scene.dataset.navScene === portalKey) ?? scenes[0];
  const findInset = (portalKey: string) =>
    insets.find((inset) => inset.dataset.navInset === portalKey) ?? insets[0] ?? null;

  const decodePhoto = (frame: HTMLElement | null | undefined, priority: 'low' | 'auto' = 'low'): Promise<boolean> => {
    const image = frame?.querySelector<HTMLImageElement>('img[data-nav-src]');
    if (!image) return Promise.resolve(true);
    image.fetchPriority = priority;
    const existing = imageLoads.get(image);
    if (existing) return existing;
    image.srcset = image.dataset.navSrcset ?? '';
    image.src = image.dataset.navSrc ?? '';
    const loading = image.decode().then(() => {
      image.dataset.navReady = '';
      return true;
    }).catch(() => {
      image.removeAttribute('srcset');
      image.removeAttribute('src');
      imageLoads.delete(image);
      return false;
    });
    imageLoads.set(image, loading);
    return loading;
  };

  const preparePhotos = async (portalKey: string): Promise<boolean> => {
    const ready = await Promise.all([decodePhoto(findScene(portalKey), 'auto'), decodePhoto(findInset(portalKey), 'auto')]);
    return ready.every(Boolean);
  };

  const setBackgroundInert = (state: boolean) => {
    const main = document.querySelector<HTMLElement>('main');
    const footer = document.querySelector<HTMLElement>('footer');
    [main, footer].forEach((el) => {
      if (!el) return;
      (el as HTMLElement & { inert: boolean }).inert = state;
    });
  };

  const syncToggleUI = (open: boolean) => {
    header?.classList.toggle('is-menu-open', open);
    document.body.classList.toggle('is-nav-open', open);
    toggles.forEach((btn) => {
      btn.setAttribute('aria-expanded', String(open));
      const labelEl = btn.querySelector<HTMLElement>('[data-nav-toggle-label]');
      if (labelEl) {
        const nextLabel = open ? btn.getAttribute('data-label-close') : btn.getAttribute('data-label-open');
        if (nextLabel) labelEl.textContent = nextLabel;
      }
    });
  };

  const showPreview = (portalKey: string, shouldAnimate: boolean) => {
    const isChanging = portalKey !== activePreview;

    const matchedLink = previewLinks.find((a) => a.getAttribute('data-nav-preview') === portalKey);
    const matchedScene = findScene(portalKey);
    const matchedInset = findInset(portalKey);
    const previousScene = scenes.find((s) => s.classList.contains('is-active')) || null;
    const previousInset = insets.find((s) => s.classList.contains('is-active')) || null;

    const nextIndex = Number(matchedLink?.getAttribute('data-nav-index') ?? activeIndex);
    const direction: 1 | -1 = nextIndex >= activeIndex ? 1 : -1;
    activePreview = portalKey;
    activeIndex = Number.isNaN(nextIndex) ? 0 : nextIndex;

    previewLinks.forEach((a) => {
      a.classList.toggle('is-previewing', a.getAttribute('data-nav-preview') === portalKey);
    });

    scenes.forEach((scene) => {
      scene.classList.toggle('is-active', scene === matchedScene);
    });

    insets.forEach((inset) => {
      inset.classList.toggle('is-active', inset === matchedInset);
    });

    if (labelOut && matchedLink) {
      labelOut.textContent = matchedLink.getAttribute('data-nav-title') || '';
    }

    if (descOut && matchedLink) {
      descOut.textContent = matchedLink.dataset.navDesc || '';
    }

    if (creditOut && matchedScene) {
      creditOut.textContent = matchedScene.getAttribute('data-nav-credit') || '';
    }

    if (matchedScene && previousScene && shouldAnimate && isChanging && matchedScene !== previousScene) {
      animateNavSceneSwap({
        incomingScene: matchedScene,
        outgoingScene: previousScene,
        incomingInset: matchedInset,
        outgoingInset: previousInset,
        metaBlock,
        direction,
      });
    }
  };

  const updatePreview = async () => {
    updatingPreview = true;
    try {
      while (pendingPreview) {
        const requested = pendingPreview;
        pendingPreview = null;
        if (!showsPhotos.matches) {
          showPreview(requested.portalKey, false);
          continue;
        }
        const ready = await preparePhotos(requested.portalKey);
        if (isOpen && !pendingPreview && ready) {
          showPreview(requested.portalKey, requested.animate);
        }
      }
    } finally {
      updatingPreview = false;
    }
  };

  const setPreview = (portalKey: string, shouldAnimate: boolean) => {
    if (!isOpen || !portalKey) return;
    pendingPreview = { portalKey, animate: shouldAnimate };
    if (!updatingPreview) void updatePreview();
  };

  const connection = (navigator as Navigator & { connection?: { saveData?: boolean; effectiveType?: string } }).connection;
  const canPreload = () => showsPhotos.matches && !document.hidden
    && !connection?.saveData && !connection?.effectiveType?.endsWith('2g');
  // Warm only the primary image for this portal once initial loading has settled.
  const schedulePreload = () => {
    if (!canPreload()) return;
    window.setTimeout(() => {
      const warm = () => {
        if (canPreload() && !isOpen) void decodePhoto(findScene(defaultPortal));
      };
      if ('requestIdleCallback' in window) window.requestIdleCallback(warm);
      else warm();
    }, 1200);
  };
  if (document.readyState === 'complete') schedulePreload();
  else window.addEventListener('load', schedulePreload, { once: true });
  showsPhotos.addEventListener('change', () => {
    if (isOpen && showsPhotos.matches) setPreview(activePreview, false);
  });

  const getFocusableInModal = (): HTMLElement[] => {
    const visibleToggles = toggles.filter((btn) => btn.offsetParent !== null);
    const inside = Array.from(
      overlay.querySelectorAll<HTMLElement>('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')
    ).filter((el) => el.offsetParent !== null);
    return [...visibleToggles, ...inside];
  };

  const openMenu = (trigger: HTMLButtonElement) => {
    lastTrigger = trigger;
    isOpen = true;
    overlay.hidden = false;
    setBackgroundInert(true);
    syncToggleUI(true);
    setPreview(defaultPortal, false);
    animateNavOverlayOpen(overlay);

    // Mueve el foco al enlace del portal actual o primero disponible sin forzar scroll
    const initialFocus =
      overlay.querySelector<HTMLElement>('.nav-portal-link.is-current') ||
      overlay.querySelector<HTMLElement>('.nav-portal-link');
    window.setTimeout(() => {
      initialFocus?.focus({ preventScroll: true });
    }, 60);
  };

  const closeMenu = (restoreFocus: boolean) => {
    if (!isOpen) return;
    isOpen = false;
    pendingPreview = null;
    syncToggleUI(false);
    setBackgroundInert(false);

    animateNavOverlayClose(overlay, () => {
      if (!isOpen) {
        overlay.hidden = true;
      }
    });

    if (restoreFocus) {
      lastTrigger?.focus({ preventScroll: true });
    }
  };

  toggles.forEach((btn) => {
    btn.addEventListener('click', () => {
      if (isOpen) {
        closeMenu(true);
      } else {
        openMenu(btn);
      }
    });
  });

  previewLinks.forEach((link) => {
    const key = link.getAttribute('data-nav-preview') || '';
    link.addEventListener('mouseenter', () => {
      if (finePointer.matches) {
        portalList?.classList.add('has-hover');
        setPreview(key, true);
      }
    });
    link.addEventListener('focus', () => {
      setPreview(key, true);
    });
  });

  portalList?.addEventListener('mouseleave', () => {
    portalList.classList.remove('has-hover');
  });

  document.addEventListener('keydown', (event) => {
    if (!isOpen) return;

    if (event.key === 'Escape') {
      event.preventDefault();
      closeMenu(true);
      return;
    }

    if (event.key === 'Tab') {
      const focusable = getFocusableInModal();
      if (focusable.length === 0) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      const active = document.activeElement as HTMLElement | null;

      if (event.shiftKey && (active === first || !focusable.includes(active as HTMLElement))) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && active === last) {
        event.preventDefault();
        first.focus();
      }
    }
  });
}

export function initStoryExplorer(): void {
  document.querySelectorAll<HTMLElement>('[data-cauce-story]').forEach((explorer) => {
    const buttons = explorer.querySelectorAll<HTMLButtonElement>('[data-story-step]');
    const stage = explorer.querySelector('[data-story-stage]');
    const metaEl = explorer.querySelector('[data-stage-meta]');
    const titleEl = explorer.querySelector('[data-stage-title]');
    const descEl = explorer.querySelector('[data-stage-desc]');
    const artifactEl = explorer.querySelector('[data-stage-artifact]');

    const activate = (btn: HTMLButtonElement) => {
      buttons.forEach((b) => b.setAttribute('aria-selected', String(b === btn)));

      const num = btn.querySelector('.story-step__num')?.textContent?.trim() || '';
      const stepTitle = btn.querySelector('.story-step__title')?.textContent?.trim() || '';
      const stepCopy = btn.querySelector('.story-step__copy')?.textContent?.trim() || '';

      const meta = btn.getAttribute('data-stage-meta') || (num ? `Etapa ${num}` : '');
      const title = btn.getAttribute('data-stage-title') || stepTitle;
      const desc = btn.getAttribute('data-stage-desc') || stepCopy;
      const artifactTitle = btn.getAttribute('data-stage-artifact-title') || '';
      const artifactBody = btn.getAttribute('data-stage-artifact-body') || '';

      if (metaEl) metaEl.textContent = meta;
      if (titleEl) titleEl.textContent = title;
      if (descEl) descEl.textContent = desc;
      if (artifactEl) {
        artifactEl.innerHTML = '';
        if (artifactTitle) {
          const strong = document.createElement('strong');
          strong.style.display = 'block';
          strong.style.marginBottom = '6px';
          strong.style.color = '#ffffff';
          strong.textContent = artifactTitle;
          artifactEl.appendChild(strong);
        }
        if (artifactBody) {
          artifactEl.appendChild(document.createTextNode(artifactBody));
        }
      }

      animateStageSwap(stage);
    };

    buttons.forEach((btn) => {
      btn.addEventListener('click', () => activate(btn));
    });
  });
}

export async function refreshLiveIndicators(): Promise<void> {
  const containers = document.querySelectorAll<HTMLElement>('[data-cauce-live-indicators]');
  if (containers.length === 0) return;

  const markUnavailable = () => {
    containers.forEach((container) => {
      container.dataset.kpiState = 'unavailable';
      container.querySelectorAll<HTMLElement>('[data-kpi]').forEach((el) => {
        el.textContent = '—';
        el.title = 'Indicadores temporalmente no disponibles';
      });
    });
  };

  try {
    const data = await getPublicIndicators();
    if (!data || typeof data.countsByStatus !== 'object' || data.countsByStatus === null) {
      markUnavailable();
      return;
    }

    const amb = data.ambiente ?? null;
    const values: Record<string, number | null> = {
      publicTotal: typeof data.publicTotal === 'number' ? data.publicTotal : null,
      published: typeof data.countsByStatus.published === 'number' ? data.countsByStatus.published : null,
      in_intervention: typeof data.countsByStatus.in_intervention === 'number' ? data.countsByStatus.in_intervention : null,
      resolved: typeof data.countsByStatus.resolved === 'number' ? data.countsByStatus.resolved : null,
      pending_moderation: typeof data.countsByStatus.pending_moderation === 'number' ? data.countsByStatus.pending_moderation : null,
      scope_participacion: typeof data.countsByScope?.participacion === 'number' ? data.countsByScope.participacion : null,
      scope_ambiente: typeof data.countsByScope?.ambiente === 'number' ? data.countsByScope.ambiente : null,
      ambiente_total: typeof amb?.total === 'number' ? amb.total : (typeof data.countsByScope?.ambiente === 'number' ? data.countsByScope.ambiente : null),
      ambiente_published: typeof amb?.published === 'number' ? amb.published : null,
      ambiente_in_intervention: typeof amb?.in_intervention === 'number' ? amb.in_intervention : null,
      ambiente_resolved: typeof amb?.resolved === 'number' ? amb.resolved : null,
    };

    containers.forEach((container) => {
      container.dataset.kpiState = 'ready';
      if (container.hasAttribute('data-participation-summary')) {
        container.querySelectorAll<HTMLElement>('[data-kpi][data-kpi-origin]').forEach((node) => {
          const origin = node.dataset.kpiOrigin;
          if (origin !== 'operational' && origin !== 'synthetic') return;
          const summary = data.participationByOrigin?.[origin];
          const key = node.dataset.kpi ?? '';
          const count = key === 'publicTotal' ? summary?.publicTotal : summary?.countsByStatus[key];
          node.textContent = typeof count === 'number' ? String(count) : '—';
          if (typeof count === 'number') node.removeAttribute('title');
        });
        return;
      }
      Object.entries(values).forEach(([key, value]) => {
        container.querySelectorAll<HTMLElement>(`[data-kpi="${key}"]`).forEach((el) => {
          el.textContent = value === null ? '—' : String(value);
          if (value !== null) el.removeAttribute('title');
        });
      });
      let note = container.querySelector<HTMLElement>('[data-kpi-provenance-note]');
      if (data.includesSynthetic && data.countsByProvenance) {
        const p = data.countsByProvenance;
        if (!note) {
          note = document.createElement('p');
          note.className = 'cauce-kpi-provenance';
          note.setAttribute('data-kpi-provenance-note', '');
          container.appendChild(note);
        }
        note.textContent = `Indicadores de demostración: incluyen ${p.synthetic ?? 0} registros simulados · Operativos reales: ${p.operational ?? 0} · Históricos oficiales: ${p.historical ?? 0}.`;
      } else if (note) {
        note.remove();
      }
    });
  } catch {
    markUnavailable();
  }
}

export function initEvidenceComparators(): void {
  document.querySelectorAll('[data-cauce-compare]').forEach((wrapper) => {
    const range = wrapper.querySelector<HTMLInputElement>('[data-compare-range]');
    const stage = wrapper.querySelector<HTMLElement>('.compare-stage');
    if (!range || !stage) return;

    const update = () => stage.style.setProperty('--compare-pos', `${range.value}%`);
    range.addEventListener('input', update);
    update();
  });
}

export function initEcosystemFilters(): void {
  const stages = Array.from(document.querySelectorAll<HTMLElement>('[data-cauce-chapter-stage]'));
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');

  stages.forEach((stage) => {
    const triggers = Array.from(stage.querySelectorAll<HTMLButtonElement>('[data-chapter-trigger]'));
    const panels = Array.from(stage.querySelectorAll<HTMLElement>('[data-chapter-panel]'));
    const backdrops = Array.from(stage.querySelectorAll<HTMLElement>('[data-chapter-backdrop]'));
    if (triggers.length === 0) return;

    let activeKey = triggers[0].getAttribute('data-chapter-trigger') || '';

    const activate = (key: string, animatePanel: boolean) => {
      if (!key || key === activeKey) return;
      activeKey = key;

      triggers.forEach((btn) => {
        const current = btn.getAttribute('data-chapter-trigger') === key;
        btn.classList.toggle('is-active', current);
        btn.setAttribute('aria-pressed', String(current));
      });

      backdrops.forEach((bg) => {
        bg.classList.toggle('is-active', bg.getAttribute('data-chapter-backdrop') === key);
      });

      panels.forEach((panel) => {
        const current = panel.getAttribute('data-chapter-panel') === key;
        panel.hidden = !current;
        panel.classList.toggle('is-active', current);
        if (current && animatePanel) animateStageSwap(panel);
      });
    };

    triggers.forEach((btn) => {
      const key = btn.getAttribute('data-chapter-trigger') || '';
      btn.addEventListener('click', () => activate(key, true));
      btn.addEventListener('focus', () => activate(key, false));
      btn.addEventListener('mouseenter', () => {
        if (finePointer.matches) activate(key, true);
      });
    });
  });
}

export function initServiceSearchHint(): void {
  const form = document.querySelector<HTMLFormElement>('[data-cauce-service-search]');
  const hint = document.querySelector<HTMLElement>('[data-service-search-hint]');
  if (!form || !hint) return;
  form.addEventListener('submit', () => {
    const q = form.querySelector<HTMLInputElement>('input')?.value.trim();
    hint.textContent = q
      ? `Mostrando orientación disponible para «${q}».`
      : 'Escribe una palabra clave o el nombre del trámite que necesitas consultar.';
  });
}
