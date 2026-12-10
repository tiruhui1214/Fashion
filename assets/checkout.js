'use strict';
(() => {
 const form = document.querySelector('#checkout-form');
 if (!form) return;
 const choices = [...form.querySelectorAll('input[name="address_id"][type="radio"]')];
 const details = form.querySelector('[data-new-address-details]');
 const fields = form.querySelector('[data-new-address-fields]');
 if (!choices.length || !details || !fields) return;
 const sync = () => {
  const isNew = choices.find(input => input.checked)?.value === '0';
  details.hidden = !isNew; details.open = isNew; fields.disabled = !isNew;
  fields.querySelectorAll('input:not([type="hidden"]),select').forEach(input => {
   input.required = isNew && input.name !== 'line2';
   if (input.name === 'postcode') { if (isNew) input.pattern = '[0-9]{5}'; else input.removeAttribute('pattern'); }
  });
 };
 choices.forEach(input => input.addEventListener('change', sync));
 sync();
})();

(() => {
 const track = document.querySelector('[data-payment-slide]');
 const button = document.querySelector('.checkout-submit[form="checkout-form"]');
 if (!track || !button || !window.PointerEvent) return;
 const thumb = track.querySelector('.checkout-slide-thumb');
 track.hidden = false;
 let pointer = null, start = 0, travel = 0, progress = 0;
 const reset = () => {
  pointer = null;
  progress = 0;
  thumb.style.transform = '';
 };
 thumb.addEventListener('pointerdown', event => {
  if (!event.isPrimary || event.button !== 0 || pointer !== null || button.disabled) return;
  pointer = event.pointerId;
  start = event.clientX;
  travel = track.clientWidth - thumb.offsetWidth - 8;
  thumb.setPointerCapture(pointer);
 });
 thumb.addEventListener('pointermove', event => {
  if (event.pointerId !== pointer || travel <= 0) return;
  progress = Math.max(0, Math.min(travel, event.clientX - start));
  thumb.style.transform = `translateX(${progress}px)`;
 });
 thumb.addEventListener('pointerup', event => {
  if (event.pointerId !== pointer) return;
  const confirmed = travel > 0 && progress >= travel * .9;
  reset();
  if (confirmed && !button.disabled) button.click();
 });
 thumb.addEventListener('pointercancel', reset);
 thumb.addEventListener('lostpointercapture', reset);
})();
