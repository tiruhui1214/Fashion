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
  const adminURL = value => {
    const url = new URL(value, location.href);
    return url.origin === location.origin && url.pathname === location.pathname && url.searchParams.get('page') === 'admin' ? url : null;
  };
  // Compare against the rendered controls, including file selections. Ignore CSRF and action metadata.
  const changed = form => [...form.elements].some(el => {
    if (!el.name || el.name === 'model_color' || el.type === 'hidden' || el.disabled) return false;
    if (el.type === 'file') return el.files.length > 0;
    if (el.type === 'checkbox' || el.type === 'radio') return el.checked !== el.defaultChecked;
    if (el.type === 'color') return el.value !== (el.defaultValue || '#000000').toLowerCase();
    if (el.tagName === 'SELECT') return el.selectedIndex !== Math.max(0, [...el.options].findIndex(o => o.defaultSelected));
    return el.matches('input,textarea') && el.value !== el.defaultValue;
  });
  const dirty = except => [...content.querySelectorAll('form[data-guard-edits]')].some(f => f !== except && changed(f));
  const canLeave = except => !dirty(except) || window.confirm('Discard unsaved changes?');
  window.addEventListener('beforeunload', event => {
    if (!writing && dirty()) { event.preventDefault(); event.returnValue = true; }
  });
  const rememberScroll = () => history.replaceState({ ...history.state, hifiveAdmin: true, scroll: scrollY }, '', location.href);
  let renderedURL = location.href;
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
    content.before(box);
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
    const sidebarGroup = document.querySelector('.admin-sidebar .admin-nav-group');
    if (sidebarGroup && activeLink?.closest('.admin-nav-group')) sidebarGroup.open = true;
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
    document.dispatchEvent(new CustomEvent('hifive:admin-updated'));
    return !!source;
  };
  const closeNavigation = async () => {
    const drawer = document.querySelector('#admin-navigation-drawer');
    if (drawer?.open) await window.hifiveMotion.closeDrawer(drawer);
    main.querySelector('.admin-nav-trigger')?.setAttribute('aria-expanded', 'false');
  };
  const load = async (url, { method = 'GET', body, mode = 'push', restoreScroll = null, form, focusOrder = null, orderListScroll = null } = {}) => {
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
    const stopSkeleton = write ? () => {} : (window.hifiveSkeleton?.admin(content) ?? (() => {}));
    const drawerClosed = closeNavigation();
    try {
      const response = await fetch(url, { method, body, credentials: 'same-origin', cache: 'no-store', signal: active.signal,
        headers: { Accept: 'text/html', 'X-HIFIVE-Partial': 'admin' } });
      const finalURL = adminURL(response.url);
      // Authentication redirects and intentional exits retain their normal navigation.
      if (!finalURL) { const next=new URL(response.url);if(['login','adminlogin'].includes(next.searchParams.get('page'))&&window.hifiveNavigation)window.hifiveNavigation.signIn(response.url);else location.assign(response.url); return; }
      if (!response.ok) throw new Error('server');
      stopSkeleton();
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
      if (!write && finalURL.searchParams.get('section') === 'content' &&
          ['#banner-editor', '#department-editor'].includes(url.hash)) finalURL.hash = url.hash;
      if (!write && finalURL.searchParams.get('section') === 'products' && url.hash === '#publish-product') finalURL.hash = url.hash;
      await drawerClosed;
      await window.hifiveAdminEditors?.closeAll();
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
          rememberScroll(); history.pushState({ hifiveAdmin: true, scroll: restoreScroll ?? 0, orderListScroll }, '', finalURL);
        } else if (mode === 'replace') history.replaceState({ ...history.state, hifiveAdmin: true }, '', finalURL);
      }
      renderedURL = location.href;
      syncNotices(doc);
      const hasErrors = enhance(doc, finalURL);
      if (!hasErrors) {
        if (!write) {
          const editor = restoreScroll == null && ['#banner-editor', '#department-editor', '#publish-product'].includes(finalURL.hash)
            ? content.querySelector(finalURL.hash) : null;
          if (editor) editor.scrollIntoView({block:'start', behavior:'instant'});
          else window.scrollTo(0, restoreScroll ?? 0);
          const trigger = focusOrder && content.querySelector(`[data-order-details-view="${CSS.escape(focusOrder)}"]`);
          const orderTitle = content.querySelector('#admin-order-details-title');
          if (!content.querySelector('dialog[open]')) (editor || trigger || orderTitle || heading).focus({ preventScroll: true });
        }
        else content.focus({ preventScroll: true });
      }
      status.textContent = title.textContent.trim() + ' loaded.';
      await animate([{ opacity: 0, transform: 'translateY(5px)' }, { opacity: 1, transform: 'translateY(0)' }]);
    } catch (_) {
      if (current !== sequence) return;
      status.textContent = 'The view could not be updated.';
      showError(write ? 'Connection interrupted. Check the latest view before submitting again; changes may already be saved.' : 'The page could not load. Your current view is kept.', url);
    } finally {
      stopSkeleton();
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
    if (writing || !canLeave()) return;
    const orderPage = link.matches('[data-order-details-back]') ? link.closest('[data-order-details]') : null;
    load(url, {
      restoreScroll: orderPage ? history.state?.orderListScroll ?? null : null,
      focusOrder: orderPage?.dataset.orderDetails,
      orderListScroll: link.matches('[data-order-details-view]') ? scrollY : null,
    });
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
    if (!canLeave(form)) {
      if (form.matches('.inventory-product-toolbar')) form.reset();
      return;
    }
    let data;
    try { data = new FormData(form, event.submitter); }
    catch (_) { data = new FormData(form); if (event.submitter?.name) data.append(event.submitter.name, event.submitter.value); }
    if (method === 'GET') {
      url.search = new URLSearchParams([...data].filter(([, value]) => typeof value === 'string')).toString();
      if (adminURL(url)) load(url);
    } else load(url, { method, body: data, form, mode: 'replace' });
  });
  window.addEventListener('popstate', event => {
    if (!writing && !canLeave()) {
      history.pushState({hifiveAdmin:true,scroll:scrollY}, '', renderedURL);
      return;
    }
    const url = adminURL(location.href);
    if (!url) { location.reload(); return; }
    if (writing) queuedPop = { url, scroll: event.state?.scroll ?? 0 };
    else load(url, { mode: 'none', restoreScroll: event.state?.scroll ?? 0 });
  });
})();
