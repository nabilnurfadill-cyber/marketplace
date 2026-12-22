// Bingkai luar: musik tetap hidup saat pindah halaman
if (window === top) {
  window.stop();
  document.documentElement.innerHTML = '<head><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nabil Dimension</title><style>body{margin:0;background:#f3f7f2;font:600 13px -apple-system,Inter,sans-serif;display:flex;flex-direction:column;height:100dvh}button{margin:6px auto;background:#000;color:#fff;border:0;border-radius:22px;height:32px;min-width:130px;transition:min-width .4s cubic-bezier(.3,1.6,.5,1);font:inherit;cursor:pointer}button.on{min-width:250px}i{display:inline-block;width:3px;height:6px;margin:0 1px;background:#30d158}.on i{animation:e .6s infinite alternate}i:nth-child(2){animation-delay:.2s}i:nth-child(3){animation-delay:.4s}@keyframes e{to{height:16px}}iframe{flex:1;border:0;width:100%}</style></head><body><button><i></i><i></i><i></i> <span>Musik mati</span></button><iframe allow="microphone"></iframe></body>';
  document.querySelector('iframe').src = location.href;
  const b = document.querySelector('button'), nada = [523,659,784,659,587,740,880,740,440,523,659,523,494,587,784,587];
  let ac, timer, n = 0;
  b.onclick = () => {
    if (timer) { clearInterval(timer); timer = null; }
    else {
      ac = ac || new AudioContext(); ac.resume();
      timer = setInterval(() => {
        const o = ac.createOscillator(), g = ac.createGain(), t = ac.currentTime;
        o.type = 'triangle'; o.frequency.value = nada[n++ % 16];
        g.gain.setValueAtTime(.05, t); g.gain.exponentialRampToValueAtTime(.001, t + .3);
        o.connect(g).connect(ac.destination); o.start(t); o.stop(t + .3);
      }, 280);
    }
    b.classList.toggle('on', !!timer); b.querySelector('span').textContent = timer ? 'Musik Nabil diputar' : 'Musik mati';
  };
  // Notifikasi realtime (cek tiap 3 detik)
  let since = Date.now() / 1000;
  const kotak = document.createElement('div');
  kotak.style.cssText = 'position:fixed;top:52px;right:12px;z-index:9;display:grid;gap:8px;width:min(320px,90vw)';
  document.body.append(kotak);
  setInterval(async () => {
    try {
      const r = await (await fetch('/notif?since=' + since, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
      r.list.forEach(x => {
        since = Math.max(since, x.id);
        const t = document.createElement('div');
        t.style.cssText = 'background:#fff;border-left:4px solid #1f6b3a;border-radius:12px;padding:12px 14px;box-shadow:0 10px 30px #0003';
        t.textContent = x.text; kotak.append(t); setTimeout(() => t.remove(), 6000);
      });
    } catch (e) {}
  }, 3000);
}
