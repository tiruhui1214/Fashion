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
      const story = group.dataset.homeReveal === 'story';
      const selector = story ? ':scope > .editorial-story-media, :scope > .editorial-story-copy'
        : departments ? '.editorial-department > div' : ':scope > .product-card';
      const items = group.querySelectorAll(selector);
      const storyOffset = window.matchMedia('(max-width: 700px)').matches ? 12 : 22;
      items.forEach((item, index) => {
        const frames = departments
          ? [{ clipPath: 'inset(100% 0 0)' }, { clipPath: 'inset(0)' }]
          : [{ opacity: 0, translate: story ? `${index === 0 ? -storyOffset : storyOffset}px 0` : '0 8px' }, { opacity: 1, translate: '0 0' }];
        const animation = item.animate(frames, {
          duration: story ? 520 : departments ? 560 : 340,
          delay: index * (story ? 90 : departments ? 60 : 50),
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
