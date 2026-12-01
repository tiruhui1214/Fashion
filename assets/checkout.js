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
