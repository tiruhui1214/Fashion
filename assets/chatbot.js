'use strict';
(() => {
  const root = document.querySelector('[data-fashion-chat]');
  if (!root) return;
  const launcher = root.querySelector('[data-chat-toggle]');
  const panel = root.querySelector('.chat-panel');
  const close = root.querySelector('[data-chat-close]');
  const thread = root.querySelector('[data-chat-thread]');
  const form = root.querySelector('[data-chat-form]');
  const input = form.elements.message;
  const send = form.querySelector('[type=submit]');
  const reset = root.querySelector('[data-chat-reset]');
  const status = root.querySelector('[data-chat-status]');
  const feedback = root.querySelector('.chat-feedback');
  const retry = root.querySelector('[data-chat-retry]');
  const historyButton = root.querySelector('[data-chat-history]');
  const homeButton = root.querySelector('[data-chat-home]');
  const resetDialog = root.querySelector('[data-chat-reset-dialog]');
  const resetConfirm = root.querySelector('[data-chat-reset-confirm]');
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
  let view = 'current', conversationId = '', revision = 0, historyAvailable = false;
  let busy = false;
  let pending = null;
  let cooldownUntil = 0;
  let lastSyncedAt = 0;
  let cooldownTimer;
  const updateControls = () => {
    const remaining = Math.max(0, cooldownUntil - Date.now());
    send.disabled = busy || remaining > 0;
    reset.disabled = busy || view !== 'current';
    historyButton.disabled = busy;
    resetConfirm.disabled = busy;
    thread.querySelectorAll('[data-chat-example]').forEach(button => { button.disabled = busy || remaining > 0; });
    clearTimeout(cooldownTimer);
    if (remaining > 0) cooldownTimer = setTimeout(updateControls, remaining + 10);
  };
  const storageKey = `hifive_chat_${root.dataset.user}_open`;
  const store = value => { try { sessionStorage.setItem(storageKey, value ? '1' : '0'); } catch (_) {} };
  const feedbackText = (text = '', error = false) => {
    status.textContent = text;
    feedback.classList.toggle('chat-error', error);
    retry.hidden = !error;
  };
  const setBusy = (value, text = '') => {
    busy = value;
    updateControls();
    thread.setAttribute('aria-busy', String(value));
    if (value) feedbackText(text);
  };
  const update = data => {
    if (data.ok) lastSyncedAt = Date.now();
    if (typeof data.html === 'string') thread.innerHTML = data.html;
    if (typeof data.csrf === 'string') form.elements.csrf.value = data.csrf;
    cooldownUntil = Date.now() + Math.min(2000, Math.max(0, Number(data.retry_after_ms) || 0));
    updateControls();
    view = data.view || 'current'; conversationId = data.conversation_id || ''; revision = Number(data.revision) || 0; historyAvailable = !!data.history_available;
    form.hidden = !data.authenticated || view !== 'current';
    reset.hidden = !data.authenticated;
    updateControls();
    requestAnimationFrame(() => { thread.scrollTop = view === 'current' ? thread.scrollHeight : 0; });
  };
  const request = async (fields = null, query = '') => {
    if (busy) return false;
    setBusy(true, fields?.action === 'message' ? 'Thinking…' : 'Loading conversation…');
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 35000);
    try {
      const options = { credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } };
      if (fields) {
        options.method = 'POST';
        options.body = new URLSearchParams({ csrf: form.elements.csrf.value, conversation_id: conversationId, revision: String(revision), ...fields });
      }
      const response = await fetch(root.dataset.endpoint + (query ? '&' + query : ''), options);
      const data = await response.json();
      if (!data || typeof data.ok !== 'boolean') throw new Error('invalid response');
      if (response.status === 409) {
        // Synchronise state without replaying a message or destructive restart.
        try {
          const latestResponse = await fetch(root.dataset.endpoint, { credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } });
          const latest = await latestResponse.json();
          if (!latestResponse.ok || !latest.ok) throw new Error('sync failed');
          update(latest);
          feedbackText(fields?.action === 'reset' ? 'Chat is now up to date. Review it before restarting.' : 'Chat is now up to date. Your draft is kept below; review and send again.');
        } catch (_) {
          feedbackText('Could not sync the latest conversation. Your draft is kept. Reload chat to try again.', true);
        }
        return false;
      }
      update(data);
      if (!response.ok || !data.ok) {
        feedbackText(data.error || 'Could not send your request. Please try again.', true);
        return false;
      }
      feedbackText();
      return true;
    } catch (_) {
      feedbackText('Connection interrupted. Your request is kept below. Refresh chat before retrying.', true);
      return false;
    } finally {
      clearTimeout(timeout);
      setBusy(false);
    }
  };
  let panelAnimation, closing = false, suppressLauncherClickUntil = 0;
  let ball = false, launcherPosition = null, windowPosition = null;
  const layoutKey = `hifive_chat_${root.dataset.user}_layout`;
  const animate = (element, frames, options) => reduceMotion.matches || !element.animate ? null : element.animate(frames, options);
  const saveLayout = () => { try { sessionStorage.setItem(layoutKey, JSON.stringify({ ball, launcherPosition, windowPosition })); } catch (_) {} };
  const bounds = () => {
    const v = window.visualViewport;
    return { left: v?.offsetLeft || 0, top: v?.offsetTop || 0, width: v?.width || innerWidth, height: v?.height || innerHeight };
  };
  const clampPosition = (element, position) => {
    const box = bounds(), rect = element.getBoundingClientRect(), gap = 10;
    return { x: Math.max(box.left + gap, Math.min(position.x, box.left + box.width - rect.width - gap)), y: Math.max(box.top + gap, Math.min(position.y, box.top + box.height - rect.height - gap)) };
  };
  const place = (element, position) => {
    const next = clampPosition(element, position);
    Object.assign(element.style, { position: 'fixed', left: `${next.x}px`, top: `${next.y}px`, right: 'auto', bottom: 'auto' });
    return next;
  };
  const fitPanel = () => {
    if (panel.hidden) return;
    const v = bounds(); panel.style.maxHeight = `${Math.max(120, v.height - 20)}px`;
    if (windowPosition) windowPosition = place(panel, windowPosition);
    else {
      const anchor = launcher.getBoundingClientRect(), h = panel.getBoundingClientRect().height, w = panel.getBoundingClientRect().width;
      const y = anchor.top - h - 12 >= v.top + 10 ? anchor.top - h - 12 : anchor.bottom + 12;
      place(panel, { x: anchor.right - w, y });
    }
  };
  const openPanel = () => {
    panelAnimation?.cancel(); closing = false; panel.hidden = false; fitPanel();
    panelAnimation = animate(panel, [{ opacity: 0, transform: 'translateY(8px) scale(.97)' }, { opacity: 1, transform: 'translateY(0) scale(1)' }], { duration: 200, easing: 'cubic-bezier(.2,.7,.2,1)' });
    launcher.setAttribute('aria-expanded', 'true'); launcher.setAttribute('aria-label', 'Minimize style assistant'); store(true);
    if (form.hidden) close.focus(); else input.focus({ preventScroll: true }); request();
  };
  const closePanel = () => {
    if (panel.hidden || closing) return;
    panelAnimation?.cancel(); closing = true;
    panelAnimation = animate(panel, [{ opacity: 1, transform: 'translateY(0) scale(1)' }, { opacity: 0, transform: 'translateY(6px) scale(.97)' }], { duration: 160, easing: 'ease-in' });
    const finish = () => { if (!closing) return; panel.hidden = true; closing = false; };
    if (panelAnimation) panelAnimation.finished.then(finish, () => {}); else finish();
    launcher.setAttribute('aria-expanded', 'false'); launcher.setAttribute('aria-label', 'Open style assistant'); store(false); launcher.focus({ preventScroll: true });
  };
  const setBall = () => { ball = true; root.classList.add('chat-is-ball'); launcher.setAttribute('title', 'Style assistant · drag to move'); };
  const enableDrag = (handle, element, isLauncher) => {
    let drag = null;
    handle.addEventListener('pointerdown', event => {
      if (!event.isPrimary || event.button !== 0 || (!isLauncher && event.target.closest('button,a,input,textarea,select'))) return;
      const box = element.getBoundingClientRect(); drag = { id: event.pointerId, x: event.clientX, y: event.clientY, left: box.left, top: box.top, moved: false };
      handle.setPointerCapture(event.pointerId);
    });
    handle.addEventListener('pointermove', event => {
      if (!drag || drag.id !== event.pointerId) return;
      const dx = event.clientX - drag.x, dy = event.clientY - drag.y;
      if (!drag.moved && Math.hypot(dx, dy) < 6) return;
      event.preventDefault();
      if (!drag.moved) { drag.moved = true; if (closing) { panel.hidden = true; closing = false; } panelAnimation?.cancel(); element.classList.add('chat-dragging'); if (isLauncher) setBall(); }
      if (isLauncher) { launcherPosition = place(element, { x: event.clientX - 27, y: event.clientY - 27 }); if (!windowPosition) fitPanel(); }
      else windowPosition = place(element, { x: drag.left + dx, y: drag.top + dy });
    });
    const finish = event => {
      if (!drag || drag.id !== event.pointerId) return;
      if (drag.moved) { suppressLauncherClickUntil = Date.now() + 400; element.classList.remove('chat-dragging'); saveLayout(); animate(element, [{ boxShadow: '0 12px 40px #0004' }, { boxShadow: '0 6px 28px #0002' }], { duration: 160 }); }
      drag = null; if (handle.hasPointerCapture(event.pointerId)) handle.releasePointerCapture(event.pointerId);
    };
    handle.addEventListener('pointerup', finish); handle.addEventListener('pointercancel', finish); handle.addEventListener('lostpointercapture', finish);
    handle.addEventListener('keydown', event => {
      if (event.target !== handle || !['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown'].includes(event.key)) return;
      event.preventDefault(); const step = event.shiftKey ? 20 : 5, box = element.getBoundingClientRect();
      if (isLauncher) setBall();
      const next = place(element, { x: box.left + (event.key === 'ArrowLeft' ? -step : event.key === 'ArrowRight' ? step : 0), y: box.top + (event.key === 'ArrowUp' ? -step : event.key === 'ArrowDown' ? step : 0) });
      if (isLauncher) launcherPosition = next; else windowPosition = next; saveLayout();
    });
  };
  enableDrag(launcher, launcher, true); enableDrag(root.querySelector('[data-chat-window-handle]'), panel, false);
  homeButton.addEventListener('click', () => {
    ball = false; launcherPosition = null; windowPosition = null; root.classList.remove('chat-is-ball'); launcher.removeAttribute('style'); launcher.removeAttribute('title'); fitPanel(); saveLayout();
  });
  launcher.addEventListener('click', event => { if (Date.now() < suppressLauncherClickUntil) { event.preventDefault(); return; } panel.hidden || closing ? openPanel() : closePanel(); });
  close.addEventListener('click', closePanel);
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && !panel.hidden && !resetDialog.open) { event.preventDefault(); closePanel(); } });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (busy || view !== 'current' || Date.now() < cooldownUntil || !form.reportValidity()) return;
    const message = input.value.trim();
    if (!message) return;
    if (!pending || pending.message !== message) {
      pending = { message, request_id: globalThis.crypto?.randomUUID?.() || `chat-${Date.now()}-${Math.random().toString(36).slice(2)}` };
    }
    const submitted = message;
    if (await request({ action: 'message', ...pending })) {
      if (input.value.trim() === submitted) input.value = '';
      pending = null;
      if (!panel.hidden) input.focus({ preventScroll: true });
    }
  });
  input.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); if (!busy && Date.now() >= cooldownUntil) form.requestSubmit(); }
  });
  const dismissReset = () => { resetDialog.close(); reset.focus({ preventScroll: true }); };
  reset.addEventListener('click', () => {
    if (busy || resetDialog.open) return;
    root.querySelector('[data-chat-reset-description]').textContent = historyAvailable ? 'Your current conversation will be saved in account history. Start a new chat and clear your styling preferences?' : 'Account history is unavailable. Restarting will clear this session conversation. Continue?';
    resetDialog.showModal(); animate(resetDialog, [{ opacity: 0, transform: 'scale(.95)' }, { opacity: 1, transform: 'scale(1)' }], { duration: 180, easing: 'ease-out' });
    root.querySelector('[data-chat-reset-cancel]').focus();
  });
  root.querySelector('[data-chat-reset-cancel]').addEventListener('click', dismissReset);
  resetDialog.addEventListener('cancel', event => { event.preventDefault(); dismissReset(); });
  resetConfirm.addEventListener('click', async () => {
    if (busy) return;
    const previousDraft = input.value;
    if (await request({ action: 'reset', confirm_reset: '1' })) {
      if (input.value === previousDraft) input.value = ''; pending = null; resetDialog.close(); input.focus({ preventScroll: true });
    } else { resetDialog.close(); reset.focus({ preventScroll: true }); }
  });
  historyButton.addEventListener('click', () => { if (!busy) request(null, 'history=1'); });
  thread.addEventListener('click', event => {
    if (busy) return;
    const page = event.target.closest('[data-chat-history-page]');
    if (page) { request(null, 'history=1&history_page=' + encodeURIComponent(page.dataset.chatHistoryPage)); return; }
    const entry = event.target.closest('[data-chat-history-id]');
    if (entry) request(null, 'conversation=' + encodeURIComponent(entry.dataset.chatHistoryId));
    else if (event.target.closest('[data-chat-current]')) request();
  });
  retry.addEventListener('click', () => request());
  thread.addEventListener('click', event => {
    const example = event.target.closest('[data-chat-example]');
    if (!example || busy || Date.now() < cooldownUntil) return;
    input.value = example.dataset.chatExample;
    input.focus({ preventScroll: true });
    form.requestSubmit();
  });
  const fitViewport = () => {
    const viewport = window.visualViewport;
    root.style.setProperty('--chat-vh', `${viewport?.height || innerHeight}px`);
    if (launcherPosition) launcherPosition = place(launcher, launcherPosition);
    fitPanel();
    root.style.setProperty('--chat-keyboard', `${viewport ? Math.max(0, innerHeight - viewport.height - viewport.offsetTop) : 0}px`);
  };
  window.visualViewport?.addEventListener('resize', fitViewport);
  window.visualViewport?.addEventListener('scroll', fitViewport);
  window.addEventListener('resize', fitViewport);
  const syncOnReturn = () => { if (!document.hidden && !panel.hidden && !busy && view === 'current' && Date.now() - lastSyncedAt > 1500) request(); };
  window.addEventListener('focus', syncOnReturn);
  document.addEventListener('visibilitychange', syncOnReturn);
  fitViewport();
  try { const saved = JSON.parse(sessionStorage.getItem(layoutKey) || 'null'); if (saved?.ball && Number.isFinite(saved.launcherPosition?.x) && Number.isFinite(saved.launcherPosition?.y)) { setBall(); launcherPosition = place(launcher, saved.launcherPosition); } if (Number.isFinite(saved?.windowPosition?.x) && Number.isFinite(saved?.windowPosition?.y)) windowPosition = saved.windowPosition; } catch (_) {}
  let restored = false;
  try { restored = sessionStorage.getItem(storageKey) === '1'; } catch (_) {}
  const url = new URL(location.href);
  if (url.searchParams.get('chat') === 'open') {
    restored = true; url.searchParams.delete('chat'); history.replaceState(null, '', url);
  }
  if (restored) openPanel();
})();
