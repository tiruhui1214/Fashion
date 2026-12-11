 'use strict';
(() => {
 const mountDrawer=(content,trigger,maxWidth,title)=>{
  if(typeof HTMLDialogElement==='undefined'||!content||!trigger)return;
  trigger.dataset.drawerReady='1';const anchor=document.createComment('navigation original position');content.before(anchor);
  const dialog=document.createElement('dialog');dialog.className='shop-drawer navigation-drawer';dialog.dataset.drawerSide='left';dialog.id=content.classList.contains('admin-sidebar')?'admin-navigation-drawer':'store-navigation-drawer';dialog.setAttribute('aria-label',title);
  const header=document.createElement('header');header.className='shop-drawer-header';const heading=document.createElement('h2');heading.textContent=title;const close=document.createElement('button');close.type='button';close.setAttribute('aria-label','Close navigation');close.textContent='×';header.append(heading,close);const body=document.createElement('div');body.className='navigation-drawer-body';dialog.append(header,body);document.body.append(dialog);
  trigger.setAttribute('aria-controls',dialog.id);trigger.setAttribute('aria-expanded','false');trigger.setAttribute('aria-haspopup','dialog');
  const dismiss=()=>window.hifiveMotion.closeDrawer(dialog).then(closed=>{if(!closed)return;trigger.setAttribute('aria-expanded','false');if(!trigger.hidden)trigger.focus({preventScroll:true});});
  trigger.addEventListener('click',()=>{window.hifiveMotion.openDrawer(dialog);trigger.setAttribute('aria-expanded','true');close.focus();});close.addEventListener('click',dismiss);dialog.addEventListener('cancel',event=>{event.preventDefault();dismiss();});dialog.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();dismiss();}});dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right)dismiss();}});
  const small=matchMedia('(max-width:'+maxWidth+'px)');const arrange=()=>{window.hifiveMotion.forceCloseDrawer(dialog);trigger.setAttribute('aria-expanded','false');content.classList.remove('open');if(small.matches){body.append(content);trigger.hidden=false;}else{anchor.after(content);if(content.classList.contains('admin-sidebar'))trigger.hidden=true;}};small.addEventListener('change',arrange);arrange();
 };
 mountDrawer(document.querySelector('.main-nav'),document.querySelector('.menu-toggle'),1100,'Menu');
 const accountNav=document.querySelector('.account-sidebar nav');
 if(accountNav){const revealCurrent=()=>{const current=accountNav.querySelector('[aria-current="page"]');if(current&&accountNav.scrollWidth>accountNav.clientWidth)accountNav.scrollLeft+=current.getBoundingClientRect().left-accountNav.getBoundingClientRect().left-(accountNav.clientWidth-current.offsetWidth)/2;};requestAnimationFrame(revealCurrent);window.addEventListener('resize',revealCurrent);}
 window.hifiveAutoFilters=(scope=document)=>scope.querySelectorAll('form[data-auto-filter]').forEach(form=>{
  if(form.querySelector('input:not([type=hidden]):not([type=submit]):not([type=button])')){form.removeAttribute('data-auto-filter');return;}
  if(form.dataset.autoReady)return;form.dataset.autoReady='1';
  form.querySelectorAll('button:not([type="button"]),input[type="submit"]').forEach(button=>{button.hidden=true;});
 });
 window.hifiveAutoFilters();
 document.addEventListener('change',event=>{const form=event.target.closest('form[data-auto-filter]');if(form&&event.target.matches('select')&&!event.target.disabled)form.requestSubmit();});
 const sidebar=document.querySelector('.admin-sidebar'),main=document.querySelector('.admin-main');if(!sidebar||!main)return;
 const icons={'signin-image':'M3 4h18v16H3zM3 16l5-5 4 3 3-4 6 6M15 8h1',dashboard:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',content:'M3 4h18v16H3zM3 9h18M8 9v11',categories:'M3 5h7v6H3zM14 5h7v6h-7zM3 15h7v6H3zM14 15h7v6h-7z',catalog:'M3 4h18v16H3zM3 16l5-5 4 3 3-4 6 6',products:'M4 7l8-4 8 4v10l-8 4-8-4zM4 7l8 4 8-4M12 11v10',inventory:'M4 7h16v14H4zM3 3h18v4H3zM9 11h6',promotions:'M3 3h8l10 10-8 8L3 11zM7 7h.01',orders:'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 7h6M9 11h6',reviews:'M3 4h18v13H8l-5 4zM7 8h10M7 12h7',customers:'M8 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6M2 20v-2a6 6 0 0 1 12 0v2M17 4a3 3 0 0 1 0 6M17 14a5 5 0 0 1 5 5v1',settings:'M4 7h16M4 17h16M8 3v8M16 13v8',guide:'M4 3h14l2 2v16H4zM8 8h8M8 12h8M8 16h5'};

 const links=new Map();sidebar.querySelectorAll('nav a').forEach(link=>{
  const label=link.textContent,key=new URL(link.href,location.href).searchParams.get('section');const span=document.createElement('span');span.className='admin-nav-label';span.textContent=label;
  const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('fill','none');svg.setAttribute('stroke','currentColor');svg.setAttribute('stroke-width','1.5');svg.setAttribute('stroke-linecap','round');svg.setAttribute('stroke-linejoin','round');svg.setAttribute('aria-hidden','true');svg.classList.add('admin-nav-icon');const path=document.createElementNS(svg.namespaceURI,'path');path.setAttribute('d',icons[key]||icons.dashboard);svg.append(path);link.replaceChildren(svg,span);link.title=label;if(link.classList.contains('active'))link.setAttribute('aria-current','page');links.set(key,link);
 });
 const nav=sidebar.querySelector('nav');nav.replaceChildren();if(links.has('dashboard'))nav.append(links.get('dashboard'));
 const groups=[];for(const [label,keys] of [['Catalogue',['products','inventory','categories']],['Commerce',['orders','promotions']],['Customers',['customers','enquiries','reviews']],['Website content',['content','catalog','signin-image','settings']],['Help',['guide']]]){const group=document.createElement('details');group.className='admin-nav-group';const summary=document.createElement('summary');summary.textContent=label;group.append(summary);for(const key of keys){const link=links.get(key);if(link){group.append(link);if(link.classList.contains('active'))group.open=true;}}group.dataset.current=String(group.open);nav.append(group);groups.push(group);}

 nav.addEventListener('click',event=>{const summary=event.target.closest('.admin-nav-group>summary');if(!summary)return;const target=summary.parentElement;groups.forEach(group=>{if(group!==target&&group.open){if(window.hifiveMotion?.setDetails)window.hifiveMotion.setDetails(group,false);else group.open=false;}});},true);
 const scrollCues=()=>{nav.dataset.scrollTop=String(nav.scrollTop>2);nav.dataset.scrollBottom=String(nav.scrollHeight-nav.clientHeight-nav.scrollTop>2);};
 nav.addEventListener('scroll',scrollCues,{passive:true});sidebar.addEventListener('toggle',()=>requestAnimationFrame(scrollCues),true);window.addEventListener('resize',scrollCues);if('ResizeObserver' in window)new ResizeObserver(scrollCues).observe(nav);requestAnimationFrame(scrollCues);
 document.body.classList.add('admin-responsive-ready');
 const enhanceTables=(scope=document)=>{window.hifiveAutoFilters(scope);scope.querySelectorAll('.table-wrap table').forEach(table=>{
  if(table.dataset.mobileCardsReady)return;table.dataset.mobileCardsReady='1';
  const headings=[...table.querySelectorAll('thead th')].map(th=>th.textContent.trim());if(!headings.length)return;
  table.classList.add('admin-mobile-cards');table.setAttribute('role','table');
  table.querySelectorAll('tr').forEach(row=>row.setAttribute('role','row'));table.querySelectorAll('th').forEach(cell=>cell.setAttribute('role','columnheader'));
  table.querySelectorAll('tbody tr').forEach(row=>[...row.cells].forEach((cell,index)=>{cell.setAttribute('role','cell');if(cell.colSpan>1)return;const label=document.createElement('span');label.className='mobile-table-label';label.setAttribute('aria-hidden','true');label.textContent=headings[index]||'';cell.prepend(label);}));
 });
 };
 window.hifiveResponsive={enhanceTables,setAdminSection:key=>{
  links.forEach((link,value)=>{const active=value===key;link.classList.toggle('active',active);if(active)link.setAttribute('aria-current','page');else link.removeAttribute('aria-current');});
  groups.forEach(group=>{const current=!!group.querySelector('a.active');group.dataset.current=String(current);if(window.hifiveMotion?.setDetails)window.hifiveMotion.setDetails(group,current);else group.open=current;});requestAnimationFrame(scrollCues);
 }};
 enhanceTables(main);


 const trigger=document.createElement('button');trigger.type='button';trigger.className='admin-nav-trigger';trigger.setAttribute('aria-label','Open store navigation');trigger.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>';main.querySelector('.admin-top').prepend(trigger);mountDrawer(sidebar,trigger,1100,'Store management');
})();
