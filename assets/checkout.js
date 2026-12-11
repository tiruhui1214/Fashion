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
 const button = document.querySelector('button[data-payment-slide]');
 if (!button || !window.PointerEvent) return;
 const thumb = document.createElement('span');
 thumb.className = 'payment-slide-indicator';
 thumb.setAttribute('aria-hidden','true');
 thumb.textContent = '→';
 button.prepend(thumb);
 button.classList.add('has-payment-slide');
 const requiresSlide = button.hasAttribute('data-slide-required');
 const label = button.querySelector('[data-slide-label]');
 if (requiresSlide && label) label.textContent = 'Slide to open test checkout';
 let pointer = null, start = 0, motion = 0, swallowClick = false;
 button.addEventListener('pointerdown', event => {
  if (!event.isPrimary || event.button !== 0 || button.disabled) return;
  pointer = event.pointerId; start = event.clientX; motion = 0; swallowClick = false;
  button.setPointerCapture(pointer);
 });
 button.addEventListener('pointermove', event => {
  if (event.pointerId !== pointer) return;
  motion = event.clientX - start;
  button.style.setProperty('--slide-fill', Math.min(100, Math.max(0, motion / Math.max(1,button.clientWidth - 54) * 100)) + '%');
  thumb.style.transform = 'translateX(' + Math.min(button.clientWidth - 54, Math.max(0,motion)) + 'px)';
 });
 const finish = (event, cancelled = false) => {
  if (event.pointerId !== pointer) return;
  pointer = null; thumb.style.transform = ''; button.style.removeProperty('--slide-fill');
  swallowClick = Math.abs(motion) > 8;
  if (!cancelled && motion >= (button.clientWidth - 54) * .9 && !button.disabled) button.click();
 };
 button.addEventListener('pointerup', event => finish(event));
 button.addEventListener('pointercancel', event => finish(event, true));
 button.addEventListener('lostpointercapture', event => finish(event, true));
 button.addEventListener('click', event => {
  if ((requiresSlide || swallowClick) && event.detail > 0) { event.preventDefault(); event.stopImmediatePropagation(); }
 }, true);
})();
