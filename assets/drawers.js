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
    const form = filterSurface.querySelector('#catalog-filter-form');
    const chips = form?.querySelector('[data-filter-chips]');
    const count = form?.querySelector('[data-filter-count]');
    if (form && chips && count) {
      const boxes = [...form.querySelectorAll('input[type="checkbox"]')];
      const ranges = [...form.querySelectorAll('[data-price]')];
      const fields = ranges.map(range => form.elements.namedItem(range.dataset.price + '_price'));
      let timer, request;
      function sync(changed) {
        const [low, high] = ranges;
        if (+low.value > +high.value) changed.value = changed === low ? high.value : low.value;
        ranges.forEach((range, i) => {
          fields[i].value = range.value;
          fields[i].disabled = +range.value === +(i ? range.max : range.min);
          range.closest('label').querySelector('output').textContent = 'RM ' + Number(range.value).toLocaleString('en-MY');
        });
        chips.replaceChildren();
        [...boxes.filter(box=>box.checked).map(box=>[box.closest('label').textContent.trim(),()=>{box.checked=false;}]),
         ...ranges.flatMap((range,i)=>fields[i].disabled?[]:[[(i?'Max':'Min')+' RM '+range.value,()=>{range.value=i?range.max:range.min;}]])
        ].forEach(([label,remove])=>{
          const button=document.createElement('button');
          button.type='button'; button.textContent=label+' ×'; button.setAttribute('aria-label','Remove '+label);
          button.addEventListener('click',()=>{remove(); update(low); (chips.querySelector('button') || form.querySelector('[data-filter-clear]')).focus();});
          chips.append(button);
        });
        chips.hidden=!chips.childElementCount;
      }
      function update(changed) {
        sync(changed);
        clearTimeout(timer);
        request?.abort();
        count.textContent='…';
        timer=setTimeout(async()=>{
          const controller=new AbortController(); request=controller;
          const url=new URL(form.action);
          url.search=new URLSearchParams(new FormData(form));
          url.searchParams.set('page','catalog_count');
          try {
            const response=await fetch(url,{signal:controller.signal});
            if(!response.ok) throw Error();
            const data=await response.json();
            if(!controller.signal.aborted) count.textContent=String(data.count);
          } catch (_) {
            if(!controller.signal.aborted) count.textContent='—';
          }
        },180);
      }
      sync(ranges[0]);
      boxes.forEach(box=>box.addEventListener('change',()=>update(ranges[0])));
      ranges.forEach(range=>range.addEventListener('input',()=>update(range)));
      form.querySelector('[data-filter-clear]').addEventListener('click',event=>{
        event.preventDefault();
        boxes.forEach(box=>{box.checked=false;});
        ranges[0].value=ranges[0].min; ranges[1].value=ranges[1].max;
        update(ranges[0]);
      });
    }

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
      const feedback=content.querySelector('[data-recommendation-status]');if(feedback)feedback.textContent='Finding complementary pieces…';
      try{
        const response=await fetch(cart.dataset.endpoint+'&recommend=1',{credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'application/json'}});
        const data=await response.json();
        if(version!==recommendationVersion||!region.isConnected||region.dataset.selectionKey!==data.selection_key)return;
        if(!response.ok||!data.ok)throw new Error('unavailable');
        region.innerHTML=data.recommendations_html||'';if(feedback)feedback.textContent='';
      }catch(error){if(version===recommendationVersion&&region.isConnected&&feedback)feedback.textContent='Recommendations are temporarily unavailable. You can continue to checkout.';}
      finally{clearTimeout(timer);}
    },300);
  };
  let checkoutChanged = false;
  const checkoutPage = document.body.classList.contains('page-checkout');
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
  const formattedAmount = new Intl.NumberFormat('en-MY',{minimumFractionDigits:2,maximumFractionDigits:2});
  const amounts = scope => Object.fromEntries([...scope.querySelectorAll('[data-bag-amount]')].map(node=>[node.dataset.bagAmount, Number(node.dataset.cents)]));
  const rollAmounts = (scope, before) => {
    if (reducedMotion.matches) return;
    scope.querySelectorAll('[data-bag-amount]').forEach(node=>{
      const from = before[node.dataset.bagAmount], to = Number(node.dataset.cents);
      if (!Number.isFinite(from) || from===to) return;
      let start;
      const frame = time => {
        if (!node.isConnected) return;
        start ??= time;
        const t = Math.min(1,(time-start)/360);
        node.textContent = 'RM '+formattedAmount.format((from+(to-from)*(1-(1-t)**3))/100);
        if (t<1) requestAnimationFrame(frame);
      };
      requestAnimationFrame(frame);
    });
  };
  if (checkoutPage) {
    try {
      const previous=JSON.parse(sessionStorage.getItem('hifive.checkout-amounts')||'null');
      sessionStorage.removeItem('hifive.checkout-amounts');
      if(previous) rollAmounts(document,previous);
    } catch (_) {}
  }
  function refreshCheckout() {
    if (!checkoutChanged || busy || cart.open) return;
    try { sessionStorage.setItem('hifive.checkout-amounts',JSON.stringify(amounts(document.querySelector('.checkout-page')))); } catch (_) {}
    location.reload();
  }
  cart.addEventListener('close',()=>{cancelRecommendations();refreshCheckout();});
  if (checkoutPage) window.addEventListener('pageshow',event=>{if(event.persisted) location.reload();});
  const request = async (form = null, passive = false, submitter = null) => {
    if (busy || (passive && (quantityTimers.size || content.contains(document.activeElement) && document.activeElement.matches('input,select,textarea')))) return;
    cancelRecommendations();busy = true; content.querySelectorAll('[data-cart-error]').forEach(node=>node.remove());content.inert = true; content.setAttribute('aria-busy', 'true'); status.textContent = 'Updating your bag…';
    const finishButton = window.hifiveButtonPending?.(submitter);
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
      const before = amounts(content);
      content.innerHTML = data.html;
      rollAmounts(content,before);
      if (form && checkoutPage) checkoutChanged = true;
      syncBagSizes(content);
      content.inert = false;
      document.querySelectorAll('.bag-link').forEach(link => { link.querySelector('span').textContent = data.count; link.setAttribute('aria-label', `Shopping bag, ${data.count} items`); });
      const suggestions=content.querySelector('[data-cart-recommendations]');if(suggestions)suggestions.innerHTML=data.recommendations_html||'';
      if(suggestions)refineRecommendations(data.selection_key);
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
      finishButton?.();
      clearTimeout(timer); busy = false; content.inert = false; content.removeAttribute('aria-busy');
      if (needsRefresh && cart.open) { needsRefresh = false; request(); }
      refreshCheckout();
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
    event.preventDefault(); if (busy) { notify('Your bag is still updating. Please try again in a moment.', true); return; } request(form, false, event.submitter);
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
