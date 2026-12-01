'use strict';
(() => {
 if(typeof HTMLDialogElement==='undefined'||!window.hifiveMotion)return;
 let serial=0;
 const closeAll=async()=>{await Promise.all([...document.querySelectorAll('.admin-editor-drawer[open]')].map(dialog=>window.hifiveMotion.closeDrawer(dialog)));};
 const init=(scope=document)=>{
  scope.querySelectorAll('.admin-editor,.admin-gallery-editor').forEach(editor=>{
   if(editor.closest('dialog')||editor.dataset.drawerEnhanced)return;
   const summary=editor.querySelector(':scope>summary');if(!summary)return;
   editor.dataset.drawerEnhanced='true';
   const title=summary.textContent.trim(),wasOpen=editor.open;
   const launch=document.createElement('div');launch.className='admin-editor-launch';
   const button=document.createElement('button');button.type='button';button.className='btn';button.textContent=title;
   const dialog=document.createElement('dialog');dialog.className='shop-drawer admin-editor-drawer';dialog.id='admin-editor-'+(++serial);
   button.setAttribute('aria-controls',dialog.id);button.setAttribute('aria-haspopup','dialog');button.setAttribute('aria-expanded','false');
   const header=document.createElement('header');header.className='admin-editor-header';
   const heading=document.createElement('h2');heading.id=dialog.id+'-title';heading.textContent=title;dialog.setAttribute('aria-labelledby',heading.id);
   const x=document.createElement('button');x.type='button';x.textContent='×';x.setAttribute('aria-label','Close '+title.toLowerCase());
   header.append(heading,x);const body=document.createElement('div');body.className='admin-editor-body';
   [...editor.childNodes].filter(node=>node!==summary).forEach(node=>body.append(node));
   const footer=document.createElement('footer');footer.className='admin-editor-footer';
   const cancel=document.createElement('button');cancel.type='button';cancel.className='btn btn-outline';cancel.textContent='Cancel';footer.append(cancel);
   const form=body.querySelector('form.form-grid');
   const submit=form?.querySelector('button.btn:not([type="button"])');
   if(form&&submit){const formId=form.getAttribute('id')||dialog.id+'-form';form.setAttribute('id',formId);submit.setAttribute('form',formId);footer.append(submit);}
   dialog.append(header,body,footer);launch.append(button);editor.before(launch,dialog);editor.remove();
   const close=async()=>{const closed=await window.hifiveMotion.closeDrawer(dialog);if(closed){button.setAttribute('aria-expanded','false');if(button.isConnected)button.focus({preventScroll:true});}};
   const open=()=>{window.hifiveMotion.openDrawer(dialog);button.setAttribute('aria-expanded','true');x.focus({preventScroll:true});};
   button.addEventListener('click',open);x.addEventListener('click',close);cancel.addEventListener('click',close);
   dialog.addEventListener('cancel',event=>{event.preventDefault();close();});
   dialog.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();close();}});
   dialog.addEventListener('click',event=>{if(event.target!==dialog)return;const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)close();});
   if(wasOpen)open();
  });
 };
 window.hifiveAdminEditors={init,closeAll};init();
})();
