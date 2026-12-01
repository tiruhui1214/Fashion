'use strict';
(() => {
 let serial=0;
 const clear = form => {
  form?.querySelectorAll('[data-field-error],[data-admin-form-error]').forEach(node => node.remove());
  [...(form?.elements||[])].forEach(input => { if(input.dataset.validationErrorId){input.removeAttribute('aria-invalid');const ids=(input.getAttribute('aria-describedby')||'').split(' ').filter(id=>id!==input.dataset.validationErrorId);ids.length?input.setAttribute('aria-describedby',ids.join(' ')):input.removeAttribute('aria-describedby');delete input.dataset.validationErrorId;} });
 };
 const show = (form,errors) => {
  if(!form||!errors||typeof errors!=='object')return;clear(form);let first;
  Object.entries(errors).forEach(([name,message])=>{
   let input=form.elements.namedItem(name);if(input&&!input.tagName)input=input[0];if(!input||input.type==='hidden'||typeof message!=='string')return;
   const node=document.createElement('span');node.className='field-error';node.dataset.fieldError='';node.id='field-error-'+(++serial);node.textContent=message;
   input.setAttribute('aria-invalid','true');input.dataset.validationErrorId=node.id;input.setAttribute('aria-describedby',[input.getAttribute('aria-describedby'),node.id].filter(Boolean).join(' '));
   (input.closest('label')||input.parentElement).append(node);first ||= input;
  });
  if(first){for(let parent=first.parentElement;parent;parent=parent.parentElement)if(parent.tagName==='DETAILS')parent.open=true;requestAnimationFrame(()=>first.focus({preventScroll:false}));}
 };
 window.hifiveValidation={show,clear};
 document.addEventListener('submit',event=>{
  const form=event.target;if(!(form instanceof HTMLFormElement))return;clear(form);
  if(!document.body.classList.contains('page-admin'))return;
  const errors={};
  form.querySelectorAll('input[type="file"]').forEach(input=>{
   for(const file of input.files||[]){
    if(file.size>5*1024*1024)errors[input.name]='Choose an image of 5 MB or smaller.';
    else if(!/\.(jpe?g|png|webp)$/i.test(file.name)||(file.type&&!['image/jpeg','image/png','image/webp'].includes(file.type)))errors[input.name]='Choose a JPG, PNG or WebP image.';
   }
  });
  if(Object.keys(errors).length){event.preventDefault();show(form,errors);}
 },true);
 const source=document.querySelector('[data-validation-errors]');
 if(source){try{const data=JSON.parse(source.textContent);const form=[...document.forms].find(f=>f.elements.namedItem('action')?.value===data.action&&(!data.item_id||Number(f.elements.namedItem('id')?.value)===Number(data.item_id))&&(data.record_id==null||String(f.elements.namedItem('id')?.value)===String(data.record_id)));show(form,data.errors);}catch(_){} }
})();
