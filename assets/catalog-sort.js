'use strict';
(() => {
  const menu = document.querySelector('.catalog-sort-menu');
  const results = document.querySelector('[data-catalog-results]');
  if (!menu || !results) return;
  const summary = menu.querySelector('summary');
  const label = summary.querySelector('[data-sort-label]');
  const options = [...menu.querySelectorAll('[data-sort-option]')];
  const status = document.querySelector('[data-catalog-status]');
  const form = document.querySelector('#catalog-filter-form');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  let request;

  function selected(url) {
    const key = url.searchParams.get('sort') || 'new';
    const option = options.find(item => item.dataset.sortOption === key) || options[0];
    options.forEach(item => item === option ? item.setAttribute('aria-current', 'true') : item.removeAttribute('aria-current'));
    label.textContent = option.dataset.sortLabel;
    form.elements.sort.value = option.dataset.sortOption;
    const clear = form.querySelector('[data-filter-clear]');
    const clearUrl = new URL(clear.href);
    clearUrl.searchParams.set('sort', option.dataset.sortOption);
    clear.href = clearUrl.href;
  }

  async function load(url, push) {
    request?.abort();
    const controller = new AbortController();
    request = controller;
    selected(url);
    results.setAttribute('aria-busy', 'true');
    const stop = window.hifiveSkeleton?.catalog(results);
    try {
      const response = await fetch(url, { signal: controller.signal });
      if (!response.ok || response.redirected) throw Error();
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const next = page.querySelector('[data-catalog-results]');
      if (!next) throw Error();
      if (controller.signal.aborted) return;
      results.replaceChildren(...next.childNodes);
      results.dataset.catalogCount = next.dataset.catalogCount;
      const count = form.querySelector('[data-filter-count]');
      if (count && !count.closest('dialog')?.open) count.textContent = next.dataset.catalogCount;
      if (push) history.pushState({ ...history.state, catalogSort: true }, '', url);
      status.textContent = next.dataset.catalogCount + ' items. ' + label.textContent + '.';
      if (!reduced.matches) results.animate?.([{opacity:.9},{opacity:1}], {duration:160,easing:'ease-out'});
    } catch (_) {
      if (!controller.signal.aborted) location.assign(url);
    } finally {
      stop?.();
      if (request === controller) results.removeAttribute('aria-busy');
    }
  }

  history.replaceState({ ...history.state, catalogSort: true }, '', location.href);
  menu.addEventListener('click', event => {
    const option = event.target.closest('[data-sort-option]');
    if (!option || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    menu.open = false;
    summary.focus({ preventScroll: true });
    const url = new URL(option.href);
    if (url.href !== location.href || request) load(url, url.href !== location.href);
  });
  document.addEventListener('click', event => { if (!menu.contains(event.target)) menu.open = false; });
  menu.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || !menu.open) return;
    event.preventDefault();
    menu.open = false;
    summary.focus({ preventScroll: true });
  });
  addEventListener('popstate', event => {
    if (event.state?.catalogSort) load(new URL(location.href), false);
  });
})();
