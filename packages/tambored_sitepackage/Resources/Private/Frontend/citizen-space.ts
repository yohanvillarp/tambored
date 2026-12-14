const CITIZEN_STATUS: Record<string, string> = {
  pending_moderation: 'En revisión',
  needs_information: 'Requiere aclaración',
  published: 'Publicado',
  in_intervention: 'En intervención',
  resolved: 'Resuelto',
  rejected: 'Cerrado sin publicación',
};

interface CitizenReportItem {
  uid: number;
  publicCode: string | null;
  title: string;
  description: string;
  category: string;
  status: string;
  isPublic: boolean;
  canClarify: boolean;
  latestNote: string;
  createdAt: string;
}

export function downloadReceiptFile(token: string, title?: string): void {
  const date = new Date().toISOString().slice(0, 10);
  const lines = [
    'CAUCE — COMPROBANTE PRIVADO DE REPORTE CIUDADANO',
    `Fecha: ${date}`,
    title ? `Referencia: ${title}` : '',
    '',
    `Comprobante privado: ${token}`,
    '',
    'Guarda este archivo en un lugar seguro. Este comprobante permite consultar',
    'el estado de revisión, responder aclaraciones o vincular el reporte a tu cuenta',
    'ciudadana en https://participa.cauce.nikelyh.com/#consulta-reporte',
  ].filter((l) => l !== '');

  const blob = new Blob([lines.join('\n') + '\n'], { type: 'text/plain;charset=utf-8' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `comprobante-cauce-${date}.txt`;
  document.body.appendChild(a);
  a.click();
  a.remove();
  window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

export function initCitizenSpace(): void {
  const root = document.querySelector<HTMLElement>('[data-cauce-citizen]');
  if (!root) return;

  const loginForm = root.querySelector<HTMLFormElement>('[data-citizen-login-form]');
  const loginStatus = root.querySelector<HTMLElement>('[data-citizen-login-status]');
  const panel = root.querySelector<HTMLElement>('[data-citizen-panel]');
  const nameEl = root.querySelector<HTMLElement>('[data-citizen-name]');
  const logoutBtn = root.querySelector<HTMLButtonElement>('[data-citizen-logout]');
  const sessionStatus = root.querySelector<HTMLElement>('[data-citizen-session-status]');
  let sessionRevision = 0;
  let authenticated = false;
  const listEl = root.querySelector<HTMLElement>('[data-citizen-reports]');
  const claimForm = root.querySelector<HTMLFormElement>('[data-citizen-claim-form]');
  const claimStatus = root.querySelector<HTMLElement>('[data-citizen-claim-status]');

  const renderReports = (items: CitizenReportItem[]) => {
    if (!listEl) return;
    listEl.innerHTML = '';
    if (items.length === 0) {
      listEl.innerHTML = '<div class="cauce-state-box cauce-state-box--empty" role="status"><strong>Aún no tienes reportes vinculados</strong><p>Los nuevos reportes que envíes con sesión iniciada aparecerán aquí. También puedes vincular un reporte anterior con su comprobante privado.</p></div>';
      return;
    }

    const ul = document.createElement('ul');
    ul.className = 'cauce-citizen__items';

    items.forEach((item) => {
      const li = document.createElement('li');
      li.className = 'cauce-citizen__card';

      const meta = document.createElement('div');
      meta.className = 'tambo-communique-row__meta';
      const st = document.createElement('span');
      st.className = `status-tag status-tag--${item.status}`;
      st.textContent = CITIZEN_STATUS[item.status] || item.status;
      const cat = document.createElement('span');
      cat.textContent = item.category;
      meta.append(st, cat);
      if (item.publicCode) {
        const code = document.createElement('span');
        code.className = 'mono';
        code.textContent = item.publicCode;
        meta.appendChild(code);
      }

      const h4 = document.createElement('h4');
      h4.textContent = item.title;
      const desc = document.createElement('p');
      desc.textContent = item.description;

      li.append(meta, h4, desc);

      if (item.latestNote) {
        const note = document.createElement('p');
        note.className = 'field__hint';
        note.textContent = `Último registro: ${item.latestNote}`;
        li.appendChild(note);
      }

      if (item.canClarify) {
        const cForm = document.createElement('form');
        cForm.className = 'cauce-citizen__clarify';
        const ta = document.createElement('textarea');
        ta.rows = 2;
        ta.maxLength = 800;
        ta.required = true;
        ta.placeholder = 'Añadir aclaración para la revisión (sin datos personales)…';
        const cBtn = document.createElement('button');
        cBtn.type = 'submit';
        cBtn.className = 'cta cta--outline';
        cBtn.textContent = 'Enviar aclaración';
        const cMsg = document.createElement('span');
        cMsg.className = 'field__hint';
        cForm.append(ta, cBtn, cMsg);
        cForm.addEventListener('submit', async (ev) => {
          ev.preventDefault();
          cBtn.disabled = true;
          cMsg.textContent = 'Guardando…';
          try {
            const res = await fetch('/cauce/api/citizen/reports/clarify', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
              body: JSON.stringify({ reportUid: item.uid, note: ta.value.trim() }),
            });
            if (!res.ok) throw new Error('clarify');
            ta.value = '';
            cMsg.textContent = 'Aclaración registrada.';
            void loadReports();
          } catch {
            cMsg.textContent = 'No se pudo registrar la aclaración.';
          } finally {
            cBtn.disabled = false;
          }
        });
        li.appendChild(cForm);
      }

      ul.appendChild(li);
    });

    listEl.appendChild(ul);
  };

  const loadReports = async () => {
    if (!listEl || !authenticated) return;
    const revision = sessionRevision;
    listEl.innerHTML = '<p class="field__hint">Cargando tus reportes…</p>';
    try {
      const res = await fetch('/cauce/api/citizen/reports', { headers: { Accept: 'application/json' } });
      if (revision !== sessionRevision) return;
      if (res.status === 401) {
        setAuthenticated(false);
        if (loginStatus) loginStatus.textContent = 'Tu sesión terminó. Vuelve a ingresar.';
        return;
      }
      if (!res.ok) throw new Error('reports');
      const data = await res.json() as { reports?: CitizenReportItem[] };
      if (revision === sessionRevision) renderReports(data.reports || []);
    } catch {
      if (revision !== sessionRevision) return;
      listEl.innerHTML = '<div class="cauce-state-box cauce-state-box--error" role="alert"><strong>No se pudieron cargar tus reportes</strong><p>Intenta nuevamente en unos momentos.</p></div>';
    }
  };

  const setAuthenticated = (active: boolean, name = '') => {
    sessionRevision++;
    authenticated = active;
    if (loginForm) loginForm.hidden = active;
    if (panel) panel.hidden = !active;
    if (nameEl) nameEl.textContent = name;
    if (active) {
      void loadReports();
    } else {
      listEl?.replaceChildren();
      claimForm?.reset();
      if (claimStatus) claimStatus.textContent = '';
    }
  };

  loginForm?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const fd = new FormData(loginForm);
    if (loginStatus) loginStatus.textContent = 'Verificando credenciales…';
    try {
      const res = await fetch('/cauce/api/citizen/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ username: fd.get('username'), password: fd.get('password') }),
      });
      if (res.status === 429) {
        if (loginStatus) loginStatus.textContent = 'Espera un minuto antes de volver a intentarlo.';
        return;
      }
      if (!res.ok) {
        if (loginStatus) loginStatus.textContent = 'Credenciales no válidas.';
        return;
      }
      const data = await res.json() as { authenticated: boolean; name?: string; username?: string };
      loginForm.reset();
      if (loginStatus) loginStatus.textContent = '';
      setAuthenticated(true, data.name || data.username || 'Cuenta ciudadana');
    } catch {
      if (loginStatus) loginStatus.textContent = 'No se pudo iniciar sesión en este momento.';
    }
  });

  logoutBtn?.addEventListener('click', async () => {
    if (logoutBtn.disabled) return;
    logoutBtn.disabled = true;
    if (sessionStatus) sessionStatus.textContent = '';
    try {
      const res = await fetch('/cauce/api/citizen/logout', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: '{}',
      });
      if (!res.ok) throw new Error('logout');
      setAuthenticated(false);
    } catch {
      if (sessionStatus) sessionStatus.textContent = 'No se pudo cerrar la sesión. Vuelve a intentarlo.';
    } finally {
      logoutBtn.disabled = false;
    }
  });

  window.addEventListener('cauce:citizen-report-saved', () => { void loadReports(); });

  claimForm?.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const fd = new FormData(claimForm);
    const token = String(fd.get('token') || '').trim();
    if (!token) return;
    if (claimStatus) claimStatus.textContent = 'Validando comprobante…';
    try {
      const res = await fetch('/cauce/api/citizen/reports/claim', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ token }),
      });
      if (res.status === 429) {
        if (claimStatus) claimStatus.textContent = 'Espera un minuto antes de volver a intentarlo.';
        return;
      }
      if (!res.ok) {
        if (claimStatus) claimStatus.textContent = 'No encontramos un reporte disponible para vincular con ese comprobante.';
        return;
      }
      claimForm.reset();
      if (claimStatus) claimStatus.textContent = 'Reporte vinculado correctamente a tu cuenta.';
      void loadReports();
    } catch {
      if (claimStatus) claimStatus.textContent = 'No se pudo vincular el comprobante en este momento.';
    }
  });

  // Check existing TYPO3 FE session
  fetch('/cauce/api/citizen/session', { headers: { Accept: 'application/json' } })
    .then((r) => (r.ok ? r.json() : { authenticated: false }))
    .then((data: { authenticated?: boolean; name?: string; username?: string }) => {
      if (sessionRevision === 0 && data.authenticated) {
        setAuthenticated(true, data.name || data.username || 'Cuenta ciudadana');
      }
    })
    .catch(() => {});
}
