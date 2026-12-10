'use strict';
// Shared exit lifecycles. Native dialogs stay modal until their visual exit completes.
(() => {
 const reduced=matchMedia('(prefers-reduced-motion:reduce)'),closing=new WeakMap(),drawerExits=new WeakMap();
 const lock=()=>document.documentElement.classList.toggle('drawer-open',!!document.querySelector('.shop-drawer[open]'));
 const closeDialog=(dialog)=>{
  if(!dialog.open)return Promise.resolve();if(closing.has(dialog))return closing.get(dialog);
  const promise=new Promise(resolve=>{
   const finish=()=>{dialog.close();dialog.classList.remove('is-exiting');closing.delete(dialog);resolve();};
   if(reduced.matches||!dialog.animate){finish();return;}
   dialog.classList.add('is-exiting');const style=getComputedStyle(dialog);
   const animation=dialog.animate([{opacity:style.opacity,transform:style.transform==='none'?'scale(1)':style.transform},{opacity:0,transform:'scale(.97)'}],{duration:160,easing:'ease-in',fill:'forwards'});
   animation.finished.then(()=>{finish();animation.cancel();},finish);
  });closing.set(dialog,promise);promise.finally(()=>closing.delete(dialog));return promise;
 };
 const openDrawer=dialog=>{const exit=drawerExits.get(dialog);if(exit){clearTimeout(exit.timer);drawerExits.delete(dialog);exit.resolve(false);}dialog.classList.remove('is-closing');if(!dialog.open)dialog.showModal();lock();};
 const closeDrawer=dialog=>{
  if(!dialog.open)return Promise.resolve(true);if(drawerExits.has(dialog))return drawerExits.get(dialog).promise;
  let resolve;const promise=new Promise(done=>{resolve=done;});const state={promise,resolve,timer:null};drawerExits.set(dialog,state);dialog.classList.add('is-closing');state.timer=setTimeout(()=>{dialog.close();dialog.classList.remove('is-closing');drawerExits.delete(dialog);lock();resolve(true);},reduced.matches?0:220);return promise;
 };
 const forceCloseDrawer=dialog=>{const exit=drawerExits.get(dialog);if(exit){clearTimeout(exit.timer);drawerExits.delete(dialog);exit.resolve(true);}if(dialog.open)dialog.close();dialog.classList.remove('is-closing');lock();};
 const removeElement=async element=>{if(!element)return;if(!reduced.matches&&element.animate){try{await element.animate([{opacity:1,transform:'translateY(0)'},{opacity:0,transform:'translateY(-5px)'}],{duration:160,easing:'ease-in',fill:'forwards'}).finished;}catch(_){}}element.remove();};
 const typeText=element=>{
  if(!element||reduced.matches)return;const text=element.textContent;if(text.length>180)return;
  const height=element.getBoundingClientRect().height;element.style.minHeight=height+'px';
  const accessible=document.createElement('span');accessible.className='motion-sr-only';accessible.textContent=text;
  const visible=document.createElement('span');visible.setAttribute('aria-hidden','true');element.replaceChildren(accessible,visible);let index=0;
  const tick=()=>{if(!element.isConnected)return;if(reduced.matches){visible.textContent=text;index=text.length;}else{index+=3;visible.textContent=[...text].slice(0,index).join('');}if(index<[...text].length)setTimeout(tick,18);else element.style.minHeight='';};tick();
 };
 window.hifiveMotion={closeDialog,openDrawer,closeDrawer,forceCloseDrawer,removeElement,typeText};
})();

(() => {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  // Position every flash/AJAX toast below the currently visible navigation.
  let navigation = document.querySelector('.site-header') || document.querySelector('.admin-top');
  let navFrame = 0;
  const positionNotices = () => {
    navFrame = 0;
    navigation = document.querySelector('.site-header') || document.querySelector('.admin-top');
    let bottom = navigation?.getBoundingClientRect().bottom || 0;
    const accountPanel=document.querySelector('.admin-account-panel:not([hidden])');
    if(accountPanel)bottom=Math.max(bottom,accountPanel.getBoundingClientRect().bottom);
    const menu = navigation?.querySelector('.main-nav.open');
    if (menu) bottom = Math.max(bottom, menu.getBoundingClientRect().bottom);
    document.documentElement.style.setProperty('--notification-top', `${Math.max(0,bottom)+12}px`);
  };
  const scheduleNotices = () => { if (!navFrame) navFrame = requestAnimationFrame(positionNotices); };
  positionNotices();
  document.addEventListener('DOMContentLoaded',scheduleNotices);
  if('MutationObserver' in window)new MutationObserver(records=>{if(records.some(record=>record.type==='attributes'?record.target.matches('.admin-account-panel,.admin-account-trigger'):[...record.addedNodes].some(node=>node.nodeType===1&&(node.matches('.admin-top,.notice.toast')||node.querySelector?.('.admin-top,.notice.toast')))))scheduleNotices();}).observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['hidden','aria-expanded']});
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

  // Native details remain functional; manual and navigation changes share one transition.
  const detailTransitions = new WeakMap();
  const setupDetails = details => {
    if (details.dataset.collapseReady) return;
    const summary = details.querySelector(':scope > summary');
    if (!summary || !details.animate) return;
    details.dataset.collapseReady = '1';
    let animation, closing = false;
    const setExpanded = expand => {
      if ((!animation && details.open === expand) || (animation && closing && !expand)) return;
      if (details.matches('.account-security-item')) {
        if (expand) details.parentElement.querySelectorAll(':scope > .account-security-item[open]').forEach(sibling => {
          if (sibling !== details) window.hifiveMotion.setDetails(sibling, false);
        });
        const fields = details.querySelector(':scope > .account-security-fields');
        if (fields) fields.inert = !expand;
        details.toggleAttribute('data-security-closing', !expand);
      }
      const start = details.getBoundingClientRect().height;
      animation?.cancel(); animation = null; closing = !expand;
      if (reduced.matches) { details.open=expand;details.style.overflow='';closing=false;return; }
      details.style.overflow='hidden'; details.open=true;
      const styles=getComputedStyle(details);
      const collapsed=summary.getBoundingClientRect().height+parseFloat(styles.paddingTop)+parseFloat(styles.paddingBottom)+parseFloat(styles.borderTopWidth||0)+parseFloat(styles.borderBottomWidth||0);
      const end=expand?details.getBoundingClientRect().height:collapsed;
      animation=animate(details,[{height:`${start}px`},{height:`${end}px`}],{duration:260,easing:'cubic-bezier(.2,.7,.3,1)',fill:'both'});
      const current=animation;
      if(!current){details.open=expand;details.style.overflow='';closing=false;return;}
      current.finished.then(()=>{if(animation!==current)return;details.open=expand;current.cancel();details.style.overflow='';animation=null;closing=false;},()=>{});
    };
    detailTransitions.set(details,setExpanded);
    summary.addEventListener('click',event=>{
      if(event.target.closest('a,button,input,select,textarea'))return;
      event.preventDefault();setExpanded(closing||!details.open);
    });
  };
  window.hifiveMotion.setDetails=(details,expand)=>{
    setupDetails(details);const update=detailTransitions.get(details);
    if(update)update(expand);else details.open=expand;
  };
  document.querySelectorAll('details').forEach(setupDetails);
  new MutationObserver(records => records.forEach(record => record.addedNodes.forEach(node => {
    if (node.nodeType !== 1) return;
    if (node.matches('details')) setupDetails(node);
    node.querySelectorAll('details').forEach(setupDetails);
  }))).observe(document.body, { childList: true, subtree: true });

  const passwordChecks = [
    ['At least 15 characters', value => [...value].length >= 15],
    ['Within the 72-byte password limit', value => new TextEncoder().encode(value).length <= 72],
    ['Avoid common or repeated passwords', value => !/^(.)\1+$/su.test(value) &&
      !['passwordpassword', '123456789012345', 'qwertyuiopasdfgh', 'letmeinletmeinletmein'].includes(value.toLowerCase())],
    ['Passwords match', (value, confirmation) => value === confirmation],
  ];
  document.addEventListener('input', event => {
    const field = event.target;
    if (!field.matches('input[autocomplete="new-password"]')) return;
    const form = field.form;
    const action = form?.elements.namedItem('action')?.value;
    if (!['register', 'email_reset', 'profile_password_change', 'admin_password_change'].includes(action)) return;
    const password = form.elements.namedItem('password');
    const confirmation = form.elements.namedItem('confirm_password');
    let list = form.querySelector('.password-checklist');
    if (!list) {
      list = document.createElement('ul');
      list.className = 'password-checklist';
      list.setAttribute('aria-label', 'Password requirements');
      list.setAttribute('aria-live', 'polite');
      confirmation.closest('label').after(list);
      form.querySelector('.password-static-rule')?.remove();
    }
    const value = password.value;
    const repeated = confirmation.value;
    if (!list.children.length) {
      passwordChecks.forEach(([label]) => {
        const row = document.createElement('li');
        row.append(document.createElement('span'), document.createTextNode(label));
        list.append(row);
      });
    }
    passwordChecks.forEach(([, check], index) => {
      const row = list.children[index];
      const valid = String(value !== '' && check(value, repeated));
      if (row.dataset.valid === valid) return;
      row.dataset.valid = valid;
      row.firstElementChild.textContent = valid === 'true' ? '✓ ' : '✗ ';
    });
  });

  // Real modal dialog: focus containment, Escape/cancel and exact original form submission.
  if (typeof HTMLDialogElement === 'undefined') return;
  const dialog = document.createElement('dialog');
  dialog.className = 'motion-confirm';
  dialog.setAttribute('aria-labelledby', 'confirm-title');
  dialog.setAttribute('aria-describedby', 'confirm-message');
  dialog.innerHTML = '<h2 id="confirm-title">Please confirm</h2><p id="confirm-message"></p><div class="motion-confirm-actions"><button type="button" class="btn btn-outline" data-confirm-cancel autofocus>Cancel</button><button type="button" class="btn" data-confirm-accept>Confirm</button></div>';
  document.body.append(dialog);
  let pending = null, approved = null, confirming = false;
  const close = async () => { await window.hifiveMotion.closeDialog(dialog); pending = null; };
  dialog.querySelector('[data-confirm-cancel]').addEventListener('click', close);
  dialog.addEventListener('cancel', event => { event.preventDefault(); close(); });
  dialog.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();close();}});
  dialog.addEventListener('click', event => { if (event.target === dialog) { const box = dialog.getBoundingClientRect(); if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) close(); } });
  dialog.querySelector('[data-confirm-accept]').addEventListener('click', async () => {
    const current = pending;
    if (!current||confirming||dialog.classList.contains('is-exiting')) return;
    confirming=true;await close();
    if (!current.form.isConnected) { confirming=false;return; }
    approved = current.form;
    try { current.form.requestSubmit(current.submitter || undefined); }
    finally { approved = null;confirming=false; }
  });
  document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement) || form === approved) return;
    const message = form.dataset.confirm || (form.hasAttribute('data-confirm-if-disabled') && !form.elements.namedItem('active')?.checked ? form.dataset.confirmIfDisabled : '');
    if (!message) return;
    event.preventDefault();
    if (dialog.open) return;
    pending = { form, submitter: event.submitter };
    const action=form.elements.namedItem('action')?.value||'';
    const dangerous=window.hifiveSafety?.isDestructive(form)??(/_delete$/.test(action)||['cancel_order','stripe_cancel','admin_catalog_banner_reset'].includes(action)||(action==='admin_customer_save'&&!form.elements.namedItem('active')?.checked));
    const accept=dialog.querySelector('[data-confirm-accept]');
    accept.classList.toggle('btn-danger',dangerous);
    dialog.classList.toggle('is-danger',dangerous);
    const defaultLabel=/_delete$/.test(action)?'Delete':action==='cancel_order'?'Cancel order':action==='stripe_cancel'?'Close checkout':'Confirm';
    dialog.querySelector('#confirm-title').textContent=form.dataset.confirmTitle||(dangerous?(action==='cancel_order'?'Cancel this order?':/_delete$/.test(action)?'Delete this record?':action==='stripe_cancel'?'Close unpaid checkout?':'Confirm this change?'):'Please confirm');
    accept.textContent = form.dataset.confirmLabel || defaultLabel;
    dialog.querySelector('[data-confirm-cancel]').textContent = form.dataset.confirmCancelLabel || (dangerous?(action==='cancel_order'?'Keep order':/_delete$/.test(action)?'Keep record':action==='stripe_cancel'?'Keep checkout':'Go back'):'Cancel');
    dialog.querySelector('#confirm-message').textContent = message;
    dialog.showModal();
  });
  window.hifiveConfirmReady = true;
})();
