(() => {
let ac;
const nada = (f, mulai, lama, vol) => {
  ac ||= new (window.AudioContext || window.webkitAudioContext)(); ac.resume();
  const o = ac.createOscillator(), g = ac.createGain(), t = ac.currentTime + mulai;
  o.frequency.value = f; g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(0.001, t + lama);
  o.connect(g).connect(ac.destination); o.start(t); o.stop(t + lama);
};
document.addEventListener('pointerdown', e => e.target.closest('button,a,input,select,label,summary,.card,.widget') && nada(620, 0, 0.07, 0.12), true);
const dering = () => { [0, 0.45].forEach(t => { nada(880, t, 0.35, 0.25); nada(1109, t, 0.35, 0.18); }); navigator.vibrate?.([300, 150, 300]); };

const base = document.querySelector('.menubar').dataset.base, telp = document.getElementById('telp');
const pop = document.createElement('dialog');
pop.innerHTML = '<h3></h3><p>Panggilan suara masuk</p><div class="row"><button type="button" class="tolak">Tolak</button><button type="button" class="angkat">Angkat</button></div>';
document.body.append(pop);
let c, abaikan;
pop.querySelector('.angkat').onclick = () => { pop.close(); if (telp && telp.dataset.url.endsWith('/' + c.id)) telp.click(); else location.href = base + 'chat/' + c.id + '?angkat=1'; };
pop.querySelector('.tolak').onclick = () => { abaikan = c.id; pop.close(); window.calling = false; fetch(base + 'call/' + c.id, { method: 'POST', headers: { 'X-CSRF-TOKEN': c.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: new URLSearchParams({ type: 'end' }) }); };
pop.oncancel = e => e.preventDefault();

const cek = async () => {
  try {
    const r = await (await fetch(base + 'panggilan')).json();
    if (!r.id) { abaikan = null; if (pop.open) { pop.close(); window.calling = false; } return; }
    if (r.id === abaikan || telp?.textContent === 'Tersambung') return;
    // Sudah menekan Angkat dari halaman lain
    if (telp && new URLSearchParams(location.search).has('angkat')) { if (telp.textContent === 'Angkat telepon') { history.replaceState(null, '', location.pathname); telp.click(); } return; }
    c = r; window.calling = true;
    pop.querySelector('h3').textContent = r.nama;
    if (!pop.open) pop.showModal();
  } catch {}
};
if (document.querySelector('.menubar a[href$="pesanan"], .dock a[href$="pesanan"]')) { cek(); setInterval(cek, 2500); }
setInterval(() => { if (pop.open || telp?.textContent === 'Memanggil...') dering(); }, 1800);
})();
