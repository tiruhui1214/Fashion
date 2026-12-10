(() => {
  'use strict';
  const dialog = document.querySelector('[data-search-dialog]');
  if (!dialog || typeof dialog.showModal !== 'function') return;
  const input = dialog.querySelector('[data-search-input]');
  const list = dialog.querySelector('[data-search-results]');
  const status = dialog.querySelector('[data-search-status]');
  const all = dialog.querySelector('[data-search-all]');
  let timer, controller, sequence = 0, active = -1, opener;
  const reset = () => {
    clearTimeout(timer); controller?.abort(); sequence++; active = -1;
    list.replaceChildren(); input.removeAttribute('aria-activedescendant');
    input.setAttribute('aria-expanded', 'false'); list.removeAttribute('aria-busy');
  };
  const choose = (index) => {
    const options = [...list.querySelectorAll('[role="option"]')];
    if (!options.length) return;
    active = (index + options.length) % options.length;
    options.forEach((option, i) => option.setAttribute('aria-selected', String(i === active)));
    input.setAttribute('aria-activedescendant', options[active].id);
    options[active].scrollIntoView({ block: 'nearest' });
  };
  document.querySelectorAll('[data-search-open]').forEach(link => link.addEventListener('click', event => {
    if(event.defaultPrevented||event.button!==0||event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
    event.preventDefault(); opener = link; if(!dialog.open)dialog.showModal(); input.focus();
  }));
  const closeSearch=()=>{clearTimeout(timer);controller?.abort();sequence++;return window.hifiveMotion.closeDialog(dialog);};
  dialog.addEventListener('cancel',event=>{event.preventDefault();closeSearch();});
  dialog.querySelector('[data-search-close]').addEventListener('click', closeSearch);
  dialog.addEventListener('close', () => { reset(); input.value='';status.textContent='Type at least 2 characters to discover available pieces.';all.href=new URL('index.php?page=catalog',location.href).href;all.textContent='Explore the collection ↗';opener?.focus(); });
  dialog.addEventListener('click', event => { if (event.target === dialog) { const r = dialog.getBoundingClientRect(); if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) closeSearch(); } });
  input.addEventListener('keydown', event => {
    if(event.key==='Escape'){event.preventDefault();event.stopPropagation();closeSearch();return;}
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault(); choose(active + (event.key === 'ArrowDown' ? 1 : -1));
    } else if (event.key === 'Enter' && active >= 0) {
      const link = list.querySelectorAll('a')[active];
      if (link) { event.preventDefault(); window.location.assign(link.href); }
    }
  });
  input.addEventListener('input', () => {
    reset();
    const query = input.value.trim().slice(0, 100);
    const catalog = new URL('index.php', window.location.href); catalog.searchParams.set('page', 'catalog');
    if (query) catalog.searchParams.set('search', query);
    all.href = catalog.href; all.textContent = query ? 'View all catalog results ↗' : 'Explore the collection ↗';
    if ([...query].length < 2) { status.textContent = 'Type at least 2 characters to discover available pieces.'; return; }
    status.textContent = 'Searching the collection…'; list.setAttribute('aria-busy', 'true');
    const request = sequence;
    timer = setTimeout(async () => {
      controller = new AbortController();
      const endpoint = new URL(dialog.dataset.searchApi, window.location.href); endpoint.searchParams.set('q', query);
      try {
        const response = await fetch(endpoint, { signal: controller.signal, headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Search unavailable');
        const data = await response.json();
        if (request !== sequence || !dialog.open) return;
        if (!Array.isArray(data.items)) throw new Error('Invalid response');
        data.items.slice(0, 8).forEach((item, i) => {
          const destination = new URL(item.url, window.location.href);
          if (destination.origin !== window.location.origin || destination.searchParams.get('page') !== 'product') return;
          const li = document.createElement('li'); li.id = `search-option-${request}-${i}`;
          li.setAttribute('role', 'option'); li.setAttribute('aria-selected', 'false');
          const link = document.createElement('a'); link.href = destination.href; link.tabIndex = -1;
          const image = document.createElement('img'); image.src = item.image; image.alt = '';
          const copy = document.createElement('span'); const name = document.createElement('strong'); name.textContent = item.name;
          const category = document.createElement('small'); category.textContent = `${item.department} / ${item.category}`;
          const price = document.createElement('span'); price.textContent = item.price;
          copy.append(name, category); link.append(image, copy, price); li.append(link); list.append(li);
          li.addEventListener('mousemove', () => choose([...list.children].indexOf(li)));
        });
        input.setAttribute('aria-expanded', String(list.children.length > 0));
        status.textContent = list.children.length ? `${list.children.length} available pieces. Use arrow keys to browse, Enter to open.` : 'No available pieces found. Try another colour, style or occasion.';
      } catch (error) {
        if (request === sequence && error.name !== 'AbortError') status.textContent = 'Suggestions are temporarily unavailable. Press Enter to search the catalog.';
      } finally { if (request === sequence) list.removeAttribute('aria-busy'); }
    }, 200);
  });
})();
