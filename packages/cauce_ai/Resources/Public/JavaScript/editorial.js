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
  wrapper.className = 'd-block mb-3';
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
    dialog.className = 'p-4 rounded border bg-body text-body';
    dialog.style.width = 'min(44rem, calc(100vw - 2rem))';
    const title = element('h2', 'Asistencia editorial');
    title.id = 'cauce-editorial-dialog-title';
    dialog.setAttribute('aria-labelledby', title.id);
    const test = settings.mode === 'test';
    const notice = element('p', test
      ? 'Modo de prueba local. La propuesta no se envía a OpenAI.'
      : 'Si solicitas una propuesta, el fragmento se enviará a OpenAI. Usa solo texto destinado a publicación.');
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
    confirmation.className = 'form-check-input ms-2';
    const status = element('p');
    status.setAttribute('role', 'status');
    const observations = element('ul');
    const generate = element('button', 'Solicitar propuesta');
    generate.className = 'btn btn-default me-2';
    const accept = element('button', rich?.action || 'Usar en el campo');
    accept.className = 'btn btn-primary me-2';
    accept.disabled = true;
    const cancel = element('button', 'Cerrar');
    cancel.className = 'btn btn-default';
    cancel.addEventListener('click', () => dialog.close());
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

    dialog.append(title, notice, labeled('Texto original o notas', source), labeled('Operación', operation),
      labeled('Confirmo que este texto puede compartirse y no contiene información personal o confidencial.', confirmation),
      labeled('Propuesta editable', proposal), observations, status, generate, accept, cancel);
    document.body.append(dialog);
    dialog.showModal();
  }
}
