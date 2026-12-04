import { refreshLiveIndicators } from './ui';
import { animateFeedbackReveal } from './motion';
import { showCauceAlert } from './alerts';
import { KoriMascotController } from './mascot';

const PUERTO_MALDONADO = { lat: -12.5933, lng: -69.1891 };
const MADRE_DE_DIOS_BOUNDS = { minLat: -13.5, maxLat: -9.8, minLng: -72.5, maxLng: -68.5 };

const STATUS_LABELS: Record<string, string> = {
  pending_moderation: 'En revisión',
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
};

const CATEGORY_LABELS: Record<string, string> = {
  bache: 'Bache en vía',
  residuos: 'Residuos sólidos',
  inundacion: 'Inundación o aniego',
  alumbrado: 'Alumbrado público',
  senalizacion: 'Señalización vial',
  espacio_publico: 'Espacio público',
  otro: 'Otro',
};

const CATEGORY_SCOPE_MAP: Record<string, string> = {
  bache: 'participacion',
  residuos: 'ambos',
  inundacion: 'ambos',
  alumbrado: 'participacion',
  senalizacion: 'participacion',
  espacio_publico: 'ambos',
  otro: 'ambos',
};

const STATUS_COLORS: Record<string, string> = {
  published: '#0f3d4c',
  in_intervention: '#c84b24',
  resolved: '#156b45',
};

function haversineMeters(lat1: number, lon1: number, lat2: number, lon2: number): number {
  const R = 6371000;
  const toRad = (d: number) => (d * Math.PI) / 180;
  const dLat = toRad(lat2 - lat1);
  const dLon = toRad(lon2 - lon1);
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
  return Math.round(2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
}

let cachedPublicReports: any[] = [];

function clampCoord(lat: number, lng: number): { lat: number; lng: number } {
  const safeLat = Math.min(MADRE_DE_DIOS_BOUNDS.maxLat, Math.max(MADRE_DE_DIOS_BOUNDS.minLat, lat));
  const safeLng = Math.min(MADRE_DE_DIOS_BOUNDS.maxLng, Math.max(MADRE_DE_DIOS_BOUNDS.minLng, lng));
  return { lat: Number(safeLat.toFixed(5)), lng: Number(safeLng.toFixed(5)) };
}

function createDemoImageDataUrl(): string {
  const canvas = document.createElement('canvas');
  canvas.width = 640;
  canvas.height = 420;
  const ctx = canvas.getContext('2d');
  if (!ctx) return '';

  ctx.fillStyle = '#dde5df';
  ctx.fillRect(0, 0, 640, 165);
  ctx.fillStyle = '#1b4d37';
  ctx.fillRect(0, 128, 640, 44);
  ctx.fillStyle = '#575c60';
  ctx.fillRect(0, 170, 640, 250);

  ctx.fillStyle = '#382a22';
  ctx.beginPath();
  ctx.ellipse(320, 295, 118, 44, 0.08, 0, Math.PI * 2);
  ctx.fill();
  ctx.fillStyle = '#6c584a';
  ctx.beginPath();
  ctx.ellipse(315, 290, 96, 31, 0.06, 0, Math.PI * 2);
  ctx.fill();

  ctx.fillStyle = 'rgba(10, 21, 18, 0.88)';
  ctx.fillRect(16, 16, 330, 42);
  ctx.fillStyle = '#ffffff';
  ctx.font = '600 14px system-ui, sans-serif';
  ctx.fillText('IMAGEN DE PRUEBA · CAUCE TAMBOPATA', 28, 42);

  return canvas.toDataURL('image/jpeg', 0.88);
}

function renderFeedback(container: HTMLElement, message: string, kind: 'warn' | 'info' | 'success'): void {
  container.innerHTML = '';
  const div = document.createElement('div');
  div.className = `notice notice--${kind}`;
  div.textContent = message;
  container.appendChild(div);
  animateFeedbackReveal(div);
}

export function initReportStudio(): void {
  const studio = document.querySelector<HTMLElement>('[data-cauce-report-studio]');
  if (!studio) return;

  const fileInput = studio.querySelector<HTMLInputElement>('#cauce-photo-input');
  const dropzone = studio.querySelector<HTMLElement>('[data-dropzone]');
  const previewWrap = studio.querySelector<HTMLElement>('[data-preview-wrap]');
  const previewImg = studio.querySelector<HTMLImageElement>('[data-preview-img]');
  const overlayHud = studio.querySelector<HTMLElement>('[data-overlay-hud]');
  const overlayCategory = studio.querySelector<HTMLElement>('[data-overlay-category]');
  const overlayMeta = studio.querySelector<HTMLElement>('[data-overlay-meta]');
  const segSvg = studio.querySelector<SVGElement>('[data-seg-svg]');
  const segToolbar = studio.querySelector<HTMLElement>('[data-seg-toolbar]');
  const btnSegToggle = studio.querySelector<HTMLButtonElement>('[data-btn-seg-toggle]');
  const scanBeam = studio.querySelector<HTMLElement>('[data-scan-beam]');
  const koriRoot = studio.querySelector<HTMLElement>('[data-kori-root]');
  const kori = koriRoot ? new KoriMascotController(koriRoot) : null;
  const btnVoice = studio.querySelector<HTMLButtonElement>('[data-btn-voice]');
  const voiceLabel = studio.querySelector<HTMLElement>('[data-voice-label]');
  const voiceStatus = studio.querySelector<HTMLElement>('[data-voice-status]');
  const catButtons = studio.querySelectorAll<HTMLButtonElement>('[data-cat-val]');
  const noteInput = studio.querySelector<HTMLInputElement>('#cauce-citizen-note');
  const btnAnalyze = studio.querySelector<HTMLButtonElement>('[data-btn-analyze]');
  const btnDemoImage = studio.querySelector<HTMLButtonElement>('[data-btn-demo-image]');
  const aiPanel = studio.querySelector<HTMLElement>('[data-ai-panel]');
  const aiModeBadge = studio.querySelector<HTMLElement>('[data-ai-mode-badge]');
  const aiSummary = studio.querySelector<HTMLElement>('[data-ai-summary]');
  const aiNotes = studio.querySelector<HTMLElement>('[data-ai-notes]');
  const privacyWarning = studio.querySelector<HTMLElement>('[data-privacy-warning]');

  const form = studio.querySelector<HTMLFormElement>('[data-report-form]');
  if (!form || !fileInput || !dropzone || !previewWrap || !previewImg || !overlayHud || !noteInput || !btnAnalyze || !btnDemoImage || !aiPanel || !aiModeBadge || !aiSummary || !aiNotes || !privacyWarning) {
    return;
  }

  const scopeSelect = form.querySelector<HTMLSelectElement>('#cauce-scope')!;
  const categorySelect = form.querySelector<HTMLSelectElement>('#cauce-category')!;
  const deptSelect = form.querySelector<HTMLSelectElement>('#cauce-department')!;
  const titleInput = form.querySelector<HTMLInputElement>('#cauce-title')!;
  const descInput = form.querySelector<HTMLTextAreaElement>('#cauce-description')!;
  const latInput = form.querySelector<HTMLInputElement>('#cauce-lat')!;
  const lngInput = form.querySelector<HTMLInputElement>('#cauce-lng')!;
  const consentInput = form.querySelector<HTMLInputElement>('#cauce-consent')!;
  const btnGeolocate = form.querySelector<HTMLButtonElement>('[data-btn-geolocate]')!;
  const btnSubmit = form.querySelector<HTMLButtonElement>('[data-btn-submit]')!;
  const feedbackEl = form.querySelector<HTMLElement>('[data-form-feedback]')!;

  let currentImageBase64 = '';

  const syncCategoryChips = (value: string) => {
    catButtons.forEach((btn) => {
      btn.setAttribute('aria-checked', String(btn.getAttribute('data-cat-val') === value));
    });
  };

  catButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const val = btn.getAttribute('data-cat-val') || 'bache';
      categorySelect.value = val;
      syncCategoryChips(val);
      const catScope = CATEGORY_SCOPE_MAP[val] || 'ambos';
      if (catScope !== 'ambos') scopeSelect.value = catScope;
    });
  });

  categorySelect.addEventListener('change', () => syncCategoryChips(categorySelect.value));

  // Toggle de capa de segmentación visual (preparada para SAM 3.1)
  if (btnSegToggle && segSvg) {
    btnSegToggle.addEventListener('click', () => {
      const active = btnSegToggle.getAttribute('aria-pressed') === 'true';
      const next = !active;
      btnSegToggle.setAttribute('aria-pressed', String(next));
      segSvg.toggleAttribute('hidden', !next);
      const label = btnSegToggle.querySelector('span');
      if (label) label.textContent = next ? 'Ocultar capa de segmentación' : 'Mostrar capa de segmentación';
    });
  }

  // Captura de nota de voz vía MediaRecorder (preparada para Muse Voice Transcribe)
  if (btnVoice && voiceLabel && voiceStatus) {
    let recorder: MediaRecorder | null = null;
    let stream: MediaStream | null = null;
    let timerId: number | null = null;
    let seconds = 0;

    const stopRecording = () => {
      if (timerId !== null) window.clearInterval(timerId);
      timerId = null;
      if (recorder && recorder.state !== 'inactive') recorder.stop();
      if (stream) stream.getTracks().forEach((t) => t.stop());
      stream = null;
      btnVoice.setAttribute('aria-pressed', 'false');
      voiceLabel.textContent = 'Grabar nota de voz';
    };

    btnVoice.addEventListener('click', async () => {
      if (recorder && recorder.state === 'recording') {
        stopRecording();
        return;
      }
      if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
        voiceStatus.textContent = 'Tu navegador no permite grabación de audio; escribe tu nota directamente.';
        return;
      }
      try {
        stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        const chunks: BlobPart[] = [];
        recorder = new MediaRecorder(stream);
        seconds = 0;

        recorder.ondataavailable = (e) => {
          if (e.data.size > 0) chunks.push(e.data);
        };
        recorder.onstop = () => {
          const blob = new Blob(chunks, { type: recorder?.mimeType || 'audio/webm' });
          const reader = new FileReader();
          reader.onload = async () => {
            const raw = String(reader.result || '');
            const audioBase64 = raw.includes(',') ? raw.split(',')[1] : raw;
            voiceStatus.textContent = 'Transcribiendo la nota…';
            try {
              const response = await fetch('/cauce/api/audio/transcribe', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ audioBase64, mime: blob.type }),
              });
              const data = await response.json();
              const transcript = String(data.proposal?.transcript || '');
              if (response.ok && transcript && !noteInput.value) noteInput.value = transcript;
              voiceStatus.textContent = data.mode === 'simulated'
                ? 'Transcripción simulada. Revísala antes de enviar el reporte.'
                : 'Transcripción lista. Revísala antes de enviar el reporte.';
            } catch {
              voiceStatus.textContent = 'No se pudo transcribir. Escribe la nota manualmente.';
            }
          };
          reader.readAsDataURL(blob);
        };

        recorder.start();
        btnVoice.setAttribute('aria-pressed', 'true');
        voiceLabel.textContent = 'Detener (0 s)';
        voiceStatus.textContent = 'Grabando nota de voz (máx. 20 segundos)…';

        timerId = window.setInterval(() => {
          seconds += 1;
          voiceLabel.textContent = `Detener (${seconds} s)`;
          if (seconds >= 20) stopRecording();
        }, 1000);
      } catch {
        voiceStatus.textContent = 'No se otorgó permiso de micrófono. Puedes escribir la nota manualmente.';
      }
    });
  }

  const setImageDataUrl = (dataUrl: string) => {
    const parts = dataUrl.split(',');
    currentImageBase64 = parts.length > 1 ? parts[1] : dataUrl;
    previewImg.src = dataUrl;
    previewWrap.hidden = false;
    overlayHud.hidden = true;
    if (segSvg) segSvg.setAttribute('hidden', '');
    if (segToolbar) segToolbar.hidden = true;
    if (scanBeam) scanBeam.hidden = true;
    kori?.setState('hidden');
    if (btnSegToggle) btnSegToggle.setAttribute('aria-pressed', 'false');
    btnAnalyze.disabled = false;
    animateFeedbackReveal(previewWrap);
  };

  const handleFile = (file?: File | null) => {
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
      renderFeedback(feedbackEl, 'Formato no admitido. Elige una fotografía JPEG, PNG o WebP.', 'warn');
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      renderFeedback(feedbackEl, 'La fotografía supera el límite de 5 MB.', 'warn');
      return;
    }
    const reader = new FileReader();
    reader.onload = () => {
      if (typeof reader.result === 'string') setImageDataUrl(reader.result);
    };
    reader.readAsDataURL(file);
  };

  fileInput.addEventListener('change', () => handleFile(fileInput.files?.[0]));

  dropzone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropzone.classList.add('is-dragover');
  });
  dropzone.addEventListener('dragleave', () => dropzone.classList.remove('is-dragover'));
  dropzone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropzone.classList.remove('is-dragover');
    handleFile(e.dataTransfer?.files?.[0]);
  });

  btnDemoImage.addEventListener('click', () => {
    const dataUrl = createDemoImageDataUrl();
    if (dataUrl) {
      setImageDataUrl(dataUrl);
      if (!noteInput.value) {
        noteInput.value = 'Hundimiento en la calzada cerca de la esquina principal';
      }
    }
  });

  scopeSelect.addEventListener('change', () => {
    const selectedScope = scopeSelect.value;
    const catScope = CATEGORY_SCOPE_MAP[categorySelect.value] || 'ambos';
    if (catScope !== 'ambos' && catScope !== selectedScope) {
      categorySelect.value = selectedScope === 'ambiente' ? 'residuos' : 'bache';
    }
  });

  const requestSegmentation = async () => {
    if (!currentImageBase64 || !segSvg) return;
    const response = await fetch('/cauce/api/reports/segment', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        imageBase64: currentImageBase64,
        prompt: noteInput.value.trim() || 'incidencia',
      }),
    });
    const data = await response.json();
    const boxes = data.proposal?.boxes;
    if (!response.ok || !Array.isArray(boxes)) return;
    segSvg.querySelectorAll('[data-seg-box]').forEach((node) => node.remove());
    boxes.forEach((box: { x: number; y: number; width: number; height: number }) => {
      const rect = document.createElementNS('http://www.w3.org/2000/svg', 'rect');
      rect.setAttribute('data-seg-box', '');
      rect.setAttribute('class', 'preview-seg-box');
      rect.setAttribute('x', String(box.x * 640));
      rect.setAttribute('y', String(box.y * 420));
      rect.setAttribute('width', String(box.width * 640));
      rect.setAttribute('height', String(box.height * 420));
      segSvg.appendChild(rect);
    });
  };

  btnAnalyze.addEventListener('click', async () => {
    if (!currentImageBase64) return;
    btnAnalyze.disabled = true;
    btnAnalyze.textContent = 'Analizando fotografía…';

    if (scanBeam) scanBeam.hidden = false;
    kori?.setState('enter');
    const scanStartTimer = window.setTimeout(() => kori?.setState('scanning'), 260);
    const thinkingTimer = window.setTimeout(() => kori?.setState('thinking'), 1800);
    const startedAt = performance.now();

    try {
      const response = await fetch('/cauce/api/reports/analyze', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          scope: scopeSelect.value,
          note: noteInput.value.trim(),
          imageBase64: currentImageBase64,
        }),
      });
      const data = await response.json();

      const elapsed = performance.now() - startedAt;
      if (elapsed < 1250) {
        await new Promise((resolve) => window.setTimeout(resolve, 1250 - elapsed));
      }

      window.clearTimeout(scanStartTimer);
      window.clearTimeout(thinkingTimer);
      if (scanBeam) scanBeam.hidden = true;

      aiPanel.hidden = false;
      aiNotes.innerHTML = '';
      privacyWarning.hidden = true;

      if (!response.ok || data.fallback || !data.proposal) {
        aiModeBadge.textContent = 'Clasificación manual';
        aiModeBadge.className = 'mode-tag';
        aiSummary.textContent = 'La sugerencia automática no está disponible ahora. Puedes elegir la categoría y completar el reporte manualmente.';
        kori?.setState('fallback');
        window.setTimeout(() => kori?.setState('hidden'), 1100);
        animateFeedbackReveal(aiPanel);
        return;
      }

      const p = data.proposal;
      if (data.mode === 'simulated' || !data.accountVerified) {
        aiModeBadge.textContent = 'Simulación de prueba (sin conexión externa)';
        aiModeBadge.className = 'mode-tag';
      } else {
        aiModeBadge.textContent = 'Asistencia IA verificada';
        aiModeBadge.className = 'mode-tag mode-tag--live';
      }

      const catLabel = CATEGORY_LABELS[p.category] || p.category;
      const pct = Math.round((Number(p.confidence) || 0) * 100);
      aiSummary.textContent = `Sugerencia: ${catLabel} · Prioridad ${p.severity_proposal} · Nivel de certeza ${pct}%. Revisa y edita cualquier dato antes de confirmar.`;

      if (Array.isArray(p.visual_evidence_notes)) {
        p.visual_evidence_notes.forEach((note: unknown) => {
          const li = document.createElement('li');
          li.textContent = String(note);
          aiNotes.appendChild(li);
        });
      }

      if (p.is_valid_urban_incident === false) {
        kori?.setState('privacy_alert', 'Esta foto no parece una incidencia urbana o ambiental.');
        window.setTimeout(() => kori?.setState('hidden'), 950);

        showCauceAlert({
          variant: 'warn',
          showKori: true,
          eyebrow: 'Verificación de fotografía · Kori',
          title: 'La foto no parece mostrar una incidencia urbana o ambiental',
          message:
            'Kori revisó la imagen y no identificó con claridad un problema en vía pública, infraestructura o entorno ambiental. Puedes subir otra fotografía más clara o continuar completando el reporte manualmente si estás seguro.',
          detailsTitle: Array.isArray(p.visual_evidence_notes) && p.visual_evidence_notes.length > 0
            ? 'Observaciones detectadas'
            : undefined,
          details: Array.isArray(p.visual_evidence_notes)
            ? p.visual_evidence_notes.slice(0, 3).map((n: unknown, i: number) => ({
                label: `Nota ${i + 1}`,
                value: String(n),
              }))
            : undefined,
          confirmLabel: 'Cambiar fotografía',
          onConfirm: () => {
            currentImageBase64 = '';
            fileInput.value = '';
            previewWrap.hidden = true;
            previewImg.removeAttribute('src');
            dropzone.hidden = false;
            overlayHud.hidden = true;
            if (segToolbar) segToolbar.hidden = true;
            if (segSvg) segSvg.setAttribute('hidden', '');
            btnAnalyze.disabled = true;
            fileInput.click();
          },
          secondaryButton: {
            label: 'Continuar manualmente',
            onClick: () => {},
          },
        });
      } else if (p.privacy_warning) {
        privacyWarning.hidden = false;
        kori?.setState('privacy_alert');
        window.setTimeout(() => kori?.setState('hidden'), 950);
      } else {
        kori?.setState('found', `Propuesta lista: ${catLabel}`);
        window.setTimeout(() => kori?.setState('hidden'), 950);
      }

      if (overlayCategory) overlayCategory.textContent = `${catLabel} · ${data.mode === 'simulated' ? 'Simulado' : 'Sugerido'}`;
      if (overlayMeta) overlayMeta.textContent = `Prioridad: ${p.severity_proposal} · ${pct}%`;
      overlayHud.hidden = false;
      if (segToolbar) segToolbar.hidden = false;

      if (p.scope === 'participacion' || p.scope === 'ambiente') scopeSelect.value = p.scope;
      if (p.category && CATEGORY_LABELS[p.category]) {
        categorySelect.value = p.category;
        syncCategoryChips(p.category);
      }
      if (p.suggested_department) deptSelect.value = p.suggested_department;
      if (p.suggested_title) titleInput.value = p.suggested_title;
      if (p.suggested_description) descInput.value = p.suggested_description;
      await requestSegmentation();

      animateFeedbackReveal(aiPanel);
    } catch {
      window.clearTimeout(scanStartTimer);
      window.clearTimeout(thinkingTimer);
      if (scanBeam) scanBeam.hidden = true;
      kori?.setState('fallback');
      window.setTimeout(() => kori?.setState('hidden'), 1100);
      aiPanel.hidden = false;
      aiModeBadge.textContent = 'Clasificación manual';
      aiSummary.textContent = 'No se pudo obtener una sugerencia automática. Completa los campos manualmente.';
    } finally {
      btnAnalyze.disabled = false;
      btnAnalyze.textContent = 'Analizar fotografía';
    }
  });

  let pickerMap: any = null;
  let pickerMarker: any = null;

  const updatePickerPosition = (lat: number, lng: number, pan = false) => {
    const safe = clampCoord(lat, lng);
    latInput.value = String(safe.lat);
    lngInput.value = String(safe.lng);
    if (pickerMarker) pickerMarker.setLatLng([safe.lat, safe.lng]);
    if (pickerMap && pan) pickerMap.setView([safe.lat, safe.lng], 15);
  };

  if (typeof window.L !== 'undefined' && document.getElementById('cauce-picker-map')) {
    pickerMap = window.L.map('cauce-picker-map', { scrollWheelZoom: false }).setView(
      [PUERTO_MALDONADO.lat, PUERTO_MALDONADO.lng],
      14
    );
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 19,
    }).addTo(pickerMap);

    pickerMarker = window.L.marker([PUERTO_MALDONADO.lat, PUERTO_MALDONADO.lng], {
      draggable: true,
    }).addTo(pickerMap);

    pickerMarker.on('dragend', () => {
      const pos = pickerMarker.getLatLng();
      updatePickerPosition(pos.lat, pos.lng);
    });
    pickerMap.on('click', (e: any) => updatePickerPosition(e.latlng.lat, e.latlng.lng));
  }

  latInput.addEventListener('change', () => updatePickerPosition(Number(latInput.value), Number(lngInput.value), true));
  lngInput.addEventListener('change', () => updatePickerPosition(Number(latInput.value), Number(lngInput.value), true));

  btnGeolocate.addEventListener('click', () => {
    if (!navigator.geolocation) {
      renderFeedback(feedbackEl, 'Tu navegador no permite geolocalización. Ajusta el marcador manualmente.', 'info');
      return;
    }
    btnGeolocate.disabled = true;
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        btnGeolocate.disabled = false;
        const { latitude, longitude } = pos.coords;
        if (
          latitude < MADRE_DE_DIOS_BOUNDS.minLat ||
          latitude > MADRE_DE_DIOS_BOUNDS.maxLat ||
          longitude < MADRE_DE_DIOS_BOUNDS.minLng ||
          longitude > MADRE_DE_DIOS_BOUNDS.maxLng
        ) {
          renderFeedback(feedbackEl, 'Tu ubicación actual está fuera de Madre de Dios. Mantenemos el punto en Puerto Maldonado.', 'info');
          updatePickerPosition(PUERTO_MALDONADO.lat, PUERTO_MALDONADO.lng, true);
          return;
        }
        updatePickerPosition(latitude, longitude, true);
      },
      () => {
        btnGeolocate.disabled = false;
        renderFeedback(feedbackEl, 'No se autorizó el acceso a tu ubicación. Selecciona el punto directamente en el mapa.', 'info');
      },
      { enableHighAccuracy: false, timeout: 8000 }
    );
  });

  const submitReportPayload = async (duplicateOf: string) => {
    btnSubmit.disabled = true;
    btnSubmit.textContent = 'Enviando reporte…';

    try {
      const response = await fetch('/cauce/api/reports', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          scope: scopeSelect.value,
          territory: 'tambopata',
          category: categorySelect.value,
          department: deptSelect.value,
          title: titleInput.value.trim(),
          description: descInput.value.trim(),
          latitude: Number(latInput.value),
          longitude: Number(lngInput.value),
          locationConsent: true,
          imageBase64: currentImageBase64,
          duplicateOf,
        }),
      });

      const data = await response.json();
      if (!response.ok) {
        showCauceAlert({
          variant: 'warn',
          title: 'No se pudo registrar el reporte',
          message: `El servidor devolvió un error (${data.error || response.status}). Revisa los datos e intenta nuevamente.`,
        });
        return;
      }

      const duplicates = Array.isArray(data.possibleDuplicates) ? data.possibleDuplicates : [];

      form.reset();
      currentImageBase64 = '';
      fileInput.value = '';
      noteInput.value = '';
      previewImg.removeAttribute('src');
      previewWrap.hidden = true;
      overlayHud.hidden = true;
      aiPanel.hidden = true;
      if (segSvg) segSvg.setAttribute('hidden', '');
      if (segToolbar) segToolbar.hidden = true;
      if (scanBeam) scanBeam.hidden = true;
      kori?.setState('hidden');
      if (btnSegToggle) btnSegToggle.setAttribute('aria-pressed', 'false');
      btnAnalyze.disabled = true;
      syncCategoryChips('bache');
      updatePickerPosition(PUERTO_MALDONADO.lat, PUERTO_MALDONADO.lng, true);
      feedbackEl.innerHTML = '';

      showCauceAlert({
        variant: 'success',
        eyebrow: 'Reporte registrado · En revisión',
        title: 'Tu reporte fue recibido correctamente',
        message:
          'Queda en revisión humana antes de aparecer en el mapa público. Conserva tu código para darle seguimiento.',
        code: String(data.publicCode || ''),
        detailsTitle: duplicates.length > 0 ? 'Reportes cercanos detectados (≤ 80 m)' : undefined,
        details: duplicates.map((d: any) => ({
          label: String(d.publicCode || ''),
          value: `a ${d.distanceMeters} m`,
        })),
        confirmLabel: 'Registrar otro reporte',
        secondaryAction: {
          label: 'Ver mapa público',
          href: '#mapa-publico',
        },
      });
      refreshLiveIndicators();
    } catch {
      showCauceAlert({
        variant: 'warn',
        title: 'Error de conexión',
        message: 'No se pudo contactar con el servidor al enviar el reporte. Intenta nuevamente en unos segundos.',
      });
    } finally {
      btnSubmit.disabled = false;
      btnSubmit.textContent = 'Confirmar y enviar reporte a revisión';
    }
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    feedbackEl.innerHTML = '';

    if (!currentImageBase64) {
      showCauceAlert({
        variant: 'warn',
        title: 'Falta la fotografía de evidencia',
        message: 'Selecciona una fotografía desde tu dispositivo o pulsa «Usar imagen de prueba» antes de enviar el reporte.',
      });
      return;
    }
    if (!consentInput.checked) {
      showCauceAlert({
        variant: 'warn',
        title: 'Confirma el consentimiento de ubicación',
        message: 'Marca la casilla de confirmación y consentimiento antes de registrar tu reporte en Tambopata.',
      });
      consentInput.focus();
      return;
    }
    if (!titleInput.value.trim() || !descInput.value.trim()) {
      showCauceAlert({
        variant: 'warn',
        title: 'Completa el título y la descripción',
        message: 'Revisa que el título y la descripción confirmada no estén vacíos antes de enviar.',
      });
      return;
    }

    // Aviso preventivo de duplicado cercano (≤ 80 m) dejando la decisión en la persona
    const lat = Number(latInput.value);
    const lng = Number(lngInput.value);
    const nearby = cachedPublicReports
      .filter((r) => r.scope === scopeSelect.value && r.category === categorySelect.value)
      .map((r) => ({
        publicCode: String(r.publicCode),
        title: String(r.title),
        distance: haversineMeters(lat, lng, Number(r.latitude), Number(r.longitude)),
      }))
      .filter((r) => r.distance <= 80)
      .sort((a, b) => a.distance - b.distance);

    if (nearby.length > 0) {
      showCauceAlert({
        variant: 'info',
        eyebrow: 'Posible duplicado cercano · Tú decides',
        title: 'Encontramos reportes similares muy cerca',
        message:
          'A menos de 80 metros ya existe un caso de la misma categoría. Puedes enviarlo como reporte independiente o vincularlo al caso más cercano.',
        detailsTitle: 'Casos públicos cercanos',
        details: nearby.slice(0, 3).map((n) => ({
          label: n.publicCode,
          value: `${n.title} (a ${n.distance} m)`,
        })),
        confirmLabel: 'Enviar como reporte nuevo',
        onConfirm: () => {
          void submitReportPayload('');
        },
        secondaryButton: {
          label: `Vincular a ${nearby[0].publicCode}`,
          onClick: () => {
            void submitReportPayload(nearby[0].publicCode);
          },
        },
      });
      return;
    }

    await submitReportPayload('');
  });
}

export function initPublicMapSection(): void {
  const section = document.querySelector<HTMLElement>('[data-cauce-public-map-section]');
  if (!section) return;

  const listEl = section.querySelector<HTMLElement>('[data-public-report-list]');
  const countEl = section.querySelector<HTMLElement>('[data-public-count]');
  const filterScope = section.querySelector<HTMLSelectElement>('[data-filter-scope]');
  const filterCategory = section.querySelector<HTMLSelectElement>('[data-filter-category]');
  const filterStatus = section.querySelector<HTMLSelectElement>('[data-filter-status]');
  if (!listEl) return;

  let publicMap: any = null;
  let markersLayer: any = null;

  if (typeof window.L !== 'undefined' && document.getElementById('cauce-public-map')) {
    publicMap = window.L.map('cauce-public-map', { scrollWheelZoom: false }).setView(
      [PUERTO_MALDONADO.lat, PUERTO_MALDONADO.lng],
      13
    );
    window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors',
      maxZoom: 19,
    }).addTo(publicMap);
    markersLayer = window.L.layerGroup().addTo(publicMap);
  }

  let allReports: any[] = [];

  const render = () => {
    const scopeVal = filterScope?.value || 'all';
    const catVal = filterCategory?.value || 'all';
    const statusVal = filterStatus?.value || 'all';

    const filtered = allReports.filter((r) => {
      if (scopeVal !== 'all' && r.scope !== scopeVal) return false;
      if (catVal !== 'all' && r.category !== catVal) return false;
      if (statusVal !== 'all' && r.status !== statusVal) return false;
      return true;
    });

    if (countEl) countEl.textContent = String(filtered.length);
    listEl.innerHTML = '';
    if (markersLayer) markersLayer.clearLayers();

    if (filtered.length === 0) {
      const empty = document.createElement('p');
      empty.style.color = 'var(--ink-muted)';
      empty.style.fontSize = '14px';
      empty.textContent = 'No hay reportes públicos que coincidan con los filtros seleccionados.';
      listEl.appendChild(empty);
      return;
    }

    filtered.forEach((report) => {
      const card = document.createElement('article');
      card.className = 'report-entry';

      const top = document.createElement('div');
      top.className = 'report-entry__top';

      const code = document.createElement('span');
      code.className = 'mono';
      code.style.fontWeight = '600';
      code.textContent = report.publicCode;

      const badge = document.createElement('span');
      badge.className = `status-tag status-tag--${report.status}`;
      badge.textContent = STATUS_LABELS[report.status] || report.status;

      top.appendChild(code);
      top.appendChild(badge);

      const title = document.createElement('strong');
      title.style.fontSize = '16px';
      title.textContent = report.title;

      const desc = document.createElement('p');
      desc.style.margin = '0';
      desc.style.fontSize = '14px';
      desc.style.color = 'var(--ink-secondary)';
      desc.textContent = report.description;

      const meta = document.createElement('div');
      meta.style.fontSize = '12.5px';
      meta.style.color = 'var(--ink-muted)';
      meta.textContent = `${CATEGORY_LABELS[report.category] || report.category} · ${report.scope === 'ambiente' ? 'Medio ambiente' : 'Ciudad y vía pública'}`;

      card.appendChild(top);
      card.appendChild(title);
      card.appendChild(desc);
      card.appendChild(meta);

      const beforeEv = Array.isArray(report.evidence)
        ? report.evidence.find((ev: any) => ev.role === 'before' && ev.url)
        : null;
      if (beforeEv) {
        const thumb = document.createElement('img');
        thumb.src = String(beforeEv.url);
        thumb.alt = `Evidencia de ${report.publicCode}`;
        thumb.loading = 'lazy';
        thumb.className = 'report-entry__thumb';
        card.appendChild(thumb);
      }

      listEl.appendChild(card);

      if (markersLayer && typeof window.L !== 'undefined') {
        const marker = window.L.circleMarker([report.latitude, report.longitude], {
          radius: 9,
          color: '#ffffff',
          weight: 2,
          fillColor: STATUS_COLORS[report.status] || '#0f3d4c',
          fillOpacity: 0.92,
        });
        const popupEl = document.createElement('div');
        const pCode = document.createElement('strong');
        pCode.textContent = `${report.publicCode} — ${report.title}`;
        const pMeta = document.createElement('div');
        pMeta.style.fontSize = '12px';
        pMeta.textContent = `${CATEGORY_LABELS[report.category] || report.category} · ${STATUS_LABELS[report.status] || report.status}`;
        popupEl.appendChild(pCode);
        popupEl.appendChild(pMeta);
        marker.bindPopup(popupEl);
        marker.addTo(markersLayer);
      }
    });
  };

  [filterScope, filterCategory, filterStatus].forEach((el) => {
    if (el) el.addEventListener('change', render);
  });

  fetch('/cauce/api/reports/public', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : { reports: [] }))
    .then((data) => {
      allReports = Array.isArray(data.reports) ? data.reports : [];
      cachedPublicReports = allReports;
      render();
      hydrateBeforeAfterComparator(allReports);
    })
    .catch(() => {
      listEl.textContent = 'No se pudo cargar el listado de reportes públicos.';
    });
}

function hydrateBeforeAfterComparator(reports: any[]): void {
  const wrapper = document.querySelector<HTMLElement>('[data-cauce-compare]');
  if (!wrapper) return;

  const codeEl = wrapper.querySelector<HTMLElement>('[data-compare-code]');
  const selectEl = wrapper.querySelector<HTMLSelectElement>('[data-compare-select]');
  const beforeImg = wrapper.querySelector<HTMLImageElement>('[data-compare-before-img]');
  const beforeEmpty = wrapper.querySelector<HTMLElement>('[data-compare-before-empty]');
  const afterImg = wrapper.querySelector<HTMLImageElement>('[data-compare-after-img]');
  const afterEmpty = wrapper.querySelector<HTMLElement>('[data-compare-after-empty]');

  const withEvidence = reports.filter((r) => Array.isArray(r.evidence) && r.evidence.length > 0);
  if (withEvidence.length === 0) {
    if (codeEl) codeEl.textContent = 'Sin reportes públicos con evidencia fotográfica aún.';
    return;
  }

  withEvidence.sort((a, b) => {
    const aBoth = a.evidence.some((e: any) => e.role === 'after') ? 1 : 0;
    const bBoth = b.evidence.some((e: any) => e.role === 'after') ? 1 : 0;
    return bBoth - aBoth;
  });

  const paintReport = (report: any) => {
    const before = report.evidence.find((e: any) => e.role === 'before' && e.url);
    const after = report.evidence.find((e: any) => e.role === 'after' && e.url);

    if (codeEl) codeEl.textContent = `${report.publicCode} · ${report.title}`;

    if (before && beforeImg && beforeEmpty) {
      beforeImg.src = String(before.url);
      beforeImg.alt = `Evidencia inicial de ${report.publicCode}`;
      beforeImg.hidden = false;
      beforeEmpty.hidden = true;
    } else if (beforeImg && beforeEmpty) {
      beforeImg.hidden = true;
      beforeEmpty.hidden = false;
    }

    if (after && afterImg && afterEmpty) {
      afterImg.src = String(after.url);
      afterImg.alt = `Evidencia posterior de ${report.publicCode}`;
      afterImg.hidden = false;
      afterEmpty.hidden = true;
    } else if (afterImg && afterEmpty) {
      afterImg.hidden = true;
      afterEmpty.hidden = false;
    }
  };

  if (selectEl && withEvidence.length > 1) {
    selectEl.innerHTML = '';
    withEvidence.forEach((rep, idx) => {
      const opt = document.createElement('option');
      opt.value = String(idx);
      opt.textContent = `${rep.publicCode} — ${rep.title}`;
      selectEl.appendChild(opt);
    });
    selectEl.hidden = false;
    selectEl.addEventListener('change', () => {
      const chosen = withEvidence[Number(selectEl.value)];
      if (chosen) paintReport(chosen);
    });
  }

  paintReport(withEvidence[0]);
}
