(() => {
  'use strict';
  function init() {
    const root = document.getElementById('v15-checker');
    if (!root || root.dataset.mobileV22) return;
    root.dataset.mobileV22 = '1';
    const $ = id => document.getElementById(id);
    const cameraPanel = $('v16-confirm'), manual = $('v15-manual-modal'), ns = $('v15-non-system-modal');
    const cameraSection = cameraPanel.closest('.v16-camera-panel');
    const code = $('v15-code'), search = $('v15-lookup-form');
    let codeScroll = null;
    code.addEventListener('pointerdown',()=>{codeScroll=window.scrollY;});
    search.addEventListener('submit',()=>{if(codeScroll===null)codeScroll=window.scrollY;},true);
    const controls = [];
    const keypad = document.createElement('div');
    keypad.className = 'checker-keypad-overlay'; keypad.hidden = true;
    keypad.innerHTML = `<section class="checker-keypad" role="dialog" aria-modal="true" aria-labelledby="checker-key-title">
      <header><strong id="checker-key-title">Input Qty</strong><button type="button" data-key="cancel" aria-label="Batal input">×</button></header>
      <output class="checker-key-value" aria-live="polite">0</output><p class="checker-key-message" aria-live="polite"></p>
      <div class="checker-key-grid">${['1','2','3','4','5','6','7','8','9','.','0','⌫'].map(k => `<button type="button" data-key="${k}" ${k==='⌫'?'aria-label="Hapus digit"':''}>${k}</button>`).join('')}</div>
      <div class="checker-key-actions"><button type="button" data-key="reset">Kosongkan</button><button type="button" data-key="done" class="checker-primary">Selesai</button></div></section>`;
    document.body.append(keypad);
    const output = keypad.querySelector('output'), message = keypad.querySelector('.checker-key-message');
    const done = keypad.querySelector('[data-key=done]');
    let active = null, draft = '', replace = true, lastFocus = null;
    const validNumber = (field, v) => {
      if (!/^\d+(?:\.\d{1,4})?$/.test(v)) return false;
      const n = Number(v), min = Number(field.min || 0), max = Number(field.max || 999999999);
      return Number.isFinite(n) && n >= min && n <= max;
    };
    const apply = (field, v) => {
      if (field.disabled) return;
      field.value = v; field.dispatchEvent(new Event('input',{bubbles:true})); field.dispatchEvent(new Event('change',{bubbles:true}));
      update();
    };
    function displayDraft() {
      output.textContent = draft || '—';
      done.disabled = !active || !validNumber(active.field,draft);
      message.textContent = draft && done.disabled ? 'Gunakan jumlah yang valid (maks. 4 desimal).' : '';
    }
    function openKeypad(control) {
      if (control.field.disabled || control.locked()) return;
      document.activeElement?.blur(); lastFocus = control.display;
      active = control; draft = control.field.value; replace = true;
      $('checker-key-title').textContent = control.field.dataset.checkerQty;
      keypad.hidden = false; document.body.classList.add('checker-keypad-open'); displayDraft();
      keypad.querySelector('[data-key="cancel"]').focus({preventScroll:true});
    }
    function closeKeypad(restore = true) {
      keypad.hidden = true; document.body.classList.remove('checker-keypad-open'); active = null;
      if (restore && lastFocus && !lastFocus.disabled && lastFocus.getClientRects().length) lastFocus.focus({preventScroll:true});
      lastFocus = null;
    }
    function key(k) {
      if (!active) return;
      if (k==='cancel') return closeKeypad();
      if (k==='done') { if (!done.disabled && !active.locked()) { apply(active.field,draft); closeKeypad(); } return; }
      if (k==='reset') { draft=''; replace=false; }
      else if (k==='⌫') { draft=draft.slice(0,-1); replace=false; }
      else if (k==='.') { if (replace) draft='0.'; else if (!draft.includes('.')) draft=(draft||'0')+'.'; replace=false; }
      else if (/^\d$/.test(k)) {
        const next = replace || draft==='0' ? k : draft+k;
        if (next.length<=14 && Number(next)<=Number(active.field.max||999999999) && (next.split('.')[1]||'').length<=4) { draft=next; replace=false; }
      }
      displayDraft();
    }
    keypad.addEventListener('click', e => { const button=e.target.closest('[data-key]'); if(button&&!button.disabled) key(button.dataset.key); });
    document.addEventListener('keydown', e => {
      if (!active) return;
      if (e.key==='Escape') {e.preventDefault();e.stopImmediatePropagation();key('cancel');}
      else if(e.key==='Enter' && e.target.tagName!=='BUTTON') {e.preventDefault();key('done');}
      else if (/^[0-9.]$/.test(e.key)||e.key==='Backspace'||e.key===',') {e.preventDefault();key(e.key==='Backspace'?'⌫':e.key===','?'.':e.key);}
      else if(e.key==='Tab') {const nodes=[...keypad.querySelectorAll('button:not(:disabled)')];if(e.shiftKey&&document.activeElement===nodes[0]){e.preventDefault();nodes.at(-1).focus();}else if(!e.shiftKey&&document.activeElement===nodes.at(-1)){e.preventDefault();nodes[0].focus();}}
    },true);
    function enhance(field) {
      if (!field || field.dataset.enhanced) return;
      field.dataset.enhanced='1';
      const wrapper=document.createElement('div'); wrapper.className='checker-qty-control';
      wrapper.innerHTML=`<div class="checker-qty-row"><button type="button" data-delta="-1" aria-label="Kurangi 1">−</button><button type="button" class="checker-qty-display" aria-label="Edit ${field.dataset.checkerQty}"><strong>—</strong><small>Ketuk untuk edit</small></button><button type="button" data-delta="1" class="checker-primary" aria-label="Tambah 1">+</button></div><div class="checker-qty-shortcuts">${[5,10,50].map(n=>`<button type="button" data-delta="${n}">+${n}</button>`).join('')}</div>`;
      // Keep the original number input for existing validation, value reads and requests.
      // A hidden, non-readonly input retains HTML min/max/step validity.
      field.classList.add('checker-qty-native'); field.tabIndex=-1; field.setAttribute('aria-hidden','true'); field.setAttribute('inputmode','none');
      const label=field.closest('label');
      if(label){label.after(wrapper);label.addEventListener('click',e=>{if(e.target===label||e.target===field){e.preventDefault();openKeypad(control);}});}
      else {field.after(wrapper);const explicit=document.querySelector('label[for="'+field.id+'"]');explicit?.addEventListener('click',e=>{e.preventDefault();openKeypad(control);});}
      const display=wrapper.querySelector('.checker-qty-display');
      const locked=()=> field.disabled || (field.closest('#v15-manual-modal') && root.dataset.manualSaving==='1') || (field.closest('#v15-non-system-modal') && root.dataset.nsSaving==='1') || (field.closest('#manual-photo-count-form') && field.form.querySelector('[type=submit]').disabled);
      const control={field,wrapper,display,locked};controls.push(control);
      display.addEventListener('click',()=>openKeypad(control));
      wrapper.querySelectorAll('[data-delta]').forEach(b=>b.addEventListener('click',()=>{
        if(locked())return;
        const value=Number(field.value||0),delta=Number(b.dataset.delta),max=Number(field.max||999999999),min=Number(field.min||0);
        if(delta<0&&value<=min)return;
        const result=Math.round((value+delta)*10000)/10000;
        if(result<min)return; // do not invent a fractional quantity when decrementing past zero
        if(result<=max)apply(field,String(result));
      }));
      field.addEventListener('input',update);
      field.addEventListener('invalid',e=>{if(!field.getClientRects().length){e.preventDefault();if(!active)openKeypad(control);}});
      field.form?.addEventListener('reset',()=>setTimeout(update,0));
    }
    function update() {
      controls.forEach(c=>{
        const {field,wrapper,display,locked}=c;
        const shown=field.value||'—', disabled=!!locked();
        if(display.querySelector('strong').textContent!==shown)display.querySelector('strong').textContent=shown;
        wrapper.querySelectorAll('button').forEach(b=>{const delta=Number(b.dataset.delta||0);const next=disabled||(delta<0&&Number(field.value||0)+delta<Number(field.min||0))||(delta>0&&Number(field.value||0)+delta>Number(field.max||999999999));if(b.disabled!==next)b.disabled=next;});
      });
      if(active && (active.locked()||!active.wrapper.getClientRects().length))closeKeypad(false);
    }
    document.querySelectorAll('[data-checker-qty]').forEach(enhance);
    const legacyQty=document.querySelector('#manual-photo-count-form [name=qty]');
    if(legacyQty){legacyQty.dataset.checkerQty='Qty Fisik';enhance(legacyQty);}
    let cameraOpen=false, lastScroll=0, manualOpen=false, nsOpen=false;
    function syncPanels() {
      const c=!cameraPanel.hidden,m=!manual.hidden,n=!ns.hidden;
      if(c&&!cameraOpen){lastScroll=window.scrollY;document.activeElement?.blur();}
      if(c!==cameraOpen){cameraSection.classList.toggle('checker-confirming',c);document.body.classList.toggle('checker-camera-open',c);if(!c)requestAnimationFrame(()=>window.scrollTo(0,lastScroll));}
      if(m&&!manualOpen){document.activeElement?.blur();manual.querySelector('.v15-dialog').scrollTop=0;}
      if(!m&&manualOpen&&codeScroll!==null){const restore=codeScroll;codeScroll=null;requestAnimationFrame(()=>window.scrollTo(0,restore));}
      if(n&&!nsOpen){document.activeElement?.blur();ns.querySelector('.v15-dialog').scrollTop=0;}
      cameraOpen=c;manualOpen=m;nsOpen=n;
      const locked=c||m||n||root.dataset.manualLookup==='1'||root.dataset.cameraBusy==='1'||root.dataset.legacySaving==='1';
      root.querySelectorAll('.change-location input,.change-location button').forEach(el=>{el.disabled=locked;});
      root.querySelectorAll('.scan-history-link').forEach(a=>{a.setAttribute('aria-disabled',String(locked));});
      update();
    }
    const observer=new MutationObserver(syncPanels);
    [cameraPanel,manual,ns].forEach(el=>observer.observe(el,{attributes:true,attributeFilter:['hidden','disabled'],subtree:true,childList:true,characterData:true}));
    observer.observe(root,{attributes:true,attributeFilter:['data-manual-lookup','data-camera-busy','data-manual-saving','data-ns-saving','data-legacy-saving']});
    // Observe only legacy save button, not custom keypad buttons (avoids feedback loops).
    if(legacyQty){observer.observe(legacyQty.form.querySelector('[type=submit]'),{attributes:true,attributeFilter:['disabled']});}
    root.addEventListener('click',e=>{if(e.target.closest('.scan-history-link[aria-disabled=true]'))e.preventDefault();});
    // Counter updates occur only after a successful server response from existing scan handlers.
    window.addEventListener('checker:scan-saved', e=>{
      const d=e.detail||{};
      for(const id of ['checker-rack-count','checker-cycle-count']){const el=$(id);if(el)el.textContent=String(Number(el.textContent||0)+1);}
      $('checker-last-item').textContent=[d.item_code,d.item_name].filter(Boolean).join(' · ')||'Barang tersimpan';
      $('checker-last-detail').textContent=[d.qty==null?'':String(d.qty)+(d.uom_code?' '+d.uom_code:''),root.querySelector('.location-chip strong')?.textContent,new Date().toLocaleTimeString('id-ID')].filter(Boolean).join(' · ');
    });
    syncPanels();
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
