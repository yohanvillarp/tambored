import Modal from '@typo3/backend/modal.js';
import { SeverityEnum } from '@typo3/backend/enum/severity.js';

document.addEventListener('submit', (event) => {
    const form = event.target;
    const button = event.submitter;
    if (!(form instanceof HTMLFormElement) || !button?.dataset.confirm) return;

    const confirmation = form.elements.namedItem('confirmedAction');
    if (!(confirmation instanceof HTMLInputElement)) return;
    if (confirmation.value === button.value) return;
    event.preventDefault();
    const modal = Modal.confirm(button.textContent.trim(), button.dataset.confirm, SeverityEnum.warning);
    modal.addEventListener('confirm.button.ok', () => {
        confirmation.value = button.value;
        modal.hideModal();
        form.requestSubmit(button);
    }, { once: true });
});
