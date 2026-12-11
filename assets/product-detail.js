'use strict';
(() => {
  const root = document.querySelector('[data-product]'); if (!root) return;
  const select = root.querySelector('[data-variant-select]'); if (!select) return;
  const options = [...select.options], colors = [...root.querySelectorAll('[data-product-color]')], sizes = [...root.querySelectorAll('[data-product-size]')];
  const quantity = root.querySelector('[name=quantity]'), add = root.querySelector('[data-add-button]'), stock = root.querySelector('[data-stock-note]');
  const main = root.querySelector('[data-main-product-image]'), thumbs = [...root.querySelectorAll('[data-detail-thumb]')];
  const stage = root.querySelector('.product-stage');
  const controls = document.createElement('div'); controls.className = 'product-photo-controls';
  controls.innerHTML = '<button type="button" data-photo-prev aria-label="Previous photograph">←</button><button type="button" data-photo-next aria-label="Next photograph">→</button>';
  stage.append(controls); stage.tabIndex = 0; stage.dataset.nativeCursor = '';
  stage.setAttribute('aria-label', 'Product photographs. Use left and right arrow keys to browse.');
  const photoCount = document.createElement('span');
  photoCount.className = 'product-photo-count';
  photoCount.setAttribute('aria-live', 'polite');
  stage.append(photoCount);
  const updatePhotoCount = () => {
    const visible = thumbs.filter(thumb => !thumb.hidden);
    const current = visible.findIndex(thumb => thumb.classList.contains('is-active'));
    photoCount.hidden = visible.length < 2;
    photoCount.textContent = visible.length ? `${Math.max(0, current) + 1} / ${visible.length}` : '';
  };
  updatePhotoCount();
  const lens = document.createElement('span'); lens.className = 'product-zoom-lens'; lens.hidden = true; lens.setAttribute('aria-hidden', 'true'); stage.append(lens);
  const fine = matchMedia('(hover:hover) and (pointer:fine)');
  const hideLens = () => { lens.hidden = true; };
  const preview = button => {
    hideLens();
    controls.hidden = thumbs.filter(thumb => !thumb.hidden).length < 2;
    if (typeof softImageSwap === 'function') softImageSwap(main, button.dataset.image); else main.src = button.dataset.image;
    main.alt = button.dataset.alt;
    thumbs.forEach(thumb => { thumb.classList.toggle('is-active', thumb === button); thumb.setAttribute('aria-pressed', String(thumb === button)); });
    updatePhotoCount();
  };
  const step = delta => {
    const visible = thumbs.filter(thumb => !thumb.hidden); if (visible.length < 2) return;
    const current = Math.max(0, visible.findIndex(thumb => thumb.classList.contains('is-active')));
    preview(visible[(current + delta + visible.length) % visible.length]);
  };
  controls.querySelector('[data-photo-prev]').addEventListener('click', () => step(-1));
  controls.querySelector('[data-photo-next]').addEventListener('click', () => step(1));
  stage.addEventListener('keydown', event => { if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') { event.preventDefault(); step(event.key === 'ArrowLeft' ? -1 : 1); } });
  stage.addEventListener('pointermove', event => {
    if (!fine.matches || event.pointerType !== 'mouse' || event.target.closest('button') || !main.complete || !main.naturalWidth) { hideLens(); return; }
    const box = main.getBoundingClientRect(), x = event.clientX - box.left, y = event.clientY - box.top;
    if (x < 0 || y < 0 || x > box.width || y > box.height) { hideLens(); return; }
    const diameter = Math.min(170, box.width * .45), radius = diameter / 2, zoom = 2.25;
    const scale = Math.max(box.width / main.naturalWidth, box.height / main.naturalHeight);
    const width = main.naturalWidth * scale, height = main.naturalHeight * scale;
    lens.style.width = lens.style.height = `${diameter}px`;
    lens.style.left = `${Math.max(radius+4, Math.min(box.width-radius-4, x))}px`;
    lens.style.top = `${Math.max(radius+4, Math.min(box.height-radius-4, y))}px`;
    lens.style.backgroundImage = `url(${JSON.stringify(main.currentSrc || main.src)})`;
    lens.style.backgroundSize = `${width*zoom}px ${height*zoom}px`;
    lens.style.backgroundPosition = `${radius-(x+(width-box.width)/2)*zoom}px ${radius-(y+(height-box.height)/2)*zoom}px`;
    lens.hidden = false;
  }, { passive:true });
  stage.addEventListener('pointerleave', hideLens); stage.addEventListener('blur', hideLens, true); fine.addEventListener('change', hideLens);
  main.addEventListener('load', hideLens);
  window.addEventListener('scroll', hideLens, {passive:true}); window.addEventListener('resize', hideLens, {passive:true}); window.addEventListener('blur', hideLens);
  document.addEventListener('visibilitychange', () => { if (document.hidden) hideLens(); });
  const update = () => {
    const current = select.selectedOptions[0]; const available = Number(current?.dataset.stock || 0);
    quantity.max = String(Math.max(1, Math.min(99, available))); add.disabled = !available;
    stock.textContent = available ? `${available} available in this size` : 'This colour / size is currently sold out.';
    root.querySelector('[data-size-name]').textContent = current?.dataset.size || 'Select a size';
    sizes.forEach(button => {
      const option = options.find(row => row.dataset.color === root.dataset.color && row.dataset.size === button.dataset.productSize);
      button.disabled = !option || Number(option.dataset.stock) < 1;
      button.classList.toggle('is-selected', !!option && option === current);
      button.setAttribute('aria-pressed', String(!!option && option === current));
      button.setAttribute('aria-label', `${button.dataset.productSize}${button.disabled ? ' — unavailable' : ''}`);
    });
  };
  const chooseColor = button => {
    const preferredSize = select.selectedOptions[0]?.dataset.size;
    root.dataset.color = button.dataset.productColor;
    root.querySelector('[data-color-name]').textContent = root.dataset.color;
    colors.forEach(color => { color.classList.toggle('selected', color === button); color.setAttribute('aria-pressed', String(color === button)); });
    options.forEach(option => { option.hidden = option.dataset.color !== root.dataset.color; option.disabled = option.hidden || Number(option.dataset.stock) < 1; });
    const next = options.find(option => !option.disabled && option.dataset.size === preferredSize) || options.find(option => !option.disabled);
    select.value = next?.value || ''; quantity.value = '1';
    thumbs.forEach(thumb => { thumb.hidden = thumb.dataset.galleryColor !== root.dataset.color; });
    const first = thumbs.find(thumb => !thumb.hidden);
    if (first) preview(first);
    update();
  };
  colors.forEach(button => button.addEventListener('click', () => chooseColor(button)));
  sizes.forEach(button => button.addEventListener('click', () => {
    const option = options.find(row => row.dataset.color === root.dataset.color && row.dataset.size === button.dataset.productSize && !row.disabled);
    if (!option) return; select.value = option.value; quantity.value = '1'; update();
  }));
  thumbs.forEach(button => button.addEventListener('click', () => preview(button)));
  select.addEventListener('change', update);
  const initial = colors.find(button => button.dataset.productColor === select.selectedOptions[0]?.dataset.color) || colors[0];
  if (initial) chooseColor(initial);
  root.querySelector('[data-size-buttons]').hidden = false;
  root.querySelector('[data-native-size]').hidden = true;
  window.hifiveProductSelection={
   read:()=>({variant:select.value,quantity:quantity.value,photo:thumbs.find(t=>t.classList.contains('is-active'))?.dataset.image||''}),
   restore:state=>{
    const option=options.find(row=>row.value===String(state.variant)&&Number(row.dataset.stock)>0);
    if(!option){select.value='';update();return false;}
    const button=colors.find(row=>row.dataset.productColor===option.dataset.color);if(!button)return false;
    chooseColor(button);select.value=option.value;quantity.value=String(Math.max(1,Math.min(Number(state.quantity)||1,99,Number(option.dataset.stock))));update();
    const photo=thumbs.find(t=>!t.hidden&&t.dataset.image===state.photo);if(photo)preview(photo);return Number(quantity.value)===Number(state.quantity);
   }
  };

})();
