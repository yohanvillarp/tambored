import { animate } from 'motion';

export type CauceAlertVariant = 'success' | 'warn' | 'info';

export interface CauceAlertDetail {
  label: string;
  value: string;
}

export interface CauceAlertOptions {
  variant: CauceAlertVariant;
  eyebrow?: string;
  title: string;
  message: string;
  code?: string;
  codeLabel?: string;
  copyLabel?: string;
  detailsTitle?: string;
  details?: CauceAlertDetail[];
  confirmLabel?: string;
  showKori?: boolean;
  onConfirm?: () => void;
  secondaryButton?: {
    label: string;
    onClick: () => void;
  };
  secondaryAction?: {
    label: string;
    href: string;
  };
}

const EASE_EDITORIAL: [number, number, number, number] = [0.22, 1, 0.36, 1];
const DIALOG_ID = 'cauce-alert-dialog';

function getOrCreateDialog(): HTMLDialogElement {
  const existing = document.getElementById(DIALOG_ID) as HTMLDialogElement | null;
  if (existing) return existing;

  const dialog = document.createElement('dialog');
  dialog.id = DIALOG_ID;
  dialog.className = 'cauce-dialog';
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
  document.body.appendChild(dialog);
  return dialog;
}

export function createKoriMiniSvg(variant: CauceAlertVariant): SVGSVGElement {
  const wrapper = document.createElement('div');
  const haloColor =
    variant === 'success'
      ? 'rgba(21,107,69,0.28)'
      : variant === 'warn'
        ? 'rgba(200,75,36,0.32)'
        : 'rgba(15,61,76,0.28)';

  wrapper.innerHTML = `
    <svg class="kori-svg kori-mini-svg" viewBox="0 0 140 140" width="76" height="76" aria-hidden="true">
      <circle cx="70" cy="70" r="56" fill="none" stroke="${haloColor}" stroke-width="2" />
      <g class="kori-body" data-mini-body>
        <g class="kori-tail">
          <path d="M54 94 L30 126 C35 128 43 126 49 120 L65 96 Z" fill="#0F3D4C" />
          <path d="M59 96 L43 130 C47 131 53 128 58 122 L69 98 Z" fill="#C84B24" />
        </g>
        <path d="M52 58 C46 78 50 100 66 106 C82 111 94 96 92 74 C90 58 80 48 68 48 C59 48 54 52 52 58 Z" fill="#C84B24" />
        <ellipse cx="70" cy="54" rx="14" ry="12" fill="#C84B24" />
        <g class="kori-wing" data-mini-wing>
          <path d="M58 64 C44 70 40 88 48 101 C56 104 68 96 72 82 C75 72 70 62 58 64 Z" fill="#9E3414" />
          <path d="M56 72 C46 77 44 89 49 98 C56 99 64 92 67 82 C68 76 63 70 56 72 Z" fill="#D99B26" />
          <path d="M52 84 C46 89 45 96 49 102 C55 103 61 97 63 90 C63 86 57 82 52 84 Z" fill="#0F3D4C" />
        </g>
        <g class="kori-head" data-mini-head>
          <g class="kori-crest" data-mini-crest>
            <path d="M62 28 C58 17 65 13 70 23" fill="none" stroke="#C84B24" stroke-width="4" stroke-linecap="round" />
            <path d="M69 26 C69 14 77 13 77 24" fill="none" stroke="#D99B26" stroke-width="3.6" stroke-linecap="round" />
            <path d="M75 28 C79 18 86 19 82 29" fill="none" stroke="#C84B24" stroke-width="3.2" stroke-linecap="round" />
          </g>
          <circle cx="71" cy="43" r="19" fill="#C84B24" />
          <path d="M66 31 C76 29 87 34 88 44 C88 52 79 56 71 54 C64 52 61 44 63 36 C63 34 64 32 66 31 Z" fill="#FAF8F3" />
          <path d="M84 37 C98 37 107 44 104 56 C100 52 94 50 86 50 Z" fill="#E6DFD1" />
          <path d="M97 41 C104 44 107 49 104 56 C101 52 98 50 94 49 Z" fill="#0A1512" />
          <path d="M85 50 C92 50 96 53 94 58 C89 59 84 56 83 52 Z" fill="#0A1512" />
          <circle cx="75" cy="42" r="5.6" fill="#0A1512" />
          <circle cx="76.5" cy="41.5" r="2.1" fill="#FAF8F3" />
        </g>
      </g>
      <g class="kori-sparkle" data-mini-sparkle opacity="${variant === 'success' ? '1' : '0'}">
        <path d="M114 22 L116.5 28.5 L123 31 L116.5 33.5 L114 40 L111.5 33.5 L105 31 L111.5 28.5 Z" fill="#D99B26" />
      </g>
    </svg>
  `;
  return wrapper.firstElementChild as SVGSVGElement;
}

export function showCauceAlert(options: CauceAlertOptions): void {
  const dialog = getOrCreateDialog();
  dialog.setAttribute('data-variant', options.variant);
  dialog.innerHTML = '';

  const box = document.createElement('div');
  box.className = 'cauce-dialog__box';

  const top = document.createElement('div');
  top.className = 'cauce-dialog__top';

  const eyebrow = document.createElement('span');
  eyebrow.className = 'mono cauce-dialog__eyebrow';
  eyebrow.textContent =
    options.eyebrow ||
    (options.variant === 'success'
      ? 'Confirmación · Kori'
      : options.variant === 'warn'
        ? 'Revisa antes de continuar · Kori'
        : 'Aviso · Kori');

  const closeBtn = document.createElement('button');
  closeBtn.type = 'button';
  closeBtn.className = 'cauce-dialog__close';
  closeBtn.setAttribute('aria-label', 'Cerrar aviso');
  closeBtn.textContent = '✕';
  closeBtn.addEventListener('click', () => dialog.close());

  top.appendChild(eyebrow);
  top.appendChild(closeBtn);
  box.appendChild(top);

  // Cabecera visual con Kori (activado por defecto en alertas interactivas)
  let miniSvg: SVGSVGElement | null = null;
  if (options.showKori !== false) {
    const heroRow = document.createElement('div');
    heroRow.className = 'cauce-dialog__hero';

    miniSvg = createKoriMiniSvg(options.variant);
    const copyCol = document.createElement('div');

    const title = document.createElement('h2');
    title.className = 'cauce-dialog__title';
    title.textContent = options.title;

    const msg = document.createElement('p');
    msg.className = 'cauce-dialog__message';
    msg.style.marginBottom = '0';
    msg.textContent = options.message;

    copyCol.appendChild(title);
    copyCol.appendChild(msg);
    heroRow.appendChild(miniSvg);
    heroRow.appendChild(copyCol);
    box.appendChild(heroRow);
  } else {
    const title = document.createElement('h2');
    title.className = 'cauce-dialog__title';
    title.textContent = options.title;
    box.appendChild(title);

    const msg = document.createElement('p');
    msg.className = 'cauce-dialog__message';
    msg.textContent = options.message;
    box.appendChild(msg);
  }

  if (options.code) {
    const codeWrap = document.createElement('div');
    codeWrap.className = 'cauce-dialog__code-box';
    if (options.copyLabel) codeWrap.classList.add('cauce-dialog__code-box--private');

    const codeMeta = document.createElement('div');
    const codeLabel = document.createElement('span');
    codeLabel.className = 'mono cauce-dialog__code-label';
    codeLabel.textContent = options.codeLabel ?? 'Código de seguimiento';
    const codeVal = document.createElement('strong');
    codeVal.className = 'mono cauce-dialog__code-val';
    codeVal.textContent = options.code;
    codeMeta.appendChild(codeLabel);
    codeMeta.appendChild(codeVal);

    const copyBtn = document.createElement('button');
    copyBtn.type = 'button';
    copyBtn.className = 'cta cta--outline cauce-dialog__copy';
    copyBtn.textContent = options.copyLabel ?? 'Copiar código';
    copyBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(options.code || '');
        copyBtn.textContent = 'Copiado';
        window.setTimeout(() => {
          copyBtn.textContent = options.copyLabel ?? 'Copiar código';
        }, 2000);
      } catch {
        copyBtn.textContent = options.copyLabel ? 'Copia el valor manualmente' : options.code || '';
      }
    });

    codeWrap.appendChild(codeMeta);
    codeWrap.appendChild(copyBtn);
    box.appendChild(codeWrap);
  }

  if (options.details && options.details.length > 0) {
    const detailsBox = document.createElement('div');
    detailsBox.className = 'cauce-dialog__details';

    if (options.detailsTitle) {
      const dTitle = document.createElement('span');
      dTitle.className = 'mono cauce-dialog__details-title';
      dTitle.textContent = options.detailsTitle;
      detailsBox.appendChild(dTitle);
    }

    const ul = document.createElement('ul');
    ul.className = 'cauce-dialog__list';
    options.details.forEach((item) => {
      const li = document.createElement('li');
      const lbl = document.createElement('strong');
      lbl.className = 'mono';
      lbl.textContent = item.label;
      const val = document.createElement('span');
      val.textContent = item.value;
      li.appendChild(lbl);
      li.appendChild(val);
      ul.appendChild(li);
    });
    detailsBox.appendChild(ul);
    box.appendChild(detailsBox);
  }

  const actions = document.createElement('div');
  actions.className = 'cauce-dialog__actions';

  if (options.secondaryButton) {
    const secBtn = document.createElement('button');
    secBtn.type = 'button';
    secBtn.className = 'cta cta--outline';
    secBtn.textContent = options.secondaryButton.label;
    secBtn.addEventListener('click', () => {
      dialog.close();
      options.secondaryButton?.onClick();
    });
    actions.appendChild(secBtn);
  }

  if (options.secondaryAction) {
    const sec = document.createElement('a');
    sec.className = 'cta cta--outline';
    sec.href = options.secondaryAction.href;
    sec.textContent = options.secondaryAction.label;
    sec.addEventListener('click', () => dialog.close());
    actions.appendChild(sec);
  }

  const confirmBtn = document.createElement('button');
  confirmBtn.type = 'button';
  confirmBtn.className = 'cta cta--solid';
  confirmBtn.textContent = options.confirmLabel || 'Entendido';
  confirmBtn.addEventListener('click', () => {
    dialog.close();
    options.onConfirm?.();
  });
  actions.appendChild(confirmBtn);

  box.appendChild(actions);
  dialog.appendChild(box);

  if (dialog.open) dialog.close();
  dialog.showModal();

  if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    animate(box, { opacity: [0, 1], y: [14, 0], scale: [0.97, 1] }, { duration: 0.26, ease: EASE_EDITORIAL });

    if (miniSvg) {
      const body = miniSvg.querySelector('[data-mini-body]');
      const head = miniSvg.querySelector('[data-mini-head]');
      const wing = miniSvg.querySelector('[data-mini-wing]');
      const sparkle = miniSvg.querySelector('[data-mini-sparkle]');

      if (options.variant === 'success') {
        if (body) animate(body, { y: [0, -6, 0] }, { duration: 0.55, ease: EASE_EDITORIAL });
        if (wing) animate(wing, { rotate: [0, -16, 0] }, { duration: 0.5, ease: EASE_EDITORIAL });
        if (sparkle) animate(sparkle, { scale: [0.5, 1.25, 1], rotate: [0, 24, 0] }, { duration: 0.6, ease: EASE_EDITORIAL });
      } else if (options.variant === 'warn') {
        if (head) animate(head, { rotate: [0, -10, 8, -4, 0] }, { duration: 0.6, ease: EASE_EDITORIAL });
        if (wing) animate(wing, { rotate: [0, -8, 0] }, { duration: 0.45, ease: EASE_EDITORIAL });
      } else {
        if (head) animate(head, { rotate: [0, 8, 0] }, { duration: 0.55, ease: EASE_EDITORIAL });
      }
    }
  }
}
