'use strict';
(() => {
  const syncBagSizes = (scope) => {
    scope.querySelectorAll('.bag-edit-form').forEach(form => {
      const colour = form.querySelector('[data-bag-colour]'), size = form.querySelector('[data-bag-size]');
      if (!colour || !size) return;
      [...size.options].forEach(option => {
        if (!option.value) return;
        let colours = []; try { colours = JSON.parse(option.dataset.colours || '[]'); } catch (_) {}
        option.disabled = !colours.includes(colour.value);
        option.hidden = option.disabled;
      });
      if (size.selectedOptions[0]?.disabled) size.value = '';
    });
  };
  syncBagSizes(document);
  document.addEventListener('change', event => {
    if (event.target.matches('[data-bag-colour]')) syncBagSizes(event.target.closest('.bag-edit'));
  });
  if (typeof HTMLDialogElement === 'undefined') return;
  const lock = () => document.documentElement.classList.toggle('drawer-open', !!document.querySelector('.shop-drawer[open]'));
  const open = dialog => window.hifiveMotion.openDrawer(dialog);
  const close = dialog => window.hifiveMotion.closeDrawer(dialog);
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
    document.querySelector('[data-sort-auto]')?.addEventListener('change',event=>{
      const url=new URL(location.href);url.searchParams.set('sort',event.target.value);url.searchParams.delete('list_page');
      // Keep the catalogue route when selecting Newest, including its legacy two-parameter redirect.
      if(!url.searchParams.has('department'))url.searchParams.set('department','');
      location.assign(url.href);
    });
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
  let recommendationController=null, recommendationVersion=0, recommendationTimer;
  const cancelRecommendations = () => { clearTimeout(recommendationTimer); recommendationVersion++; recommendationController?.abort(); recommendationController=null; };
  const refineRecommendations = selectionKey => {
    const version=recommendationVersion;
    recommendationTimer=setTimeout(async()=>{
      const region=content.querySelector('[data-cart-recommendations]'); if(!region||region.dataset.selectionKey!==selectionKey||!cart.open)return;
      const controller=new AbortController();recommendationController=controller;const timer=setTimeout(()=>controller.abort(),35000);
      const feedback=content.querySelector('[data-recommendation-status]');if(feedback)feedback.textContent='Refining your complementary pieces…';
      try{
        const response=await fetch(cart.dataset.endpoint+'&recommend=1',{credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'application/json'}});
        const data=await response.json();
        if(version!==recommendationVersion||!region.isConnected||region.dataset.selectionKey!==data.selection_key)return;
        if(!response.ok||!data.ok)throw new Error('unavailable');
        region.innerHTML=data.recommendations_html||'';if(feedback)feedback.textContent='';
      }catch(error){if(version===recommendationVersion&&region.isConnected&&feedback)feedback.textContent='Showing catalogue matches. You can continue to checkout.';}
      finally{clearTimeout(timer);}
    },300);
  };
  cart.addEventListener('close',cancelRecommendations);
  const request = async (form = null, passive = false) => {
    if (busy || (passive && (quantityTimers.size || content.contains(document.activeElement) && document.activeElement.matches('input,select,textarea')))) return;
    cancelRecommendations();busy = true; content.querySelectorAll('[data-cart-error]').forEach(node=>node.remove());content.inert = true; content.setAttribute('aria-busy', 'true'); status.textContent = 'Updating your bag…';
    const controller = new AbortController(), timer = setTimeout(() => controller.abort(), 15000);
    try {
      const options = { credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } };
      let endpoint = cart.dataset.endpoint;
      if (form) { endpoint = form.getAttribute('action') || location.href; options.method = 'POST'; options.body = new FormData(form); }
      const response = await fetch(endpoint, options);
      if (response.redirected && ['login', 'adminlogin'].includes(new URL(response.url).searchParams.get('page'))) { if(window.hifiveNavigation)window.hifiveNavigation.signIn(response.url);else location.assign(response.url); return; }
      if (!response.headers.get('Content-Type')?.includes('application/json')) throw new Error('Could not read your bag. Reopen it to check your session before trying again.');
      const data = await response.json();
      if (!response.ok || !data.ok) {
        if (data.login_url && response.status === 401) { if(window.hifiveNavigation)window.hifiveNavigation.signIn(data.login_url);else location.assign(data.login_url); return; }
        if(form?.matches('[data-auto-quantity]'))needsRefresh=true;
        window.hifiveValidation?.show(form,data.errors);
        const item=data.item_id?content.querySelector(`[data-cart-item="${Number(data.item_id)}"]`):null;if(item){const note=document.createElement('p');note.className='error-text';note.dataset.cartError='';note.setAttribute('role','alert');note.textContent=data.message;item.querySelector('.bag-item-info').append(note);}
        throw new Error(data.message || 'Could not update your bag.');
      }
      const focusKey = document.activeElement?.closest('[data-cart-item]')?.dataset.cartItem;
      content.innerHTML = data.html;
      syncBagSizes(content);
      content.inert = false;
      document.querySelectorAll('.bag-link').forEach(link => { link.querySelector('span').textContent = data.count; link.setAttribute('aria-label', `Shopping bag, ${data.count} items`); });
      const suggestions=content.querySelector('[data-cart-recommendations]');if(suggestions)suggestions.innerHTML=data.recommendations_html||'';
      if(!passive&&data.refine_recommendations&&suggestions)refineRecommendations(data.selection_key);
      const bagCount = cart.querySelector('[data-drawer-bag-count]');
      if (bagCount) bagCount.textContent = data.count;
      status.textContent = '';
      if (form) { notify(data.message || 'Bag updated.'); if (cart.open) (content.querySelector(`[data-cart-item="${focusKey}"] input`) || cart.querySelector('[data-drawer-close]')).focus({ preventScroll: true }); }
      if (form?.elements.action?.value === 'cart_add') open(cart);
    } catch (error) {
      const message = error.name === 'AbortError' ? 'Request timed out. Reopen your bag to check its contents before trying again.' : error.message;
      if(form?.matches('[data-auto-quantity]')){const input=form.querySelector('[name="quantity"]');if(input)input.value=input.dataset.savedQuantity;}
      status.textContent = message; if(!passive)notify(message, true);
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
    if (!['cart_add', 'cart_select', 'cart_update', 'cart_delete', 'cart_variant_edit'].includes(action)) return;
    if (action !== 'cart_add' && !cart.contains(form)) return;
    event.preventDefault(); if (busy) { notify('Your bag is still updating. Please try again in a moment.', true); return; } request(form);
  });
  const quantityTimers=new Map();
  cart.addEventListener('input',event=>{
    const input=event.target, form=input.closest('[data-auto-quantity]');if(!form)return;
    clearTimeout(quantityTimers.get(form));quantityTimers.delete(form);
    if(!input.checkValidity())return;
    quantityTimers.set(form,setTimeout(()=>{quantityTimers.delete(form);if(form.isConnected&&!busy)form.requestSubmit();},450));
  });
  cart.addEventListener('close',()=>{quantityTimers.forEach(clearTimeout);quantityTimers.clear();});
  setInterval(()=>{if(cart.open&&!document.hidden&&!busy)request(null,true);},30000);
  window.addEventListener('focus',()=>{if(cart.open)request(null,true);});
  document.addEventListener('visibilitychange',()=>{if(!document.hidden&&cart.open)request(null,true);});
  cart.addEventListener('change', event => {
    if (!event.target.matches('[data-drawer-select-all],[data-drawer-selected]') || busy) return;
    if (event.target.matches('[data-drawer-select-all]')) content.querySelectorAll('[data-drawer-selected]').forEach(input => { input.checked = event.target.checked; });
    content.querySelector('#drawer-cart-selection').requestSubmit();
  });
})();
