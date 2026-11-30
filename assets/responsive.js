'use strict';
(() => {
 const sidebar=document.querySelector('.admin-sidebar'),main=document.querySelector('.admin-main');
 if(!sidebar||!main)return;
 const icons={dashboard:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',content:'M3 4h18v16H3zM3 9h18M8 9v11',categories:'M3 5h7v6H3zM14 5h7v6h-7zM3 15h7v6H3zM14 15h7v6h-7z',catalog:'M3 4h18v16H3zM3 16l5-5 4 3 3-4 6 6',products:'M4 7l8-4 8 4v10l-8 4-8-4zM4 7l8 4 8-4M12 11v10',inventory:'M4 7h16v14H4zM3 3h18v4H3zM9 11h6',promotions:'M3 3h8l10 10-8 8L3 11zM7 7h.01',orders:'M6 3h12v18l-3-2-3 2-3-2-3 2zM9 7h6M9 11h6',reviews:'M3 4h18v13H8l-5 4zM7 8h10M7 12h7',customers:'M8 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6M2 20v-2a6 6 0 0 1 12 0v2M17 4a3 3 0 0 1 0 6M17 14a5 5 0 0 1 5 5v1',settings:'M4 7h16M4 17h16M8 3v8M16 13v8',guide:'M4 3h14l2 2v16H4zM8 8h8M8 12h8M8 16h5'};
 sidebar.querySelectorAll('nav a').forEach(link=>{
  const label=link.textContent,key=new URL(link.href,location.href).searchParams.get('section');
  const span=document.createElement('span');span.className='admin-nav-label';span.textContent=label;
  const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');svg.setAttribute('viewBox','0 0 24 24');svg.setAttribute('fill','none');svg.setAttribute('stroke','currentColor');svg.setAttribute('stroke-width','1.5');svg.setAttribute('stroke-linecap','round');svg.setAttribute('stroke-linejoin','round');svg.setAttribute('aria-hidden','true');svg.classList.add('admin-nav-icon');const path=document.createElementNS(svg.namespaceURI,'path');path.setAttribute('d',icons[key]||icons.dashboard);svg.append(path);link.replaceChildren(svg,span);link.title=label;if(link.classList.contains('active'))link.setAttribute('aria-current','page');
 });
 document.body.classList.add('admin-responsive-ready');
 document.querySelectorAll('.admin-main .table-wrap table').forEach(table=>{
  const headings=[...table.querySelectorAll('thead th')].map(th=>th.textContent.trim());if(!headings.length)return;
  table.classList.add('admin-mobile-cards');table.setAttribute('role','table');
  table.querySelectorAll('tr').forEach(row=>row.setAttribute('role','row'));table.querySelectorAll('th').forEach(cell=>cell.setAttribute('role','columnheader'));
  table.querySelectorAll('tbody tr').forEach(row=>[...row.cells].forEach((cell,index)=>{cell.setAttribute('role','cell');if(cell.colSpan>1)return;const label=document.createElement('span');label.className='mobile-table-label';label.setAttribute('aria-hidden','true');label.textContent=headings[index]||'';cell.prepend(label);}));
 });
 if(typeof HTMLDialogElement==='undefined')return;
 const anchor=document.createComment('admin sidebar desktop position');sidebar.before(anchor);
 const dialog=document.createElement('dialog');dialog.className='admin-nav-drawer';dialog.id='admin-navigation-drawer';dialog.setAttribute('aria-label','Store management');
 const close=document.createElement('button');close.type='button';close.className='admin-nav-close';close.setAttribute('aria-label','Close navigation');close.textContent='×';dialog.append(close);document.body.append(dialog);
 const trigger=document.createElement('button');trigger.type='button';trigger.className='admin-nav-trigger';trigger.setAttribute('aria-label','Open store navigation');trigger.setAttribute('aria-controls',dialog.id);trigger.setAttribute('aria-expanded','false');trigger.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>';main.querySelector('.admin-top').prepend(trigger);
 const mobile=matchMedia('(max-width:899px)'),reduce=matchMedia('(prefers-reduced-motion:reduce)');let animation;
 const dismiss=()=>{if(!dialog.open)return;animation?.cancel();const finish=()=>{dialog.close();trigger.setAttribute('aria-expanded','false');trigger.focus({preventScroll:true});};if(reduce.matches){finish();return;}animation=dialog.animate([{transform:'translateX(0)'},{transform:'translateX(-100%)'}],{duration:180,easing:'ease-in'});animation.finished.then(finish,()=>{});};
 trigger.addEventListener('click',()=>{animation?.cancel();dialog.showModal();trigger.setAttribute('aria-expanded','true');if(!reduce.matches)animation=dialog.animate([{transform:'translateX(-100%)'},{transform:'translateX(0)'}],{duration:220,easing:'cubic-bezier(.2,.7,.2,1)'});close.focus();});
 close.addEventListener('click',dismiss);dialog.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();dismiss();}});dialog.addEventListener('cancel',event=>{event.preventDefault();dismiss();});dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX>r.right||event.clientX<r.left)dismiss();}});
 const rearrange=()=>{animation?.cancel();if(mobile.matches){dialog.append(sidebar);trigger.hidden=false;}else{if(dialog.open)dialog.close();anchor.after(sidebar);trigger.hidden=true;trigger.setAttribute('aria-expanded','false');}};
 mobile.addEventListener('change',rearrange);rearrange();
})();
