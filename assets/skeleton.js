'use strict';
(() => {
  const delay = 180;
  const block = () => {
    const element = document.createElement('span');
    element.className = 'skeleton-block';
    return element;
  };
  const loading = (targets, kind) => {
    const restorers = [];
    const timer = setTimeout(() => {
      targets.forEach(target => {
        if (!target.isConnected) return;
        const frame = document.createElement('div');
        frame.className = 'skeleton-frame skeleton-' + kind;
        frame.setAttribute('aria-hidden', 'true');
        for (let i = 0; i < (kind === 'card' ? 5 : kind === 'detail' ? 6 : 1); i++) frame.append(block());
        const previousBusy = target.getAttribute('aria-busy');
        target.setAttribute('aria-busy', 'true');
        target.classList.add('skeleton-pending');
        target.append(frame);
        restorers.push(() => {
          frame.remove();
          target.classList.remove('skeleton-pending');
          if (previousBusy === null) target.removeAttribute('aria-busy');
          else target.setAttribute('aria-busy', previousBusy);
        });
      });
    }, delay);
    return () => {
      clearTimeout(timer);
      restorers.splice(0).forEach(restore => restore());
    };
  };

  window.hifiveSkeleton = {
    catalog(scope) {
      return loading([...scope.querySelectorAll('.product-card')].slice(0, 12), 'card');
    },
    admin(scope) {
      return loading([...scope.querySelectorAll('.table-wrap tbody td')].slice(0, 150), 'cell');
    }
  };

  let finish = () => {};
  const clear = () => { finish(); finish = () => {}; };
  const start = url => {
    if (url.origin !== location.origin || url.pathname !== location.pathname) return;
    const page = url.searchParams.get('page');
    if (!['catalog', 'newin', 'wishlist', 'product'].includes(page)) return;
    clear();
    const cards = [...document.querySelectorAll('main .product-grid .product-card')].slice(0, 12);
    const detail = [...document.querySelectorAll('main [data-product] > .product-gallery, main [data-product] > .product-info')];
    const done = detail.length ? loading(detail, 'detail') : loading(cards, 'card');
    const watchdog = setTimeout(clear, 15000);
    finish = () => { clearTimeout(watchdog); done(); };
  };
  document.addEventListener('click', event => {
    const link = event.target.closest('a[href]');
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ||
        !link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const url = new URL(link.href);
    if (url.pathname + url.search === location.pathname + location.search && url.hash) return;
    start(url);
  });
  document.addEventListener('submit', event => {
    const form = event.target;
    if (!event.defaultPrevented && form.id === 'catalog-filter-form') {
      const url = new URL(form.action || location.href);
      url.searchParams.set('page', 'catalog');
      start(url);
    }
  });
  addEventListener('pagehide', clear);
  addEventListener('pageshow', clear);
})();
