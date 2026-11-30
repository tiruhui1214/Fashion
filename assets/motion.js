'use strict';
(() => {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const animate = (element, frames, options) => {
    if (reduced.matches || !element.animate) return null;
    return element.animate(frames, options);
  };
  // Keep full server navigation and POST handling; never fetch/replace authenticated pages.
  let leaving = false;
  const restore = () => { leaving = false; document.documentElement.classList.remove('page-leaving'); };
  window.addEventListener('pageshow', restore);
  const nativeTransitions = 'PageSwapEvent' in window && CSS.supports('view-transition-name', 'root');
  document.addEventListener('click', event => {
    if (nativeTransitions || reduced.matches || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self') || link.matches('[data-no-transition]')) return;
    const target = new URL(link.href, location.href);
    if (target.origin !== location.origin || !/^https?:$/.test(target.protocol) || !/\/index\.php$/.test(target.pathname)) return;
    if (target.pathname === location.pathname && target.search === location.search) return;
    if (leaving) { event.preventDefault(); return; }
    event.preventDefault(); leaving = true;
    document.documentElement.classList.add('page-leaving');
    setTimeout(() => location.assign(target.href), 140);
    setTimeout(restore, 1800); // Recover if navigation is blocked or cancelled.
  });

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
