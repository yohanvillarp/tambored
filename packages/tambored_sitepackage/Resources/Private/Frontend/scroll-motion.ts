import { animate, scroll } from 'motion';
import { EASE_OUT, EASE_CINEMATIC, prefersReducedMotion } from './motion';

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
