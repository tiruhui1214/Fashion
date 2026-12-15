'use strict';
document.querySelector('[data-editorial-announcement-close]')?.addEventListener('click',event=>event.currentTarget.closest('.editorial-announcement').remove());

(() => {
  if (!('IntersectionObserver' in window) || !Element.prototype.animate) return;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const groups = document.querySelectorAll('.page-home [data-home-reveal]');
  const active = new Set();
  const observer = new IntersectionObserver(entries => {
    for (const { target: group, isIntersecting } of entries) {
      if (!isIntersecting) continue;
      observer.unobserve(group);
      const pending = group.classList.contains('home-reveal-pending');
      group.classList.remove('home-reveal-pending');
      if (!pending || reducedMotion.matches || group.contains(document.activeElement)) continue;

      const departments = group.dataset.homeReveal === 'departments';
      const items = group.querySelectorAll(departments ? '.editorial-department > div' : ':scope > .product-card');
      items.forEach((item, index) => {
        const frames = departments
          ? [{ clipPath: 'inset(100% 0 0)' }, { clipPath: 'inset(0)' }]
          : [{ opacity: 0, translate: '0 8px' }, { opacity: 1, translate: '0 0' }];
        const animation = item.animate(frames, {
          duration: departments ? 560 : 340,
          delay: index * (departments ? 60 : 50),
          easing: 'cubic-bezier(.2,.7,.3,1)',
          fill: 'backwards',
        });
        active.add(animation);
        animation.finished.then(() => active.delete(animation), () => active.delete(animation));
      });
    }
  }, { threshold: 0.12 });

  const revealImmediately = () => {
    active.forEach(animation => animation.cancel());
    active.clear();
  };
  groups.forEach(group => {
    if (group.getBoundingClientRect().top < window.innerHeight || reducedMotion.matches) return;
    group.classList.add('home-reveal-pending');
    observer.observe(group);
    group.addEventListener('focusin', () => {
      observer.unobserve(group);
      group.classList.remove('home-reveal-pending');
      revealImmediately();
    });
  });
  reducedMotion.addEventListener('change', () => {
    if (!reducedMotion.matches) return;
    groups.forEach(group => group.classList.remove('home-reveal-pending'));
    revealImmediately();
  });
})();
