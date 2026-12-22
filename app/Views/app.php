<?php
$rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
$img = fn ($p) => str_starts_with($p, 'http') ? $p : base_url($p);
$role = $me['role'] ?? '';
$card = function ($p) {
    $n = esc($p['name']); $bg = ['#e8490f', '#0f7a3a', '#b3261e', '#c77800'][$p['id'] % 4];
    $art = 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300"><rect width="400" height="300" fill="#e3f4e8"/><g fill="none" stroke="#12803c" stroke-width="5"><circle cx="200" cy="140" r="70"/><circle cx="200" cy="140" r="45"/></g></svg>');
    $file = 'img/menu/' . strtolower(str_replace(' ', '-', $p['name'])) . '.jpg';
    $src = str_starts_with($p['photo'], 'http') ? $p['photo'] : (str_starts_with($p['photo'], 'img/') ? base_url($p['photo']) : (is_file(FCPATH . $file) ? base_url($file) : $art));
    $foto = $src === $art ? ' data-foto="' . $n . '"' : '';
    return '<img' . $foto . ' alt="' . $n . '" src="' . esc($src, 'attr') . '" data-art="' . esc($art, 'attr') . '" onerror="this.onerror=null;this.src=this.dataset.art">';
};
$bayar = function (int $total) { ?>
<div class="opt"><?php foreach (['saldo' => 'Nabil Pay', 'qris' => 'QRIS', 'va' => 'VA Bank', 'cod' => 'COD'] as $k => $l): ?><label><input type="radio" name="pay" value="<?= $k ?>" required><?= $l ?></label><?php endforeach ?></div>
<div data-pay="qris" class="row" hidden><div id="qr" data-t="DUMMY-QRIS-<?= $total ?>"></div></div>
<div data-pay="va" hidden><select onchange="document.getElementById('va').textContent=this.value"><?php foreach (['BRI', 'BNI', 'BCA', 'Mandiri', 'OCBC', 'Maybank', 'BSI', 'CIMB'] as $i => $bank): $no = (8801 + $i) . ' ' . random_int(1000, 9999) . ' ' . random_int(1000, 9999); ?><option value="<?= "$bank: $no" ?>"><?= $bank ?></option><?php if (! $i) $first = "$bank: $no"; endforeach ?></select><p class="row">Nomor VA (dummy) <b id="va"><?= $first ?></b></p></div>
<input name="pin" type="password" inputmode="numeric" placeholder="PIN Nabil Pay (demo: 123)" required>
<?php };
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nabil Dimension Marketplace</title><script src="<?= base_url('shell.js') ?>"></script>
<link rel="icon" href="<?= base_url('img/maskot2.png') ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700&display=swap"><link rel="stylesheet" href="<?= base_url('pro.css') ?>?v=12"></head><body data-nama="<?= esc(json_encode(array_merge(...array_values(\App\Libraries\Store::names()))), 'attr') ?>">
<header class="menubar" data-base="<?= rtrim(site_url('/'), '/') ?>/"><button type="button" onclick="history.back()">Kembali</button><a href="<?= site_url('/') ?>">Home</a><a class="brand" href="<?= site_url('/') ?>"><img src="<?= base_url('img/maskot2.png') ?>" alt="">Nabil Dimension</a>
<?php if ($role === 'pembeli'): ?><a href="<?= site_url('alat') ?>">Alat</a><?php endif ?><?php if ($me): ?><a href="<?= site_url('lapor') ?>">Laporkan</a><?php endif ?><?php if ($me): ?><span><?= esc($me['name']) ?> <b><?= $rp($me['saldo']) ?></b></span><form method="post" action="<?= site_url('logout') ?>"><?= csrf_field() ?><button>Keluar</button></form><?php else: ?><a href="<?= site_url('login') ?>">Masuk</a><?php endif ?></header>
<nav class="dock"><?php $dock = ['/' => 'Home', 'menu' => 'Menu', 'ojek' => 'Ojek'];
if ($role === 'admin') $dock += ['admin' => 'Admin'];
if ($role === 'pembeli') $dock += ['checkout' => 'Keranjang (' . array_sum($cart) . ')'];
if ($me) $dock += ['pesanan' => 'Pesanan'];
if ($role === 'penjual') $dock += ['toko' => 'Toko'];
foreach ($dock as $k => $l): ?><a href="<?= site_url($k) ?>"><?= $l ?></a><?php endforeach ?></nav>
<?php if (session('msg')): ?><div class="msg" role="status"><?= esc(session('msg')) ?></div><?php endif ?>
<?php if (! empty($db['pengumuman']) || ! empty($db['maintenance'])): ?><div class="msg"><?= esc(! empty($db['maintenance']) ? 'Aplikasi sedang pemeliharaan.' : $db['pengumuman']) ?></div><?php endif ?>
<?php if (in_array($page, ['tiket', 'donasi', 'promo', 'riwayat', 'profil', 'admin'], true)): include __DIR__ . '/extra.php'; elseif ($page === 'landing'): ?>
<main class="land"><div class="hero"><div><h1>Makan enak, diantar sampai pintu.</h1><p>Pesan dari 20 toko, panggil ojek, dan bayar tagihan dengan satu saldo.</p><a class="pill" href="<?= site_url('menu') ?>">Lihat menu</a> <a class="pill alt" href="<?= site_url('ojek') ?>">Pesan ojek</a></div><img src="<?= base_url('img/maskot2.png') ?>" alt="Maskot"></div>
<div class="widgets"><div class="widget"><div class="jam" role="img" aria-label="Jam"><i></i><i></i><i></i></div></div>
<div class="widget"><span class="hari"></span><b class="tgl"></b><span class="bulan"></span></div>
<div class="widget"><?php if ($me): ?><span>Saldo kamu</span><b><?= $rp($me['saldo']) ?></b><a href="<?= site_url('pesanan') ?>">Lihat pesanan</a><?php else: ?><span>Menu tersedia</span><b><?= count($db['products']) ?></b><a href="<?= site_url('login') ?>">Masuk untuk memesan</a><?php endif ?></div></div>
<h2>Semua layanan</h2><div class="apps"><?php foreach (['menu' => 'Makanan', 'ojek' => 'Ojek', 'topup' => 'Top Up', 'bayar/listrik' => 'Listrik', 'bayar/pulsa' => 'Pulsa', 'bayar/paket' => 'Paket Data', 'bayar/transfer' => 'Transfer', 'voucher' => 'Top Up Game', 'tiket' => 'Tiket', 'donasi' => 'Donasi', 'promo' => 'Kode Promo', 'riwayat' => 'Riwayat', 'profil' => 'Profil', 'game' => 'Game'] as $k => $l): ?><a href="<?= site_url($k) ?>"><span data-ic="<?= $k ?>"></span><?= $l ?></a><?php endforeach ?></div></main>
<?php elseif ($page === 'lapor'): ?>
<main><h2>Laporkan masalah</h2><form class="box" method="post"><?= csrf_field() ?><select name="jenis"><option>Pesanan</option><option>Driver</option><option>Toko</option><option>Pembayaran</option><option>Aplikasi</option></select><input name="isi" placeholder="Ceritakan masalahnya" maxlength="500" required><button>Kirim laporan</button></form>
<?php foreach (array_reverse($db['lapor'] ?? []) as $r): if ($role !== 'admin' && $r['user'] !== $me['id']) continue ?><div class="box"><b><?= esc($r['jenis']) ?> dari <?= esc($db['users'][$r['user']]['name']) ?></b><span><?= esc($r['isi']) ?></span><small><?= esc($r['at']) ?></small></div><?php endforeach ?></main>
<?php elseif ($page === 'main'): ?>
<main><h2><?= ['catur' => 'Catur lawan komputer', 'xo' => 'Tic Tac Toe', 'memori' => 'Cocokkan kartu', 'ular' => 'Ular', 'suit' => 'Suit lawan komputer', 'tangkap' => 'Tangkap kotak', 'simon' => 'Ingat urutan'][$game] ?? 'Mini game' ?></h2><p id="info" style="text-align:center"></p><div id="papan" data-game="<?= esc($game, 'attr') ?>"></div><div class="row"><button type="button" onclick="location.reload()">Main lagi</button></div></main>
<?php elseif ($page === 'voucher'): ?>
<main><h2>Top Up Game</h2><div class="apps"><?php foreach (['mlbb' => 'Mobile Legends', 'pubg' => 'PUBG Mobile', 'ff' => 'Free Fire'] as $k => $l): ?><a href="<?= site_url('bayar/' . $k) ?>"><?php if (is_file(FCPATH . "img/game/$k.png")): ?><img src="<?= base_url("img/game/$k.png") ?>" alt=""><?php else: ?><span data-ic="game"></span><?php endif ?><?= $l ?></a><?php endforeach ?></div></main>
<?php elseif ($page === 'home'): ?>
<main id="menu"><div class="tabs"><?php foreach (['Makanan', 'Minuman', 'Barang'] as $c): ?><a class="<?= $c === $cat ? 'on' : '' ?>" href="?cat=<?= $c ?>"><?= $c ?></a><?php endforeach ?></div>
<form class="row" style="margin-top:16px"><input type="hidden" name="cat" value="<?= esc($cat) ?>"><input name="q" value="<?= esc($q) ?>" placeholder="Cari menu"><button>Cari</button></form>
<h2><?= esc($cat) ?></h2><div class="grid">
<?php foreach ($db['products'] as $p): if ($p['cat'] !== $cat || ($q !== '' && stripos($p['name'], $q) === false)) continue ?>
<div class="card reveal zoom"><?= $card($p) ?><h3><?= esc($p['name']) ?></h3><?php $r = []; foreach ($db['orders'] as $o) if (! empty($o['rating']) && in_array($p['id'], array_column($o['items'], 'id'))) $r[] = $o['rating']; if ($r): $last = end($r) ?><small>⭐ <?= number_format(array_sum(array_column($r, 'bintang')) / count($r), 1) ?>/5 (<?= count($r) ?>)<br><?= esc($last['nama']) ?>: <?= esc($last['komentar']) ?></small><?php endif ?><p><?= esc($db['users'][$p['seller']]['name']) ?><br><b><?= $rp($p['price']) ?></b></p>
<form method="post" action="<?= site_url('cart/' . $p['id']) ?>"><?= csrf_field() ?><button>Mau ini!</button></form></div>
<?php endforeach ?></div></main>
<?php elseif ($page === 'login'): ?>
<main><h2>Masuk</h2><form class="box" method="post"><?= csrf_field() ?><input id="e" name="email" type="email" placeholder="Email" required><input id="p" name="password" type="password" placeholder="Password" required><button>Masuk</button>
<a href="<?= site_url('register') ?>">Belum punya akun? Daftar</a></form>
<h2>Masuk sekali klik</h2><?php foreach (['admin', 'pembeli', 'penjual', 'driver', 'kurir'] as $g): ?><h3 class="grup"><?= $g ?></h3><div class="akun"><?php foreach ($db['users'] as $u): if ($u['role'] !== $g || ! empty($u['deleted'])) continue ?><button type="button" class="alt" data-login="<?= esc($u['email'], 'attr') ?>"><b><?= esc($u['name']) ?></b> <small><?= esc($u['armada'] ?? '') ?></small><br><small><?= esc($u['email']) ?></small></button><?php endforeach ?></div><?php endforeach ?></main>
<?php elseif ($page === 'register'): ?>
<main><h2><?= $reg ? 'Verifikasi' : 'Daftar' ?></h2><form class="box" method="post"><?= csrf_field() ?><?php if (! $reg): ?><input name="name" placeholder="Nama" required><input name="email" type="email" placeholder="Email @gmail.com" required><input name="password" type="password" placeholder="Password" required><button>Kirim kode</button>
<?php else: ?><span>Masukkan kode untuk <?= esc($reg['email']) ?></span><input name="otp" inputmode="numeric" maxlength="4" placeholder="Kode 4 angka"><button>Verifikasi</button><button class="alt" name="ulang" value="1">Ganti email</button><?php endif ?></form>
<?php if ($reg): ?><div class="notif">Simulasi email masuk: kode kamu <b><?= $reg['otp'] ?></b></div><?php endif ?></main>
<?php elseif ($page === 'checkout'): $total = 0 ?>
<main><h2>Keranjang jajanmu</h2><div class="box">
<?php foreach ($cart as $id => $n): if (! $p = $db['products'][$id] ?? null) continue; $total += $n * $p['price'] ?><div><?= (int) $n ?> x <?= esc($p['name']) ?>, <?= $rp($n * $p['price']) ?></div><?php endforeach ?>
<?php if (! $total): ?><a class="pill" href="<?= site_url('/') ?>">Masih kosong nih. Cari yang enak</a><?php else: ?><b>Total <?= $rp($total) ?></b>
<form method="post" style="display:grid;gap:12px"><?= csrf_field() ?><input name="catatan" placeholder="Catatan untuk toko, mis. tidak pedas" maxlength="200"><?php $bayar($total) ?><button>Bayar sekarang</button><button class="alt" name="clear" value="1" formnovalidate>Kosongkan keranjang</button></form><?php endif ?></div></main>
<?php elseif ($page === 'ojek'): ?>
<main><h2>Mau ke mana, bos?</h2><form class="box" method="post"><?= csrf_field() ?><div id="map"></div>
<?php foreach (['dari' => 'Jemput di', 'ke' => 'Antar ke'] as $k => $l): ?><label><?= $l ?><select id="<?= $k ?>" name="<?= $k ?>"><?php foreach (array_keys($lokasi) as $i => $x): ?><option <?= $k === 'ke' && $i === 4 ? 'selected' : '' ?>><?= $x ?></option><?php endforeach ?></select></label><?php endforeach ?>
<div id="armada" class="armada" data-drivers="<?= esc(json_encode(array_values(array_map(fn ($u) => ['name' => $u['name'], 'armada' => $u['armada'], 'plat' => $u['plat']], array_filter($db['users'], fn ($u) => ! empty($u['armada']))))), 'attr') ?>"></div>
<select id="jenis" name="jenis"><?php foreach (\App\Controllers\Shop::KENDARAAN as $k => [$min, $per]): ?><option value="<?= $k ?>"><?= $k ?>, mulai <?= $rp($min) ?></option><?php endforeach ?></select>
<b id="tarif"></b><?php $bayar(0) ?><button>Panggil driver</button></form></main>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css"><script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>if(window.L){const P=<?= json_encode($lokasi) ?>,map=L.map('map');L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{attribution:'© OpenStreetMap',maxZoom:19}).addTo(map);let grp;
const el=i=>document.getElementById(i),pin=e=>L.divIcon({className:'mk',html:e,iconSize:[40,40]});
const draw=()=>{grp&&grp.remove();const [a,b]=['dari','ke'].map(i=>P[el(i).value]);grp=L.featureGroup([L.marker(a,{icon:pin('A')}),L.marker(b,{icon:pin('B')}),L.polyline([a,b],{color:'#e8490f',weight:5,dashArray:'2 10',lineCap:'round'})]).addTo(map);map.fitBounds(grp.getBounds(),{padding:[50,50],maxZoom:15});
const R=<?= json_encode(\App\Controllers\Shop::KENDARAAN) ?>,[min,per]=R[el('jenis').value],km=Math.hypot((a[0]-b[0])*111,(a[1]-b[1])*110.4),t=Math.max(min,Math.ceil(km)*per);el('tarif').textContent='Ongkos Rp'+t.toLocaleString('id-ID');const q=el('qr');if(q){q.dataset.t='DUMMY-QRIS-'+t;q.innerHTML='';document.querySelector('input[name=pay]:checked')?.dispatchEvent(new Event('change'))}};
el('dari').onchange=el('ke').onchange=el('jenis').onchange=draw;draw()}</script>
<?php elseif ($page === 'topup'): ?>
<main><h2>Isi saldo, lanjut jajan</h2><form class="box" method="post"><?= csrf_field() ?><b>Saldo sekarang <?= $rp($me['saldo']) ?></b><div class="pilih"><?php foreach ([20000, 50000, 100000, 200000, 500000] as $x): ?><button type="button" data-n="<?= $x ?>"><?= $rp($x) ?></button><?php endforeach ?></div><input name="nominal" type="number" min="10000" max="2000000" placeholder="Atau ketik nominal sendiri" required><input name="pin" type="password" inputmode="numeric" placeholder="PIN (demo: 123)" required><button>Top up</button></form></main>
<?php elseif ($page === 'orders'): $antar = in_array($role, ['driver', 'kurir'], true) ?>
<main><h2>Pesanan</h2><?php include __DIR__ . '/peran.php' ?><?php $n = 0; foreach (array_reverse($db['orders']) as $o): $drv = $o['driver'] ?? 0; if (! empty($o['arsip'])) continue; if ($role !== 'admin' && $o['buyer'] !== $me['id'] && $o['seller'] !== $me['id'] && $drv !== $me['id'] && ! ($antar && $o['status'] === 'Mencari driver')) continue; $n++ ?>
<div class="box"><b>#<?= $o['id'] ?> <?= isset($o['ride']) ? 'Ojek' : esc($db['users'][$o['seller']]['name']) ?></b><span><?= esc($o['at']) ?>, pembeli <?= esc($db['users'][$o['buyer']]['name']) ?><?= $drv ? ', driver ' . esc($db['users'][$drv]['name']) : '' ?></span>
<?php foreach ($o['items'] as $i): ?><span><?= (int) $i['qty'] ?> x <?= esc($i['name']) ?></span><?php endforeach ?><span><?= $rp($o['total']) ?> (<?= esc($o['pay']) ?>)</span><b><?= esc($o['status']) ?></b><?php if (! empty($o['alamat'])): ?><span>Alamat: <?= esc($o['alamat']) ?></span><?php endif; if (! empty($o['catatan'])): ?><span>Catatan: <?= esc($o['catatan']) ?></span><?php endif ?>
<?php if ($o['status'] === 'Diantar'): ?><div class="track"><span data-ic="ojek"></span></div><?php endif ?>
<div class="row"><?php $btn = [];
if ($o['seller'] === $me['id'] && $o['status'] === 'Menunggu') $btn = ["pesanan/{$o['id']}/terima" => 'Setujui', "pesanan/{$o['id']}/tolak" => 'Tolak'];
if ($antar && $o['status'] === 'Mencari driver' && empty($me['off']) && (! isset($o['ride']) || empty($me['armada']) || str_starts_with($o['ride'], $me['armada']))) $btn = ["order/{$o['id']}/ambil" => 'Ambil order'];
if ($drv === $me['id'] && $o['status'] === 'Diantar') $btn = ["order/{$o['id']}/sampai" => 'Sudah sampai'];
foreach ($btn as $u => $l): ?><form method="post" action="<?= site_url($u) ?>"><?= csrf_field() ?><button><?= $l ?></button></form><?php endforeach ?>
<?php if ($drv && in_array($me['id'], [$drv, $o['buyer']], true)): ?><a class="pill" href="<?= site_url('chat/' . $o['id']) ?>">Chat</a><?php endif ?></div>
<?php if ($o['buyer'] === $me['id']): foreach (array_filter(['batal' => in_array($o['status'], ['Menunggu', 'Mencari driver'], true) ? 'Batalkan' : '', 'ulang' => isset($o['ride']) ? '' : 'Pesan lagi']) as $u => $l): ?><form method="post" action="<?= site_url("$u/{$o['id']}") ?>"><?= csrf_field() ?><button class="alt"><?= $l ?></button></form><?php endforeach; endif ?>
<?php if (! empty($o['rating'])): ?><span><?= str_repeat('⭐', (int) $o['rating']['bintang']) ?> <?= esc($o['rating']['komentar']) ?></span><?php elseif ($o['buyer'] === $me['id'] && $o['status'] === 'Selesai'): ?><form method="post" action="<?= site_url("order/{$o['id']}/nilai") ?>" class="row"><?= csrf_field() ?><select name="bintang"><?php for ($i = 5; $i; $i--) echo "<option value=\"$i\">" . str_repeat('⭐', $i) . "</option>" ?></select><input name="komentar" placeholder="Komentar kamu"><button>Kirim rating</button></form><?php endif ?></div>
<?php endforeach; if (! $n) echo '<p style="text-align:center">Belum ada pesanan.</p>' ?></main>
<?php elseif ($page === 'store'):
$form = function ($p = null) { ?><form method="post" action="<?= site_url('toko') ?>" class="row" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?? 0 ?>"><input name="name" placeholder="Nama" value="<?= esc($p['name'] ?? '') ?>" required><input name="price" type="number" min="1" placeholder="Harga" value="<?= $p['price'] ?? '' ?>" required><select name="cat"><?php foreach (['Makanan', 'Minuman', 'Barang'] as $c): ?><option <?= ($p['cat'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach ?></select><label>Ganti foto (maks 2 MB)<input type="file" name="file" accept="image/*"></label><input name="photo" type="url" placeholder="URL foto baru (opsional)"><button><?= $p ? 'Simpan' : 'Tambah produk' ?></button></form><?php } ?>
<main><h2>Toko saya</h2><?php include __DIR__ . '/peran.php' ?><?php $form() ?><div class="grid">
<?php foreach ($db['products'] as $p): if ($p['seller'] !== $me['id']) continue ?><div class="card reveal zoom"><?= $card($p) ?><h3><?= esc($p['name']) ?></h3><?php $form($p) ?><form method="post" action="<?= site_url('toko/hapus/' . $p['id']) ?>" style="margin-top:8px"><?= csrf_field() ?><button class="alt">Hapus</button></form></div><?php endforeach ?></div></main>
<?php elseif ($page === 'alat'): include __DIR__ . '/alat.php'; ?>
<?php elseif ($page === 'bayar'): ?>
<main><h2><?= \App\Controllers\Shop::LAYANAN[$jenis] ?></h2>
<?php if ($t = session('token')): ?><div class="box"><small>Token listrik kamu</small><b class="token"><?= trim(chunk_split($t, 4, ' ')) ?></b><button type="button" data-salin="<?= esc($t, 'attr') ?>">Salin token</button><a href="<?= site_url('alat') ?>">Masukkan ke mesin meter</a></div><?php endif ?>
<?php if (! $cek): ?><form class="box" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="cek"><b>Saldo <?= $rp($me['saldo']) ?></b>
<?php if ($jenis === 'transfer'): ?><select name="bank"><?php foreach (\App\Controllers\Shop::BANK as $b) echo "<option>$b</option>" ?></select><?php endif ?>
<input name="tujuan" placeholder="<?= ['listrik' => 'ID pelanggan PLN (11-12 angka)', 'pulsa' => 'Nomor HP', 'paket' => 'Nomor HP', 'transfer' => 'Nomor rekening/HP (Nabil Pay: email)', 'mlbb' => 'User ID Mobile Legends', 'pubg' => 'ID pemain PUBG', 'ff' => 'ID pemain Free Fire'][$jenis] ?>" required><button>Cek nama</button></form>
<?php else: $tetap = $jenis === 'paket' || isset(\App\Controllers\Shop::VOUCHER[$jenis]); $list = $tetap ? (\App\Controllers\Shop::VOUCHER[$jenis] ?? \App\Controllers\Shop::PAKET) : array_fill_keys($jenis === 'listrik' ? [50000, 100000, 200000, 500000, 1000000] : [50000, 100000, 200000, 300000, 500000], '') ?>
<form class="box" method="post" data-konfirmasi="<?= esc($cek['nama'], 'attr') ?>"><?= csrf_field() ?><input type="hidden" name="tujuan" value="<?= esc($cek['to'], 'attr') ?>"><input type="hidden" name="bank" value="<?= esc($cek['bank'], 'attr') ?>"><small>Nama penerima</small><b><?= esc($cek['nama']) ?></b><span><?= esc($cek['bank'] . ' ' . $cek['to']) ?></span>
<div class="pilih"><?php foreach ($list as $v => $ket): ?><button type="button" data-n="<?= $v ?>"><?= $rp($v) ?> <?= $ket ?></button><?php endforeach ?></div>
<input name="nominal" type="number" placeholder="<?= $tetap ? 'Pilih paket di atas' : 'Atau ketik nominal sendiri' ?>" <?= $tetap ? 'readonly' : '' ?> required><input name="pin" type="password" placeholder="PIN" required><button>Lanjut</button></form><?php endif ?>
<?php foreach (array_reverse($db['trx'] ?? []) as $t): if ($t['user'] !== $me['id']) continue ?><div class="box"><b><?= esc($t['label']) ?></b><span><?= $rp($t['total']) ?>, <?= esc($t['at']) ?></span></div><?php endforeach ?></main>
<?php elseif ($page === 'chat'): $lawan = $db['users'][$me['id'] === $o['buyer'] ? $o['driver'] : $o['buyer']] ?>
<main><div class="wa"><div class="wahead"><i><?= esc(substr($lawan['name'], 0, 1)) ?></i><div><b><?= esc($lawan['name']) ?></b><small>Pesanan #<?= $o['id'] ?></small></div><button type="button" id="telp" data-url="<?= site_url('call/' . $o['id']) ?>" data-csrf="<?= csrf_hash() ?>">Telepon</button><button type="button" id="tutup" class="alt" hidden>Akhiri</button></div><audio id="suara" autoplay></audio>
<div class="chat"><?php foreach ($o['chat'] ?? [] as $c): ?><div class="<?= $c['from'] === $me['id'] ? 'me' : '' ?>"><?php if ($c['img']): ?><img src="<?= base_url($c['img']) ?>" alt="Foto"><?php endif ?><?= esc($c['text']) ?><small><?= $c['at'] ?></small></div><?php endforeach ?></div>
<form class="wabar" method="post" enctype="multipart/form-data"><?= csrf_field() ?><label aria-label="Lampirkan foto">+<input type="file" name="gambar" accept="image/*" hidden onchange="this.form.text.placeholder=this.files[0]?.name||'Ketik pesan'"></label><input name="text" placeholder="Ketik pesan" autocomplete="off"><button>Kirim</button></form></div></main>
<?php elseif ($page === 'game'): $sudah = ($me['klaim'] ?? '') === date('Y-m-d'); $hari = $me['hari'] ?? 0 ?>
<main><h2>Game & hadiah</h2><div class="row"><?php foreach (['catur' => 'Catur', 'xo' => 'Tic Tac Toe', 'memori' => 'Cocokkan kartu', 'ular' => 'Ular', 'suit' => 'Suit', 'tangkap' => 'Tangkap kotak', 'simon' => 'Ingat urutan'] as $k => $l): ?><a class="pill" href="<?= site_url("main/$k") ?>"><?= $l ?></a><?php endforeach ?></div><div class="box"><b>Poin kamu: <?= (int) ($me['poin'] ?? 0) ?></b><div class="days"><?php for ($i = 1; $i <= 30; $i++): ?><i class="<?= $i <= ($hari ? ($hari - 1) % 30 + 1 : 0) ? 'on' : '' ?>"><?= $i ?></i><?php endfor ?></div>
<form method="post"><?= csrf_field() ?><button name="aksi" value="klaim" <?= $sudah ? 'disabled' : '' ?>><?= $sudah ? 'Sudah diklaim hari ini' : 'Klaim hadiah hari ini' ?></button></form></div>
<form class="box" method="post"><?= csrf_field() ?><b>Tebak angka (3x sehari, hadiah 20 poin)</b><input type="hidden" name="aksi" value="tebak"><div class="row"><?php for ($i = 1; $i <= 5; $i++): ?><button name="angka" value="<?= $i ?>"><?= $i ?></button><?php endfor ?></div></form>
<form class="box" method="post"><?= csrf_field() ?><b>Tukar 100 poin jadi Rp10.000</b><input type="hidden" name="aksi" value="tukar"><input name="pin" type="password" placeholder="PIN" required><button>Tukar poin</button></form></main>
<?php endif ?>
<footer><p>OFFICIAL PARTNER</p><img src="<?= base_url('img/logo.png') ?>" alt="Nabil Dimension Animation and Visual"></footer>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script src="<?= base_url('app.js') ?>"></script><script src="<?= base_url('ui.js') . '?v=11' ?>"></script><script src="<?= base_url('extra.js') ?>?v=8"></script><script src="<?= base_url('mac.js') ?>?v=11"></script><script src="<?= base_url('foto.js') ?>?v=1"></script><script src="<?= base_url('suara.js') ?>?v=12"></script></body></html>
