import { animate, scroll, stagger } from 'motion';

// Curva ease-out de UI (Emil Kowalski / animate skill)
const EASE_OUT: [number, number, number, number] = [0.23, 1, 0.32, 1];
const EASE_CINEMATIC: [number, number, number, number] = [0.16, 1, 0.3, 1];

function prefersReducedMotion(): boolean {
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

// ============================================================================
// NIVEL 1 — FUNCIONAL (<240 ms) + NAVEGACIÓN INMERSIVA (apertura/cierre interrumpible)
// ============================================================================

let activeNavControls: Array<{ stop?: () => void }> = [];
let activeSceneControls: Array<{ stop?: () => void }> = [];

function stopControls(list: Array<{ stop?: () => void }>): void {
  list.forEach((ctrl) => {
    try {
      ctrl.stop?.();
    } catch {
      // ignora controles ya finalizados
    }
  });
  list.length = 0;
}

export function animateNavOverlayOpen(overlay: HTMLElement): void {
  stopControls(activeNavControls);

  const links = Array.from(overlay.querySelectorAll<HTMLElement>('.nav-portal-link'));
  const frame = overlay.querySelector<HTMLElement>('[data-nav-frame]');
  const activeImg = overlay.querySelector<HTMLElement>('.nav-scene.is-active img');
  const foot = overlay.querySelector<HTMLElement>('[data-nav-foot]');

  if (prefersReducedMotion()) {
    overlay.style.clipPath = 'none';
    activeNavControls.push(animate(overlay, { opacity: [0, 1] }, { duration: 0.16, ease: EASE_OUT }));
    return;
  }

  activeNavControls.push(
    animate(
      overlay,
      {
        opacity: [0.7, 1],
        clipPath: ['inset(0% 0% 100% 0%)', 'inset(0% 0% 0% 0%)'],
      },
      { duration: 0.38, ease: EASE_CINEMATIC }
    )
  );

  if (links.length > 0) {
    activeNavControls.push(
      animate(
        links,
        {
          opacity: [0, 1],
          transform: ['translateY(108%)', 'translateY(0%)'],
        },
        { delay: stagger(0.036, { startDelay: 0.08 }), duration: 0.36, ease: EASE_CINEMATIC }
      )
    );
  }

  if (frame) {
    activeNavControls.push(
      animate(
        frame,
        {
          opacity: [0.2, 1],
          clipPath: ['inset(10% 0% 0% 0%)', 'inset(0% 0% 0% 0%)'],
        },
        { delay: 0.08, duration: 0.44, ease: EASE_CINEMATIC }
      )
    );
  }

  if (activeImg) {
    activeNavControls.push(
      animate(activeImg, { transform: ['scale(1.08)', 'scale(1)'] }, { delay: 0.08, duration: 0.56, ease: EASE_CINEMATIC })
    );
  }

  if (foot) {
    activeNavControls.push(
      animate(
        foot,
        { opacity: [0, 1], transform: ['translateY(10px)', 'translateY(0px)'] },
        { delay: 0.16, duration: 0.28, ease: EASE_OUT }
      )
    );
  }
}

export function animateNavOverlayClose(overlay: HTMLElement, onComplete: () => void): void {
  stopControls(activeNavControls);

  if (prefersReducedMotion()) {
    const ctrl = animate(overlay, { opacity: [1, 0] }, { duration: 0.15, ease: EASE_OUT });
    activeNavControls.push(ctrl);
    ctrl.finished.then(onComplete).catch(onComplete);
    return;
  }

  const links = Array.from(overlay.querySelectorAll<HTMLElement>('.nav-portal-link'));
  if (links.length > 0) {
    activeNavControls.push(
      animate(
        links,
        { opacity: [1, 0], transform: ['translateY(0%)', 'translateY(-18%)'] },
        { duration: 0.18, ease: EASE_OUT }
      )
    );
  }

  const curtain = animate(
    overlay,
    {
      opacity: [1, 0.85],
      clipPath: ['inset(0% 0% 0% 0%)', 'inset(0% 0% 100% 0%)'],
    },
    { delay: 0.06, duration: 0.28, ease: EASE_OUT }
  );
  activeNavControls.push(curtain);
  curtain.finished.then(onComplete).catch(onComplete);
}

export interface NavSceneTransition {
  incomingScene: HTMLElement;
  outgoingScene: HTMLElement | null;
  incomingInset: HTMLElement | null;
  outgoingInset: HTMLElement | null;
  metaBlock: HTMLElement | null;
  direction: 1 | -1;
}

export function animateNavSceneSwap({
  incomingScene,
  outgoingScene,
  incomingInset,
  outgoingInset,
  metaBlock,
  direction,
}: NavSceneTransition): void {
  stopControls(activeSceneControls);

  if (prefersReducedMotion()) {
    incomingScene.style.clipPath = 'none';
    activeSceneControls.push(animate(incomingScene, { opacity: [0.3, 1] }, { duration: 0.16, ease: EASE_OUT }));
    if (incomingInset) {
      incomingInset.style.clipPath = 'none';
      activeSceneControls.push(animate(incomingInset, { opacity: [0.3, 1] }, { duration: 0.16, ease: EASE_OUT }));
    }
    if (metaBlock) {
      activeSceneControls.push(animate(metaBlock, { opacity: [0.4, 1] }, { duration: 0.16, ease: EASE_OUT }));
    }
    return;
  }

  // Dirección del barrido sincronizada con el movimiento en la lista (arriba/abajo)
  const enterClip = direction > 0 ? 'inset(100% 0% 0% 0%)' : 'inset(0% 0% 100% 0%)';
  const insetClip = direction > 0 ? 'inset(0% 0% 100% 0%)' : 'inset(100% 0% 0% 0%)';
  const driftY = direction > 0 ? '14px' : '-14px';

  if (outgoingScene && outgoingScene !== incomingScene) {
    outgoingScene.classList.add('is-leaving');
    const outImg = outgoingScene.querySelector<HTMLElement>('img');
    const outCtrl = animate(outgoingScene, { opacity: [1, 0] }, { duration: 0.34, ease: EASE_OUT });
    activeSceneControls.push(outCtrl);
    if (outImg) {
      activeSceneControls.push(
        animate(outImg, { transform: ['scale(1)', 'scale(0.96)'] }, { duration: 0.34, ease: EASE_OUT })
      );
    }
    outCtrl.finished.then(() => outgoingScene.classList.remove('is-leaving')).catch(() => {
      outgoingScene.classList.remove('is-leaving');
    });
  }

  const inImg = incomingScene.querySelector<HTMLElement>('img');
  activeSceneControls.push(
    animate(
      incomingScene,
      {
        opacity: [0.65, 1],
        clipPath: [enterClip, 'inset(0% 0% 0% 0%)'],
      },
      { duration: 0.42, ease: EASE_CINEMATIC }
    )
  );
  if (inImg) {
    activeSceneControls.push(
      animate(
        inImg,
        { transform: [`translateY(${driftY}) scale(1.1)`, 'translateY(0px) scale(1)'] },
        { duration: 0.56, ease: EASE_CINEMATIC }
      )
    );
  }

  // Capa superpuesta de encuadre secundario con ligero desfase y dirección inversa
  if (outgoingInset && outgoingInset !== incomingInset) {
    outgoingInset.classList.add('is-leaving');
    const outInsetCtrl = animate(outgoingInset, { opacity: [1, 0] }, { duration: 0.28, ease: EASE_OUT });
    activeSceneControls.push(outInsetCtrl);
    outInsetCtrl.finished.then(() => outgoingInset.classList.remove('is-leaving')).catch(() => {
      outgoingInset.classList.remove('is-leaving');
    });
  }

  if (incomingInset) {
    const insetImg = incomingInset.querySelector<HTMLElement>('img');
    activeSceneControls.push(
      animate(
        incomingInset,
        {
          opacity: [0.5, 1],
          clipPath: [insetClip, 'inset(0% 0% 0% 0%)'],
        },
        { delay: 0.055, duration: 0.4, ease: EASE_CINEMATIC }
      )
    );
    if (insetImg) {
      activeSceneControls.push(
        animate(
          insetImg,
          { transform: ['scale(1.14)', 'scale(1.02)'] },
          { delay: 0.055, duration: 0.54, ease: EASE_CINEMATIC }
        )
      );
    }
  }

  // Descripción y crédito sincronizados con la transición fotográfica
  if (metaBlock) {
    activeSceneControls.push(
      animate(
        metaBlock,
        { opacity: [0.28, 1], transform: [`translateY(${direction > 0 ? '8px' : '-8px'})`, 'translateY(0px)'] },
        { duration: 0.24, ease: EASE_OUT }
      )
    );
  }
}

export function animatePopoverOpen(panel: HTMLElement, items: NodeListOf<Element>): void {
  if (prefersReducedMotion()) {
    animate(panel, { opacity: [0, 1] }, { duration: 0.16, ease: EASE_OUT });
    return;
  }

  animate(panel, { opacity: [0, 1], transform: ['translateY(-8px)', 'translateY(0px)'] }, { duration: 0.22, ease: EASE_OUT });

  if (items.length > 0) {
    animate(
      Array.from(items),
      { opacity: [0, 1], transform: ['translateY(6px)', 'translateY(0px)'] },
      { delay: stagger(0.028), duration: 0.22, ease: EASE_OUT }
    );
  }
}

export function animateStageSwap(element: Element | null): void {
  if (!element) return;
  if (prefersReducedMotion()) {
    animate(element, { opacity: [0.4, 1] }, { duration: 0.16, ease: EASE_OUT });
    return;
  }
  animate(element, { opacity: [0.3, 1], transform: ['translateY(6px)', 'translateY(0px)'] }, { duration: 0.22, ease: EASE_OUT });
}

export function animateFeedbackReveal(element: Element | null): void {
  if (!element) return;
  if (prefersReducedMotion()) {
    animate(element, { opacity: [0, 1] }, { duration: 0.15, ease: EASE_OUT });
    return;
  }
  animate(element, { opacity: [0, 1], transform: ['translateY(5px)', 'translateY(0px)'] }, { duration: 0.2, ease: EASE_OUT });
}

export function initIconMicrointeractions(): void {
  // Microinteracciones de puntero fino gobernadas en CSS (@media (hover: hover) and (pointer: fine))
}

// ============================================================================
// NIVEL 2 Y 3 — EDITORIAL E INMERSIVO (scroll-linked clip-path, parallax y scrollytelling)
// ============================================================================

function initScrollHeroParallax(): void {
  document.querySelectorAll<HTMLElement>('[data-scroll-hero]').forEach((hero) => {
    const img = hero.querySelector<HTMLElement>('[data-scroll-hero-img]');
    const copy = hero.querySelector<HTMLElement>('[data-scroll-hero-copy]');

    if (img) {
      scroll(
        animate(
          img,
          { transform: ['translateY(0px) scale(1)', 'translateY(72px) scale(1.08)'] },
          { ease: 'linear' }
        ),
        { target: hero, offset: ['start start', 'end start'] }
      );
    }

    if (copy) {
      scroll(
        animate(
          copy,
          { opacity: [1, 0.18], transform: ['translateY(0px)', 'translateY(-40px)'] },
          { ease: 'linear' }
        ),
        { target: hero, offset: ['start start', 'end start'] }
      );
    }
  });
}

function initScrollClipMedia(): void {
  document.querySelectorAll<HTMLElement>('[data-scroll-clip]').forEach((frame) => {
    const img = frame.querySelector<HTMLElement>('img');

    scroll(
      animate(
        frame,
        { clipPath: ['inset(6% 7% 6% 7%)', 'inset(0% 0% 0% 0%)'] },
        { ease: 'linear' }
      ),
      { target: frame, offset: ['start 0.94', 'center 0.54'] }
    );

    if (img) {
      scroll(
        animate(
          img,
          { transform: ['scale(1.12)', 'scale(1)'] },
          { ease: 'linear' }
        ),
        { target: frame, offset: ['start 0.94', 'end 0.35'] }
      );
    }
  });
}

function initStickyScrollytelling(): void {
  const reduced = prefersReducedMotion();

  document.querySelectorAll<HTMLElement>('[data-cauce-scrolly]').forEach((section) => {
    const steps = Array.from(section.querySelectorAll<HTMLElement>('[data-scrolly-step]'));
    const scenes = Array.from(section.querySelectorAll<HTMLElement>('[data-scrolly-scene]'));
    const captionEl = section.querySelector<HTMLElement>('[data-scrolly-caption]');
    const counterEl = section.querySelector<HTMLElement>('[data-scrolly-counter]');
    const progressBar = section.querySelector<HTMLElement>('[data-scrolly-progress]');

    if (steps.length === 0 || scenes.length === 0) return;

    let activeIndex = 0;

    if (progressBar && !reduced) {
      scroll(
        animate(
          progressBar,
          { transform: ['scaleY(0.08)', 'scaleY(1)'] },
          { ease: 'linear' }
        ),
        { target: section, offset: ['start 0.25', 'end 0.85'] }
      );
    }

    const activateStep = (nextIndex: number) => {
      if (nextIndex < 0 || nextIndex >= steps.length) return;
      const sceneIndex = Math.min(nextIndex, scenes.length - 1);
      const isChanging = nextIndex !== activeIndex;
      activeIndex = nextIndex;

      steps.forEach((step, idx) => {
        step.classList.toggle('is-active', idx === nextIndex);
        const btn = step.querySelector<HTMLButtonElement>('[data-scrolly-trigger]');
        if (btn) btn.setAttribute('aria-current', idx === nextIndex ? 'step' : 'false');
      });

      if (counterEl) {
        counterEl.textContent = `${nextIndex + 1} / ${steps.length}`;
      }

      const activeScene = scenes[sceneIndex];
      if (captionEl && activeScene) {
        captionEl.textContent = activeScene.getAttribute('data-scene-credit') || '';
      }

      scenes.forEach((scene, idx) => {
        const isCurrent = idx === sceneIndex;
        scene.classList.toggle('is-active', isCurrent);

        if (isCurrent && isChanging) {
          const img = scene.querySelector<HTMLElement>('img');
          if (reduced) {
            animate(scene, { opacity: [0.25, 1] }, { duration: 0.22, ease: EASE_OUT });
          } else {
            animate(
              scene,
              {
                opacity: [0.35, 1],
                clipPath: ['inset(14% 0% 0% 0%)', 'inset(0% 0% 0% 0%)'],
              },
              { duration: 0.56, ease: EASE_CINEMATIC }
            );
            if (img) {
              animate(img, { transform: ['scale(1.06)', 'scale(1)'] }, { duration: 0.72, ease: EASE_CINEMATIC });
            }
          }
        }
      });
    };

    // Observa el paso central del viewport sin bloquear jamás el desplazamiento natural
    if (typeof IntersectionObserver !== 'undefined') {
      const observer = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (entry.isIntersecting) {
              const idx = Number((entry.target as HTMLElement).getAttribute('data-scrolly-step'));
              if (!Number.isNaN(idx)) activateStep(idx);
            }
          });
        },
        { rootMargin: '-38% 0px -38% 0px', threshold: 0 }
      );

      steps.forEach((step) => observer.observe(step));
    }

    // Acceso directo por clic o teclado en cada paso
    steps.forEach((step, idx) => {
      const trigger = step.querySelector<HTMLButtonElement>('[data-scrolly-trigger]');
      if (trigger) {
        trigger.addEventListener('click', () => activateStep(idx));
        trigger.addEventListener('focus', () => activateStep(idx));
      }
    });
  });
}

export function initScrollChoreography(): void {
  // Scrollytelling siempre activo (incluso con reduced motion usa crossfade suave y selección directa)
  initStickyScrollytelling();

  if (prefersReducedMotion()) return;

  // Nivel 2 y 3 vinculados al progreso real del desplazamiento (compositor-friendly, sin scrolljacking)
  initScrollHeroParallax();
  initScrollClipMedia();
}
