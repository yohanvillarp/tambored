import { animate } from 'motion';

export type KoriState = 'hidden' | 'enter' | 'scanning' | 'thinking' | 'found' | 'privacy_alert' | 'fallback';

const EASE_EDITORIAL: [number, number, number, number] = [0.22, 1, 0.36, 1];

const SCAN_PHRASES = [
  'Observando la escena y los detalles visibles…',
  'Identificando categoría y entorno urbano…',
  'Preparando una propuesta editable para ti…',
];

function prefersReducedMotion(): boolean {
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export class KoriMascotController {
  private root: HTMLElement;
  private head: SVGElement | null;
  private body: SVGElement | null;
  private wing: SVGElement | null;
  private tail: SVGElement | null;
  private crest: SVGElement | null;
  private pupil: SVGElement | null;
  private eyelid: SVGElement | null;
  private sparkle: SVGElement | null;
  private halo: SVGElement | null;
  private stateLabel: HTMLElement | null;
  private messageEl: HTMLElement | null;

  private activeControls: Array<{ stop?: () => void }> = [];
  private timers: number[] = [];

  constructor(root: HTMLElement) {
    this.root = root;
    this.head = root.querySelector('[data-kori-head]');
    this.body = root.querySelector('[data-kori-body]');
    this.wing = root.querySelector('[data-kori-wing]');
    this.tail = root.querySelector('[data-kori-tail]');
    this.crest = root.querySelector('[data-kori-crest]');
    this.pupil = root.querySelector('[data-kori-pupil]');
    this.eyelid = root.querySelector('[data-kori-eyelid]');
    this.sparkle = root.querySelector('[data-kori-sparkle]');
    this.halo = root.querySelector('[data-kori-halo]');
    this.stateLabel = root.querySelector('[data-kori-state-label]');
    this.messageEl = root.querySelector('[data-kori-message]');
  }

  private clearLoops(): void {
    this.activeControls.forEach((ctrl) => {
      try {
        ctrl.stop?.();
      } catch {
        // noop
      }
    });
    this.activeControls = [];
    this.timers.forEach((id) => window.clearInterval(id));
    this.timers = [];
  }

  private track(ctrl: { stop?: () => void }): void {
    this.activeControls.push(ctrl);
  }

  private startOrganicBlink(intervalMs: number): void {
    if (prefersReducedMotion() || !this.eyelid) return;
    const blinkTimer = window.setInterval(() => {
      if (!this.eyelid) return;
      animate(this.eyelid, { scaleY: [1, 26, 1] }, { duration: 0.22, ease: 'easeInOut' });
    }, intervalMs);
    this.timers.push(blinkTimer);
  }

  public setState(state: KoriState, customMessage?: string): void {
    this.clearLoops();
    this.root.setAttribute('data-kori-state', state);

    if (state === 'hidden') {
      this.root.hidden = true;
      return;
    }

    this.root.hidden = false;
    const reduced = prefersReducedMotion();

    if (state === 'enter') {
      if (this.stateLabel) this.stateLabel.textContent = 'Llegando';
      if (this.messageEl) this.messageEl.textContent = customMessage || 'Kori se acerca a revisar la fotografía…';

      if (!reduced) {
        this.track(animate(this.root, { opacity: [0, 1], y: [14, 0] }, { duration: 0.34, ease: EASE_EDITORIAL }));
        if (this.wing) {
          this.track(animate(this.wing, { rotate: [0, -18, 4, 0] }, { duration: 0.45, ease: EASE_EDITORIAL }));
        }
        if (this.crest) {
          this.track(animate(this.crest, { rotate: [0, -10, 0] }, { duration: 0.4, ease: EASE_EDITORIAL }));
        }
      }
      return;
    }

    if (state === 'scanning') {
      if (this.stateLabel) this.stateLabel.textContent = 'Analizando';
      let phraseIdx = 0;
      if (this.messageEl) this.messageEl.textContent = customMessage || SCAN_PHRASES[0];

      const phraseTimer = window.setInterval(() => {
        phraseIdx = (phraseIdx + 1) % SCAN_PHRASES.length;
        if (this.messageEl) this.messageEl.textContent = SCAN_PHRASES[phraseIdx];
      }, 1150);
      this.timers.push(phraseTimer);

      if (!reduced) {
        if (this.body) {
          this.track(animate(this.body, { y: [0, -2, 0] }, { duration: 2.0, repeat: Infinity, ease: 'easeInOut' }));
        }
        if (this.head) {
          this.track(
            animate(this.head, { rotate: [-2.2, 2.2, -1.2, 0] }, { duration: 2.6, repeat: Infinity, ease: 'easeInOut' })
          );
        }
        if (this.pupil) {
          this.track(
            animate(this.pupil, { x: [-2.2, 2.4, -1.2, 0], y: [-1, 1.2, -0.5, 0] }, { duration: 1.9, repeat: Infinity, ease: 'easeInOut' })
          );
        }
        if (this.wing) {
          this.track(animate(this.wing, { rotate: [0, -4, 0] }, { duration: 2.2, repeat: Infinity, ease: 'easeInOut' }));
        }
        if (this.tail) {
          this.track(animate(this.tail, { rotate: [-2.5, 3, -2.5] }, { duration: 2.6, repeat: Infinity, ease: 'easeInOut' }));
        }
        if (this.crest) {
          this.track(animate(this.crest, { rotate: [0, -4, 1.5, 0] }, { duration: 1.9, repeat: Infinity, ease: 'easeInOut' }));
        }
        if (this.halo) {
          this.track(animate(this.halo, { opacity: [0.3, 0.78, 0.3], scale: [0.97, 1.03, 0.97] }, { duration: 1.8, repeat: Infinity, ease: 'easeInOut' }));
        }
        this.startOrganicBlink(2600);
      }
      return;
    }

    if (state === 'thinking') {
      if (this.stateLabel) this.stateLabel.textContent = 'Evaluando';
      if (this.messageEl) this.messageEl.textContent = customMessage || 'Evaluando detalles con calma…';

      if (!reduced) {
        if (this.head) {
          this.track(animate(this.head, { rotate: [0, 3.5, 2] }, { duration: 1.8, repeat: Infinity, repeatType: 'reverse', ease: 'easeInOut' }));
        }
        if (this.body) {
          this.track(animate(this.body, { y: [0, -1.8, 0] }, { duration: 2.4, repeat: Infinity, ease: 'easeInOut' }));
        }
        this.startOrganicBlink(3400);
      }
      return;
    }

    if (state === 'found') {
      if (this.stateLabel) this.stateLabel.textContent = 'Propuesta lista';
      if (this.messageEl) {
        this.messageEl.textContent =
          customMessage || 'Listo. Revisa los campos prellenados y confirma o edita antes de enviar.';
      }

      if (!reduced) {
        if (this.body) {
          this.track(animate(this.body, { y: [0, -4, 0] }, { duration: 0.55, ease: EASE_EDITORIAL }));
        }
        if (this.head) {
          this.track(animate(this.head, { rotate: [0, -2.5, 1.5, 0] }, { duration: 0.55, ease: EASE_EDITORIAL }));
        }
        if (this.wing) {
          this.track(animate(this.wing, { rotate: [0, -12, 0] }, { duration: 0.5, ease: EASE_EDITORIAL }));
        }
        if (this.crest) {
          this.track(animate(this.crest, { rotate: [0, -6, 1.5, 0] }, { duration: 0.55, ease: EASE_EDITORIAL }));
        }
        if (this.sparkle) {
          this.track(animate(this.sparkle, { opacity: [0, 1, 0.85], scale: [0.5, 1.2, 1], rotate: [0, 22, 0] }, { duration: 0.65, ease: EASE_EDITORIAL }));
        }
      }
      return;
    }

    if (state === 'privacy_alert') {
      if (this.stateLabel) this.stateLabel.textContent = 'Revisar privacidad';
      if (this.messageEl) {
        this.messageEl.textContent =
          customMessage || 'Kori detectó posibles rostros o placas visibles. Verifica tu fotografía antes de enviarla.';
      }

      if (!reduced) {
        if (this.head) {
          this.track(animate(this.head, { rotate: [0, -3.5, 2.2, 0] }, { duration: 0.5, ease: EASE_EDITORIAL }));
        }
        if (this.halo) {
          this.track(animate(this.halo, { opacity: [0.4, 0.9, 0.4] }, { duration: 1.4, repeat: Infinity, ease: 'easeInOut' }));
        }
      }
      return;
    }

    if (state === 'fallback') {
      if (this.stateLabel) this.stateLabel.textContent = 'Modo manual';
      if (this.messageEl) {
        this.messageEl.textContent =
          customMessage || 'El análisis automático no respondió ahora. Puedes clasificar el reporte manualmente sin problema.';
      }

      if (!reduced && this.wing) {
        this.track(animate(this.wing, { rotate: [0, -10, 0] }, { duration: 0.45, ease: EASE_EDITORIAL }));
      }
    }
  }
}
