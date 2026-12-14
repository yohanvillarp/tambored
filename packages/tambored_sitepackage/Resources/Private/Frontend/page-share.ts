export function initPageShare(): void {
  document.querySelectorAll<HTMLElement>('[data-page-share]').forEach((share) => {
    const url = share.dataset.shareUrl;
    const status = share.querySelector<HTMLElement>('[data-page-share-status]');
    if (!url || !status) return;

    const native = share.querySelector<HTMLButtonElement>('[data-share-native]');
    const payload = { title: document.title, url };
    if (native && navigator.share && (!navigator.canShare || navigator.canShare(payload))) {
      native.hidden = false;
      native.addEventListener('click', async () => {
        status.textContent = '';
        try {
          await navigator.share(payload);
        } catch (error) {
          if (!(error instanceof DOMException && error.name === 'AbortError')) {
            status.textContent = share.dataset.shareError ?? '';
          }
        }
      });
    }

    const copy = share.querySelector<HTMLButtonElement>('[data-share-copy]');
    if (copy && navigator.clipboard) {
      copy.hidden = false;
      copy.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(url);
          status.textContent = share.dataset.copiedLabel ?? '';
        } catch {
          status.textContent = share.dataset.copyError ?? '';
        }
      });
    }
  });
}
