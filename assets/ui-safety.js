'use strict';
(() => {
 const reduced=matchMedia('(prefers-reduced-motion:reduce)');
 const stopMotion=()=>{
  if(!reduced.matches)return;
  document.getAnimations().forEach(animation=>{try{animation.finish();}catch(_){animation.cancel();}});
 };
 reduced.addEventListener('change',stopMotion);stopMotion();
 const destructive=form=>{
  const action=form.elements.namedItem('action')?.value||'';
  return /_delete$/.test(action)||['cancel_order','stripe_cancel','admin_catalog_banner_reset'].includes(action)||(action==='admin_customer_save'&&!form.elements.namedItem('active')?.checked);
 };
 const enhance=(scope=document)=>{
  const forms=[...(scope.querySelectorAll?.('form')||[])];if(scope.matches?.('form'))forms.push(scope);
  forms.forEach(form=>{
   const action=form.elements.namedItem('action')?.value||'';
   // Editing a customer is only destructive when deactivation is confirmed, not on every Save.
   if(action==='admin_customer_save'||!destructive(form))return;
   form.classList.add('danger-action');
   [...form.elements].filter(control=>control.matches?.('button:not([type="button"]),input[type="submit"]')).forEach(control=>control.classList.add('danger'));
  });
 };
 window.hifiveSafety={isDestructive:destructive,enhance};enhance();
 new MutationObserver(records=>records.forEach(record=>record.addedNodes.forEach(node=>{if(node.nodeType===1)enhance(node);}))).observe(document.body,{childList:true,subtree:true});
})();
