const initModeration = () => {
    const dialog = document.querySelector('#cauce-action-dialog');
    if (!(dialog instanceof HTMLDialogElement)) return;
    if (dialog.dataset.cauceInitialized === '1') return;
    dialog.dataset.cauceInitialized = '1';

    const title = dialog.querySelector('#cauce-action-title');
    const description = dialog.querySelector('#cauce-action-description');
    const cancel = dialog.querySelector('[data-cancel][autofocus]') ?? dialog.querySelector('[data-cancel]');
    const confirm = dialog.querySelector('[data-accept]');
    if (!(title instanceof HTMLElement) || !(description instanceof HTMLElement) || !(confirm instanceof HTMLButtonElement)) {
        return;
    }

    const submitted = new WeakSet();
    let pending = null;

    const enableConfirmButtons = () => {
        for (const button of document.querySelectorAll('button[data-confirm-action]')) {
            if (button instanceof HTMLButtonElement) {
                button.disabled = false;
            }
        }
        confirm.disabled = false;
    };

    const validateForm = (form) => {
        for (const field of form.elements) {
            if ((field instanceof HTMLTextAreaElement || field instanceof HTMLInputElement) && field.required) {
                if (field.value.trim() === '' && field.value.length > 0) {
                    field.setCustomValidity('Completa este campo sin dejarlo solo con espacios.');
                } else {
                    field.setCustomValidity('');
                }
            }
        }
        return form.reportValidity();
    };

    document.addEventListener('input', (event) => {
        const target = event.target;
        if ((target instanceof HTMLTextAreaElement || target instanceof HTMLInputElement) && target.required) {
            target.setCustomValidity('');
        }
    });

    const dismiss = (restoreFocus = true) => {
        const opener = pending?.button;
        pending = null;
        if (dialog.open) dialog.close();
        if (restoreFocus && opener instanceof HTMLElement && opener.isConnected) {
            opener.focus();
        }
    };

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) return;
        const button = event.target.closest('button[data-confirm-action]');
        if (!(button instanceof HTMLButtonElement)) return;
        const form = button.form;
        if (!(form instanceof HTMLFormElement) || dialog.open || submitted.has(form) || !validateForm(form)) return;

        pending = { form, button };
        title.textContent = button.textContent.trim();
        description.textContent = button.dataset.confirmMessage ?? '';
        confirm.textContent = button.textContent.trim();
        confirm.disabled = false;
        try {
            dialog.showModal();
            if (cancel instanceof HTMLElement) cancel.focus();
        } catch {
            dismiss(false);
            button.disabled = false;
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || (event.target instanceof Element && event.target.closest('[data-cancel]'))) {
            dismiss();
        }
    });
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        dismiss();
    });
    dialog.addEventListener('close', () => {
        if (pending) dismiss(false);
    });

    // Neither the dialog nor its opening buttons are submitters.
    confirm.addEventListener('click', () => {
        if (!dialog.open || !pending) return;
        const { form, button } = pending;
        if (submitted.has(form) || !form.isConnected) {
            dismiss();
            return;
        }
        dismiss(false);
        if (!validateForm(form)) {
            button.disabled = false;
            confirm.disabled = false;
            return;
        }

        submitted.add(form);
        button.disabled = true;
        confirm.disabled = true;

        for (const stale of form.querySelectorAll('input[data-cauce-confirm-field]')) {
            stale.remove();
        }
        const action = document.createElement('input');
        action.type = 'hidden';
        action.name = 'action';
        action.value = button.dataset.confirmAction ?? '';
        action.dataset.cauceConfirmField = '1';

        const confirmation = document.createElement('input');
        confirmation.type = 'hidden';
        confirmation.name = 'confirmedAction';
        confirmation.value = button.dataset.confirmAction ?? '';
        confirmation.dataset.cauceConfirmField = '1';

        form.append(action, confirmation);
        try {
            HTMLFormElement.prototype.submit.call(form);
        } catch {
            submitted.delete(form);
            action.remove();
            confirmation.remove();
            button.disabled = false;
            confirm.disabled = false;
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target instanceof HTMLInputElement
            && event.target.type === 'text' && event.target.form?.matches('form[data-moderation-form]')) {
            event.preventDefault();
        }
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('form[data-moderation-form]')) return;
        if (!event.submitter || submitted.has(form)) {
            event.preventDefault();
            return;
        }
        submitted.add(form);
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            for (const form of document.querySelectorAll('form[data-moderation-form]')) {
                submitted.delete(form);
                for (const stale of form.querySelectorAll('input[data-cauce-confirm-field]')) {
                    stale.remove();
                }
            }
            enableConfirmButtons();
        }
    });

    enableConfirmButtons();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initModeration, { once: true });
} else {
    initModeration();
}
