import { animate, inView, stagger } from 'motion';

const EASE_EDITORIAL: [number, number, number, number] = [0.22, 1, 0.36, 1];

function prefersReducedMotion(): boolean {
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export function animatePopoverOpen(panel: HTMLElement, items: NodeListOf<Element>): void {
  if (prefersReducedMotion()) return;

  animate(panel, { opacity: [0, 1], y: [-14, 0] }, { duration: 0.28, ease: EASE_EDITORIAL });

  if (items.length > 0) {
    animate(
      Array.from(items),
      { opacity: [0, 1], y: [10, 0] },
      { delay: stagger(0.032), duration: 0.32, ease: EASE_EDITORIAL }
    );
  }
}

export function animateStageSwap(element: Element | null): void {
  if (prefersReducedMotion() || !element) return;
  animate(element, { opacity: [0.2, 1], y: [10, 0] }, { duration: 0.34, ease: EASE_EDITORIAL });
}

export function animateFeedbackReveal(element: Element | null): void {
  if (prefersReducedMotion() || !element) return;
  animate(element, { opacity: [0, 1], y: [8, 0] }, { duration: 0.28, ease: EASE_EDITORIAL });
}

export function initIconMicrointeractions(): void {
  if (prefersReducedMotion()) return;

  // Microinteracción sutil en iconos de portales al recibir foco por teclado o puntero
  document.querySelectorAll<HTMLElement>('.portal-row__link, .mega-item__link').forEach((link) => {
    const icon = link.querySelector<SVGElement>('.portal-row__icon, .mega-item__icon');
    const arrow = link.querySelector<SVGElement>('.portal-row__arrow, .mega-item__arrow');
    if (!icon && !arrow) return;

    link.addEventListener('mouseenter', () => {
      if (icon) animate(icon, { scale: [1, 1.09] }, { duration: 0.22, ease: EASE_EDITORIAL });
      if (arrow) animate(arrow, { x: [0, 4] }, { duration: 0.2, ease: EASE_EDITORIAL });
    });

    link.addEventListener('mouseleave', () => {
      if (icon) animate(icon, { scale: 1 }, { duration: 0.2, ease: EASE_EDITORIAL });
      if (arrow) animate(arrow, { x: 0 }, { duration: 0.18, ease: EASE_EDITORIAL });
    });
  });
}

export function initScrollChoreography(): void {
  if (prefersReducedMotion()) return;

  const heroSections = Array.from(document.querySelectorAll<HTMLElement>('[data-cauce-block="hero"], .portal-masthead, .flagship-hero'));
  const uniqueHeroes = Array.from(new Set(heroSections));

  if (uniqueHeroes.length > 0) {
    uniqueHeroes.forEach((hero, index) => {
      const items = hero.querySelectorAll('[data-motion-hero]');
      if (items.length === 0) return;
      const run = () => {
        animate(
          Array.from(items),
          { opacity: [0, 1], y: [18, 0] },
          { delay: stagger(0.08), duration: 0.62, ease: EASE_EDITORIAL }
        );
      };
      if (index === 0) {
        run();
      } else {
        inView(hero, () => { run(); }, { margin: '-40px' });
      }
    });
  } else {
    const heroItems = document.querySelectorAll('[data-motion-hero]');
    if (heroItems.length > 0) {
      animate(
        Array.from(heroItems),
        { opacity: [0, 1], y: [18, 0] },
        { delay: stagger(0.08), duration: 0.62, ease: EASE_EDITORIAL }
      );
    }
  }

  // 1. Revelado fotográfico por máscara suave (sin rebote)
  document.querySelectorAll<HTMLElement>('[data-motion-media]').forEach((media) => {
    inView(
      media,
      () => {
        const img = media.querySelector('img');
        animate(
          media,
          { opacity: [0.25, 1], clipPath: ['inset(6% 0% 0% 0%)', 'inset(0% 0% 0% 0%)'] },
          { duration: 0.72, ease: EASE_EDITORIAL }
        );
        if (img) {
          animate(img, { scale: [1.045, 1] }, { duration: 0.9, ease: EASE_EDITORIAL });
        }
      },
      { margin: '-50px' }
    );
  });

  // 2. Declaraciones tipográficas editoriales (pausadas y sobrias)
  document.querySelectorAll<HTMLElement>('[data-motion-statement]').forEach((block) => {
    inView(
      block,
      () => {
        animate(block, { opacity: [0, 1], y: [14, 0] }, { duration: 0.65, ease: EASE_EDITORIAL });
      },
      { margin: '-50px' }
    );
  });

  // 3. Filas de índice arquitectónico y recorridos (desplazamiento lateral sutil)
  document.querySelectorAll<HTMLElement>('[data-motion-ledger]').forEach((ledger) => {
    inView(
      ledger,
      () => {
        const rows = ledger.querySelectorAll('[data-motion-row]');
        if (rows.length > 0) {
          animate(
            Array.from(rows),
            { opacity: [0, 1], x: [-12, 0] },
            { delay: stagger(0.06), duration: 0.5, ease: EASE_EDITORIAL }
          );
        }
      },
      { margin: '-50px' }
    );
  });

  // 4. Secciones estándar con ítems (directorio de portales, territorios, tarjetas)
  document.querySelectorAll('[data-motion-reveal]').forEach((section) => {
    if (section.querySelector('[data-motion-statement], [data-motion-ledger], [data-motion-media]')) {
      return;
    }
    inView(
      section,
      () => {
        const children = section.querySelectorAll('[data-motion-item]');
        if (children.length > 0) {
          animate(
            Array.from(children),
            { opacity: [0, 1], y: [16, 0] },
            { delay: stagger(0.055), duration: 0.48, ease: EASE_EDITORIAL }
          );
        } else {
          animate(section, { opacity: [0, 1], y: [16, 0] }, { duration: 0.48, ease: EASE_EDITORIAL });
        }
      },
      { margin: '-60px' }
    );
  });
}
