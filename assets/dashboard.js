'use strict';
(() => {
 const init=(scope=document)=>{
  const root=scope.querySelector('[data-dashboard]');if(!root||root.dataset.ready)return;root.dataset.ready='true';
  const exportMenu = root.querySelector('.dash-export');
  exportMenu?.addEventListener('keydown', event => {
   if (event.key !== 'Escape' || !exportMenu.open) return;
   event.preventDefault();
   exportMenu.open = false;
   exportMenu.querySelector('summary').focus();
  });
  const recent = root.querySelector('[data-dash-recent]');
  const compact = matchMedia('(max-width: 700px)');
  if (recent) recent.open = !compact.matches;
  const reduced=matchMedia('(prefers-reduced-motion:reduce)');
  const points=[...root.querySelectorAll('[data-dash-point]')],date=root.querySelector('[data-dash-date]'),value=root.querySelector('[data-dash-value]'),slider=root.querySelector('[data-dash-slider]');
  const choose=index=>{
   points.forEach((point,i)=>{point.tabIndex=i===index?0:-1;point.classList.toggle('is-selected',i===index);});
   const point=points[index];if(!point)return;date.textContent=point.dataset.label;value.textContent=point.dataset.value;
   if(slider){slider.value=String(index);slider.setAttribute('aria-valuetext',point.dataset.label+', '+point.dataset.value);}
  };
  points.forEach((point,index)=>{
   point.addEventListener('pointerenter',()=>choose(index));point.addEventListener('focus',()=>choose(index));point.addEventListener('click',()=>choose(index));
   point.addEventListener('keydown',event=>{
    let target=index;if(['ArrowLeft','ArrowDown'].includes(event.key))target=Math.max(0,index-1);else if(['ArrowRight','ArrowUp'].includes(event.key))target=Math.min(points.length-1,index+1);else if(event.key==='Home')target=0;else if(event.key==='End')target=points.length-1;else if(!['Enter',' '].includes(event.key))return;
    event.preventDefault();choose(target);points[target].focus();
   });
  });
  slider?.addEventListener('input',()=>choose(Number(slider.value)));
  if(!reduced.matches){
   root.querySelectorAll('.dash-metric,.dash-card').forEach((card,i)=>card.animate?.([{opacity:0,transform:'translateY(6px)'},{opacity:1,transform:'translateY(0)'}],{duration:280,delay:Math.min(i*45,315),easing:'ease-out',fill:'backwards'}));
   const figures = [...root.querySelectorAll('[data-dash-count]')].map(element => ({
    element, target: Number(element.dataset.dashCount), final: element.textContent
   }));
   const currency = new Intl.NumberFormat('en-MY', {minimumFractionDigits: 2, maximumFractionDigits: 2});
   const integer = new Intl.NumberFormat('en-MY');
   const start = performance.now();
   const tick = now => {
    if (!root.isConnected) return;
    let running = false;
    figures.forEach(({element, target, final}, index) => {
     const progress = reduced.matches ? 1 : Math.max(0, Math.min(1, (now - start - index * 45) / 650));
     const current = target * (1 - (1 - progress) ** 3);
     element.textContent = progress === 1 ? final : element.hasAttribute('data-dash-currency')
      ? 'RM ' + currency.format(current) : integer.format(Math.round(current));
     running ||= progress < 1;
    });
    if (running) requestAnimationFrame(tick);
   };
   tick(start);
   const line = root.querySelector('.dash-chart-line');
   if (line?.animate) {
    line.style.strokeDasharray = '1';
    const animation = line.animate([{strokeDashoffset: 1}, {strokeDashoffset: 0}], {
     duration: 750, delay: 180, easing: 'ease-out', fill: 'backwards'
    });
    const stopOnReduce = event => { if (event.matches) animation.cancel(); };
    const clear = () => {
     line.style.strokeDasharray = '';
     reduced.removeEventListener('change', stopOnReduce);
    };
    reduced.addEventListener('change', stopOnReduce);
    animation.finished.then(clear, clear);
   }
  }
 };
 window.hifiveDashboard={init};init();
})();
