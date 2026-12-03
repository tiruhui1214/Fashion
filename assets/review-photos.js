'use strict';
(() => {
  document.addEventListener('click', event => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    const link = event.target.closest('[data-review-photo-open]');
    if (!link) return;
    const dialog = document.querySelector('[data-review-photo-dialog]');
    if (!dialog?.showModal) return;
    event.preventDefault();
    const image = dialog.querySelector('img');
    image.alt = link.querySelector('img').alt;
    image.src = link.href;
    dialog.showModal();
    dialog.addEventListener('close', () => {
      image.removeAttribute('src');
      link.focus({ preventScroll: true });
    }, { once: true });
  });
})();

(() => {
  const editor = document.querySelector('[data-review-editor]');
  if (!editor) return;
  const cancel = editor.querySelector('[data-review-edit-cancel]');
  const form = editor.querySelector('form');
  cancel.hidden = false;
  cancel.addEventListener('click', () => {
    form.reset();
    form.querySelector('[name="review_photo"]')?.dispatchEvent(new Event('change'));
    window.hifiveValidation?.clear(form);
    editor.open = false;
    editor.querySelector('summary').focus({ preventScroll: true });
  });
})();

(() => {
  const field = document.querySelector('[data-review-photo]');
  const input = field?.querySelector('input[type="file"]');
  if (!input) return;
  const preview = field.querySelector('[data-review-photo-preview]');
  const remove = field.querySelector('[name="remove_review_photo"]');
  let previewUrl;
  input.addEventListener('change', () => {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    preview.hidden = true;
    preview.removeAttribute('src');
    const file = input.files[0];
    if (!file || file.size > 5 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return;
    if (remove) remove.checked = false;
    previewUrl = URL.createObjectURL(file);
    preview.src = previewUrl;
    preview.hidden = false;
  });
  preview.addEventListener('error', () => { preview.hidden = true; });
  remove?.addEventListener('change', () => {
    if (!remove.checked) return;
    input.value = '';
    input.dispatchEvent(new Event('change'));
  });
})();
