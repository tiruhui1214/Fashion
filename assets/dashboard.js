'use strict';
(() => {
 const init=(scope=document)=>{
  const root=scope.querySelector('[data-dashboard]');if(!root||root.dataset.ready)return;root.dataset.ready='true';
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
   root.querySelectorAll('.dash-metric,.dash-card').forEach((card,i)=>card.animate?.([{opacity:.94,transform:'translateY(6px)'},{opacity:1,transform:'translateY(0)'}],{duration:280,delay:Math.min(i*30,180),easing:'ease-out'}));
   const line=root.querySelector('.dash-chart-line');if(line?.getTotalLength&&line.animate){const length=line.getTotalLength();line.style.strokeDasharray=String(length);const animation=line.animate([{strokeDashoffset:String(length)},{strokeDashoffset:'0'}],{duration:650,easing:'ease-out'});const clear=()=>{line.style.strokeDasharray='';};animation.finished.then(clear,clear);}
  }
 };
 window.hifiveDashboard={init};init();
})();
