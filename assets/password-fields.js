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

  const lettersOnly = value => value.replace(/[^A-Za-z]/g, '').toLowerCase();
  const common = ['password','passwordpassword','qwerty','qwertyuiop','qwertyuiopasdfgh','letmein','letmeinletmeinletmein','welcome','admin','administrator','iloveyou','changeme','abc','abcdefgh','asdfgh','hifive'];
  const passwordChecks = [
    ['At least 8 characters', value => value.length >= 8],
    ['English letters and symbols only', value => /^[!-~]+$/.test(value) && !/[0-9]/.test(value)],
    ['Uppercase and lowercase letters', value => /[A-Z]/.test(value) && /[a-z]/.test(value)],
    ['At least one symbol', value => /[^A-Za-z0-9\s]/.test(value)],
    ['Avoid common or repeated passwords', value => !/^(.+)\1+$/.test(value.toLowerCase()) &&
      !/^(.+)\1+$/.test(lettersOnly(value)) && !common.includes(lettersOnly(value))],
    ['Passwords match', (value, confirmation) => value === confirmation],
  ];
  document.addEventListener('input', event => {
    const field = event.target;
    if (!field.matches('input[autocomplete="new-password"]')) return;
    const form = field.form;
    if (!form) return;
    const password = form.elements.namedItem('password');
    const confirmation = form.elements.namedItem('confirm_password');
    if (!password || !confirmation) return;
    let list = form.querySelector('.password-checklist');
    if (!list) {
      list = document.createElement('ul');
      list.className = 'password-checklist';
      list.setAttribute('aria-label', 'Password requirements');
      list.setAttribute('aria-live', 'polite');
      confirmation.closest('label').after(list);
      form.querySelector('.password-static-rule')?.remove();
    }
    const value = password.value;
    const repeated = confirmation.value;
    if (!list.children.length) {
      passwordChecks.forEach(([label]) => {
        const row = document.createElement('li');
        row.append(document.createElement('span'), document.createTextNode(label));
        list.append(row);
      });
    }
    passwordChecks.forEach(([, check], index) => {
      const row = list.children[index];
      const valid = String(value !== '' && check(value, repeated));
      if (row.dataset.valid === valid) return;
      row.dataset.valid = valid;
      row.firstElementChild.textContent = valid === 'true' ? '✓ ' : '✗ ';
    });
  });

})();
