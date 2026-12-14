import { loadLeaflet } from './leaflet';
import { CATEGORY_LABELS, PUERTO_MALDONADO } from './public-report-data';
import { refreshLiveIndicators } from './ui';
import { animateFeedbackReveal } from './motion';
import { showCauceAlert } from './alerts';
import { KoriMascotController } from './mascot';
import { downloadReceiptFile, initCitizenSpace } from './citizen-space';
import { reportStatusView } from './report-status';

const MADRE_DE_DIOS_BOUNDS = { minLat: -13.5, maxLat: -9.8, minLng: -72.5, maxLng: -68.5 };

const CATEGORY_SCOPE_MAP: Record<string, string> = {
  bache: 'participacion',
  residuos: 'ambos',
  inundacion: 'ambos',
  alumbrado: 'participacion',
  senalizacion: 'participacion',
  espacio_publico: 'ambos',
  otro: 'ambos',
};

// Labels remain in Spanish. Each preset sends a single nominal phrase to SAM.
const SAM_CONCEPTS: Record<string, ReadonlyArray<readonly [string, string]>> = {
  bache: [['bache', 'pothole'], ['hueco en la calzada', 'hole in road'], ['asfalto dañado', 'damaged asphalt']],
  residuos: [['montón de basura', 'pile of garbage'], ['bolsas de basura', 'trash bags'], ['residuos dispersos', 'litter']],
  inundacion: [['agua estancada', 'standing water'], ['calle inundada', 'flooded road'], ['agua turbia', 'muddy water']],
  alumbrado: [['luminaria pública', 'streetlight'], ['poste de alumbrado', 'light pole']],
  senalizacion: [['señal de tránsito', 'traffic sign'], ['señal rota', 'broken sign']],
  espacio_publico: [['vereda dañada', 'damaged sidewalk'], ['banca de parque', 'park bench']],
  otro: [['escombros', 'debris'], ['obstáculo', 'obstacle']],
};

const EVIDENCE_ISSUE_MESSAGES: Partial<Record<string, string>> = {
  illustration: 'La imagen parece una ilustración.',
  unrelated: 'La foto no parece mostrar una incidencia urbana o ambiental.',
  unclear: 'La incidencia no se distingue con claridad en la foto.',
};

function clampCoord(lat: number, lng: number): { lat: number; lng: number } {
  const safeLat = Math.min(MADRE_DE_DIOS_BOUNDS.maxLat, Math.max(MADRE_DE_DIOS_BOUNDS.minLat, lat));
  const safeLng = Math.min(MADRE_DE_DIOS_BOUNDS.maxLng, Math.max(MADRE_DE_DIOS_BOUNDS.minLng, lng));
  return { lat: Number(safeLat.toFixed(5)), lng: Number(safeLng.toFixed(5)) };
}

function renderFeedback(container: HTMLElement, message: string, kind: 'warn' | 'info' | 'success'): void {
  container.innerHTML = '';
  const div = document.createElement('div');
  div.className = `notice notice--${kind}`;
  div.textContent = message;
  container.appendChild(div);
  animateFeedbackReveal(div);
}

function initPrivateReceipt(): HTMLInputElement | null {
  const form = document.querySelector<HTMLFormElement>('[data-receipt-form]');
  const input = form?.querySelector<HTMLInputElement>('#cauce-receipt-token');
  const status = form?.querySelector<HTMLElement>('[role="status"]');
  const submit = form?.querySelector<HTMLButtonElement>('button[type="submit"]');
  if (!form || !input || !status || !submit) return null;
  submit.disabled = false;
  const clarification = document.querySelector<HTMLFormElement>('[data-receipt-clarification]');
  const note = clarification?.querySelector<HTMLTextAreaElement>('textarea');
  const noteSubmit = clarification?.querySelector<HTMLButtonElement>('button');
  let confirmedReceipt = '';
  const tracking = form.closest<HTMLElement>('[data-tracking-modes]');
  const paintStatus = (state: string, code = '', citizenMessage?: string) => {
    const view = tracking && reportStatusView(tracking, state, code);
    if (!view) {
      status.textContent = 'Estado no disponible.';
      return;
    }
    status.replaceChildren(view);
    if (state === 'action_needed' && typeof citizenMessage === 'string' && citizenMessage.trim()) {
      const message = document.createElement('p');
      message.textContent = citizenMessage;
      status.append(message);
    }
    if (['published', 'in_intervention', 'resolved'].includes(state) && code) {
      const link = document.createElement('button');
      link.type = 'button';
      link.className = 'ed-text-link';
      link.textContent = 'Consultar ficha pública';
      link.addEventListener('click', () => {
        window.dispatchEvent(new CustomEvent('cauce:track-code', { detail: { code } }));
        document.querySelector<HTMLElement>('[data-tracker-input]')?.focus({ preventScroll: true });
      });
      status.append(link);
    }
  };
  input.addEventListener('input', () => {
    confirmedReceipt = '';
    status.textContent = '';
    if (clarification) clarification.hidden = true;
  });
  clarification?.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!note?.value.trim() || !noteSubmit || noteSubmit.disabled || !confirmedReceipt) return;
    noteSubmit.disabled = true;
    status.textContent = 'Guardando la aclaración…';
    try {
      const checkedReceipt = confirmedReceipt;
      const response = await fetch(clarification.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ receiptToken: confirmedReceipt, note: note.value.trim() }),
      });
      if (input.value.trim() !== checkedReceipt) return;
      if (!response.ok) {
        status.textContent = response.status === 400
          ? 'Revisa el texto y retira cualquier dato personal.'
          : 'No se pudo guardar la aclaración. Consulta de nuevo el comprobante.';
        return;
      }
      clarification.hidden = true;
      note.value = '';
      paintStatus('in_review');
    } catch {
      status.textContent = 'No se pudo conectar. Intenta enviar la aclaración nuevamente.';
    } finally {
      noteSubmit.disabled = false;
    }
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submit.disabled) return;
    const receiptToken = input.value.trim();
    if (!/^[A-Za-z0-9_-]{43}$/.test(receiptToken)) {
      status.textContent = 'Copia el comprobante privado completo.';
      return;
    }

    submit.disabled = true;
    if (clarification) clarification.hidden = true;
    confirmedReceipt = '';
    status.textContent = 'Consultando el comprobante…';
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ receiptToken }),
      });
      if (input.value.trim() !== receiptToken) return;
      if (response.status === 404) {
        status.textContent = 'El comprobante es incorrecto o ya caducó.';
        return;
      }
      if (response.status === 429) {
        status.textContent = 'Espera un minuto antes de volver a consultar.';
        return;
      }
      if (!response.ok) throw new Error('receipt');
      const result = await response.json();
      if (clarification && result.status === 'action_needed' && input.value.trim() === receiptToken) {
        confirmedReceipt = receiptToken;
        clarification.hidden = false;
      }
      if (input.value.trim() === receiptToken) paintStatus(result.status, result.publicCode, result.citizenMessage);
    } catch {
      status.textContent = 'No se pudo consultar el comprobante. Inténtalo nuevamente.';
    } finally {
      submit.disabled = false;
    }
  });
  return input;
}

function initTrackingModes(): void {
  const section = document.querySelector<HTMLElement>('[data-tracking-modes]');
  const selector = section?.querySelector<HTMLFieldSetElement>('[data-tracking-selector]');
  const receipt = section?.querySelector<HTMLElement>('#seguimiento-privado');
  const tracker = section?.querySelector<HTMLElement>('#seguimiento');
  const citizen = section?.querySelector<HTMLElement>('#mis-reportes');
  if (!selector || !receipt || !tracker) return;

  initCitizenSpace();

  const show = (mode: 'private' | 'public' | 'citizen') => {
    receipt.hidden = mode !== 'private';
    tracker.hidden = mode !== 'public';
    if (citizen) citizen.hidden = mode !== 'citizen';
    const radio = selector.querySelector<HTMLInputElement>(`[value="${mode}"]`);
    if (radio) radio.checked = true;
  };
  const followAnchor = () => {
    if (location.hash === '#seguimiento-privado' || location.hash === '#seguimiento' || location.hash === '#mis-reportes') {
      const mode = location.hash === '#seguimiento' ? 'public' : (location.hash === '#mis-reportes' ? 'citizen' : 'private');
      const target = mode === 'public' ? tracker : (mode === 'citizen' && citizen ? citizen : receipt);
      const needsReveal = target.hidden;
      show(mode);
      if (needsReveal) target.scrollIntoView();
    }
  };
  selector.addEventListener('change', (event) => {
    if (!(event.target instanceof HTMLInputElement)) return;
    const mode = event.target.value === 'public' ? 'public' : (event.target.value === 'citizen' ? 'citizen' : 'private');
    show(mode);
    if (location.hash === '#seguimiento' || location.hash === '#seguimiento-privado' || location.hash === '#mis-reportes') {
      history.replaceState(null, '', mode === 'public' ? '#seguimiento' : (mode === 'citizen' ? '#mis-reportes' : '#seguimiento-privado'));
    }
  });
  window.addEventListener('hashchange', followAnchor);
  window.addEventListener('cauce:follow-receipt', () => {
    show('private');
    if (location.hash !== '#seguimiento-privado') history.pushState(null, '', '#seguimiento-privado');
    receipt.scrollIntoView({ block: 'start', behavior: 'instant' });
    const input = receipt.querySelector<HTMLInputElement>('#cauce-receipt-token');
    input?.focus({ preventScroll: true });
    if (input?.value) input.form?.requestSubmit();
  });
  window.addEventListener('cauce:track-code', () => show('public'), { capture: true });
  show(new URLSearchParams(location.search).get('codigo') ? 'public' : 'private');
  followAnchor();
  selector.hidden = false;
}

export function initReportStudio(): void {
  initTrackingModes();
  const receiptInput = initPrivateReceipt();
  const studio = document.querySelector<HTMLElement>('[data-cauce-report-studio]');
  if (!studio) return;

  const fileInput = studio.querySelector<HTMLInputElement>('#cauce-photo-input');
  const dropzone = studio.querySelector<HTMLElement>('[data-dropzone]');
  const previewWrap = studio.querySelector<HTMLElement>('[data-preview-wrap]');
  const previewImg = studio.querySelector<HTMLImageElement>('[data-preview-img]');
  const btnChangePhoto = studio.querySelector<HTMLButtonElement>('[data-btn-change-photo]');
  const btnRemovePhoto = studio.querySelector<HTMLButtonElement>('[data-btn-remove-photo]');
  const overlayHud = studio.querySelector<HTMLElement>('[data-overlay-hud]');
  const overlayCategory = studio.querySelector<HTMLElement>('[data-overlay-category]');
  const overlayMeta = studio.querySelector<HTMLElement>('[data-overlay-meta]');
  const segSvg = studio.querySelector<SVGElement>('[data-seg-svg]');
  const segToolbar = studio.querySelector<HTMLElement>('[data-seg-toolbar]');
  const btnSegToggle = studio.querySelector<HTMLButtonElement>('[data-btn-seg-toggle]');
  const btnSegRerun = studio.querySelector<HTMLButtonElement>('[data-btn-seg-rerun]');
  const segHint = studio.querySelector<HTMLElement>('[data-seg-hint]');
  const segPromptPanel = studio.querySelector<HTMLElement>('[data-seg-prompt-panel]');
  const segPromptInput = studio.querySelector<HTMLInputElement>('[data-seg-prompt-input]');
  const segPromptChips = studio.querySelector<HTMLElement>('[data-seg-prompt-chips]');
  const scanBeam = studio.querySelector<HTMLElement>('[data-scan-beam]');
  const koriRoot = studio.querySelector<HTMLElement>('[data-kori-root]');
  const kori = koriRoot ? new KoriMascotController(koriRoot) : null;
  const btnVoice = studio.querySelector<HTMLButtonElement>('[data-btn-voice]');
  const voiceLabel = studio.querySelector<HTMLElement>('[data-voice-label]');
  const voiceStatus = studio.querySelector<HTMLElement>('[data-voice-status]');
  const catButtons = studio.querySelectorAll<HTMLButtonElement>('[data-cat-val]');
  const noteInput = studio.querySelector<HTMLInputElement>('#cauce-citizen-note');
  const btnAnalyze = studio.querySelector<HTMLButtonElement>('[data-btn-analyze]');
  const btnAnalyzeHelp = studio.querySelector<HTMLButtonElement>('[data-btn-analyze-help]');
  const aiPanel = studio.querySelector<HTMLElement>('[data-ai-panel]');
  const aiModeBadge = studio.querySelector<HTMLElement>('[data-ai-mode-badge]');
  const aiSummary = studio.querySelector<HTMLElement>('[data-ai-summary]');
  const privacyWarning = studio.querySelector<HTMLElement>('[data-privacy-warning]');

  const form = studio.querySelector<HTMLFormElement>('[data-report-form]');
  if (!form || !fileInput || !dropzone || !previewWrap || !previewImg || !overlayHud || !noteInput || !btnAnalyze || !aiPanel || !aiModeBadge || !aiSummary || !privacyWarning) {
    return;
  }

  const scopeSelect = form.querySelector<HTMLSelectElement>('#cauce-scope')!;
  if (new URLSearchParams(window.location.search).get('ambito') === 'ambiente') {
    scopeSelect.value = 'ambiente';
    const option = scopeSelect.querySelector<HTMLOptionElement>('option[value="ambiente"]');
    if (option) option.defaultSelected = true;
  }
  const categorySelect = form.querySelector<HTMLSelectElement>('#cauce-category')!;
  const deptSelect = form.querySelector<HTMLSelectElement>('#cauce-department')!;
  const titleInput = form.querySelector<HTMLInputElement>('#cauce-title')!;
  const descInput = form.querySelector<HTMLTextAreaElement>('#cauce-description')!;
  const latInput = form.querySelector<HTMLInputElement>('#cauce-lat')!;
  const lngInput = form.querySelector<HTMLInputElement>('#cauce-lng')!;
  const placeSearchInput = form.querySelector<HTMLInputElement>('[data-place-search]');
  const btnPlaceSearch = form.querySelector<HTMLButtonElement>('[data-btn-place-search]');
  const placeResultsList = form.querySelector<HTMLElement>('[data-place-results]');
  const quickPlaceButtons = form.querySelectorAll<HTMLButtonElement>('[data-quick-place]');
  const locationSummary = form.querySelector<HTMLElement>('[data-location-summary]');
  const consentInput = form.querySelector<HTMLInputElement>('#cauce-consent')!;
  const btnGeolocate = form.querySelector<HTMLButtonElement>('[data-btn-geolocate]')!;
  const btnSubmit = form.querySelector<HTMLButtonElement>('[data-btn-submit]')!;
  const feedbackEl = form.querySelector<HTMLElement>('[data-form-feedback]')!;

  type StudioStep = 'evidence' | 'details' | 'location';
  const wizardTabs = studio.querySelectorAll<HTMLButtonElement>('[data-studio-tab]');
  const wizardPanes = studio.querySelectorAll<HTMLElement>('[data-studio-pane]');
  const tabDetails = studio.querySelector<HTMLButtonElement>('[data-studio-tab="details"]');
  const tabLocation = studio.querySelector<HTMLButtonElement>('[data-studio-tab="location"]');
  const btnNextDetails = studio.querySelector<HTMLButtonElement>('[data-studio-next="details"]');
  const btnSkipAnalysis = studio.querySelector<HTMLButtonElement>('[data-studio-skip-analysis]');
  const btnNextLocation = studio.querySelector<HTMLButtonElement>('[data-studio-next="location"]');
  const btnPrevEvidence = studio.querySelector<HTMLButtonElement>('[data-studio-prev="evidence"]');
  const btnPrevDetails = studio.querySelector<HTMLButtonElement>('[data-studio-prev="details"]');
  const evidenceGateHint = studio.querySelector<HTMLElement>('[data-evidence-gate-hint]');

  let currentImageBase64 = '';
  let photoAnalyzed = false;
  let manualBypass = false;
  let pickerMap: any = null;
  let pickerMarker: any = null;

  const syncWizardLocks = () => {
    const hasPhoto = currentImageBase64.length > 0;
    const hasDetails = titleInput.value.trim().length > 0 && descInput.value.trim().length > 0;

    if (tabDetails) tabDetails.disabled = !hasPhoto;
    if (tabLocation) tabLocation.disabled = !(hasPhoto && hasDetails);

    if (btnNextDetails) {
      btnNextDetails.hidden = false;
      btnNextDetails.disabled = !hasPhoto;
      btnNextDetails.classList.toggle('cta--solid', photoAnalyzed);
      btnNextDetails.classList.toggle('cta--outline', !photoAnalyzed);
    }

    // Jerarquía visual: «Analizar fotografía» destaca primero; tras analizar destaca «Continuar a datos del reporte»
    btnAnalyze.classList.toggle('cta--solid', !photoAnalyzed);
    btnAnalyze.classList.toggle('cta--outline', photoAnalyzed);
  };

  const setWizardStep = (step: StudioStep, moveFocus = true) => {
    syncWizardLocks();
    if (step === 'details' && !currentImageBase64) return;
    if (step === 'location' && (!currentImageBase64 || !titleInput.value.trim() || !descInput.value.trim())) {
      renderFeedback(feedbackEl, 'Completa el título y la descripción del reporte antes de pasar a la ubicación.', 'warn');
      if (!titleInput.value.trim()) titleInput.focus();
      else descInput.focus();
      return;
    }

    feedbackEl.innerHTML = '';
    wizardTabs.forEach((tab) => {
      tab.setAttribute('aria-selected', String(tab.getAttribute('data-studio-tab') === step));
    });
    wizardPanes.forEach((pane) => {
      const active = pane.getAttribute('data-studio-pane') === step;
      pane.hidden = !active;
      if (active && moveFocus) {
        const heading = pane.querySelector('h2');
        if (heading) {
          heading.tabIndex = -1;
          heading.focus({ preventScroll: true });
          heading.scrollIntoView({ block: 'start', behavior: 'instant' });
        }
      }
    });

    if (step === 'location') void showPickerMap();
  };

  wizardTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      const target = tab.getAttribute('data-studio-tab') as StudioStep | null;
      if (target && !tab.disabled) setWizardStep(target);
    });
  });
  btnNextDetails?.addEventListener('click', () => setWizardStep('details'));
  btnSkipAnalysis?.addEventListener('click', () => {
    manualBypass = true;
    syncWizardLocks();
    setWizardStep('details');
  });
  btnNextLocation?.addEventListener('click', () => setWizardStep('location'));
  btnPrevEvidence?.addEventListener('click', () => setWizardStep('evidence'));
  btnPrevDetails?.addEventListener('click', () => setWizardStep('details'));
  titleInput.addEventListener('input', syncWizardLocks);
  descInput.addEventListener('input', syncWizardLocks);
  syncWizardLocks();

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
      syncSamPromptSuggestions(val);
      const catScope = CATEGORY_SCOPE_MAP[val] || 'ambos';
      if (catScope !== 'ambos') scopeSelect.value = catScope;
    });
  });

  let segmentationEpoch = 0;
  const resetSegmentation = () => {
    segmentationEpoch++;
    segSvg?.replaceChildren();
    if (btnSegRerun) btnSegRerun.disabled = false;
    if (segHint) segHint.textContent = 'Elige un concepto para la detección visual. Sin medidas físicas.';
  };

  const syncSamPromptSuggestions = (categoryKey: string) => {
    resetSegmentation();
    const concepts = SAM_CONCEPTS[categoryKey] || SAM_CONCEPTS.otro;
    if (segPromptInput) segPromptInput.value = concepts[0][0];
    if (!segPromptChips) return;
    segPromptChips.replaceChildren();
    for (const [label] of concepts) {
      const chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'seg-chip mono';
      chip.textContent = label;
      chip.addEventListener('click', () => {
        if (segPromptInput) segPromptInput.value = label;
        void requestSegmentation();
      });
      segPromptChips.appendChild(chip);
    }
  };
  segPromptInput?.addEventListener('input', resetSegmentation);

  const requestedCategory = new URLSearchParams(window.location.search).get('categoria');
  if (scopeSelect.value === 'ambiente' && requestedCategory && ['residuos', 'inundacion', 'espacio_publico'].includes(requestedCategory)) {
    categorySelect.value = requestedCategory;
    syncCategoryChips(categorySelect.value);
  } else if (scopeSelect.value === 'ambiente') {
    categorySelect.value = 'residuos';
    syncCategoryChips(categorySelect.value);
  }
  syncSamPromptSuggestions(categorySelect.value);

  categorySelect.addEventListener('change', () => {
    syncCategoryChips(categorySelect.value);
    syncSamPromptSuggestions(categorySelect.value);
  });

  // Toggle de capa de segmentación visual (SAM 3.1 vía /cauce/api/reports/segment, sin medidas físicas)
  if (btnSegToggle && segSvg) {
    btnSegToggle.addEventListener('click', () => {
      const active = btnSegToggle.getAttribute('aria-pressed') === 'true';
      const next = !active;
      btnSegToggle.setAttribute('aria-pressed', String(next));
      segSvg.toggleAttribute('hidden', !next);
      if (btnSegRerun) btnSegRerun.hidden = !next;
      if (segPromptPanel) segPromptPanel.hidden = !next;
      const label = btnSegToggle.querySelector('span');
      if (label) label.textContent = next ? 'Ocultar capa de segmentación' : 'Mostrar capa de segmentación';
      if (next && segSvg.querySelectorAll('[data-seg-box]').length === 0) {
        void requestSegmentation();
      }
    });
  }

  if (btnSegRerun) {
    btnSegRerun.addEventListener('click', () => {
      void requestSegmentation();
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
              const transcript = String(data.proposal?.transcript || '').trim();
              if (!response.ok || data.fallback || !transcript) {
                voiceStatus.textContent = 'No se pudo transcribir el audio en este momento. Puedes escribir la nota manualmente.';
                return;
              }
              noteInput.value = noteInput.value.trim()
                ? `${noteInput.value.trim()} ${transcript}`
                : transcript;
              voiceStatus.textContent = data.mode === 'simulated'
                ? 'Transcripción referencial lista. Revísala antes de enviar el reporte.'
                : 'Nota de voz transcrita. Revísala antes de enviar el reporte.';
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

  const clearSelectedImage = () => {
    currentImageBase64 = '';
    resetSegmentation();
    photoAnalyzed = false;
    manualBypass = false;
    fileInput.value = '';
    previewImg.removeAttribute('src');
    previewWrap.hidden = true;
    dropzone.hidden = false;
    overlayHud.hidden = true;
    aiPanel.hidden = true;
    if (segSvg) {
      segSvg.innerHTML = '';
      segSvg.setAttribute('hidden', '');
    }
    if (segToolbar) segToolbar.hidden = true;
    if (segPromptPanel) segPromptPanel.hidden = true;
    if (btnSegRerun) btnSegRerun.hidden = true;
    if (scanBeam) scanBeam.hidden = true;
    kori?.setState('hidden');
    if (btnSegToggle) btnSegToggle.setAttribute('aria-pressed', 'false');
    btnAnalyze.disabled = true;
    syncWizardLocks();
  };

  const setImageDataUrl = (dataUrl: string) => {
    const parts = dataUrl.split(',');
    currentImageBase64 = parts.length > 1 ? parts[1] : dataUrl;
    resetSegmentation();
    photoAnalyzed = false;
    manualBypass = false;
    previewImg.src = dataUrl;
    dropzone.hidden = true;
    previewWrap.hidden = false;
    overlayHud.hidden = true;
    if (segSvg) {
      segSvg.innerHTML = '';
      segSvg.setAttribute('hidden', '');
    }
    if (segToolbar) segToolbar.hidden = true;
    if (segPromptPanel) segPromptPanel.hidden = true;
    if (btnSegRerun) btnSegRerun.hidden = true;
    if (scanBeam) scanBeam.hidden = true;
    kori?.setState('hidden');
    if (btnSegToggle) btnSegToggle.setAttribute('aria-pressed', 'false');
    btnAnalyze.disabled = false;
    syncWizardLocks();
    animateFeedbackReveal(previewWrap);
  };

  btnChangePhoto?.addEventListener('click', () => {
    fileInput.value = '';
    fileInput.click();
  });

  btnRemovePhoto?.addEventListener('click', () => {
    clearSelectedImage();
  });

  previewWrap.addEventListener('dragover', (e) => {
    e.preventDefault();
    previewWrap.classList.add('is-dragover');
  });
  previewWrap.addEventListener('dragleave', () => previewWrap.classList.remove('is-dragover'));
  previewWrap.addEventListener('drop', (e) => {
    e.preventDefault();
    previewWrap.classList.remove('is-dragover');
    handleFile(e.dataTransfer?.files?.[0]);
  });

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

  scopeSelect.addEventListener('change', () => {
    const selectedScope = scopeSelect.value;
    const catScope = CATEGORY_SCOPE_MAP[categorySelect.value] || 'ambos';
    if (catScope !== 'ambos' && catScope !== selectedScope) {
      categorySelect.value = selectedScope === 'ambiente' ? 'residuos' : 'bache';
      syncCategoryChips(categorySelect.value);
      syncSamPromptSuggestions(categorySelect.value);
    }
  });

  const requestSegmentation = async () => {
    if (!currentImageBase64 || !segSvg) return;
    const customPrompt = (segPromptInput?.value || '').trim();
    const concepts = SAM_CONCEPTS[categorySelect.value] || SAM_CONCEPTS.otro;
    const concept = customPrompt || concepts[0][0];
    const promptText = concepts.find(([label]) => label === concept.toLocaleLowerCase('es'))?.[1] || concept;
    if (!promptText) {
      segSvg.replaceChildren();
      if (segHint) segHint.textContent = 'Escribe o elige un concepto visual corto para segmentar.';
      return;
    }
    const epoch = ++segmentationEpoch;
    if (btnSegRerun) btnSegRerun.disabled = true;
    if (segHint) segHint.textContent = `Buscando «${concept}» en la fotografía…`;

    try {
      const response = await fetch('/cauce/api/reports/segment', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({
          imageBase64: currentImageBase64,
          prompt: promptText,
        }),
      });
      const data = await response.json();
      if (epoch !== segmentationEpoch) return;
      const boxes = data.proposal?.boxes;
      segSvg.innerHTML = '';

      if (!response.ok || data.fallback || !Array.isArray(boxes)) {
        if (segHint) {
          segHint.textContent = 'Segmentación no disponible ahora · No afecta el envío del reporte.';
        }
        return;
      }

      const isLive = data.mode === 'live' && data.accountVerified === true;
      if (boxes.length === 0) {
        if (segHint) {
          segHint.textContent = isLive
            ? `Detección visual · Sin coincidencias para «${concept}». Prueba otro concepto sugerido.`
            : `Vista de prueba · Sin zonas referenciales para «${concept}».`;
        }
        return;
      }

      const ns = 'http://www.w3.org/2000/svg';
      boxes.forEach((box: { x: number; y: number; width: number; height: number }, idx: number) => {
        const bx = Math.max(0, Math.min(1, Number(box.x) || 0)) * 640;
        const by = Math.max(0, Math.min(1, Number(box.y) || 0)) * 420;
        const bw = Math.max(0.02, Math.min(1, Number(box.width) || 0.2)) * 640;
        const bh = Math.max(0.02, Math.min(1, Number(box.height) || 0.2)) * 420;

        const rect = document.createElementNS(ns, 'rect');
        rect.setAttribute('data-seg-box', '');
        rect.setAttribute('class', 'preview-seg-box');
        rect.setAttribute('x', String(bx));
        rect.setAttribute('y', String(by));
        rect.setAttribute('width', String(bw));
        rect.setAttribute('height', String(bh));
        rect.setAttribute('rx', '4');
        segSvg.appendChild(rect);

        const tagBg = document.createElementNS(ns, 'rect');
        tagBg.setAttribute('x', String(bx));
        tagBg.setAttribute('y', String(Math.max(4, by - 22)));
        tagBg.setAttribute('width', '48');
        tagBg.setAttribute('height', '20');
        tagBg.setAttribute('rx', '3');
        tagBg.setAttribute('fill', '#C84B24');
        segSvg.appendChild(tagBg);

        const tagTxt = document.createElementNS(ns, 'text');
        tagTxt.setAttribute('x', String(bx + 8));
        tagTxt.setAttribute('y', String(Math.max(18, by - 8)));
        tagTxt.setAttribute('fill', '#ffffff');
        tagTxt.setAttribute('font-size', '11');
        tagTxt.setAttribute('font-family', 'IBM Plex Mono, monospace');
        tagTxt.setAttribute('font-weight', '600');
        tagTxt.textContent = `#0${idx + 1}`;
        segSvg.appendChild(tagTxt);
      });

      if (segHint) {
        segHint.textContent = isLive
          ? `Detección visual · ${boxes.length} ${boxes.length === 1 ? 'zona detectada' : 'zonas detectadas'} · Sin medidas físicas`
          : `Vista de prueba · ${boxes.length} ${boxes.length === 1 ? 'zona referencial' : 'zonas referenciales'} · Sin medidas físicas`;
      }
    } catch {
      if (epoch === segmentationEpoch && segHint) {
        segHint.textContent = 'No se pudo consultar la segmentación · Puedes continuar manualmente.';
      }
    } finally {
      if (epoch === segmentationEpoch && btnSegRerun) btnSegRerun.disabled = false;
    }
  };

  btnAnalyzeHelp?.addEventListener('click', () => {
    showCauceAlert({
      variant: 'info',
      showKori: true,
      eyebrow: 'Asistencia inteligente · Kori',
      title: '¿Qué hace Kori al analizar tu fotografía?',
      message:
        'Kori revisa tu foto para ahorrarte tiempo al completar el reporte. Ningún dato se envía ni se publica automáticamente: siempre puedes corregir cada campo antes de confirmar.',
      detailsTitle: 'En qué te ayuda',
      details: [
        { label: 'Categoría y área', value: 'Propone el tipo de incidencia y el área responsable' },
        { label: 'Borrador editable', value: 'Sugiere un título y resumen inicial para tu reporte' },
        { label: 'Aviso de privacidad', value: 'Te alerta si detecta rostros o placas visibles' },
        { label: 'Zona resaltada', value: 'Señala el área afectada solo como referencia visual' },
      ],
      confirmLabel: 'Entendido',
    });
  });

  btnAnalyze.addEventListener('click', async () => {
    if (!currentImageBase64) return;
    btnAnalyze.disabled = true;
    btnAnalyze.textContent = 'Analizando fotografía…';

    if (scanBeam) scanBeam.hidden = false;
    kori?.setState('enter');
    const scanStartTimer = window.setTimeout(() => kori?.setState('scanning'), 260);
    const thinkingTimer = window.setTimeout(() => kori?.setState('thinking'), 1800);
    const startedAt = performance.now();
    const analyzedImage = currentImageBase64;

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

      if (analyzedImage !== currentImageBase64) return;
      aiPanel.hidden = false;
      privacyWarning.hidden = true;

      if (!response.ok || data.fallback || !data.proposal) {
        aiModeBadge.textContent = 'Clasificación manual';
        aiModeBadge.className = 'mode-tag';
        aiSummary.textContent = 'La sugerencia automática no está disponible ahora. Puedes elegir la categoría y completar el reporte manualmente.';
        kori?.setState('fallback');
        window.setTimeout(() => kori?.setState('hidden'), 1100);
        manualBypass = true;
        syncWizardLocks();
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
      aiSummary.textContent = `Sugerencia: ${catLabel} · Prioridad ${p.severity_proposal}. Revisa y edita cualquier dato antes de confirmar.`;

      if (p.is_valid_urban_incident === false) {
        const evidenceRejected = data.evidenceRejected === true;
        const reason = EVIDENCE_ISSUE_MESSAGES[p.evidence_issue] ?? 'La incidencia no se distingue con claridad en la foto.';
        aiSummary.textContent = reason;
        kori?.setState('privacy_alert', reason);
        window.setTimeout(() => kori?.setState('hidden'), 950);

        showCauceAlert({
          variant: 'warn',
          showKori: true,
          eyebrow: 'Verificación de fotografía · Kori',
          title: evidenceRejected ? 'Cambia la fotografía' : 'Revisa la fotografía',
          message: `${reason} ${evidenceRejected
            ? 'Sube una fotografía donde se vea la incidencia.'
            : 'Si la foto muestra la incidencia, puedes enviar el reporte a revisión.'}`,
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
          secondaryButton: evidenceRejected ? undefined : {
            label: 'Continuar manualmente',
            onClick: () => {},
          },
        });
        animateFeedbackReveal(aiPanel);
        return;
      } else if (p.privacy_warning) {
        privacyWarning.hidden = false;
        kori?.setState('privacy_alert');
        window.setTimeout(() => kori?.setState('hidden'), 950);
      } else {
        kori?.setState('found', `Propuesta lista: ${catLabel}`);
        window.setTimeout(() => kori?.setState('hidden'), 950);
      }

      if (overlayCategory) overlayCategory.textContent = `${catLabel} · ${data.mode === 'simulated' ? 'Simulado' : 'Sugerido'}`;
      if (overlayMeta) overlayMeta.textContent = `Prioridad: ${p.severity_proposal}`;
      overlayHud.hidden = false;
      if (segToolbar) segToolbar.hidden = false;

      if (p.scope === 'participacion' || p.scope === 'ambiente') scopeSelect.value = p.scope;
      if (p.category && CATEGORY_LABELS[p.category]) {
        categorySelect.value = p.category;
        syncCategoryChips(p.category);
        syncSamPromptSuggestions(p.category);
      }
      if (p.suggested_department) deptSelect.value = p.suggested_department;
      if (p.suggested_title) titleInput.value = p.suggested_title;
      if (p.suggested_description) descInput.value = p.suggested_description;
      photoAnalyzed = true;
      syncWizardLocks();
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

  const updatePickerPosition = (lat: number, lng: number, pan = false, label?: string) => {
    const safe = clampCoord(lat, lng);
    latInput.value = String(safe.lat);
    lngInput.value = String(safe.lng);
    if (pickerMarker) pickerMarker.setLatLng([safe.lat, safe.lng]);
    if (pickerMap && pan) pickerMap.setView([safe.lat, safe.lng], 16);
    if (locationSummary) {
      locationSummary.textContent = label
        ? `Ubicación marcada: ${label} · Arrastra el pin o haz clic en el mapa para afinar.`
        : 'Punto ajustado manualmente en el mapa · Arrastra el pin si necesitas mayor precisión.';
    }
  };

  quickPlaceButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const label = btn.getAttribute('data-quick-place') || btn.textContent || 'Puerto Maldonado';
      const lat = Number(btn.getAttribute('data-quick-lat'));
      const lng = Number(btn.getAttribute('data-quick-lng'));
      if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
        updatePickerPosition(lat, lng, true, label);
        if (placeSearchInput) placeSearchInput.value = label;
        if (placeResultsList) placeResultsList.hidden = true;
      }
    });
  });

  const runPlaceSearch = async () => {
    if (!placeSearchInput || !placeResultsList) return;
    const raw = placeSearchInput.value.trim();
    if (raw.length < 2) {
      placeResultsList.hidden = true;
      return;
    }

    placeResultsList.hidden = false;
    placeResultsList.innerHTML = '';
    const loadingLi = document.createElement('li');
    loadingLi.className = 'place-results__status';
    loadingLi.textContent = `Buscando «${raw}» en Tambopata y Madre de Dios…`;
    placeResultsList.appendChild(loadingLi);

    const localMatches: Array<{ label: string; lat: number; lng: number }> = [];
    const norm = raw.toLowerCase();
    quickPlaceButtons.forEach((btn) => {
      const label = btn.getAttribute('data-quick-place') || '';
      if (label.toLowerCase().includes(norm)) {
        localMatches.push({
          label,
          lat: Number(btn.getAttribute('data-quick-lat')),
          lng: Number(btn.getAttribute('data-quick-lng')),
        });
      }
    });

    let remoteMatches: Array<{ label: string; lat: number; lng: number }> = [];
    try {
      const url = `https://nominatim.openstreetmap.org/search?format=jsonv2&limit=5&countrycodes=pe&bounded=1&viewbox=-72.5,-9.8,-68.5,-13.5&q=${encodeURIComponent(`${raw}, Madre de Dios, Peru`)}`;
      const res = await fetch(url, { headers: { Accept: 'application/json' } });
      if (res.ok) {
        const items = await res.json();
        if (Array.isArray(items)) {
          remoteMatches = items
            .map((it: any) => ({
              label: String(it.display_name || '').split(',').slice(0, 3).join(', '),
              lat: Number(it.lat),
              lng: Number(it.lon),
            }))
            .filter(
              (m) =>
                !Number.isNaN(m.lat) &&
                !Number.isNaN(m.lng) &&
                m.lat >= MADRE_DE_DIOS_BOUNDS.minLat &&
                m.lat <= MADRE_DE_DIOS_BOUNDS.maxLat &&
                m.lng >= MADRE_DE_DIOS_BOUNDS.minLng &&
                m.lng <= MADRE_DE_DIOS_BOUNDS.maxLng
            );
        }
      }
    } catch {
      // Fallback silencioso a referencias locales si no hay red hacia Nominatim
    }

    const merged = [...localMatches, ...remoteMatches].slice(0, 5);
    placeResultsList.innerHTML = '';

    if (merged.length === 0) {
      const emptyLi = document.createElement('li');
      emptyLi.className = 'place-results__status';
      emptyLi.textContent = 'No encontramos ese lugar en Madre de Dios. Prueba con una avenida principal, un sector cercano o toca directamente el mapa.';
      placeResultsList.appendChild(emptyLi);
      return;
    }

    merged.forEach((place) => {
      const li = document.createElement('li');
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'place-results__btn';
      btn.textContent = place.label;
      btn.addEventListener('click', () => {
        updatePickerPosition(place.lat, place.lng, true, place.label);
        placeSearchInput.value = place.label;
        placeResultsList.hidden = true;
      });
      li.appendChild(btn);
      placeResultsList.appendChild(li);
    });
  };

  if (btnPlaceSearch) {
    btnPlaceSearch.addEventListener('click', () => {
      void runPlaceSearch();
    });
  }
  if (placeSearchInput) {
    placeSearchInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        void runPlaceSearch();
      }
    });
  }

  async function showPickerMap(): Promise<void> {
    const element = document.getElementById('cauce-picker-map');
    if (!element || !await loadLeaflet() || element.closest('[hidden]')) return;
    if (pickerMap) {
      pickerMap.invalidateSize();
      return;
    }
    pickerMap = window.L.map(element, { scrollWheelZoom: false }).setView(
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
        updatePickerPosition(latitude, longitude, true, 'Tu ubicación actual en Madre de Dios');
      },
      () => {
        btnGeolocate.disabled = false;
        renderFeedback(feedbackEl, 'No se autorizó el acceso a tu ubicación. Selecciona el punto directamente en el mapa.', 'info');
      },
      { enableHighAccuracy: false, timeout: 8000 }
    );
  });

  const reportPayload = () => ({
    scope: scopeSelect.value,
    territory: 'tambopata',
    category: categorySelect.value,
    department: deptSelect.value,
    title: titleInput.value.trim(),
    description: descInput.value.trim(),
    note: noteInput.value.trim(),
    latitude: Number(latInput.value),
    longitude: Number(lngInput.value),
    locationConsent: consentInput.checked,
    imageBase64: currentImageBase64,
  });
  let lastSubmission: { serialized: string; key: string } | undefined;
  const submitReportPayload = async (duplicateConfirmation?: string) => {
    if (btnSubmit.disabled) return;
    const payload = reportPayload();
    const serialized = JSON.stringify(payload);
    if (lastSubmission?.serialized !== serialized) {
      const bytes = crypto.getRandomValues(new Uint8Array(32));
      const key = btoa(String.fromCharCode(...bytes)).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
      lastSubmission = { serialized, key };
      duplicateConfirmation = undefined;
    }
    btnSubmit.disabled = true;
    btnSubmit.textContent = 'Enviando reporte…';

    try {
      const response = await fetch('/cauce/api/reports', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ ...payload, submissionKey: lastSubmission.key, duplicateConfirmation }),
      });
      const data = await response.json();
      if (response.status === 409 && data.error === 'possible_duplicate' && typeof data.duplicateConfirmation === 'string') {
        showCauceAlert({
          variant: 'warn',
          title: 'Puede que esta incidencia ya esté registrada',
          message: 'Revisa la foto, la ubicación y la descripción. Si estás reportando una incidencia diferente, confirma para continuar.',
          confirmLabel: 'Enviar como incidencia diferente',
          onConfirm: () => { void submitReportPayload(data.duplicateConfirmation); },
          secondaryButton: { label: 'Volver al formulario', onClick: () => btnSubmit.focus() },
        });
        return;
      }
      if (!response.ok) {
        const message = data.error === 'unrelated_evidence'
          ? 'Sube una fotografía donde se vea la incidencia y vuelve a enviar el reporte.'
          : data.error === 'invalid_report_text'
            ? 'Escribe un título y una descripción que expliquen lo que ocurrió.'
            : 'Revisa los datos e intenta nuevamente.';
        showCauceAlert({
          variant: 'warn',
          title: 'No se pudo registrar el reporte',
          message,
        });
        return;
      }

      if (receiptInput && typeof data.receiptToken === 'string') {
        receiptInput.value = data.receiptToken;
        receiptInput.dispatchEvent(new Event('input'));
        const tracking = receiptInput.closest<HTMLElement>('[data-tracking-modes]');
        const received = tracking && reportStatusView(tracking, 'received', data.publicCode);
        const resultEl = tracking?.querySelector('#cauce-receipt-result');
        if (received && resultEl) {
          resultEl.replaceChildren(received);
          const dlBtn = document.createElement('button');
          dlBtn.type = 'button';
          dlBtn.className = 'cta cta--outline';
          dlBtn.style.marginTop = '10px';
          dlBtn.textContent = 'Descargar comprobante (.txt)';
          dlBtn.addEventListener('click', () => downloadReceiptFile(String(data.receiptToken), String(data.publicCode || '')));
          resultEl.appendChild(dlBtn);
        }
      }

      lastSubmission = undefined;
      form.reset();
      noteInput.value = '';
      clearSelectedImage();
      syncCategoryChips(categorySelect.value);
      syncSamPromptSuggestions(categorySelect.value);
      updatePickerPosition(PUERTO_MALDONADO.lat, PUERTO_MALDONADO.lng, true, 'Plaza de Armas, Puerto Maldonado');
      feedbackEl.innerHTML = '';
      setWizardStep('evidence', false);

      showCauceAlert({
        variant: 'success',
        eyebrow: 'Reporte registrado',
        title: 'Recibimos tu reporte',
        message: 'Guarda este comprobante privado para consultar el estado del reporte y responder si el equipo solicita una aclaración.',
        code: String(data.receiptToken ?? ''),
        codeLabel: 'Comprobante privado',
        copyLabel: 'Copiar comprobante',
        details: [{ label: 'Código CAU', value: String(data.publicCode ?? '') }],
        confirmLabel: 'Consultar comprobante',
        onConfirm: () => window.dispatchEvent(new Event('cauce:follow-receipt')),
        secondaryButton: {
          label: 'Registrar otro reporte',
          onClick: () => setWizardStep('evidence'),
        },
      });
      if (data.savedToAccount === true) window.dispatchEvent(new Event('cauce:citizen-report-saved'));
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
        message: 'Selecciona una fotografía desde tu dispositivo antes de enviar el reporte.',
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

    await submitReportPayload();
  });
}
