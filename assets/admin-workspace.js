'use strict';
(() => {
 const account=document.querySelector('.admin-account-menu'),trigger=account?.querySelector('.admin-account-trigger'),panel=account?.querySelector('.admin-account-panel');
 let menuAnimation,menuGeneration=0;
 const menu=async(open,focus=false)=>{
  if(!panel||!trigger)return;
  const generation=++menuGeneration;menuAnimation?.cancel();trigger.setAttribute('aria-expanded',String(open));
  if(open)panel.hidden=false;
  if(!matchMedia('(prefers-reduced-motion:reduce)').matches&&panel.animate){
   menuAnimation=panel.animate(open?[{opacity:0,transform:'translateY(-4px)'},{opacity:1,transform:'translateY(0)'}]:[{opacity:1},{opacity:0}],{duration:open?160:120,easing:'ease-out'});
   try{await menuAnimation.finished;}catch(_){}
  }
  if(generation!==menuGeneration)return;
  panel.hidden=!open;
  if(focus)(open?panel.querySelector('a'):trigger)?.focus();
 };
 trigger?.addEventListener('click',()=>menu(trigger.getAttribute('aria-expanded')!=='true'));
 document.addEventListener('pointerdown',event=>{if(account&&!account.contains(event.target)&&trigger.getAttribute('aria-expanded')==='true')menu(false);});
 document.addEventListener('keydown',event=>{if(trigger?.getAttribute('aria-expanded')!=='true')return;if(event.key==='Escape'){event.preventDefault();menu(false,true);}});
 account?.addEventListener('focusout',()=>setTimeout(()=>{if(!account.contains(document.activeElement))menu(false);},0));
 trigger?.addEventListener('keydown',event=>{if(event.key==='ArrowDown'){event.preventDefault();menu(true,true);}});
 panel?.addEventListener('click',event=>{if(event.target.closest('a,button'))menu(false);});
 const previews=new Map();
 const release=input=>{const record=previews.get(input);if(record){URL.revokeObjectURL(record.url);previews.delete(input);}};
 const cleanup=()=>{for(const input of previews.keys())if(!input.isConnected)release(input);};
 const init=(scope=document)=>{
  cleanup();
  scope.querySelectorAll('[data-model-editor]').forEach(editor=>{
   if(editor.dataset.ready)return;
   editor.dataset.ready='1';
   const colour=editor.querySelector('select');
   const input=editor.querySelector('input[type=file]');
   const image=editor.querySelector('img');
   const empty=editor.querySelector('.model-preview span');
   const remove=editor.querySelector('form[data-confirm]');
   const status=editor.querySelector('[data-model-status]');
   const update=()=>{
    release(input);
    const photo=colour.selectedOptions[0].dataset.photo;
    const file=input.files[0];
    remove.hidden=!photo;
    remove.elements.model_color.value=colour.value;
    editor.querySelector('[data-model-label]').textContent=photo?'Replace image':'Upload image';
    const error=file && (file.size>5242880 || !['image/png','image/webp'].includes(file.type));
    input.setCustomValidity(error?'Choose PNG or WebP up to 5 MB.':'');
    status.hidden=!file;
    status.textContent=error?input.validationMessage:'Preview only. Transparency is checked on save.';
    let src=photo;
    if(file&&!error){
     src=URL.createObjectURL(file);
     previews.set(input,{url:src});
    }
    image.hidden=!src;
    empty.hidden=!!src;
    if(src)image.src=src;
    else image.removeAttribute('src');
   };
   colour.addEventListener('change',()=>{input.value='';update();});
   input.addEventListener('change',update);
   update();
  });
  const content=scope.matches?.('.admin-content')?scope:scope.querySelector('.admin-content');
  if(content&&!content.querySelector(':scope>.admin-filter-bar')){
   const filter=content.querySelector(':scope>form.inline-form[method="get"]');
   if(filter){
    const launch=content.querySelector(':scope>.admin-editor-launch');
    const toolbar=document.createElement('div');toolbar.className='admin-workspace-toolbar admin-filter-bar';
    filter.before(toolbar);toolbar.append(filter);if(launch)toolbar.append(launch);
   }
  }
  scope.querySelectorAll('input[type="file"][accept*="image/"]').forEach(input=>{
   if(input.dataset.imagePreviewReady)return;
   input.dataset.imagePreviewReady='1';
   const help=document.createElement('small');help.className='admin-upload-help';
   help.textContent='JPG, PNG or WebP · up to 5 MB. Selecting a file previews it; save the form to apply it.';
   const figure=document.createElement('figure');figure.className='admin-upload-preview';figure.hidden=true;
   const image=document.createElement('img');image.alt='Selected replacement preview';
   const caption=document.createElement('figcaption');figure.append(image,caption);input.after(help,figure);
   input.addEventListener('change',()=>{
    release(input);figure.hidden=true;image.removeAttribute('src');caption.textContent='';
    const file=input.files?.[0];if(!file)return;
    if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>5*1024*1024){
     figure.hidden=false;caption.textContent='Preview unavailable. Choose a JPG, PNG or WebP up to 5 MB.';return;
    }
    const url=URL.createObjectURL(file);previews.set(input,{url});
    image.src=url;caption.textContent=file.name+' · not saved yet';figure.hidden=false;
   });
   input.form?.addEventListener('reset',()=>{release(input);figure.hidden=true;image.removeAttribute('src');});
  });
 };
 document.addEventListener('click',event=>{
   const link=event.target.closest('.department-image-card a');
   if(!link)return;
   const input=link.closest('.homepage-department-cards').querySelector('[data-department-image-form] input[type="file"]');
   if(input?.files.length&&!window.confirm('Discard the selected image and switch editors?')){
     event.preventDefault();
     event.stopImmediatePropagation();
   }
 },true);
 window.addEventListener('pagehide',event=>{if(!event.persisted)for(const input of previews.keys())release(input);});
 window.addEventListener('pageshow',()=>{init();});
 window.hifiveAdminWorkspace={init};init();
})();
