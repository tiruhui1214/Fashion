'use strict';
(() => {
  const reduced=()=>matchMedia('(prefers-reduced-motion: reduce)').matches;
  const motion=(element,show)=>{
    element.getAnimations?.().forEach(a=>a.cancel());
    if(show)element.hidden=false;
    const animation=!reduced()&&element.animate?.([{opacity:show?0:1,transform:show?'translateY(-6px) scale(.98)':'none'},{opacity:show?1:0,transform:show?'none':'translateY(-6px) scale(.98)'}],{duration:180,easing:'ease-out'});
    if(!show){if(animation)animation.finished.then(()=>{element.hidden=true;},()=>{});else element.hidden=true;}
  };
  const tones={'pendingpayment':'pending','pending payment':'pending','to pay':'pending','pending':'pending','unpaid':'pending','creating':'pending','confirmed':'info','processing':'info','shipped':'shipping','completed':'success','paid':'success','simulated paid':'success','cancelled':'neutral','expired':'neutral','paymentfailed':'danger','payment failed':'danger','failed':'danger','active':'success','published':'success','inactive':'neutral','hidden':'neutral','hidden by moderation':'neutral','scheduled':'info','disabled':'neutral','visible':'success','removed by customer':'neutral','featured':'info','low stock':'pending','out of stock':'danger','simulated failed':'danger','refunded':'neutral','refund pending':'pending'};
  const statusLabel=text=>({'PendingPayment':'Pending payment','PaymentFailed':'Payment failed'}[text]||text);
  const decorate=scope=>{
    const nodes=[...(scope.matches?.('.badge')?[scope]:[]),...scope.querySelectorAll?.('.badge')||[]];
    nodes.forEach(node=>{const tone=tones[node.textContent.trim().toLowerCase()];if(tone){node.dataset.statusTone=tone;const label=statusLabel(node.textContent.trim());if(label!==node.textContent.trim())node.textContent=label;}});
    scope.querySelectorAll?.('dl>div').forEach(row=>{const title=row.querySelector('dt'),value=row.querySelector('dd');if(title&&value&&/status/i.test(title.textContent)){const tone=tones[value.textContent.trim().toLowerCase()];if(tone){value.classList.add('status-pill');value.dataset.statusTone=tone;}}});
    scope.querySelectorAll?.('table').forEach(table=>{const headers=[...table.querySelectorAll('thead th')];headers.forEach((header,index)=>{if(!/^(status|order status|payment status|visibility)$/i.test(header.textContent.trim()))return;table.querySelectorAll('tbody tr').forEach(row=>{const cell=row.cells[index];if(!cell||cell.querySelector('.badge,.status-pill'))return;const text=[...cell.childNodes].filter(node=>node.nodeType===3).map(node=>node.textContent).join('').trim(),tone=tones[text.toLowerCase()];if(!tone)return;const badge=document.createElement('span');badge.className='status-pill';badge.dataset.statusTone=tone;badge.textContent=statusLabel(text);[...cell.childNodes].filter(node=>node.nodeType===3).forEach(node=>node.remove());cell.append(badge);});});});
  };
  decorate(document);
  new MutationObserver(records=>records.forEach(record=>{if(record.type==='characterData')decorate(record.target.parentElement);else record.addedNodes.forEach(node=>{if(node.nodeType===1)decorate(node);});})).observe(document.body,{childList:true,subtree:true,characterData:true});

  // Necessary storage exists before acknowledgement; this does not enable tracking.
  const storageKey='hifive.storage-notice.v1';let acknowledged=false;
  try{acknowledged=Number(localStorage.getItem(storageKey))>Date.now();}catch(_){try{acknowledged=sessionStorage.getItem(storageKey)==='ack';}catch(_){}}
  const currentParams=new URLSearchParams(location.search);
  const isCookiePolicy=currentParams.get('page')==='help'&&currentParams.get('topic')==='cookies';
  if(!acknowledged&&!isCookiePolicy&&!document.body.classList.contains('page-admin')){
    const notice=document.createElement('aside');notice.className='storage-notice';notice.setAttribute('aria-label','Cookies and storage');
    const text=document.createElement('p');text.textContent='We use cookies to keep the site working. ';
    const link=document.createElement('a');link.className='text-link';link.href='index.php?page=help&topic=cookies';link.textContent='Learn more';
    const accept=document.createElement('button');accept.type='button';accept.className='btn';accept.textContent='Got it';
    accept.addEventListener('click',()=>{try{localStorage.setItem(storageKey,String(Date.now()+365*86400000));}catch(_){try{sessionStorage.setItem(storageKey,'ack');}catch(_){}}if(notice.contains(document.activeElement))document.querySelector('.site-header a')?.focus({preventScroll:true});motion(notice,false);});
    text.append(link);notice.append(text,accept);document.body.append(notice);motion(notice,true);
  }
  const stock=document.querySelector('[data-stock-alerts]');
  if(stock){
    const trigger=stock.querySelector('.stock-alert-trigger'),panel=stock.querySelector('.stock-alert-panel'),count=stock.querySelector('[data-stock-count]'),items=stock.querySelector('[data-stock-items]');
    let loading=false,lastCount=Number(count.dataset.stockCount);const announcement=document.createElement('span');announcement.className='sr-only';announcement.setAttribute('role','status');stock.append(announcement);
    const close=()=>{trigger.setAttribute('aria-expanded','false');motion(panel,false);};
    const refresh=async()=>{if(loading||document.hidden)return;loading=true;const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),10000);try{const response=await fetch(stock.dataset.endpoint,{credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'application/json'}});if(!response.ok)return;const data=await response.json();if(!data.ok)return;const n=Number(data.count);count.textContent=n>99?'99+':String(n);count.dataset.stockCount=String(n);count.hidden=!n;trigger.setAttribute('aria-label',`Stock notifications, ${n} low-stock variants`);if(!items.contains(document.activeElement))items.innerHTML=data.html;if(n!==lastCount)announcement.textContent=`${n} variants need restocking.`;lastCount=n;}catch(_){}finally{clearTimeout(timeout);loading=false;}};
    trigger.addEventListener('click',()=>{const show=trigger.getAttribute('aria-expanded')!=='true';trigger.setAttribute('aria-expanded',String(show));motion(panel,show);if(show)refresh();});
    document.addEventListener('click',event=>{if(!stock.contains(event.target)&&trigger.getAttribute('aria-expanded')==='true')close();});
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&trigger.getAttribute('aria-expanded')==='true'){close();trigger.focus();}});
    setInterval(refresh,60000);window.addEventListener('focus',refresh);document.addEventListener('hifive:admin-updated',refresh);
  }
  // Normal cart-page fallback also auto-saves without a full-page navigation.
  let pageBusy=false,pageTimer;document.body.classList.add('quantity-auto-ready');
  document.addEventListener('input',event=>{const input=event.target,form=input.closest('.cart-page [data-auto-quantity]');if(!form)return;clearTimeout(pageTimer);if(input.checkValidity())pageTimer=setTimeout(()=>form.isConnected&&form.requestSubmit(),450);});
  document.addEventListener('change',event=>{if(event.target.matches('[data-auto-quantity] [name="quantity"]')&&!event.target.checkValidity())event.target.reportValidity();});
  document.addEventListener('submit',async event=>{
    const form=event.target;if(!form.matches('.cart-page [data-auto-quantity]'))return;event.preventDefault();if(pageBusy)return;clearTimeout(pageTimer);pageBusy=true;
    const page=form.closest('.cart-page'),input=form.querySelector('[name="quantity"]');page.inert=true;page.setAttribute('aria-busy','true');
    const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),15000);
    try{
      const response=await fetch(form.getAttribute('action')||location.href,{method:'POST',body:new FormData(form),credentials:'same-origin',signal:controller.signal,headers:{Accept:'application/json'}});const data=await response.json();if(!response.ok||!data.ok)throw Error(data.message||'Could not update quantity.');
      const read=await fetch(location.href,{credentials:'same-origin',cache:'no-store',signal:controller.signal});if(!read.ok)throw Error('Quantity saved. Refresh your bag to see the latest total.');const doc=new DOMParser().parseFromString(await read.text(),'text/html'),next=doc.querySelector('.cart-page');if(!next)throw Error('Quantity saved. Refresh your bag to see the latest total.');page.replaceWith(next);
      document.querySelectorAll('.bag-link span').forEach(node=>node.textContent=data.count);
    }catch(error){input.value=input.dataset.savedQuantity;let message=page.querySelector('[data-quantity-error]');if(!message){message=document.createElement('p');message.dataset.quantityError='';message.className='error-text';message.setAttribute('role','alert');form.after(message);}message.textContent=error.name==='AbortError'?'Update timed out. Refresh your bag before retrying.':error.message;}
    finally{clearTimeout(timeout);page.inert=false;page.removeAttribute('aria-busy');pageBusy=false;}
  });
})();

(() => {
  window.hifiveButtonPending = button => {
    if (!(button instanceof HTMLButtonElement)) return;
    const timer = setTimeout(() => {
      button.classList.add('is-submit-pending');
      button.setAttribute('aria-busy', 'true');
    }, 180);
    return () => {
      clearTimeout(timer);
      button.classList.remove('is-submit-pending');
      button.removeAttribute('aria-busy');
    };
  };

  const submitting = new Map();
  document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
    const action = form.elements.namedItem('action')?.value;
    if (!['cart_add', 'promotion_apply', 'profile', 'address_save'].includes(action)) return;
    if (submitting.has(form)) {
      event.preventDefault();
      return;
    }
    submitting.set(form, window.hifiveButtonPending(event.submitter));
  });
  window.addEventListener('pageshow', () => {
    submitting.forEach(finish => finish?.());
    submitting.clear();
  });
})();
