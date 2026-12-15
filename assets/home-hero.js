'use strict';
(() => {
  const hero = document.querySelector('[data-home-hero]');
  if (!hero) return;
  const slides = [...hero.querySelectorAll('[data-home-hero-slide]')];
  if (!slides.length) return;
  const controls = hero.querySelector('[data-home-hero-controls]');
  const dots = [...hero.querySelectorAll('[data-home-hero-dot]')];
  const status = hero.querySelector('[data-home-hero-status]');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  let index = 0, timer, hovered = false, focused = false, visible = true, generation = 0;
  let transition = null;
  const paused = () => reduced.matches || hovered || focused || !visible || document.hidden;
  const schedule = () => {
    clearTimeout(timer);
    hero.classList.toggle('is-paused', paused());
    if (slides.length > 1 && !paused()) timer = setTimeout(() => show(index + 1), 6000);
  };
  const show = async (next, manual = false, direction = Math.sign(next - index)) => {
    clearTimeout(timer);
    const requested = ++generation;
    next = (next + slides.length) % slides.length;
    if (next === index) { schedule(); return; }
    const image = slides[next].querySelector('img');
    // Keep the current image visible until its replacement is ready.
    if (image) {
      image.loading = 'eager';
      try { await image.decode(); } catch (_) { /* Broken images retain accessible copy. */ }
    }
    if (requested !== generation) return;
    if (!manual && paused()) { schedule(); return; }
    transition?.cancel();
    const outgoing = slides[index];
    const incoming = slides[next];
    const animate = !reduced.matches && typeof incoming.animate === 'function';
    index = next;
    slides.forEach((slide, i) => {
      const active = i === index;
      slide.classList.toggle('is-outgoing', animate && slide === outgoing);
      slide.classList.toggle('is-active', active);
      slide.setAttribute('aria-hidden', String(!active));
      slide.inert = !active;
    });
    if (animate) {
      const side = direction < 0 ? -1 : 1;
      const timing = { duration: 650, easing: 'cubic-bezier(.22,.61,.36,1)' };
      const enter = incoming.animate([
        { translate: (side * 100) + '% 0' },
        { translate: '0 0' },
      ], timing);
      const leave = outgoing.animate([
        { translate: '0 0' },
        { translate: (-side * 100) + '% 0' },
      ], { ...timing, fill: 'forwards' });
      const current = {
        cancel() {
          if (transition !== current) return;
          outgoing.classList.remove('is-outgoing');
          enter.cancel();
          leave.cancel();
          transition = null;
        },
      };
      transition = current;
      Promise.all([enter.finished, leave.finished]).then(current.cancel, current.cancel);
    }
    dots.forEach((dot, i) => dot.setAttribute('aria-current', String(i === index)));
    if (manual && status) status.textContent = `Collection ${index + 1} of ${slides.length}`;
    schedule();
  };
  hero.querySelector('[data-home-hero-prev]')?.addEventListener('click', () => show(index - 1, true));
  hero.querySelector('[data-home-hero-next]')?.addEventListener('click', () => show(index + 1, true));
  dots.forEach((dot, i) => dot.addEventListener('click', () => show(i, true)));
  hero.addEventListener('keydown', event => {
    if (!['ArrowLeft', 'ArrowRight'].includes(event.key) || event.target.closest('input,textarea,select')) return;
    event.preventDefault(); show(index + (event.key === 'ArrowRight' ? 1 : -1), true);
  });
  hero.addEventListener('pointerenter', event => { if (event.pointerType !== 'touch') { hovered = true; schedule(); } });
  hero.addEventListener('pointerleave', () => { hovered = false; schedule(); });
  hero.addEventListener('focusin', () => { focused = true; schedule(); });
  hero.addEventListener('focusout', () => requestAnimationFrame(() => { focused = hero.contains(document.activeElement); schedule(); }));
  document.addEventListener('visibilitychange', schedule);
  reduced.addEventListener('change', () => { if (reduced.matches) transition?.cancel(); schedule(); });
  if ('IntersectionObserver' in window) new IntersectionObserver(entries => {
    visible = entries[0].isIntersecting; schedule();
  }, { threshold: .15 }).observe(hero);
  if (controls && slides.length > 1) controls.hidden = false;
  schedule();
})();
