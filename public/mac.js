(() => {
const $ = (s, e = document) => e.querySelector(s), all = s => [...document.querySelectorAll(s)];
const mk = (t, p = {}) => Object.assign(document.createElement(t), p);
const get = k => { try { return JSON.parse(localStorage.getItem(k)); } catch { return null; } };
const set = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} };
const root = document.documentElement, bar = $('.menubar');
root.classList.toggle('dark', !!get('dark'));
const tema = mk('button', { type: 'button', textContent: 'Mode gelap' });
tema.onclick = () => set('dark', root.classList.toggle('dark'));
const spot = mk('dialog', { id: 'spot' }), q = mk('input', { placeholder: 'Cari layanan' }), hasil = mk('div');
spot.append(q, hasil); document.body.append(spot);
const base = bar.dataset.base;
const menu = { Menu: 'menu', 'Ojek motor dan mobil': 'ojek', 'Bayar listrik': 'bayar/listrik', Pulsa: 'bayar/pulsa', Transfer: 'bayar/transfer', 'Top up saldo': 'topup', Pesanan: 'pesanan', Tiket: 'tiket', Riwayat: 'riwayat', 'Alat dan meter listrik': 'alat' };
const cari = () => hasil.replaceChildren(...Object.entries(menu).filter(([n]) => n.toLowerCase().includes(q.value.toLowerCase())).map(([n, u]) => mk('a', { href: base + u, textContent: n })));
const buka = () => { q.value = ''; cari(); spot.open || spot.showModal(); };
q.oninput = cari; q.onkeydown = e => e.key === 'Enter' && $('a', hasil)?.click();
spot.onclick = e => e.target === spot && spot.close();
document.addEventListener('keydown', e => { if ((e.metaKey || e.ctrlKey) && e.key === 'k') { e.preventDefault(); buka(); } });
const lup = mk('button', { type: 'button', textContent: 'Cari' }); lup.onclick = buka;
bar.append(lup, tema);

all('[data-salin]').forEach(b => b.onclick = () => navigator.clipboard?.writeText(b.dataset.salin).then(() => b.textContent = 'Tersalin'));
const p = $('#patungan');
if (p) p.oninput = () => { const [t, n] = all('#patungan input').map(i => +i.value); $('output', p).textContent = t > 0 && n >= 1 ? 'Per orang Rp' + Math.ceil(t / Math.floor(n)).toLocaleString('id-ID') : ''; };

// Menu: favorit dan urutkan harga
const grid = $('#menu .grid');
if (grid) {
  const cards = [...grid.children], fav = new Set(get('fav') || []);
  const urut = mk('select'); ['Urutan awal', 'Termurah', 'Termahal', 'Favorit saja'].forEach(t => urut.add(new Option(t)));
  grid.before(urut);
  const harga = c => +$('p b', c).textContent.replace(/\D/g, '');
  const tampil = () => {
    const s = urut.selectedIndex;
    const list = [...cards]; if (s === 1 || s === 2) list.sort((a, b) => (harga(a) - harga(b)) * (s === 1 ? 1 : -1));
    list.forEach(c => { c.hidden = s === 3 && !fav.has($('h3', c).dataset.n); grid.append(c); });
  };
  cards.forEach(c => {
    const h = $('h3', c), n = h.textContent; h.dataset.n = n;
    const b = mk('button', { type: 'button', className: 'fav alt' });
    const gambar = () => b.textContent = fav.has(n) ? '♥' : '♡';
    b.setAttribute('aria-label', 'Favorit ' + n);
    b.onclick = e => { e.stopPropagation(); fav.has(n) ? fav.delete(n) : fav.add(n); set('fav', [...fav]); gambar(); tampil(); };
    gambar(); h.append(b);
  });
  urut.onchange = tampil;
}

// Ojek: motor dan mobil terpisah
const sel = $('#jenis'), box = $('#armada');
if (sel && box) {
  sel.hidden = true;
  const drivers = JSON.parse(box.dataset.drivers);
  const pilih = v => {
    sel.value = v; sel.dispatchEvent(new Event('change'));
    all('#armada section').forEach(s => s.classList.toggle('on', v.startsWith(s.dataset.a)));
    all('#armada button').forEach(b => b.setAttribute('aria-pressed', b.value === v));
  };
  ['Motor', 'Mobil'].forEach(a => {
    const s = mk('section'), ul = mk('ul'), list = drivers.filter(d => d.armada === a);
    s.dataset.a = a; s.append(mk('h3', { textContent: a }));
    [...sel.options].filter(o => o.value.startsWith(a)).forEach(o => { const b = mk('button', { type: 'button', value: o.value, textContent: o.text }); b.onclick = () => pilih(o.value); s.append(b); });
    list.forEach(d => ul.append(mk('li', { textContent: d.name + ', ' + d.plat })));
    s.append(mk('small', { textContent: list.length + ' driver terdaftar' }), ul); box.append(s);
  });
  pilih(sel.value);
}
})();
// Widget jam dan tanggal
(() => {
  const j = document.querySelectorAll('.jam i'), t = document.querySelector('.tgl');
  if (!t) return;
  const tik = () => {
    const d = new Date(), s = d.getSeconds(), m = d.getMinutes();
    [d.getHours() % 12 * 30 + m / 2, m * 6, s * 6].forEach((r, i) => j[i].style.transform = `rotate(${r}deg)`);
    t.textContent = d.getDate();
    document.querySelector('.hari').textContent = d.toLocaleDateString('id-ID', { weekday: 'long' });
    document.querySelector('.bulan').textContent = d.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
  };
  tik(); setInterval(tik, 1000);
})();
