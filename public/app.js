// QR dan nomor VA hanya tampil sesuai metode yang dipilih
document.querySelectorAll('input[name=pay]').forEach(r => r.onchange = () => {
  document.querySelectorAll('[data-pay]').forEach(x => x.hidden = x.dataset.pay !== r.value);
  const q = document.getElementById('qr');
  if (r.value === 'qris' && q && !q.firstChild && window.QRCode) new QRCode(q, { text: q.dataset.t, width: 200, height: 200 });
});

