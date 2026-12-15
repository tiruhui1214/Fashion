"use strict";
(() => {
 const init=(scope=document)=>{
  const collection = scope.querySelector('[data-kids-collection]');
  const category = collection?.form?.elements.namedItem('category_id') || collection?.closest('form')?.elements.namedItem('category_id');
  if (category && !collection.dataset.ready) {
   collection.dataset.ready = '1';
   const select = collection.querySelector('select');
   const sync = () => {
    const isKids = category.selectedOptions[0]?.textContent.trim().startsWith('Kids / ') === true;
    collection.hidden = !isKids;
    select.disabled = !isKids;
   };
   category.addEventListener('change', sync);
   sync();
  }
  scope.querySelectorAll('.admin-split').forEach(layout=>{
   if(layout.dataset.inlineReady)return;
   const editor=[...layout.children].find(node=>node.matches('.admin-editor')||node.querySelector('.admin-editor'));
   if(!editor)return;
   layout.dataset.inlineReady='1';layout.classList.add('admin-inline-layout');
   let panel=editor;
   if(editor.matches('details')){
    panel=document.createElement('aside');panel.className='admin-inline-panel';
    editor.before(panel);panel.append(editor);
   }else panel.classList.add('admin-inline-panel');
   [...layout.children].filter(node=>node!==panel&&node.matches('.admin-card')).forEach(node=>node.classList.add('admin-inline-list'));
   const gallery=layout.querySelector('.admin-gallery-editor');if(gallery&&!panel.contains(gallery))panel.append(gallery);
   const restock=scope.querySelector('[data-restock-card]');if(restock&&!panel.contains(restock))panel.prepend(restock);
  });
  scope.querySelectorAll('.admin-editor,.admin-gallery-editor').forEach(editor=>{
   if(editor.dataset.inlineEditorReady)return;
   editor.dataset.inlineEditorReady='1';
   if(!editor.closest('.inventory-images'))editor.open=true;
  });
  scope.querySelectorAll('[data-restock-card]').forEach(card=>{
   const input=card.querySelector('[data-restock-current]'),preview=card.querySelector('#restock-preview');
   if(!input||!preview||input.dataset.previewReady)return;
   input.dataset.previewReady='1';
   const update=()=>{const value=Number(input.value),total=Number(input.dataset.restockCurrent)+value;preview.textContent=input.value&&Number.isInteger(value)&&value>0&&total<=Number(input.max)?'New stock: '+total:'Enter a valid quantity within the stock limit.';};
   input.addEventListener('input',update);if(input.value)update();
  });
 };
 // Kept for the partial-navigation lifecycle; inline editors have no overlay to close.
 window.hifiveAdminEditors={init,closeAll:async()=>{}};init();
})();
