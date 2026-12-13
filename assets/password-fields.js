'use strict';
(() => {
  const enhance = root => {
    const fields = root.querySelectorAll('input[type="password"]:not([data-password-toggle])');
    fields.forEach(field => {
      field.dataset.passwordToggle = '';
      const wrapper = document.createElement('span');
      wrapper.className = 'password-field';
      const button = document.createElement('button');
      button.className = 'password-visibility';
      button.type = 'button';
      button.setAttribute('aria-label', 'Show password');
      button.setAttribute('aria-pressed', 'false');
      button.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/><path class="password-eye-slash" d="m4 4 16 16"/></svg>';
      field.before(wrapper);
      wrapper.append(field, button);
      button.addEventListener('click', () => {
        const visible = field.type === 'password';
        field.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
      });
    });
  };
  enhance(document);
  new MutationObserver(records => {
    if (records.some(record => [...record.addedNodes].some(node => node.nodeType === 1 &&
      (node.matches('input[type="password"]') || node.querySelector('input[type="password"]'))))) enhance(document);
  }).observe(document.body, {childList:true, subtree:true});

  const rules = JSON.parse(document.currentScript.dataset.rules)
    .map(([part, pattern, message]) => [part, new RegExp(pattern), message]);
  document.addEventListener('input', event => {
    const field = event.target;
    if (!field.matches('input[autocomplete="new-password"], input[name="email"], input[name="current_password"]')) return;
    const form = field.form;
    const password = form?.querySelector('input[name="password"][autocomplete="new-password"]');
    const confirm = form?.elements.namedItem('confirm_password');
    if (!password || !confirm) return;
    const raw = password.value;
    if (!raw && !confirm.value && field !== password) return;
    const lower = raw.toLowerCase();
    const parts = {raw, lower, letters: lower.replace(/[^a-z]/g, '')};
    const errors = rules.map(([part, regex, message]) => regex.test(parts[part]) ? message : '');
    const email = (password.dataset.accountEmail || form.elements.namedItem('email')?.value || '').trim().toLowerCase();
    let weak = errors.slice(3).find(Boolean);
    if (email && lower.includes(email)) weak = 'Leave out your email address.';
    if (raw && raw === form.elements.namedItem('current_password')?.value) weak = 'Choose a different new password.';
    const checks = [
      ['Minimum 8 characters', !errors[1]],
      [errors[0] || 'English letters, digits or symbols · No spaces', !errors[0]],
      ['Uppercase, lowercase and a symbol', !errors[2]],
      [weak || 'No common or repeated patterns', weak ? false : errors.slice(0,3).some(Boolean) ? null : true],
      ['Passwords match', confirm.value ? raw === confirm.value : null],
    ];
    let list = form.querySelector('.password-checklist');
    if (!list) {
      list = document.createElement('ul');
      list.className = 'password-checklist';
      list.setAttribute('aria-label', 'Password requirements');
      list.setAttribute('aria-live', 'polite');
      (password.closest('label') || password.parentElement).after(list);
      form.querySelector('.password-static-rule')?.remove();
    }
    checks.forEach(([label, valid], i) => {
      const row = list.children[i] || list.appendChild(document.createElement('li'));
      const state = raw ? valid : null;
      const text = (state === null ? '– ' : state ? '✓ ' : '✗ ') + label;
      if (row.textContent === text) return;
      row.dataset.valid = String(state);
      row.textContent = text;
    });
  });
})();
