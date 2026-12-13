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
 const normalPhone=value=>{let national=value.trim().replace(/[\s()-]+/g,'');if(national.startsWith('0060'))national=national.slice(4);else if(national.startsWith('+60'))national=national.slice(3);else if(national.startsWith('60')&&national.length>=10)national=national.slice(2);if(national.startsWith('0'))national=national.slice(1);return national;};
 const enhance=(scope=document)=>{
  scope.querySelectorAll('[data-my-phone]').forEach(input=>{if(input.dataset.phoneReady)return;input.dataset.phoneReady='1';const normalize=()=>{const next=normalPhone(input.value);if(next!==input.value)input.value=next;};input.addEventListener('input',normalize);input.addEventListener('change',normalize);normalize();});
  scope.querySelectorAll('[data-profile-email]').forEach(input=>{if(input.dataset.emailProofReady)return;input.dataset.emailProofReady='1';const proof=input.form.querySelector('.profile-email-proof');if(!proof)return;const update=()=>{const changed=input.value.trim().toLowerCase()!==input.dataset.profileEmail.toLowerCase();proof.hidden=!changed;proof.querySelectorAll('input').forEach(field=>{field.disabled=!changed;field.required=changed;});};input.addEventListener('input',update);update();});
 };
 enhance();new MutationObserver(records=>records.forEach(record=>record.addedNodes.forEach(node=>{if(node.nodeType===1)enhance(node.parentElement||node);}))).observe(document.body,{childList:true,subtree:true});
 window.hifiveValidation={show,clear,enhance};
 document.addEventListener('submit',event=>{
  const form=event.target;if(!(form instanceof HTMLFormElement))return;clear(form);
  const action=form.elements.namedItem('action')?.value;
  const common={};
  form.querySelectorAll('[data-my-phone]').forEach(input=>{input.dispatchEvent(new Event('change'));if(input.value&&!/^[1-9][0-9]{7,9}$/.test(input.value))common[input.name]='Enter 8–10 digits after +60, without the leading 0.';});
  if(['register','email_reset','admin_customer_save','profile_password_change','admin_password_change'].includes(action)){
   const password=form.elements.namedItem('password'),confirm=form.elements.namedItem('confirm_password');
   if(password){if([...password.value].length<8)common.password='Minimum 8 characters.';else if(new TextEncoder().encode(password.value).length>72)common.password='Password is too long. Use fewer characters.';if(confirm&&password.value!==confirm.value)common.confirm_password='Enter the same password again.';}
  }
  const email=form.querySelector('[data-profile-email]');
  if(email&&email.value.trim().toLowerCase()!==email.dataset.profileEmail.toLowerCase()&&form.elements.namedItem('confirm_email')?.value.trim().toLowerCase()!==email.value.trim().toLowerCase())common.confirm_email='Enter the same new email address.';
  if(Object.keys(common).length){event.preventDefault();show(form,common);return;}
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
