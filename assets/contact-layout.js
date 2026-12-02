/* Footer utilities and quiet entry feedback. Contents remain visible without JS. */
(() => {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const footer = document.querySelector('.site-footer');
  const link = document.querySelector('[data-back-top]');
  if (footer) {
    const button = document.createElement('button');
    button.type = 'button'; button.className = 'back-top-floating';
    button.textContent = '↑'; button.setAttribute('aria-label', 'Back to top');
    button.tabIndex = -1; button.setAttribute('aria-hidden', 'true');
    document.body.append(button);
    const top = event => {
      event.preventDefault();
      window.scrollTo({ top: 0, behavior: reduced.matches ? 'instant' : 'smooth' });
      const target = document.querySelector('.site-header a[href]');
      target?.focus({ preventScroll: true });
    };
    link?.addEventListener('click', top); button.addEventListener('click', top);
    let scheduled = false;
    const update = () => {
      scheduled = false;
      const margin=innerWidth<600?16:24, gap=12, w=button.offsetWidth, h=button.offsetHeight;
      const chat=document.querySelector('[data-fashion-chat]');
      const rectangles=selector=>[...(chat?.querySelectorAll(selector)||[])].filter(node=>node.getClientRects().length&&!node.hidden).map(node=>node.getBoundingClientRect());
      const launchers=rectangles('.chat-launcher'),panels=rectangles('.chat-panel');
      const obstacles=[...launchers,...panels];
      const overlaps=(a,b)=>a.x<b.right+gap&&a.x+w>b.left-gap&&a.y<b.bottom+gap&&a.y+h>b.top-gap;
      const defaultPosition={x:innerWidth-margin-w,y:innerHeight-margin-h};
      const candidates=[defaultPosition,
        ...panels.map(r=>({x:r.left-gap-w,y:defaultPosition.y})),
        ...launchers.map(r=>({x:defaultPosition.x,y:r.top-gap-h}))];
      const position=candidates.find(p=>p.x>=12&&p.y>=90&&p.x+w<=innerWidth-12&&p.y+h<=innerHeight-12&&!obstacles.some(r=>overlaps(p,r)));
      if(position){button.style.right=(innerWidth-position.x-w)+'px';button.style.bottom=(innerHeight-position.y-h)+'px';}
      const threshold=Math.min(600,innerHeight*.7);
      const long=document.documentElement.scrollHeight>innerHeight+threshold;
      const visible=long&&scrollY>threshold&&!!position&&!(innerWidth<600&&panels.length>0);
      button.classList.toggle('is-visible', visible);
      button.tabIndex = visible ? 0 : -1; button.setAttribute('aria-hidden', String(!visible));
    };
    const schedule = () => { if (!scheduled) { scheduled = true; requestAnimationFrame(update); } };
    addEventListener('scroll', schedule, { passive: true }); addEventListener('resize', schedule);
    addEventListener('load', schedule); update();
    if ('ResizeObserver' in window) new ResizeObserver(schedule).observe(document.body);
    const chat=document.querySelector('[data-fashion-chat]');
    if(chat){new MutationObserver(schedule).observe(chat,{attributes:true,subtree:true,attributeFilter:['style','class','hidden']});chat.addEventListener('transitionend',schedule);chat.addEventListener('animationend',schedule);}
    window.visualViewport?.addEventListener('resize',schedule);
  }
  if (!('IntersectionObserver' in window) || reduced.matches) return;
  const promises=document.querySelector('.service-promises');
  if(promises){
    const services=new IntersectionObserver(entries=>{
      if(!entries.some(entry=>entry.isIntersecting))return;
      services.disconnect();if(reduced.matches)return;
      promises.querySelectorAll('.service-promise').forEach((item,index)=>item.animate?.(
        [{opacity:0,transform:'translateY(6px)'},{opacity:1,transform:'translateY(0)'}],
        {duration:320,delay:index*90,easing:'ease-out',fill:'backwards'}));
    },{threshold:.15});
    services.observe(promises);
    reduced.addEventListener('change',()=>{if(reduced.matches){services.disconnect();promises.querySelectorAll('.service-promise').forEach(item=>item.getAnimations().forEach(animation=>animation.cancel()));}});
  }

  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (!entry.isIntersecting) return;
      observer.unobserve(entry.target);
      if (!reduced.matches && entry.target.animate) entry.target.animate(
        [{ opacity: .92, transform: 'translateY(5px)' }, { opacity: 1, transform: 'translateY(0)' }],
        { duration: 220, easing: 'ease-out' });
    });
  }, { threshold: 0 });
  document.querySelectorAll('.payment-page,.account-summary,.account-review,.account-list-row,.account-address-grid>.address-card,.order-payment-record').forEach(node => observer.observe(node));
  reduced.addEventListener('change', () => { if (reduced.matches) observer.disconnect(); });
})();
