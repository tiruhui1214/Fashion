'use strict';

const motionPreference = matchMedia('(prefers-reduced-motion: reduce)');
const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
const decorativeAnimations = new Set();
const header=document.querySelector('.site-header.overlay');
if(header){
  const homeHero=document.querySelector('.page-home .editorial-hero');
  const updateHeader=()=>{
    const pastHero=homeHero
      ? homeHero.getBoundingClientRect().bottom<=header.offsetHeight+80
      : window.scrollY>60;
    header.classList.toggle('scrolled',pastHero);
  };
  updateHeader();
  window.addEventListener('scroll',updateHeader,{passive:true});
  window.addEventListener('resize',updateHeader,{passive:true});
}
const menu=document.querySelector('.menu-toggle'),nav=document.querySelector('.main-nav');
menu?.addEventListener('click',()=>{if(menu.dataset.drawerReady)return;const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open));menu.setAttribute('aria-label',open?'Close navigation':'Open navigation');});
document.querySelector('[data-dismiss]')?.addEventListener('click',e=>e.target.closest('.notice').remove());
document.addEventListener('submit',event=>{const form=event.target.closest('form');if(event.defaultPrevented||!form||window.hifiveConfirmReady)return;const message=form.dataset.confirm||(form.hasAttribute('data-confirm-if-disabled')&&!form.elements.namedItem('active')?.checked?form.dataset.confirmIfDisabled:'');if(message&&!window.confirm(message))event.preventDefault();});
document.querySelectorAll('[data-card-image]').forEach(button=>button.addEventListener('click',()=>{const card=button.closest('.product-card');softImageSwap(card.querySelector('.product-photo img'),button.dataset.cardImage);card.querySelectorAll('.swatch').forEach(b=>{b.classList.remove('selected');b.setAttribute('aria-pressed','false');});button.classList.add('selected');button.setAttribute('aria-pressed','true');}));
// Manual browsing keeps one shopping CTA and avoids an extra autoplay/pause control.
const slides = [...document.querySelectorAll('.hero-slide')];
const hero = document.querySelector('.hero');
if (hero && slides.length > 1) {
  let index = 0;
  let pointerStart = null;
  const paint = (announce = false) => {
    slides.forEach((slide, i) => {
      slide.classList.toggle('active', i === index);
      slide.setAttribute('aria-hidden', String(i !== index));
      slide.inert = i !== index;
    });
    const number = hero.querySelector('[data-hero-number]');
    if (number) number.textContent = String(index + 1).padStart(2, '0');
    const status = hero.querySelector('[data-hero-status]');
    if (status && announce) status.textContent = `Collection ${index + 1} of ${slides.length}`;
  };
  const move = step => { index = (index + step + slides.length) % slides.length; paint(true); };
  hero.addEventListener('keydown', event => {
    if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
    event.preventDefault();
    // Keep focus in the carousel when a previously focused slide becomes inert.
    hero.focus({ preventScroll: true });
    move(event.key === 'ArrowRight' ? 1 : -1);
  });
  hero.addEventListener('pointerdown', event => {
    if (event.button !== 0 || event.target.closest('a,button')) return;
    pointerStart = { x: event.clientX, y: event.clientY };
  }, { passive: true });
  hero.addEventListener('pointerup', event => {
    if (!pointerStart) return;
    const dx = event.clientX - pointerStart.x;
    const dy = event.clientY - pointerStart.y;
    pointerStart = null;
    if (Math.abs(dx) > 48 && Math.abs(dx) > Math.abs(dy) * 1.2) move(dx < 0 ? 1 : -1);
  }, { passive: true });
  hero.addEventListener('pointercancel', () => { pointerStart = null; });
  hero.addEventListener('pointerleave', () => { pointerStart = null; });
  hero.addEventListener('dragstart', event => { if (!event.target.closest('a')) event.preventDefault(); });
  paint();
}
window.hifiveInitBannerPreview = (scope = document) => {
  const form = scope.querySelector('[data-banner-form]');
  if (!form || form.dataset.previewReady) return;
  form.dataset.previewReady = '1';
  const previews = [...form.querySelectorAll('[data-banner-preview]')];
  const localImages = new Map();
  const accepted = ['image/jpeg', 'image/png', 'image/webp'];

  const render = () => {
    const desktop = localImages.get('desktop') || previews[0].querySelector('img').dataset.savedSource;
    previews.forEach(preview => {
      const device = preview.dataset.bannerPreview;
      const image = preview.querySelector('img');
      const source = localImages.get(device) || image.dataset.savedSource || desktop;
      if (image.getAttribute('src') !== source) image.setAttribute('src', source);
      preview.style.color = form.elements.text_color.value;
      preview.querySelector('div').style.textAlign = form.elements.alignment.value;
      preview.querySelector('[data-preview-title]').textContent = form.elements.title.value || 'Your heading';
      const subtitle = preview.querySelector('[data-preview-subtitle]');
      subtitle.textContent = form.elements.subtitle.value;
      subtitle.hidden = form.elements.placement.value === 'hero' || !subtitle.textContent;
      const button = preview.querySelector('[data-preview-button]');
      button.textContent = form.elements.button_text.value ? form.elements.button_text.value + ' →' : '';
    });
  };
  form.addEventListener('input', render);
  [['desktop', 'image'], ['mobile', 'mobile_image']].forEach(([device, name]) => {
    form.elements[name].addEventListener('change', event => {
      const previous = localImages.get(device);
      if (previous) URL.revokeObjectURL(previous);
      const file = event.target.files[0];
      if (file && accepted.includes(file.type) && file.size <= 5 * 1024 * 1024 && form.isConnected) {
        localImages.set(device, URL.createObjectURL(file));
      } else {
        localImages.delete(device);
      }
      render();
    });
  });
  const observer = new MutationObserver(() => {
    if (form.isConnected) return;
    localImages.forEach(source => URL.revokeObjectURL(source));
    observer.disconnect();
  });
  observer.observe(form.closest('.admin-main') || document.body, { childList: true, subtree: true });
  render();
};
window.hifiveInitBannerPreview();

// Keyboard navigation and motion are progressive enhancements; all content remains visible without JS.
document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && nav?.classList.contains('open')) {
    nav.classList.remove('open');
    menu?.setAttribute('aria-expanded', 'false');
    menu?.setAttribute('aria-label', 'Open navigation');
    menu?.focus();
  }
});
// Motion never controls visibility or form submission. All features still work without it.
function decorate(element, keyframes, options) {
  if (motionPreference.matches || !element.animate) return;
  const animation = element.animate(keyframes, options);
  decorativeAnimations.add(animation);
  const release = () => decorativeAnimations.delete(animation);
  animation.finished.then(release, release);
  return animation;
}
function softImageSwap(image, source) {
  if (image.getAttribute('src') === source) return;
  image.src = source;
  if (motionPreference.matches) return;
  image.decode().then(() => {
    if (image.getAttribute('src') !== source) return;
    decorate(image, [{ opacity: .35 }, { opacity: 1 }], { duration: 380, easing: 'ease-out' });
  }).catch(() => {});
}

let reveal;
if ('IntersectionObserver' in window) {
  document.querySelectorAll('.department-grid, .product-grid').forEach(grid => {
    [...grid.children].forEach((card, index) => card.dataset.revealDelay = String((index % Math.max(1, getComputedStyle(grid).gridTemplateColumns.split(' ').length)) * 50));
  });
  reveal = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      decorate(entry.target,
        [{ opacity: 0, transform: 'translateY(22px)' }, { opacity: 1, transform: 'translateY(0)' }],
        { duration: 680, fill: 'backwards', delay: Number(entry.target.dataset.revealDelay || 0), easing: 'cubic-bezier(.22,.61,.36,1)' }
      );
      reveal.unobserve(entry.target);
    });
  }, { threshold: .1 });
  document.querySelectorAll('.section-heading, .editorial-section-heading, .department-card, .product-card').forEach(element => reveal.observe(element));
}

// A small image drift follows the pointer only on desktop collection cards.
document.querySelectorAll('.department-card').forEach(card => {
  let frame = 0;
  let pointerX = 0;
  const reset = () => {
    cancelAnimationFrame(frame);
    frame = 0;
    card.style.removeProperty('--image-pan');
  };
  card.addEventListener('pointermove', event => {
    if (!finePointer.matches || motionPreference.matches || event.pointerType === 'touch') return;
    pointerX = event.clientX;
    if (frame) return;
    frame = requestAnimationFrame(() => {
      const bounds = card.getBoundingClientRect();
      const offset = Math.max(-1, Math.min(1, ((pointerX - bounds.left) / bounds.width - .5) * 2));
      card.style.setProperty('--image-pan', `${(offset * 5).toFixed(2)}px`);
      frame = 0;
    });
  });
  card.addEventListener('pointerleave', reset);
  card.addEventListener('pointercancel', reset);
  motionPreference.addEventListener('change', reset);
});

// A clipped, low-opacity ripple confirms a press without delaying navigation or submission.
document.querySelectorAll('.btn').forEach(button => {
  const ripple = event => {
    if (motionPreference.matches || button.disabled) return;
    if (event.type === 'pointerdown' && event.button !== 0) return;
    const bounds = button.getBoundingClientRect();
    const dot = document.createElement('span');
    dot.className = 'button-ripple';
    dot.setAttribute('aria-hidden', 'true');
    const keyboard = event.type === 'click';
    dot.style.left = `${keyboard ? bounds.width / 2 : event.clientX - bounds.left}px`;
    dot.style.top = `${keyboard ? bounds.height / 2 : event.clientY - bounds.top}px`;
    button.append(dot);
    const animation = decorate(dot,
      [{ transform: 'translate(-50%, -50%) scale(0)', opacity: .18 },
       { transform: `translate(-50%, -50%) scale(${Math.max(bounds.width, bounds.height) / 8})`, opacity: 0 }],
      { duration: 600, easing: 'ease-out' }
    );
    if (animation) animation.finished.then(() => dot.remove(), () => dot.remove());
    else dot.remove();
  };
  button.addEventListener('pointerdown', ripple);
  button.addEventListener('click', event => { if (event.detail === 0) ripple(event); });
});
motionPreference.addEventListener('change', () => {
  if (motionPreference.matches) decorativeAnimations.forEach(animation => animation.cancel());
});

// Persist selection before calculating totals and complementary outfits.
const selectionForm = document.querySelector('#cart-selection');
if (selectionForm) {
  const checks = [...document.querySelectorAll('[data-cart-selected]')];
  document.querySelector('[data-select-all]')?.addEventListener('change', event => {
    checks.forEach(check => check.checked = event.target.checked);
    selectionForm.requestSubmit();
  });
  checks.forEach(check => check.addEventListener('change', () => selectionForm.requestSubmit()));
}

// Saving a favourite updates the current view; POST remains available without JS.
(() => {
  const pendingProducts = new Set();
  const notify = (message, error = false) => {
    document.querySelector('[data-wishlist-notice]')?.remove();
    const toast = document.createElement('div');
    toast.className = `notice toast ${error ? 'error' : 'success'}`;
    toast.dataset.wishlistNotice = '';
    toast.setAttribute('role', error ? 'alert' : 'status');
    const text = document.createElement('span'); text.textContent = message;
    const close = document.createElement('button'); close.type = 'button';
    close.textContent = '×'; close.setAttribute('aria-label', 'Dismiss notification');
    close.addEventListener('click', () => toast.remove());
    toast.append(text, close); document.body.append(toast);
  };
  document.addEventListener('submit', async event => {
    if (event.defaultPrevented) return;
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.elements.namedItem('action')?.value !== 'wishlist') return;
    event.preventDefault();
    const id = form.elements.namedItem('id')?.value;
    if (!id || pendingProducts.has(id)) return;
    pendingProducts.add(id);
    const button = event.submitter || form.querySelector('button');
    if (button) button.disabled = true;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 15000);
    try {
      const response = await fetch(form.getAttribute('action') || window.location.href, {
        method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' },
        body: new FormData(form), signal: controller.signal
      });
      if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('Please sign in again and retry saving this item.');
      const data = await response.json();
      if(response.status===401&&data.login_url){window.hifiveNavigation?.save();location.assign(data.login_url);return;}
      if (!response.ok || !data.ok) throw new Error(data.message || 'Could not update your wishlist. Please try again.');
      document.querySelectorAll('form').forEach(other => {
        if (other.elements.namedItem('action')?.value !== 'wishlist' || other.elements.namedItem('id')?.value !== id) return;
        const control = other.querySelector('button');
        control?.classList.toggle('is-saved', data.saved);
        if (control && !window.matchMedia('(prefers-reduced-motion: reduce)').matches && control.animate) {
          const heart = control.querySelector('svg') || control;
          heart.getAnimations().forEach(animation => animation.cancel());
          heart.animate(data.saved ? [{ transform: 'scale(1)' }, { transform: 'scale(1.19)', offset: .45 }, { transform: 'scale(1)' }] : [{ transform: 'scale(1)' }, { transform: 'scale(.84)', offset: .4 }, { transform: 'scale(1)' }], { duration: 320, easing: 'cubic-bezier(.22,1,.36,1)' });
        }
        control?.setAttribute('aria-pressed', String(data.saved));
        if (control?.dataset.wishlistName) control.setAttribute('aria-label', `${data.saved ? 'Remove' : 'Save'} ${control.dataset.wishlistName} ${data.saved ? 'from' : 'to'} wishlist`);
        const label = control?.querySelector('[data-wishlist-label]'); if (label) label.textContent = data.saved ? 'Saved to wishlist' : 'Save to wishlist';
      });
      if (data.saved && button?.isConnected && button.animate &&
          !matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const bounds = button.getBoundingClientRect();
        for (let index = 0; index < 8; index++) {
          const particle = document.createElement('span');
          particle.className = 'wishlist-particle';
          particle.setAttribute('aria-hidden', 'true');
          particle.style.left = (bounds.left + bounds.width / 2) + 'px';
          particle.style.top = (bounds.top + bounds.height / 2) + 'px';
          document.body.append(particle);
          const angle = index * Math.PI / 4;
          const distance = index % 2 ? 23 : 32;
          const animation = particle.animate([
            {opacity: 1, transform: 'translate(-50%, -50%) scale(.65)'},
            {opacity: 0, transform: `translate(${Math.cos(angle) * distance}px, ${Math.sin(angle) * distance}px) scale(.2)`}
          ], {duration: 390, easing: 'ease-out'});
          animation.finished.then(() => particle.remove(), () => particle.remove());
        }
      }
      const grid = document.querySelector('[data-wishlist-grid]');
      if (grid && !data.saved) {
        const card = form.closest('.product-card');
        const next = card?.nextElementSibling || card?.previousElementSibling;
        if(card){if(window.hifiveMotion)await window.hifiveMotion.removeElement(card);else card.remove();}
        const remaining = grid.querySelectorAll('.product-card').length;
        const empty = document.querySelector('[data-wishlist-empty]');
        grid.hidden = !remaining; if (empty) empty.hidden = !!remaining;
        const count = document.querySelector('[data-wishlist-count]');
        if (count) count.textContent = `${remaining} saved ${remaining === 1 ? 'piece' : 'pieces'}`;
        (next?.querySelector('.heart') || empty?.querySelector('a'))?.focus({ preventScroll: true });
      }
      notify(data.message);
    } catch (error) {
      notify(error.name === 'AbortError' ? 'The request timed out. Check your wishlist before trying again.' : error.message, true);
    } finally {
      clearTimeout(timeout); pendingProducts.delete(id);
      if (button) button.disabled = false;
    }
  });
})();
