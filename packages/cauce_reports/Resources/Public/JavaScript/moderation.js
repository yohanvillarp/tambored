const dialog = document.querySelector('#cauce-action-dialog');
if (dialog instanceof HTMLDialogElement) {
    const cancel = dialog.querySelector('[data-cancel][autofocus]');
    const confirm = dialog.querySelector('[data-accept]');
    const submitted = new WeakSet();
    let pending = null;

    const dismiss = () => {
        const opener = pending?.button;
        pending = null;
        if (dialog.open) dialog.close();
        opener?.focus();
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-confirm-action]');
        const form = button?.form;
        if (!form || dialog.open || submitted.has(form) || !form.reportValidity()) return;
        pending = { form, button };
        document.querySelector('#cauce-action-title').textContent = button.textContent.trim();
        document.querySelector('#cauce-action-description').textContent = button.dataset.confirmMessage;
        confirm.textContent = button.textContent.trim();
        dialog.showModal();
        cancel.focus();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target.closest('[data-cancel]')) dismiss();
    });
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        dismiss();
    });
    dialog.addEventListener('close', () => {
        if (!dialog.open) dismiss();
    });

    // Neither the dialog nor its opening buttons are submitters.
    confirm.addEventListener('click', () => {
        if (!dialog.open || !pending) return;
        const { form, button } = pending;
        dismiss();
        if (submitted.has(form) || !form.isConnected || !form.reportValidity()) return;

        submitted.add(form);
        const action = document.createElement('input');
        action.type = 'hidden';
        action.name = 'action';
        action.value = button.dataset.confirmAction;
        const confirmation = action.cloneNode();
        confirmation.name = 'confirmedAction';
        form.append(action, confirmation);
        HTMLFormElement.prototype.submit.call(form);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target instanceof HTMLInputElement
            && event.target.type === 'text' && event.target.form?.matches('form[data-moderation-form]')) {
            event.preventDefault();
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form.matches('form[data-moderation-form]')) return;
        if (!event.submitter || submitted.has(form)) {
            event.preventDefault();
            return;
        }
        submitted.add(form);
    });

    for (const button of document.querySelectorAll('button[data-confirm-action]')) {
        button.disabled = false;
    }
}
