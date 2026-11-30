'use strict';
(() => {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const viewport = document.querySelector('[data-shipping-viewport]');
  if (viewport) {
    const track = viewport.querySelector('[data-shipping-track]');
    const group = track.firstElementChild;
    const fill = () => {
      if (!viewport.isConnected) return;
      const message = group.firstElementChild;
      // Fill at least one viewport before duplicating, including ultra-wide screens.
      while (group.getBoundingClientRect().width < viewport.clientWidth && group.children.length < 20) group.append(message.cloneNode(true));
      track.replaceChildren(group, group.cloneNode(true));
      track.style.setProperty('--shipping-duration', `${group.getBoundingClientRect().width / 28}s`);
    };
    fill(); document.fonts?.ready.then(fill);
    if ('ResizeObserver' in window) {
      const observer = new ResizeObserver(() => { if (!viewport.isConnected) { observer.disconnect(); return; } fill(); });
      observer.observe(viewport);
    }
    const visibility = () => track.classList.toggle('is-hidden-tab', document.hidden);
    document.addEventListener('visibilitychange', visibility); visibility();
  }

  const fine = matchMedia('(hover: hover) and (pointer: fine)');
  const ring = document.createElement('span'); ring.className = 'hifive-cursor-ring'; ring.setAttribute('aria-hidden', 'true'); document.body.append(ring);
  let x = 0, y = 0, targetX = 0, targetY = 0, frame = 0, visible = false;
  const hide = () => { visible = false; document.documentElement.classList.remove('has-hifive-cursor'); ring.classList.remove('is-visible'); cancelAnimationFrame(frame); frame = 0; };
  const paint = () => {
    frame = 0; if (!visible) return;
    x += (targetX - x) * .35; y += (targetY - y) * .35;
    ring.style.transform = `translate3d(${x}px,${y}px,0) translate(-50%,-50%)`;
    if (Math.abs(targetX - x) + Math.abs(targetY - y) > .15) frame = requestAnimationFrame(paint);
  };
  document.addEventListener('pointermove', event => {
    if (!(event.target instanceof Element)) { hide(); return; }
    const native = event.target.closest('input,textarea,select,option,[contenteditable],iframe,dialog,.queue-stage,[data-native-cursor]');
    if (!fine.matches || reduced.matches || event.pointerType !== 'mouse' || native || document.querySelector('dialog[open]')) { hide(); return; }
    targetX = event.clientX; targetY = event.clientY;
    if (!visible) { x = targetX; y = targetY; visible = true; }
    document.documentElement.classList.add('has-hifive-cursor'); ring.classList.add('is-visible');
    ring.classList.toggle('is-link', !!event.target.closest('a,button,summary,[role=button]'));
    if (!frame) frame = requestAnimationFrame(paint);
  }, { passive: true });
  document.addEventListener('pointerout', event => { if (!event.relatedTarget) hide(); });
  document.addEventListener('keydown', hide);
  document.addEventListener('click', () => { if (document.querySelector('dialog[open]')) hide(); });
  document.addEventListener('submit', hide);
  window.addEventListener('blur', hide);
  document.addEventListener('visibilitychange', () => { if (document.hidden) hide(); });
  fine.addEventListener('change', hide); reduced.addEventListener('change', hide);
})();
