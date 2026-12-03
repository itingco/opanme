(() => {
  'use strict';
  // One shared audio context, unlocked by a real user gesture on mobile.
  let context = null, active = [], lastError = -Infinity, serial = 0;
  const patterns = {
    found: [[1046.5, 0, .11]],
    error: [[330, 0, .19], [220, .23, .25]],
    saved: [[523.25, 0, .10], [659.25, .12, .10], [1046.5, .24, .20]],
  };
  function unlock() {
    try {
      const Audio = window.AudioContext || window.webkitAudioContext;
      if (!Audio) return null;
      if (!context || context.state === 'closed') context = new Audio();
      if (context.state !== 'running') context.resume().catch(() => {});
      return context;
    } catch (_) { return null; }
  }
  function play(kind) {
    if (!Object.prototype.hasOwnProperty.call(patterns, kind)) return;
    // Native validation can report several invalid fields in one click.
    const now = performance.now();
    if (kind === 'error' && now - lastError < 450) return;
    if (kind === 'error') lastError = now;
    const token = ++serial;
    const ctx = unlock();
    try { navigator.vibrate?.(kind === 'error' ? [140,60,140] : kind === 'saved' ? [60,35,60] : 35); } catch (_) {}
    if (!ctx) return;
    const render = () => {
      if (token !== serial || ctx.state !== 'running') return;
      active.forEach(node => { try { node.stop(); } catch (_) {} }); active = [];
      const start = ctx.currentTime + .015;
      patterns[kind].forEach(([hz, offset, duration]) => {
        const oscillator = ctx.createOscillator(), gain = ctx.createGain(), t = start + offset;
        oscillator.type = kind === 'error' ? 'triangle' : 'sine';
        oscillator.frequency.value = hz;
        gain.gain.setValueAtTime(.0001, t);
        gain.gain.exponentialRampToValueAtTime(.24, t + .012);
        gain.gain.exponentialRampToValueAtTime(.0001, t + duration);
        oscillator.connect(gain).connect(ctx.destination);
        active.push(oscillator);
        oscillator.onended = () => { oscillator.disconnect(); gain.disconnect(); active = active.filter(n => n !== oscillator); };
        oscillator.start(t); oscillator.stop(t + duration + .01);
      });
    };
    try {
      if (ctx.state === 'running') render();
      else ctx.resume().then(() => { try { render(); } catch (_) {} }).catch(() => {});
    } catch (_) { /* No sound support must never block the scan. */ }
  }
  window.CheckerSounds = { play, unlock };
  ['pointerdown','touchend','click','keydown'].forEach(type => document.addEventListener(type, unlock, {capture:true, passive:true}));
  // Native form validation, including missing item code, Qty and required fields.
  document.addEventListener('invalid', e => {
    if (e.target.closest('#v15-checker,#v15-manual-modal,#v15-non-system-modal')) play('error');
  }, true);
})();
