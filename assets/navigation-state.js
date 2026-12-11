'use strict';
(() => {
 const page=new URL(location.href).searchParams.get('page')||'home';
 const prefix='hifive:nav:'+location.pathname+':',ttl=30*60*1000;
 const epoch=document.body.dataset.navigationSession||'guest';
 const read=key=>{try{const value=JSON.parse(sessionStorage.getItem(prefix+key));return value&&Date.now()-value.at<ttl?value.data:null;}catch(_){return null;}};
 const write=(key,data)=>{try{sessionStorage.setItem(prefix+key,JSON.stringify({at:Date.now(),data}));}catch(_){}};
 const clear=()=>{try{Object.keys(sessionStorage).filter(key=>key.startsWith(prefix+'state:')||key.startsWith(prefix+'scroll:')).forEach(key=>sessionStorage.removeItem(key));}catch(_){}};
 try{sessionStorage.setItem(prefix+'session',epoch);}catch(_){}
 let restoring=false,loggingOut=false;
 const productId=new URL(location.href).searchParams.get('id');
 const checkout=document.querySelector('#checkout-form');
 const addressSelection=checkout?{
  read:()=>({address:checkout.querySelector('[name=address_id]:checked')?.value}),
  restore:state=>{const choice=[...checkout.querySelectorAll('[name=address_id]')].find(input=>input.value===String(state.address));if(!choice)return false;choice.checked=true;choice.dispatchEvent(new Event('change',{bubbles:true}));return choice.value!=='0';}
 }:null;
 const selection=()=>page==='product'?window.hifiveProductSelection:page==='newin'?window.hifiveQueueSelection:page==='checkout'?addressSelection:null;
 const selectionKey=page==='product'?'product:'+productId:page==='newin'?'newin':page==='checkout'?'checkout':null;
 let entry=history.state?.hifiveEntry;
 if(page!=='admin'&&!entry){entry=crypto.randomUUID?.()||String(Date.now())+Math.random();history.replaceState({...history.state,hifiveEntry:entry},'',location.href);}
 const save=()=>{
  if(restoring||loggingOut)return;
  const api=selection();if(api&&selectionKey)write('state:'+selectionKey,api.read());
  if(page!=='admin'&&entry)write('scroll:'+entry,{url:location.pathname+location.search,y:scrollY});
 };
 const restore=()=>{
  const data=selectionKey?read('state:'+selectionKey):null,api=selection();
  if(data&&api){
   restoring=true;let valid;try{valid=api.restore(data);}finally{restoring=false;}
   if(valid===false){const note=document.createElement('p');note.className='notice info';note.setAttribute('role','status');note.textContent=page==='checkout'?'Please review your saved address, or re-enter new delivery details.':'Availability has changed. Please review the current colour, size and quantity.';(document.querySelector('.product-info')||document.querySelector('.queue-information')||checkout)?.prepend(note);}
  }
  const navigation=performance.getEntriesByType('navigation')[0];
  const scroll=entry?read('scroll:'+entry):null;
  if(scroll&&scroll.url===location.pathname+location.search&&['back_forward','reload'].includes(navigation?.type))requestAnimationFrame(()=>requestAnimationFrame(()=>window.scrollTo({top:Math.max(0,Number(scroll.y)||0),behavior:'instant'})));
 };
 restore();
 document.addEventListener('input',save);document.addEventListener('change',save);
 document.addEventListener('click',save);document.addEventListener('submit',save,true);
 let authenticating=false;
 document.addEventListener('submit',async event=>{
  const form=event.target;if(event.defaultPrevented||!(form instanceof HTMLFormElement))return;
  const action=form.elements.namedItem('action')?.value;
  if(epoch==='guest'&&['cart_add','wishlist'].includes(action)){event.preventDefault();signIn('index.php?page=login');return;}
  if(!form.matches('.auth-form')||!window.fetch)return;
  event.preventDefault();if(authenticating)return;authenticating=true;
  const submit=event.submitter||form.querySelector('[type=submit],button'),previous=submit?.innerHTML;
  const body=new FormData(form);if(submit){submit.disabled=true;submit.textContent=({register:'Continuing…',email_forgot:'Requesting code…',email_verify:'Verifying…',email_resend:'Requesting code…',email_reset:'Updating password…'})[action]||'Signing in…';}
  let note=form.querySelector('[data-auth-error]');if(!note){note=document.createElement('p');note.dataset.authError='';note.className='notice error';note.setAttribute('role','alert');form.prepend(note);}note.hidden=true;
  const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),20000);
  try{
   const response=await fetch(form.getAttribute('action')||location.href,{method:'POST',body,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:controller.signal});
   if(!response.headers.get('content-type')?.includes('application/json'))throw new Error('Unexpected response');
   const data=await response.json();
   if(!response.ok||!data.ok){note.textContent=data.message||'Sign-in could not be completed. Review your details.';note.hidden=false;window.hifiveValidation?.show(form,data.errors);return;}
   const target=new URL(data.redirect_url,location.href);if(target.origin!==location.origin||target.pathname!==location.pathname)throw new Error('Invalid return');
   location.replace(target.href);
  }catch(_){note.textContent='The result could not be confirmed. Reload this page before retrying.';note.hidden=false;}
  finally{clearTimeout(timer);authenticating=false;if(submit?.isConnected){submit.disabled=false;submit.innerHTML=previous;}}
 },true);

 document.addEventListener('submit',event=>{
  if(event.defaultPrevented||event.target.elements?.namedItem('action')?.value!=='logout')return;
  loggingOut=true;clear();
 });
 addEventListener('pagehide',save);
 addEventListener('pageshow',event=>{
  if(!event.persisted)return;
  let current=epoch;try{current=sessionStorage.getItem(prefix+'session')||epoch;}catch(_){}
  if(current!==epoch)location.reload();
 });
 // Give explicit result links the same filter and page context as browser Back.
 if(page==='catalog')document.querySelectorAll('.catalog-grid a[href]').forEach(link=>{
  const target=new URL(link.href,location.href);if(target.origin!==location.origin||target.searchParams.get('page')!=='product')return;
  target.searchParams.set('from','index.php'+location.search);link.href=target.href;
 });
 const signIn=(destination,returnTo='index.php'+location.search+location.hash)=>{
  const target=new URL(destination,location.href);if(target.origin!==location.origin||target.pathname!==location.pathname||!['login','adminlogin'].includes(target.searchParams.get('page')))return;
  save();target.searchParams.set('return_to',returnTo);location.replace(target.href);
 };
 document.addEventListener('click',event=>{
  if(event.defaultPrevented||event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
  const link=event.target.closest('a[href]');if(!link||link.target||link.hasAttribute('download'))return;
  const target=new URL(link.href,location.href);if(target.origin!==location.origin||target.pathname!==location.pathname)return;
  const authPages=['login','register','adminlogin','forgot_password','verify_email','reset_password'],destination=target.searchParams.get('page');
  if(authPages.includes(page)&&authPages.includes(destination)){event.preventDefault();location.replace(target.href);return;}
  if(link.closest('.reviews')&&destination==='login'){event.preventDefault();signIn(target.href,target.searchParams.get('return_to')||'index.php'+location.search+'#reviews');return;}
  if(authPages.includes(page)&&link.closest('.auth-secondary')&&!authPages.includes(destination)){event.preventDefault();location.replace(target.href);}
 });
 window.hifiveNavigation={save,signIn};
})();

// A single OTP field supports paste and platform autofill. The server enforces cooldown too.
document.querySelectorAll('[data-resend-seconds]').forEach(button=>{
 const readyAt=Date.now()+Number(button.dataset.resendSeconds)*1000;
 const update=()=>{const remaining=Math.max(0,Math.ceil((readyAt-Date.now())/1000));button.disabled=remaining>0;button.textContent=remaining?'Resend in '+remaining+'s':'Resend code';if(!remaining)clearInterval(timer);};
 const timer=setInterval(update,1000);update();
});
