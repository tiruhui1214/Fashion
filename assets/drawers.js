'use strict';
(() => {
  if (typeof HTMLDialogElement === 'undefined') return;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const lock = () => document.documentElement.classList.toggle('drawer-open', !!document.querySelector('.shop-drawer[open]'));
  const open = dialog => { clearTimeout(dialog.closeTimer); dialog.classList.remove('is-closing'); if (!dialog.open) dialog.showModal(); lock(); };
  const close = dialog => {
    clearTimeout(dialog.closeTimer); dialog.classList.add('is-closing');
    dialog.closeTimer = setTimeout(() => { dialog.close(); dialog.classList.remove('is-closing'); lock(); }, reduced.matches ? 0 : 220);
  };
  const setup = dialog => {
    dialog.addEventListener('cancel', event => { event.preventDefault(); close(dialog); });
    dialog.addEventListener('close', lock);
    dialog.addEventListener('click', event => {
      if (event.target.closest('[data-drawer-close]')) close(dialog);
      if (event.target === dialog) { const box = dialog.getBoundingClientRect(); if (event.clientX < box.left || event.clientX > box.right) close(dialog); }
    });
  };
  const filterSurface = document.querySelector('[data-filter-surface]');
  const filterButton = document.querySelector('[data-filter-open]');
  if (filterSurface && filterButton) {
    const dialog = document.createElement('dialog'); dialog.className = 'shop-drawer filter-drawer';
    dialog.id = 'catalog-filter-drawer'; filterButton.setAttribute('aria-haspopup', 'dialog'); filterButton.setAttribute('aria-controls', dialog.id);
    dialog.setAttribute('aria-labelledby', 'filter-drawer-title'); filterSurface.before(dialog); dialog.append(filterSurface);
    setup(dialog); filterSurface.querySelector('[data-drawer-close]').hidden = false; filterButton.hidden = false;
    filterButton.addEventListener('click', () => open(dialog));
    document.querySelector('[data-sort-auto]')?.addEventListener('change', event => event.target.form.requestSubmit());
  }
  const cart = document.querySelector('[data-cart-drawer]');
  if (!cart) return;
  cart.id = 'shopping-bag-drawer';
  document.querySelectorAll('.bag-link').forEach(link => { link.setAttribute('aria-haspopup', 'dialog'); link.setAttribute('aria-controls', cart.id); });
  setup(cart);
  const content = cart.querySelector('[data-cart-content]'), status = cart.querySelector('[data-cart-status]');
  let busy = false, needsRefresh = false;
  const notify = (message, error = false) => {
    document.querySelector('[data-cart-notice]')?.remove();
    const notice = document.createElement('div'); notice.className = `notice toast ${error ? 'error' : 'success'}`; notice.dataset.cartNotice = '';
    notice.setAttribute('role', error ? 'alert' : 'status');
    const text = document.createElement('span'); text.textContent = message;
    const button = document.createElement('button'); button.type = 'button'; button.textContent = '×'; button.setAttribute('aria-label', 'Dismiss notification'); button.onclick = () => notice.remove();
    notice.append(text, button); document.body.append(notice);
  };
  const request = async (form = null, recommend = false) => {
    if (busy) return;
    busy = true; content.inert = true; content.setAttribute('aria-busy', 'true'); status.textContent = recommend ? 'Finding complementary pieces…' : 'Updating your bag…';
    const controller = new AbortController(), timer = setTimeout(() => controller.abort(), recommend ? 40000 : 15000);
    try {
      const options = { credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } };
      let endpoint = cart.dataset.endpoint;
      if (form) { endpoint = form.getAttribute('action') || location.href; options.method = 'POST'; options.body = new FormData(form); }
      else if (recommend) endpoint += '&recommend=1';
      const response = await fetch(endpoint, options);
      if (response.redirected && ['login', 'adminlogin'].includes(new URL(response.url).searchParams.get('page'))) { location.assign(response.url); return; }
      if (!response.headers.get('Content-Type')?.includes('application/json')) throw new Error('Could not read your bag. Reopen it to check your session before trying again.');
      const data = await response.json();
      if (!response.ok || !data.ok) {
        if (data.login_url && response.status === 401) { location.assign(data.login_url); return; }
        throw new Error(data.message || 'Could not update your bag.');
      }
      const focusKey = document.activeElement?.closest('[data-cart-item]')?.dataset.cartItem;
      content.innerHTML = data.html;
      content.inert = false;
      document.querySelectorAll('.bag-link').forEach(link => { link.querySelector('span').textContent = data.count; link.setAttribute('aria-label', `Shopping bag, ${data.count} items`); });
      if (data.recommendations_html) content.querySelector('[data-cart-recommendations]').innerHTML = data.recommendations_html;
      status.textContent = form ? data.message : 'Your bag is up to date.';
      if (form) { notify(data.message || 'Bag updated.'); if (cart.open) (content.querySelector(`[data-cart-item="${focusKey}"] input`) || cart.querySelector('[data-drawer-close]')).focus({ preventScroll: true }); }
      if (form?.elements.action?.value === 'cart_add') open(cart);
    } catch (error) {
      const message = error.name === 'AbortError' ? 'Request timed out. Reopen your bag to check its contents before trying again.' : error.message;
      status.textContent = message; notify(message, true);
    } finally {
      clearTimeout(timer); busy = false; content.inert = false; content.removeAttribute('aria-busy');
      if (needsRefresh && cart.open) { needsRefresh = false; request(); }
    }
  };
  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('a[href]'); if (!link || link.target || link.hasAttribute('download')) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin || !/\/index\.php$/.test(url.pathname) || url.searchParams.get('page') !== 'cart') return;
    event.preventDefault(); open(cart); if (busy) needsRefresh = true; else request();
  });
  document.addEventListener('submit', event => {
    if (event.defaultPrevented) return;
    const form = event.target, action = form.elements.action?.value;
    if (!['cart_add', 'cart_select', 'cart_update', 'cart_delete'].includes(action)) return;
    if (action !== 'cart_add' && !cart.contains(form)) return;
    event.preventDefault(); if (busy) { notify('Your bag is still updating. Please try again in a moment.', true); return; } request(form);
  });
  cart.addEventListener('change', event => {
    if (!event.target.matches('[data-drawer-select-all],[data-drawer-selected]') || busy) return;
    if (event.target.matches('[data-drawer-select-all]')) content.querySelectorAll('[data-drawer-selected]').forEach(input => { input.checked = event.target.checked; });
    content.querySelector('#drawer-cart-selection').requestSubmit();
  });
  cart.addEventListener('click', event => { if (event.target.closest('[data-cart-recommend]') && !busy) request(null, true); });
})();
