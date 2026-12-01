'use strict';
(() => {
  const main = document.querySelector('.admin-main');
  const content = main?.querySelector('.admin-content');
  const heading = main?.querySelector('.admin-top h1');
  if (!main || !content || !heading || !window.hifiveResponsive || !window.fetch) return;
  const reduced = matchMedia('(prefers-reduced-motion:reduce)');
  let controller, sequence = 0, writing = false, queuedPop = null, animation;
  const status = document.createElement('div');
  status.className = 'motion-sr-only'; status.setAttribute('role', 'status'); main.append(status);
  const progress = document.createElement('div');
  progress.className = 'admin-navigation-status'; progress.hidden = true; document.body.append(progress);
  heading.tabIndex = -1;
  const openOrderDetails = () => {
    const details = content.querySelector('section[data-order-details]');
    if (!details || typeof HTMLDialogElement === 'undefined' || !window.hifiveMotion) return;
    const dialog = document.createElement('dialog');
    dialog.className = 'shop-drawer admin-editor-drawer admin-order-drawer';
    dialog.dataset.orderDetails = details.dataset.orderDetails;
    dialog.setAttribute('aria-labelledby', 'admin-order-details-title');
    const close = details.querySelector('[data-order-details-close]');
    details.replaceWith(dialog);
    dialog.append(...details.childNodes);
    dialog.addEventListener('cancel', event => {
      event.preventDefault();
      close.click();
    });
    window.hifiveMotion.openDrawer(dialog);
    close.focus({ preventScroll: true });
  };
  openOrderDetails();
  const adminURL = value => {
    const url = new URL(value, location.href);
    return url.origin === location.origin && url.pathname === location.pathname && url.searchParams.get('page') === 'admin' ? url : null;
  };
  const rememberScroll = () => history.replaceState({ ...history.state, hifiveAdmin: true, scroll: scrollY }, '', location.href);
  rememberScroll(); history.scrollRestoration = 'manual';
  window.addEventListener('pagehide', () => { history.scrollRestoration = 'auto'; });
  window.addEventListener('pageshow', () => { history.scrollRestoration = 'manual'; });
  const animate = async frames => {
    animation?.cancel();
    if (reduced.matches || !content.animate) return;
    animation = content.animate(frames, { duration: 160, easing: 'ease-out' });
    try { await animation.finished; } catch (_) {}
  };
  const showError = (message, url) => {
    main.querySelector('.admin-load-error')?.remove();
    const box = document.createElement('div'); box.className = 'admin-load-error'; box.setAttribute('role', 'alert');
    box.append(document.createTextNode(message + ' '));
    const link = document.createElement('a'); link.href = url; link.textContent = 'Refresh view'; box.append(link);
    const drawerBody = content.querySelector('.admin-order-drawer[open] .admin-editor-body');
    if (drawerBody) {
      drawerBody.prepend(box);
      drawerBody.scrollTop = 0;
    } else content.before(box);
  };
  const syncNotices = doc => {
    document.querySelectorAll('.notice.toast').forEach(node => node.remove());
    doc.querySelectorAll('.notice.toast').forEach(node => {
      const notice = document.importNode(node, true);
      notice.querySelector('[data-dismiss]')?.addEventListener('click', () => window.hifiveMotion.removeElement(notice));
      document.body.append(notice);
    });
  };
  const enhance = (doc, url) => {
    window.hifiveResponsive.enhanceTables(content);
    const activeLink = doc.querySelector('.admin-sidebar nav a.active');
    const section = activeLink ? new URL(activeLink.getAttribute('href'), url).searchParams.get('section') : url.searchParams.get('section');
    window.hifiveResponsive.setAdminSection(section || 'dashboard');
    window.hifiveInitBannerPreview?.(content);
    window.hifiveAdminEditors?.init(content);
    window.hifiveDashboard?.init(content);
    window.hifiveAdminWorkspace?.init(content);
    const incomingContent=doc.querySelector('.admin-content');
    if(incomingContent)content.dataset.adminSection=incomingContent.dataset.adminSection || section;
    const csrf = doc.querySelector('input[name="csrf"]')?.value;
    if (csrf) document.querySelectorAll('input[name="csrf"]').forEach(input => { input.value = csrf; });
    const source = doc.querySelector('[data-validation-errors]');
    if (source) {
      try {
        const data = JSON.parse(source.textContent);
        const form = [...content.querySelectorAll('form')].find(f => f.elements.namedItem('action')?.value === data.action &&
          (!data.item_id || Number(f.elements.namedItem('id')?.value) === Number(data.item_id)) &&
          (data.record_id == null || String(f.elements.namedItem('id')?.value) === String(data.record_id)));
        window.hifiveValidation.show(form, data.errors);
      } catch (_) {}
    }
    return !!source;
  };
  const closeNavigation = async () => {
    const drawer = document.querySelector('#admin-navigation-drawer');
    if (drawer?.open) await window.hifiveMotion.closeDrawer(drawer);
    main.querySelector('.admin-nav-trigger')?.setAttribute('aria-expanded', 'false');
  };
  const load = async (url, { method = 'GET', body, mode = 'push', restoreScroll = null, form, focusOrder = null } = {}) => {
    if (writing) return;
    controller?.abort(); controller = new AbortController();
    const active = controller, current = ++sequence, write = method !== 'GET';
    writing = write;
    const previous = (form ? [...document.querySelectorAll('button,input[type=submit]')].filter(button => button.form === form) : []).map(button => [button, button.disabled, button.innerHTML]);
    previous.forEach(([button]) => { button.disabled = true; });
    if (form?.getAttribute('id') === 'inventory-restock') form.querySelector('[type=submit]').textContent = 'Adding stock…';
    progress.hidden = false; content.setAttribute('aria-busy', 'true');
    status.textContent = write ? 'Saving changes…' : 'Loading…';
    main.querySelector('.admin-load-error')?.remove();
    const timeout = setTimeout(() => active.abort(), write ? 60000 : 30000);
    const drawerClosed = closeNavigation();
    try {
      const response = await fetch(url, { method, body, credentials: 'same-origin', cache: 'no-store', signal: active.signal,
        headers: { Accept: 'text/html', 'X-HIFIVE-Partial': 'admin' } });
      const finalURL = adminURL(response.url);
      // Authentication redirects and intentional exits retain their normal navigation.
      if (!finalURL) { const next=new URL(response.url);if(['login','adminlogin'].includes(next.searchParams.get('page'))&&window.hifiveNavigation)window.hifiveNavigation.signIn(response.url);else location.assign(response.url); return; }
      if (!response.ok) throw new Error('server');
      const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
      const incoming = doc.querySelector('.admin-content'), title = doc.querySelector('.admin-top h1');
      if (!incoming || !title) throw new Error('invalid page');
      // Validation is not a navigation: keep the live controls and FileList intact.
      const validationSource = doc.querySelector('[data-validation-errors]');
      if (write && form && (validationSource || doc.querySelector('.notice.error'))) {
        syncNotices(doc);
        const csrf = doc.querySelector('input[name="csrf"]')?.value;
        if (csrf) document.querySelectorAll('input[name="csrf"]').forEach(input => { input.value = csrf; });
        if (validationSource) {
          try {
            const data = JSON.parse(validationSource.textContent);
            window.hifiveValidation.show(form, data.errors);
          } catch (_) {}
        }
        const errorNotice = doc.querySelector('.notice.error');
        if(errorNotice){
          const copy=errorNotice.cloneNode(true);copy.querySelectorAll('button').forEach(node=>node.remove());
          const message=document.createElement('p');message.className='field-error';message.dataset.adminFormError='';message.setAttribute('role','alert');message.textContent=copy.textContent.trim();form.prepend(message);
        }
        status.textContent = 'Please correct the marked fields. Your inputs and selected files are kept.';
        return;
      }
      const changedAssets = ['app.js','motion.js','responsive.js','validation.js','admin-editors.js','dashboard.js','ui-safety.js','navigation-state.js','admin-navigation.js','admin-workspace.js'].some(name => {
        const selector = `script[src^="assets/${name}?"]`;
        return doc.querySelector(selector)?.getAttribute('src') !== document.querySelector(selector)?.getAttribute('src');
      });
      const changedStyles = ['style.css','motion.css','responsive.css','interactions.css','validation.css','dashboard.css','safety.css','admin-workspace.css'].some(name => {
        const selector = `link[rel="stylesheet"][href^="assets/${name}?"]`;
        return doc.querySelector(selector)?.getAttribute('href') !== document.querySelector(selector)?.getAttribute('href');
      });
      if (changedAssets || changedStyles) {
        // A new deployment must load its matching assets. This is a GET, never a POST retry.
        location.assign(finalURL.href); return;
      }
      await drawerClosed;
      await window.hifiveAdminEditors?.closeAll();
      const orderDrawer = content.querySelector('.admin-order-drawer[open]');
      if (orderDrawer) await window.hifiveMotion.closeDrawer(orderDrawer);
      if (current !== sequence) return;
      await animate([{ opacity: 1 }, { opacity: 0 }]);
      if (current !== sequence) return;
      incoming.querySelectorAll('script').forEach(script => script.remove());
      content.replaceChildren(...[...incoming.childNodes].map(node => document.importNode(node, true)));
      heading.textContent = title.textContent; document.title = doc.title;
      const user = main.querySelector('[data-admin-name]'), nextUser = doc.querySelector('[data-admin-name]');
      if (user && nextUser) user.textContent = nextUser.textContent;
      if (!queuedPop) {
        if (mode === 'push' && finalURL.href !== location.href) {
          rememberScroll(); history.pushState({ hifiveAdmin: true, scroll: restoreScroll ?? 0 }, '', finalURL);
        } else if (mode === 'replace') history.replaceState({ ...history.state, hifiveAdmin: true }, '', finalURL);
      }
      syncNotices(doc);
      const hasErrors = enhance(doc, finalURL);
      if (!hasErrors) {
        if (!write) {
          window.scrollTo(0, restoreScroll ?? 0);
          const trigger = focusOrder && content.querySelector(`[data-order-details-view="${CSS.escape(focusOrder)}"]`);
          if (!content.querySelector('dialog[open]')) (trigger || heading).focus({ preventScroll: true });
        }
        else content.focus({ preventScroll: true });
      }
      openOrderDetails();
      status.textContent = title.textContent.trim() + ' loaded.';
      await animate([{ opacity: 0, transform: 'translateY(5px)' }, { opacity: 1, transform: 'translateY(0)' }]);
    } catch (_) {
      if (current !== sequence) return;
      status.textContent = 'The view could not be updated.';
      showError(write ? 'Connection interrupted. Check the latest view before submitting again; changes may already be saved.' : 'The page could not load. Your current view is kept.', url);
    } finally {
      clearTimeout(timeout);
      if (current === sequence) {
        writing = false; progress.hidden = true; content.removeAttribute('aria-busy');
        previous.forEach(([button, disabled, label]) => { if (button.isConnected) { button.disabled = disabled; button.innerHTML = label; } });
        if (queuedPop) { const next = queuedPop; queuedPop = null; load(next.url, { mode: 'none', restoreScroll: next.scroll }); }
      }
    }
  };
  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]');
    if (!link || !link.closest('.admin-sidebar,.admin-main') || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const url = adminURL(link.href);
    if (!url || (url.hash && url.pathname + url.search === location.pathname + location.search)) return;
    event.preventDefault();
    if (writing) return;
    const orderClose = link.closest('dialog[data-order-details]');
    const preserveScroll = link.matches('[data-order-details-view],[data-order-details-close]');
    load(url, { restoreScroll: preserveScroll ? scrollY : null, focusOrder: orderClose?.dataset.orderDetails });
  });
  document.addEventListener('submit', event => {
    if (event.defaultPrevented) return;
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !content.contains(form) || (form.getAttribute('target') && form.getAttribute('target') !== '_self')) return;
    const method = (event.submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'GET').toUpperCase();
    if (!['GET', 'POST'].includes(method)) return;
    // The required input named "action" shadows form.action; read the attribute.
    const url = adminURL(event.submitter?.getAttribute('formaction') || form.getAttribute('action') || location.href);
    if (!url) return;
    event.preventDefault(); if (writing) return;
    let data;
    try { data = new FormData(form, event.submitter); }
    catch (_) { data = new FormData(form); if (event.submitter?.name) data.append(event.submitter.name, event.submitter.value); }
    if (method === 'GET') {
      url.search = new URLSearchParams([...data].filter(([, value]) => typeof value === 'string')).toString();
      if (adminURL(url)) load(url);
    } else load(url, { method, body: data, form, mode: 'replace' });
  });
  window.addEventListener('popstate', event => {
    const url = adminURL(location.href);
    if (!url) { location.reload(); return; }
    if (writing) queuedPop = { url, scroll: event.state?.scroll ?? 0 };
    else load(url, { mode: 'none', restoreScroll: event.state?.scroll ?? 0 });
  });
})();
