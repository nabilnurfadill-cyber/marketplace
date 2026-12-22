// Popup PIN (3 angka)
const dlg = document.createElement('dialog');
dlg.innerHTML = '<h3>Masukkan PIN Nabil Pay</h3><div class="dots"></div><div class="pad">' + [1,2,3,4,5,6,7,8,9,'Batal',0,'Hapus'].map(k => `<button type="button">${k}</button>`).join('') + '</div><p>PIN demo: 123</p>';
document.body.append(dlg);
let pin = '', form, sub;
const dots = () => dlg.querySelector('.dots').textContent = '●'.repeat(pin.length) + '○'.repeat(3 - pin.length);
const press = k => {
  if (k === 'Batal') return dlg.close();
  if (k === 'Hapus') pin = pin.slice(0, -1); else if (pin.length < 3) pin += k;
  dots();
  if (pin.length === 3) setTimeout(() => { if (!dlg.open) return; form.elements.pin.value = pin; dlg.close(); form.dataset.ok = 1; form.requestSubmit(sub); }, 200);
};
dlg.onclick = e => e.target.matches('.pad button') && press(e.target.textContent);
dlg.onkeydown = e => { if (/^\d$/.test(e.key)) press(e.key); if (e.key === 'Backspace') press('Hapus'); };
document.querySelectorAll('input[name=pin]').forEach(i => { i.type = 'hidden'; i.required = false; });
document.addEventListener('submit', e => {
  const f = e.target;
  if (!f.elements.pin || f.dataset.ok || f.querySelector('input[name=pay]:checked')?.value === 'cod' || e.submitter?.formNoValidate) return;
  e.preventDefault(); form = f; sub = e.submitter; pin = ''; dots(); dlg.showModal();
});
// Animasi masuk/keluar saat digulir, klik untuk membesar
const io = new IntersectionObserver(a => a.forEach(x => { x.target.classList.toggle('seen', x.isIntersecting); if (/^H[123]$/.test(x.target.tagName)) Object.assign(x.target.style, { opacity: +x.isIntersecting, translate: x.isIntersecting ? '0' : '0 24px' }); }));
document.querySelectorAll('.reveal').forEach(x => io.observe(x));
document.querySelectorAll('.zoom').forEach(x => x.addEventListener('click', e => { if (!e.target.closest('button,input,select,form')) x.classList.toggle('big'); }));
// Masuk sekali klik
document.querySelectorAll('[data-login]').forEach(b => b.onclick = () => {
  document.getElementById('e').value = b.dataset.login;
  document.getElementById('p').value = 'password123';
  document.getElementById('e').form.requestSubmit();
});
// Ikon garis
const ic = { tiket: 'M3 7h18v3a2 2 0 000 4v3H3v-3a2 2 0 000-4z', donasi: 'M12 20C-4 9 6-1 12 7c6-8 16 2 0 13z', promo: 'M3 12l9-9h8v8l-9 9zM16 8h.01', riwayat: 'M12 7v5l3 2M21 12a9 9 0 11-18 0 9 9 0 0118 0', profil: 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c1-8 15-8 16 0', admin: 'M12 3l8 3v6c0 5-4 8-8 9-4-1-8-4-8-9V6z', menu: 'M5 3v8a3 3 0 006 0V3M8 3v18M18 3c-3 2-3 9 0 10v8', voucher: 'M6 8h12a4 4 0 014 4v3a3 3 0 01-5 1H7a3 3 0 01-5-1v-3a4 4 0 014-4zM7 11v4M5 13h4M16 13h.01', '': 'M3 11l9-8 9 8M5 10v10h14V10', ojek: 'M5 19a3 3 0 100-6 3 3 0 000 6zM19 19a3 3 0 100-6 3 3 0 000 6zM5 16l4-7h5l5 7M14 9l-1-4h3', topup: 'M3 7h18v12H3zM16 13h2M3 7l12-3v3', listrik: 'M13 2L4 14h7l-1 8 9-12h-7z', pulsa: 'M7 2h10v20H7zM11 18h2', paket: 'M4 18v-3M10 18v-7M16 18V7M21 18V3', transfer: 'M4 8h15l-4-4M20 16H5l4 4', game: 'M4 9h16v12H4zM3 9h18M12 9v12M12 9C8 9 6 3 12 6c6-3 4 3 0 3', checkout: 'M3 4h3l2 11h11l2-8H7M10 20h.01M18 20h.01', pesanan: 'M6 3h12v18H6zM9 8h6M9 12h6M9 16h4', toko: 'M4 10v10h16V10M3 10l2-6h14l2 6z', login: 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c1-8 15-8 16 0' };
const icon = k => `<svg class="ic" viewBox="0 0 24 24"><path d="${ic[k] || ic['']}"/></svg>`;
document.querySelectorAll('[data-ic]').forEach(e => e.innerHTML = icon(e.dataset.ic.split('/').pop()));
document.querySelectorAll('nav>a:not(.brand)').forEach(a => a.insertAdjacentHTML('afterbegin', icon(new URL(a.href).pathname.split('/').pop())));
// Jendela ala Mac
document.querySelectorAll('main').forEach(m => {
  m.insertAdjacentHTML('afterbegin', '<div class="bar"><button type="button" aria-label="Tutup"></button><button type="button" aria-label="Kecilkan"></button><button type="button" aria-label="Perbesar"></button></div>');
  const [x, min, max] = m.querySelector('.bar').children;
  x.onclick = () => location.href = document.querySelector('.brand').href;
  min.onclick = () => m.classList.toggle('min');
  max.onclick = () => m.classList.toggle('max');
});
// Nominal cepat dan konfirmasi (dijalankan sebelum popup PIN)
document.querySelectorAll('[data-n]').forEach(b => b.onclick = () => { b.form.elements.nominal.value = b.dataset.n; [...b.parentNode.children].forEach(x => x.classList.toggle('on', x === b)); });
document.addEventListener('submit', e => {
  const f = e.target, nama = f.dataset.konfirmasi;
  if (!nama || f.dataset.ok || f.dataset.yakin) return;
  e.preventDefault(); e.stopImmediatePropagation();
  const d = document.createElement('dialog');
  d.innerHTML = '<b>Konfirmasi</b><p></p><div class="row"><button type="button" class="alt">Batal</button><button type="button">Oke</button></div>';
  d.querySelector('p').textContent = `Kirim Rp${(+f.elements.nominal.value).toLocaleString('id-ID')} ke ${nama}?`;
  const [batal, oke] = d.querySelectorAll('button');
  batal.onclick = () => d.close();
  oke.onclick = () => { d.close(); f.dataset.yakin = 1; f.requestSubmit(); delete f.dataset.yakin; };
  d.onclose = () => d.remove();
  document.body.append(d); d.showModal();
}, true);
// Chat: segarkan otomatis kalau tidak sedang mengetik
const chat = document.querySelector('input[name=text]');
if (chat) setInterval(() => { if (!window.calling && !chat.value && !chat.form.gambar.files.length && document.activeElement !== chat) location.reload(); }, 5000);

// Semua daftar turun diganti kotak pilihan
document.querySelectorAll('select:not(#jenis)').forEach(s => {
  const box = document.createElement('div');
  box.className = 'pilih';
  [...s.options].forEach((o, i) => {
    const b = document.createElement('button');
    b.type = 'button'; b.textContent = o.text; b.className = i === s.selectedIndex ? 'on' : '';
    b.onclick = e => {
      e.preventDefault(); s.selectedIndex = i;
      [...box.children].forEach(x => x.classList.toggle('on', x === b));
      s.dispatchEvent(new Event('change'));
    };
    box.append(b);
  });
  s.hidden = true;
  const label = s.closest('label');
  if (label) label.after(box); else s.after(box);
});

const ch = document.querySelector('.chat'); if (ch) ch.scrollTop = ch.scrollHeight;
