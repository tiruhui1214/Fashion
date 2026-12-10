'use strict';
(() => {
  const root = document.querySelector('[data-payment-page]');
  if (!root || root.dataset.pending !== '1') return;
  const status = root.querySelector('[data-payment-status]'); let count = 0, busy = false, timer;
  const poll = async () => {
    if (document.hidden || busy) return;
    busy = true; const controller = new AbortController(), timeout = setTimeout(() => controller.abort(), 8000);
    try {
      const response = await fetch(root.dataset.statusUrl, {credentials:'same-origin',cache:'no-store',signal:controller.signal,headers:{Accept:'application/json'}});
      const data = await response.json();
      if (response.status === 401 && data.login_url) { if(window.hifiveNavigation)window.hifiveNavigation.signIn(data.login_url);else location.assign(data.login_url); return; }
      if (!response.ok || !data.ok) throw new Error('unavailable');
      if (data.status !== 'PendingPayment') { location.replace(data.next_url); return; }
      status.textContent = 'Waiting for Stripe confirmation. You can refresh the payment status manually.';
    } catch (_) { status.textContent = 'Status could not be checked. Use Refresh payment status before trying another payment.'; }
    finally {
      clearTimeout(timeout); busy = false; count++;
      if (count < 20) timer = setTimeout(poll, 3000);
    }
  };
  document.addEventListener('visibilitychange', () => { if (!document.hidden && count < 20) {clearTimeout(timer);poll();} });
  window.addEventListener('pagehide', () => clearTimeout(timer));
  poll();
})();

(() => {
  const page = document.querySelector('.payment-confirmed');
  const button = page?.querySelector('[data-copy-reference]');
  if (!button || !navigator.clipboard?.writeText) return;
  const reference = page.querySelector('[data-order-reference]');
  const feedback = page.querySelector('[data-copy-feedback]');
  button.hidden = false;
  let reset;
  button.addEventListener('click', async () => {
    clearTimeout(reset);
    try {
      await navigator.clipboard.writeText(reference.textContent);
      button.textContent = 'Copied';
      feedback.textContent = 'Order reference copied.';
    } catch {
      button.textContent = 'Select reference to copy';
      feedback.textContent = 'Copy unavailable. You can select and copy the order reference.';
    }
    reset = setTimeout(() => { button.textContent = 'Copy reference'; feedback.textContent = ''; }, 2400);
  });
})();
