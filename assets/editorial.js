'use strict';
document.querySelector('[data-editorial-announcement-close]')?.addEventListener('click',event=>event.currentTarget.closest('.editorial-announcement').remove());

(() => {
  if (!('IntersectionObserver' in window) || !Element.prototype.animate) return;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const groups = document.querySelectorAll('.page-home [data-home-reveal]:not([data-home-reveal="story"])');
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

(() => {
  const story = document.querySelector('.page-home [data-home-reveal="story"]');
  if (!story) return;

  const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
  const layers = story.querySelectorAll(':scope > .editorial-story-media, :scope > .editorial-story-copy');
  let scrollFrame = 0;
  const updateReveal = () => {
    scrollFrame = 0;
    layers.forEach(layer => {
      if (reduced.matches || layer.contains(document.activeElement)) {
        layer.style.removeProperty('--story-concealed');
        return;
      }
      const top = layer.getBoundingClientRect().top;
      const progress = Math.min(1, Math.max(0, (window.innerHeight * .97 - top) / (window.innerHeight * .35)));
      layer.style.setProperty('--story-concealed', (1 - progress) * 100 + '%');
    });
  };
  const requestReveal = () => {
    if (!scrollFrame) scrollFrame = requestAnimationFrame(updateReveal);
  };
  window.addEventListener('scroll', requestReveal, { passive: true });
  window.addEventListener('resize', requestReveal);
  window.addEventListener('load', requestReveal, { once: true });
  window.addEventListener('pageshow', requestReveal);
  story.addEventListener('focusin', updateReveal);
  story.addEventListener('focusout', requestReveal);
  reduced.addEventListener('change', updateReveal);
  updateReveal();

  const pointerMotion = window.matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)');
  let frame = 0;
  let point;
  const reset = () => {
    cancelAnimationFrame(frame);
    frame = 0;
    story.style.removeProperty('--story-pointer-x');
    story.style.removeProperty('--story-pointer-y');
  };

  story.addEventListener('pointermove', event => {
    if (!pointerMotion.matches || event.pointerType !== 'mouse') return;
    point = { x: event.clientX, y: event.clientY };
    if (frame) return;
    frame = requestAnimationFrame(() => {
      frame = 0;
      const bounds = story.getBoundingClientRect();
      if (!bounds.width || !bounds.height) return;
      const limit = value => Math.max(-1, Math.min(1, value));
      story.style.setProperty('--story-pointer-x', limit(2 * (point.x - bounds.left) / bounds.width - 1));
      story.style.setProperty('--story-pointer-y', limit(2 * (point.y - bounds.top) / bounds.height - 1));
    });
  }, { passive: true });
  story.addEventListener('pointerleave', reset);
  story.addEventListener('pointercancel', reset);
  pointerMotion.addEventListener('change', reset);
})();
