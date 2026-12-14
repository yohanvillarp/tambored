const CDN = 'https://unpkg.com/leaflet@1.9.4/dist/';
let loading: Promise<boolean> | undefined;

function loadAsset(element: HTMLLinkElement | HTMLScriptElement): Promise<boolean> {
  element.crossOrigin = 'anonymous';
  return new Promise((resolve) => {
    element.onload = () => resolve(true);
    element.onerror = () => {
      element.remove();
      resolve(false);
    };
    document.head.append(element);
  });
}

export function loadLeaflet(): Promise<boolean> {
  if (window.L) return Promise.resolve(true);
  loading ??= Promise.all([
    loadAsset(Object.assign(document.createElement('link'), {
      rel: 'stylesheet',
      href: CDN + 'leaflet.css',
      integrity: 'sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=',
    })),
    loadAsset(Object.assign(document.createElement('script'), {
      src: CDN + 'leaflet.js',
      integrity: 'sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=',
    })),
  ]).then(([stylesReady, scriptReady]) => stylesReady && scriptReady && Boolean(window.L));
  return loading;
}
