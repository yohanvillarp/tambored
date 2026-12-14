import { richTextField } from './editorial-rte.js';

const errorText = {
  private_input: 'Retira los datos personales antes de continuar.',
  invalid_input: 'Introduce hasta 3000 caracteres.',
  limit: 'Se alcanzó el límite diario de asistencia.',
  forbidden: 'El formulario caducó o el campo ya no se puede editar. Recarga para continuar.',
  disabled: 'La asistencia editorial está deshabilitada.',
};

function element(tag, text = '') {
  const node = document.createElement(tag);
  node.textContent = text;
  return node;
}

function labeled(label, control) {
  const wrapper = element('label', label);
  wrapper.className = 'form-label d-block mb-3';
  wrapper.append(control);
  return wrapper;
}

export default class EditorialFieldDialog {
  constructor(selector, settings) {
    const trigger = document.querySelector(selector);
    trigger?.addEventListener('click', (event) => {
      event.preventDefault();
      const fields = [...document.querySelectorAll('[data-formengine-input-name], textarea[name]')]
        .filter((input) => input.getAttribute('data-formengine-input-name') === settings.fieldName || input.name === settings.fieldName);
      const field = fields.find((input) => input instanceof HTMLTextAreaElement
        || (input instanceof HTMLInputElement && input.type === 'text'));
      if (field?.disabled || field?.readOnly || !field) return;
      if (field.closest('typo3-rte-ckeditor-ckeditor5')) {
        const rich = richTextField(field);
        if (rich) this.open(field, settings, rich);
      } else {
        this.open(field, settings);
      }
    });
  }

  open(field, settings, rich = null) {
    const original = rich?.text ?? field.value;
    const dialog = element('dialog');
    dialog.className = 'modal modal-position-center modal-severity-default';
    dialog.style.setProperty('--typo3-modal-width', 'min(44rem, calc(100vw - 2rem))');
    dialog.style.setProperty('--typo3-modal-height', 'auto');

    const header = element('div');
    header.className = 'modal-header';
    const title = element('h2', 'Asistencia editorial');
    title.id = 'cauce-editorial-dialog-title';
    title.className = 'modal-header-title h5 mb-0';
    dialog.setAttribute('aria-labelledby', title.id);
    const closeBtn = element('button', '×');
    closeBtn.type = 'button';
    closeBtn.className = 'modal-header-close';
    closeBtn.setAttribute('aria-label', 'Cerrar');
    closeBtn.addEventListener('click', () => dialog.close());
    header.append(title, closeBtn);

    const body = element('div');
    body.className = 'modal-body';
    const test = settings.mode === 'test';
    const notice = element('p', test
      ? 'Modo de prueba local. La propuesta no se envía a OpenAI.'
      : 'Si solicitas una propuesta, el fragmento se enviará a OpenAI. Usa solo texto destinado a publicación.');
    notice.className = 'text-variant mb-3';
    const source = element('textarea');
    source.className = 'form-control mt-1';
    source.rows = 4;
    source.maxLength = 3000;
    source.value = original;
    const proposal = element('textarea');
    proposal.className = 'form-control mt-1';
    proposal.rows = 4;
    proposal.disabled = true;
    const operation = element('select');
    operation.className = 'form-select mt-1';
    Object.entries(settings.operations).forEach(([value, label]) => operation.add(new Option(label, value)));
    const confirmation = element('input');
    confirmation.type = 'checkbox';
    confirmation.id = 'cauce-editorial-confirm';
    confirmation.className = 'form-check-input';
    const confirmWrap = element('div');
    confirmWrap.className = 'form-check mb-3';
    const confirmLabel = element('label', 'Confirmo que este texto puede compartirse y no contiene información personal o confidencial.');
    confirmLabel.className = 'form-check-label';
    confirmLabel.htmlFor = confirmation.id;
    confirmWrap.append(confirmation, confirmLabel);
    const status = element('p');
    status.className = 'mb-0 small text-variant';
    status.setAttribute('role', 'status');
    const observations = element('ul');
    observations.className = 'mb-2 ps-3';
    const generate = element('button', 'Solicitar propuesta');
    generate.type = 'button';
    generate.className = 'btn btn-default';
    const accept = element('button', rich?.action || 'Usar en el campo');
    accept.type = 'button';
    accept.className = 'btn btn-primary';
    accept.disabled = true;
    const cancel = element('button', 'Cerrar');
    cancel.type = 'button';
    cancel.className = 'btn btn-default';
    cancel.addEventListener('click', () => dialog.close());

    const footer = element('div');
    footer.className = 'modal-footer';
    footer.append(cancel, generate, accept);
    const abort = new AbortController();
    dialog.addEventListener('close', () => {
      abort.abort();
      dialog.remove();
    });

    generate.addEventListener('click', async () => {
      if (!confirmation.checked || !source.value.trim()) {
        status.textContent = 'Añade texto y confirma que es apto para compartir.';
        return;
      }
      generate.disabled = true;
      accept.disabled = true;
      proposal.disabled = true;
      proposal.value = '';
      observations.replaceChildren();
      status.textContent = 'Preparando la propuesta…';
      try {
        const response = await fetch(settings.url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({
            table: settings.table, uid: settings.uid, field: settings.field, token: settings.token,
            operation: operation.value, text: source.value, confirmed: true,
          }),
          signal: abort.signal,
        });
        const result = await response.json();
        if (!response.ok) {
          status.textContent = errorText[result.error] || 'No se pudo obtener una propuesta. Puedes seguir editando.';
          return;
        }
        proposal.value = result.proposal;
        proposal.disabled = false;
        observations.replaceChildren(...result.observations.map((observation) => element('li', observation)));
        accept.disabled = false;
        status.textContent = 'Revisa y ajusta la propuesta antes de usarla.';
      } catch {
        if (!abort.signal.aborted) status.textContent = 'La asistencia no está disponible. Puedes seguir editando.';
      } finally {
        generate.disabled = false;
      }
    });

    accept.addEventListener('click', () => {
      if (rich ? !rich.unchanged() : field.value !== original) {
        status.textContent = 'El campo cambió desde que abriste la asistencia. Conserva el cambio y vuelve a abrirla.';
        return;
      }
      if (!proposal.value.trim() || (field.maxLength > 0 && proposal.value.length > field.maxLength)
        || (field instanceof HTMLInputElement && /[\r\n]/.test(proposal.value))) {
        status.textContent = 'La propuesta debe ajustarse a la longitud y el formato del campo.';
        return;
      }
      if (rich) {
        try {
          rich.apply(proposal.value.trim());
        } catch {
          status.textContent = 'Para reemplazar una selección en línea, usa una propuesta de una sola línea.';
          return;
        }
      } else {
        field.value = proposal.value.trim();
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.dispatchEvent(new Event('change', { bubbles: true }));
      }
      dialog.close();
    });

    body.append(notice, labeled('Texto original o notas', source), labeled('Operación', operation),
      confirmWrap, labeled('Propuesta editable', proposal), observations, status);
    dialog.append(header, body, footer);
    document.body.append(dialog);
    dialog.showModal();
  }
}
