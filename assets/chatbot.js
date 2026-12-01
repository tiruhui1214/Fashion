'use strict';
(() => {
  const root = document.querySelector('[data-fashion-chat]');
  if (!root) return;
  const launcher = root.querySelector('[data-chat-toggle]');
  const panel = root.querySelector('.chat-panel');
  const close = root.querySelector('[data-chat-close]');
  const thread = root.querySelector('[data-chat-thread]');
  const form = root.querySelector('[data-chat-form]');
  const input = form.elements.message;
  const send = form.querySelector('[type=submit]');
  const reset = root.querySelector('[data-chat-reset]');
  const status = root.querySelector('[data-chat-status]');
  const feedback = root.querySelector('.chat-feedback');
  const retry = root.querySelector('[data-chat-retry]');
  const historyButton = root.querySelector('[data-chat-history]');
  const homeButton = root.querySelector('[data-chat-home]');
  const resetDialog = root.querySelector('[data-chat-reset-dialog]');
  const resetConfirm = root.querySelector('[data-chat-reset-confirm]');
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)');
  let view = 'current', conversationId = '', revision = 0, historyAvailable = false;
  let welcomeTyped = false;
  let busy = false;
  let pending = null;
  let cooldownUntil = 0;
  let lastSyncedAt = 0;
  let cooldownTimer;
  const updateControls = () => {
    const remaining = Math.max(0, cooldownUntil - Date.now());
    send.disabled = busy || remaining > 0;
    reset.disabled = busy || view !== 'current';
    historyButton.disabled = busy;
    resetConfirm.disabled = busy;
    root.querySelector('[data-chat-reset-cancel]').disabled = busy;
    thread.querySelectorAll('[data-chat-example]').forEach(button => { button.disabled = busy || remaining > 0; });
    clearTimeout(cooldownTimer);
    if (remaining > 0) cooldownTimer = setTimeout(updateControls, remaining + 10);
  };
  const storageKey = `hifive_chat_${root.dataset.user}_open`;
  const store = value => { try { sessionStorage.setItem(storageKey, value ? '1' : '0'); } catch (_) {} };
  const feedbackText = (text = '', error = false) => {
    status.textContent = text;
    feedback.classList.toggle('chat-error', error);
    retry.hidden = !error;
  };
  const setBusy = (value, text = '') => {
    busy = value;
    root.querySelector('[data-chat-thinking]').hidden = !(value && text === 'Thinking…');
    updateControls();
    thread.setAttribute('aria-busy', String(value));
    if (value) feedbackText(text);
  };
  const update = data => {
    if (data.ok) lastSyncedAt = Date.now();
    if (typeof data.html === 'string') thread.innerHTML = data.html;
    if (typeof data.csrf === 'string') form.elements.csrf.value = data.csrf;
    cooldownUntil = Date.now() + Math.min(2000, Math.max(0, Number(data.retry_after_ms) || 0));
    updateControls();
    view = data.view || 'current'; conversationId = data.conversation_id || ''; revision = Number(data.revision) || 0; historyAvailable = !!data.history_available;
    form.hidden = !data.authenticated || view !== 'current';
    reset.hidden = !data.authenticated;
    updateControls();
    requestAnimationFrame(() => { thread.scrollTop = view === 'current' ? thread.scrollHeight : 0; });
  };
  const request = async (fields = null, query = '') => {
    if (busy) return false;
    setBusy(true, fields?.action === 'message' ? 'Thinking…' : 'Loading conversation…');
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 35000);
    try {
      const options = { credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } };
      if (fields) {
        options.method = 'POST';
        options.body = new URLSearchParams({ csrf: form.elements.csrf.value, conversation_id: conversationId, revision: String(revision), ...fields });
      }
      const response = await fetch(root.dataset.endpoint + (query ? '&' + query : ''), options);
      const data = await response.json();
      if (!data || typeof data.ok !== 'boolean') throw new Error('invalid response');
      if (response.status === 409) {
        // Synchronise state without replaying a message or destructive restart.
        try {
          const latestResponse = await fetch(root.dataset.endpoint, { credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { Accept: 'application/json' } });
          const latest = await latestResponse.json();
          if (!latestResponse.ok || !latest.ok) throw new Error('sync failed');
          update(latest);
          feedbackText(fields?.action === 'reset' ? 'Chat is now up to date. Review it before restarting.' : 'Chat is now up to date. Your draft is kept below; review and send again.');
        } catch (_) {
          feedbackText('Could not sync the latest conversation. Your draft is kept. Reload chat to try again.', true);
        }
        return false;
      }
      update(data);
      if(data.ok&&view==='current'){
        if(fields?.action==='message')window.hifiveMotion?.typeText([...thread.querySelectorAll('.chat-message--assistant p')].at(-1));
        else if(!welcomeTyped&&thread.querySelector('.chat-welcome h3')){welcomeTyped=true;window.hifiveMotion?.typeText(thread.querySelector('.chat-welcome h3'));}
      }
      if (!response.ok || !data.ok) {
        feedbackText(data.error || 'Could not send your request. Please try again.', true);
        return false;
      }
      feedbackText();
      return true;
    } catch (_) {
      feedbackText('Connection interrupted. Your request is kept below. Refresh chat before retrying.', true);
      return false;
    } finally {
      clearTimeout(timeout);
      setBusy(false);
    }
  };
  let panelAnimation, closing = false, motionVersion = 0, resumeTimer;
  let launcherDragging = false, resumeAfterDrag = false, suppressLauncherClickUntil = 0;
  let ball = false, launcherPosition = null, windowPosition = null;
  const layoutKey = `hifive_chat_${root.dataset.user}_layout`;
  const animate = (element, frames, options) => reduceMotion.matches || !element.animate ? null : element.animate(frames, options);
  const saveLayout = () => { try { sessionStorage.setItem(layoutKey, JSON.stringify({ ball, launcherPosition, windowPosition })); } catch (_) {} };
  const bounds = () => {
    const v = window.visualViewport;
    return { left: v?.offsetLeft || 0, top: v?.offsetTop || 0, width: v?.width || innerWidth, height: v?.height || innerHeight };
  };
  const clampPosition = (element, position) => {
    const box = bounds(), gap = 10;
    // offset sizes are not distorted by the current opening/collapse transform.
    return { x: Math.max(box.left + gap, Math.min(position.x, box.left + box.width - element.offsetWidth - gap)), y: Math.max(box.top + gap, Math.min(position.y, box.top + box.height - element.offsetHeight - gap)) };
  };
  const place = (element, position) => {
    const next = clampPosition(element, position);
    Object.assign(element.style, { position: 'fixed', left: `${next.x}px`, top: `${next.y}px`, right: 'auto', bottom: 'auto' });
    return next;
  };
  const fitPanel = () => {
    if (panel.hidden) return;
    const v = bounds(), anchor = launcher.getBoundingClientRect();
    if (windowPosition) {
      panel.style.maxHeight = `${Math.max(120, v.height - 20)}px`;
      windowPosition = place(panel, windowPosition);
    } else {
      const above = anchor.top - v.top - 22, below = v.top + v.height - anchor.bottom - 22;
      const up = above >= Math.min(360, v.height * .55) || above >= below;
      panel.style.maxHeight = `${Math.max(120, Math.min(v.height - 20, up ? above : below))}px`;
      place(panel, { x: anchor.right - panel.offsetWidth, y: up ? anchor.top - panel.offsetHeight - 12 : anchor.bottom + 12 });
    }
  };
  const cancelPanelMotion = () => { motionVersion++; panelAnimation?.cancel(); panelAnimation = null; panel.style.transformOrigin = ''; };
  const ballFrame = () => {
    const a = launcher.getBoundingClientRect();
    return { opacity: 0, transform: `translate(${a.left - parseFloat(panel.style.left)}px,${a.top - parseFloat(panel.style.top)}px) scale(${a.width / panel.offsetWidth},${a.height / panel.offsetHeight})`, borderRadius: '50%' };
  };
  const fullFrame = { opacity: 1, transform: 'translate(0,0) scale(1)', borderRadius: '22px' };
  const openPanel = ({ refresh = true, focus = true } = {}) => {
    clearTimeout(resumeTimer);resumeAfterDrag=false;cancelPanelMotion();closing = false;panel.hidden = false;panel.inert = false;fitPanel();
    panel.style.transformOrigin = '0 0';
    const version = motionVersion;
    panelAnimation = animate(panel, [ballFrame(), fullFrame], { duration: 220, easing: 'cubic-bezier(.2,.7,.2,1)' });
    panelAnimation?.finished.then(() => { if(version===motionVersion)panel.style.transformOrigin=''; },()=>{});
    launcher.setAttribute('aria-expanded', 'true');launcher.setAttribute('aria-label', 'Minimize style assistant');store(true);
    if(focus){if(!resetDialog.hidden)root.querySelector('[data-chat-reset-cancel]').focus();else if(form.hidden)close.focus();else input.focus({preventScroll:true});}
    if(refresh)request();
  };
  const shrinkPanel = (transient = false) => {
    if(panel.hidden)return;
    if(!resetDialog.hidden)closeReset(false,true);
    closeTools();cancelPanelMotion();closing=true;panel.inert=true;
    panel.style.transformOrigin='0 0';const version=motionVersion;
    panelAnimation=animate(panel,[fullFrame,ballFrame()],{duration:180,easing:'cubic-bezier(.4,0,.8,.3)',fill:'forwards'});
    const finish=()=>{if(version!==motionVersion)return;panel.hidden=true;closing=false;panel.inert=false;panelAnimation?.cancel();panelAnimation=null;panel.style.transformOrigin='';};
    if(panelAnimation)panelAnimation.finished.then(finish,()=>{});else finish();
    launcher.setAttribute('aria-expanded','false');launcher.setAttribute('aria-label','Open style assistant');
    if(!transient)store(false);
  };
  const closePanel = () => { clearTimeout(resumeTimer);resumeAfterDrag=false;shrinkPanel();launcher.focus({preventScroll:true}); };
  const setBall = () => { ball=true;root.classList.add('chat-is-ball');launcher.setAttribute('title','Style assistant · drag to move'); };
  const enableDrag = (handle, element, isLauncher) => {
    let drag=null;
    handle.addEventListener('dragstart',event=>event.preventDefault());
    handle.addEventListener('pointerdown',event=>{
      if(!event.isPrimary||event.button!==0||(!isLauncher&&event.target.closest('button,a,input,textarea,select')))return;
      event.preventDefault();
      const box=element.getBoundingClientRect();drag={id:event.pointerId,x:event.clientX,y:event.clientY,left:box.left,top:box.top,moved:false,resume:false};
      handle.setPointerCapture(event.pointerId);
    });
    handle.addEventListener('pointermove',event=>{
      if(!drag||drag.id!==event.pointerId)return;
      const dx=event.clientX-drag.x,dy=event.clientY-drag.y;
      if(!drag.moved&&Math.hypot(dx,dy)<6)return;
      event.preventDefault();
      if(!drag.moved){
        drag.moved=true;clearTimeout(resumeTimer);element.classList.add('chat-dragging');
        if(isLauncher){drag.resume=launcher.getAttribute('aria-expanded')==='true'||resumeAfterDrag;resumeAfterDrag=drag.resume;launcherDragging=true;setBall();windowPosition=null;}
        else {cancelPanelMotion();closing=false;}
      }
      if(isLauncher){
        launcherPosition=place(launcher,{x:event.clientX-27,y:event.clientY-27});
        if(drag.resume&&!closing&&!panel.hidden)shrinkPanel(true);
        else if(closing&&panelAnimation)panelAnimation.effect.setKeyframes([fullFrame,ballFrame()]);
      }else windowPosition=place(panel,{x:drag.left+dx,y:drag.top+dy});
    });
    const finish=event=>{
      if(!drag||drag.id!==event.pointerId)return;
      const current=drag;drag=null;
      if(current.moved){
        suppressLauncherClickUntil=Date.now()+400;element.classList.remove('chat-dragging');saveLayout();
        if(isLauncher){launcherDragging=false;launcher.focus({preventScroll:true});if(current.resume)resumeTimer=setTimeout(()=>openPanel({refresh:false,focus:false}),reduceMotion.matches?0:200);}
      }
      if(handle.hasPointerCapture(event.pointerId))handle.releasePointerCapture(event.pointerId);
    };
    handle.addEventListener('pointerup',finish);handle.addEventListener('pointercancel',finish);handle.addEventListener('lostpointercapture',finish);
    handle.addEventListener('keydown',event=>{
      if(event.target!==handle||!['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key))return;
      event.preventDefault();const step=event.shiftKey?20:5,box=element.getBoundingClientRect();if(isLauncher){setBall();windowPosition=null;}
      const next=place(element,{x:box.left+(event.key==='ArrowLeft'?-step:event.key==='ArrowRight'?step:0),y:box.top+(event.key==='ArrowUp'?-step:event.key==='ArrowDown'?step:0)});
      if(isLauncher){launcherPosition=next;fitPanel();}else windowPosition=next;saveLayout();
    });
  };
  const toolsButton=root.querySelector('[data-chat-tools-toggle]'),tools=root.querySelector('[data-chat-tools]');
  function closeTools(focus=false){tools.hidden=true;toolsButton.setAttribute('aria-expanded','false');if(focus)toolsButton.focus({preventScroll:true});}
  toolsButton.addEventListener('click',()=>{const open=tools.hidden;tools.hidden=!open;toolsButton.setAttribute('aria-expanded',String(open));if(open)homeButton.focus({preventScroll:true});});
  document.addEventListener('click',event=>{if(!event.target.closest('.chat-more'))closeTools();});
  tools.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();event.stopPropagation();closeTools(true);}});
  toolsButton.addEventListener('keydown',event=>{if(event.key==='Escape'&&!tools.hidden){event.preventDefault();event.stopPropagation();closeTools(true);}});
  tools.addEventListener('focusout',()=>requestAnimationFrame(()=>{if(!root.querySelector('.chat-more').contains(document.activeElement))closeTools();}));
  enableDrag(launcher,launcher,true);enableDrag(root.querySelector('[data-chat-window-handle]'),panel,false);
  homeButton.addEventListener('click',()=>{
    clearTimeout(resumeTimer);resumeAfterDrag=false;cancelPanelMotion();closing=false;closeTools();ball=false;launcherPosition=null;windowPosition=null;
    root.classList.remove('chat-is-ball');launcher.removeAttribute('style');launcher.removeAttribute('title');
    // Restore the default CSS anchor first; measure the final layout without animation transforms.
    void launcher.offsetHeight;fitPanel();saveLayout();if(!panel.hidden)close.focus({preventScroll:true});
  });
  launcher.addEventListener('click', event => { if (Date.now() < suppressLauncherClickUntil) { event.preventDefault(); return; } panel.hidden || closing ? openPanel() : closePanel(); });
  close.addEventListener('click', closePanel);
  document.addEventListener('keydown', event => { if (event.key === 'Escape' && !panel.hidden && resetDialog.hidden) { event.preventDefault(); closePanel(); } });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (busy || view !== 'current' || Date.now() < cooldownUntil || !form.reportValidity()) return;
    const message = input.value.trim();
    if (!message) return;
    if (!pending || pending.message !== message) {
      pending = { message, request_id: globalThis.crypto?.randomUUID?.() || `chat-${Date.now()}-${Math.random().toString(36).slice(2)}` };
    }
    const submitted = message;
    if (await request({ action: 'message', ...pending })) {
      if (input.value.trim() === submitted) input.value = '';
      pending = null;
      if (!panel.hidden) input.focus({ preventScroll: true });
    }
  });
  input.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); if (!busy && Date.now() >= cooldownUntil) form.requestSubmit(); }
  });
  let resetAnimation;const backgroundInert=new Map();
  const closeReset=async(focus=true,instant=false)=>{
    resetAnimation?.cancel();
    if(!instant&&!reduceMotion.matches){resetAnimation=resetDialog.animate([{opacity:1},{opacity:0}],{duration:150,easing:'ease-in'});try{await resetAnimation.finished;}catch(_){}}
    resetDialog.hidden=true;for(const [element,value] of backgroundInert)element.inert=value;backgroundInert.clear();
    if(focus&&!panel.hidden)reset.focus({preventScroll:true});
  };
  const dismissReset=()=>{if(!busy)closeReset();};
  reset.addEventListener('click',()=>{
    if(busy||!resetDialog.hidden)return;closeTools();
    root.querySelector('[data-chat-reset-description]').textContent=historyAvailable?'Your current conversation will be saved in account history. Start a new chat and clear your styling preferences?':'Account history is unavailable. Restarting will clear this session conversation. Continue?';
    for(const element of panel.children)if(element!==resetDialog){backgroundInert.set(element,element.inert);element.inert=true;}
    resetDialog.hidden=false;resetAnimation=animate(resetDialog,[{opacity:0},{opacity:1}],{duration:180,easing:'ease-out'});root.querySelector('[data-chat-reset-cancel]').focus();
  });
  root.querySelector('[data-chat-reset-cancel]').addEventListener('click',dismissReset);
  resetDialog.addEventListener('keydown',event=>{
    if(event.key==='Escape'){event.preventDefault();event.stopPropagation();dismissReset();}
    if(event.key==='Tab'){const buttons=[...resetDialog.querySelectorAll('button:not(:disabled)')];if(!buttons.length){event.preventDefault();return;}const index=buttons.indexOf(document.activeElement);event.preventDefault();buttons[(index+(event.shiftKey?-1:1)+buttons.length)%buttons.length].focus();}
  });
  resetConfirm.addEventListener('click',async()=>{
    if(busy)return;const previousDraft=input.value;
    if(await request({action:'reset',confirm_reset:'1'})){
      if(input.value===previousDraft)input.value='';pending=null;await closeReset(false);if(!panel.hidden)input.focus({preventScroll:true});
    }else await closeReset();
  });
  historyButton.addEventListener('click', () => { if (!busy) request(null, 'history=1'); });
  thread.addEventListener('click', event => {
    if (busy) return;
    const page = event.target.closest('[data-chat-history-page]');
    if (page) { request(null, 'history=1&history_page=' + encodeURIComponent(page.dataset.chatHistoryPage)); return; }
    const entry = event.target.closest('[data-chat-history-id]');
    if (entry) request(null, 'conversation=' + encodeURIComponent(entry.dataset.chatHistoryId));
    else if (event.target.closest('[data-chat-current]')) request();
  });
  retry.addEventListener('click', () => request());
  thread.addEventListener('click', event => {
    const example = event.target.closest('[data-chat-example]');
    if (!example || busy || Date.now() < cooldownUntil) return;
    input.value = example.dataset.chatExample;
    input.focus({ preventScroll: true });
    form.requestSubmit();
  });
  const fitViewport = () => {
    const viewport = window.visualViewport;
    root.style.setProperty('--chat-vh', `${viewport?.height || innerHeight}px`);
    root.style.setProperty('--chat-keyboard', `${viewport ? Math.max(0, innerHeight - viewport.height - viewport.offsetTop) : 0}px`);
    if (launcherPosition) launcherPosition = place(launcher, launcherPosition);
    if(!launcherDragging&&!closing)fitPanel();
  };
  window.visualViewport?.addEventListener('resize', fitViewport);
  window.visualViewport?.addEventListener('scroll', fitViewport);
  window.addEventListener('resize', fitViewport);
  const syncOnReturn = () => { if (!document.hidden && !panel.hidden && !busy && view === 'current' && Date.now() - lastSyncedAt > 1500) request(); };
  window.addEventListener('focus', syncOnReturn);
  document.addEventListener('visibilitychange', syncOnReturn);
  fitViewport();
  try { const saved = JSON.parse(sessionStorage.getItem(layoutKey) || 'null'); if (saved?.ball && Number.isFinite(saved.launcherPosition?.x) && Number.isFinite(saved.launcherPosition?.y)) { setBall(); launcherPosition = place(launcher, saved.launcherPosition); } if (Number.isFinite(saved?.windowPosition?.x) && Number.isFinite(saved?.windowPosition?.y)) windowPosition = saved.windowPosition; } catch (_) {}
  let restored = false;
  try { restored = sessionStorage.getItem(storageKey) === '1'; } catch (_) {}
  const url = new URL(location.href);
  if (url.searchParams.get('chat') === 'open') {
    restored = true; url.searchParams.delete('chat'); history.replaceState(null, '', url);
  }
  if (restored) openPanel();
})();
