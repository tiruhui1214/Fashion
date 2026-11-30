'use strict';
(() => {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  // Position every flash/AJAX toast below the currently visible navigation.
  const navigation = document.querySelector('.site-header') || document.querySelector('.admin-top');
  let navFrame = 0;
  const positionNotices = () => {
    navFrame = 0;
    let bottom = navigation?.getBoundingClientRect().bottom || 0;
    const menu = navigation?.querySelector('.main-nav.open');
    if (menu) bottom = Math.max(bottom, menu.getBoundingClientRect().bottom);
    document.documentElement.style.setProperty('--notification-top', `${Math.max(0,bottom)+12}px`);
  };
  const scheduleNotices = () => { if (!navFrame) navFrame = requestAnimationFrame(positionNotices); };
  positionNotices();
  window.addEventListener('scroll', scheduleNotices, { passive:true });
  window.addEventListener('resize', scheduleNotices, { passive:true });
  window.addEventListener('pageshow', scheduleNotices);
  document.addEventListener('click', event => { if (event.target.closest('.menu-toggle,[data-editorial-announcement-close]')) scheduleNotices(); });
  document.addEventListener('keydown', event => { if (event.key === 'Escape') scheduleNotices(); });
  if (navigation && 'ResizeObserver' in window) {
    const navObserver = new ResizeObserver(scheduleNotices); navObserver.observe(navigation);
    const expandable = navigation.querySelector('.main-nav'); if (expandable) navObserver.observe(expandable);
  }
  navigation?.addEventListener('transitionend', scheduleNotices);

  const animate = (element, frames, options) => {
    if (reduced.matches || !element.animate) return null;
    return element.animate(frames, options);
  };
  // Keep the previous document fully painted until the next one is ready.
  // Native View Transitions crossfade the new snapshot over an opaque old snapshot.
  window.addEventListener('pageshow', () => document.documentElement.classList.remove('page-leaving'));

  // Shared lifecycle for server flashes and dynamically created toasts only.
  const toasts = new Map();
  const setupToast = toast => {
    if (toasts.has(toast)) return;
    let remaining = toast.classList.contains('error') ? 8000 : toast.classList.contains('info') ? 5000 : 4000;
    toast.dataset.dismissAfter = String(remaining);
    let timer, started = 0;
    const dispose = () => { clearTimeout(timer); toasts.delete(toast); };
    const pause = () => { if (started) remaining -= performance.now() - started; started = 0; clearTimeout(timer); };
    const resume = () => {
      pause(); if (!toast.isConnected) { dispose(); return; }
      if (document.hidden || toast.matches(':hover') || toast.contains(document.activeElement)) return;
      started = performance.now(); timer = setTimeout(() => {
        dispose();
        if (reduced.matches || !toast.animate) { toast.remove(); return; }
        toast.dataset.dismissing = '1';
        const fade = toast.animate([{opacity:getComputedStyle(toast).opacity},{opacity:0}],{duration:180,easing:'ease-out',fill:'forwards'});
        fade.finished.then(() => toast.remove(), () => toast.remove());
      }, Math.max(0,remaining));
    };
    toasts.set(toast,{dispose,pause,resume});
    toast.addEventListener('pointerenter',pause); toast.addEventListener('pointerleave',resume);
    toast.addEventListener('focusin',pause); toast.addEventListener('focusout',() => requestAnimationFrame(resume));
    resume();
  };
  document.querySelectorAll('.notice.toast').forEach(setupToast);
  new MutationObserver(records => records.forEach(record => {
    record.addedNodes.forEach(node => { if (node.nodeType !== 1) return; if (node.matches('.notice.toast')) setupToast(node); node.querySelectorAll('.notice.toast').forEach(setupToast); });
    record.removedNodes.forEach(node => { if (node.nodeType !== 1) return; const dispose = el => { if (!el.isConnected) toasts.get(el)?.dispose(); }; dispose(node); node.querySelectorAll('.notice.toast').forEach(dispose); });
  })).observe(document.body,{childList:true,subtree:true});
  document.addEventListener('visibilitychange',() => toasts.forEach(item => document.hidden ? item.pause() : item.resume()));

  // Native details remain functional without JS. Close only after the height animation.
  const setupDetails = details => {
    if (details.dataset.collapseReady) return;
    const summary = details.querySelector(':scope > summary');
    if (!summary || !details.animate) return;
    details.dataset.collapseReady = '1';
    let animation, closing = false;
    summary.addEventListener('click', event => {
      if (reduced.matches || event.target.closest('a,button,input,select,textarea')) return;
      event.preventDefault();
      const start = details.getBoundingClientRect().height;
      const expand = closing || !details.open;
      if (animation) { animation.cancel(); animation = null; }
      closing = !expand;
      details.style.overflow = 'hidden'; details.style.height = '';
      details.open = true;
      const styles = getComputedStyle(details);
      const collapsed = summary.getBoundingClientRect().height + parseFloat(styles.paddingTop) + parseFloat(styles.paddingBottom) + parseFloat(styles.borderTopWidth || 0) + parseFloat(styles.borderBottomWidth || 0);
      const end = expand ? details.getBoundingClientRect().height : collapsed;
      animation = animate(details, [{ height: `${start}px` }, { height: `${end}px` }], { duration: 260, easing: 'cubic-bezier(.2,.7,.3,1)' });
      const current = animation;
      if (!current) { details.open = expand; details.style.overflow = ''; closing = false; return; }
      current.finished.then(() => {
        if (animation !== current) return;
        details.open = expand; details.style.overflow = ''; animation = null; closing = false;
      }, () => {});
    });
  };
  document.querySelectorAll('details').forEach(setupDetails);
  new MutationObserver(records => records.forEach(record => record.addedNodes.forEach(node => {
    if (node.nodeType !== 1) return;
    if (node.matches('details')) setupDetails(node);
    node.querySelectorAll('details').forEach(setupDetails);
  }))).observe(document.body, { childList: true, subtree: true });

  // Real modal dialog: focus containment, Escape/cancel and exact original form submission.
  if (typeof HTMLDialogElement === 'undefined') return;
  const dialog = document.createElement('dialog');
  dialog.className = 'motion-confirm';
  dialog.setAttribute('aria-labelledby', 'confirm-title');
  dialog.setAttribute('aria-describedby', 'confirm-message');
  dialog.innerHTML = '<h2 id="confirm-title">Please confirm</h2><p id="confirm-message"></p><div class="motion-confirm-actions"><button type="button" class="btn btn-outline" data-confirm-cancel autofocus>Cancel</button><button type="button" class="btn" data-confirm-accept>Confirm</button></div>';
  document.body.append(dialog);
  let pending = null, approved = null;
  const close = () => { dialog.close(); pending = null; };
  dialog.querySelector('[data-confirm-cancel]').addEventListener('click', close);
  dialog.addEventListener('cancel', () => { pending = null; });
  dialog.addEventListener('click', event => { if (event.target === dialog) { const box = dialog.getBoundingClientRect(); if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) close(); } });
  dialog.querySelector('[data-confirm-accept]').addEventListener('click', () => {
    const current = pending;
    if (!current) return;
    close();
    if (!current.form.isConnected) return;
    approved = current.form;
    try { current.form.requestSubmit(current.submitter || undefined); }
    finally { approved = null; }
  });
  document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || !form.matches('form[data-confirm]') || form === approved) return;
    event.preventDefault();
    if (dialog.open) return;
    pending = { form, submitter: event.submitter };
    dialog.querySelector('#confirm-message').textContent = form.dataset.confirm;
    dialog.showModal();
  });
  window.hifiveConfirmReady = true;
})();
