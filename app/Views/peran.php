<?php
$f = function (string $act, string $label, string $isi = '', int $id = 0) { echo '<form method="post" action="' . site_url("peran/$act") . '" class="row" enctype="multipart/form-data">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '">' . $isi . '<button>' . $label . '</button></form>'; };
$in = fn ($n, $v, $p) => '<input name="' . $n . '" value="' . esc($v, 'attr') . '" placeholder="' . $p . '">';
if ($role === 'penjual'):
    $jual = array_filter($db['orders'], fn ($o) => $o['seller'] === $me['id'] && $o['status'] === 'Selesai'); ?>
<div class="box"><b><?= empty($me['tutup']) ? 'Toko buka' : 'Toko tutup' ?></b><span><?= count($jual) ?> pesanan selesai, omzet <?= $rp(array_sum(array_column($jual, 'total'))) ?></span>
<?php $f('toko', 'Simpan toko', $in('name', $me['name'], 'Nama toko') . $in('info', $me['info'] ?? '', 'Deskripsi toko')); $f('buka', empty($me['tutup']) ? 'Tutup toko' : 'Buka toko'); ?>
<details><summary>Hapus toko</summary><?php $f('hapustoko', 'Ya, hapus toko dan semua menu') ?></details>
<?php foreach ($db['products'] as $p) if ($p['seller'] === $me['id']) $f('stok', empty($p['habis']) ? 'Tandai habis' : 'Tandai tersedia', '<span>' . esc($p['name']) . '</span>', $p['id']) ?></div>
<?php elseif ($role === 'driver'):
    $sel = array_filter($db['orders'], fn ($o) => ($o['driver'] ?? 0) === $me['id'] && $o['status'] === 'Selesai');
    $hari = array_filter($sel, fn ($o) => str_starts_with($o['at'], date('d M Y')));
    $nilai = array_column(array_column($sel, 'rating'), 'bintang'); ?>
<div class="box"><b><?= empty($me['off']) ? 'Online' : 'Offline' ?></b><span>Hari ini <?= $rp(array_sum(array_column($hari, 'total'))) ?>, total <?= $rp(array_sum(array_column($sel, 'total'))) ?> dari <?= count($sel) ?> antaran</span><span>Rating <?= $nilai ? number_format(array_sum($nilai) / count($nilai), 1) : 'belum ada' ?></span>
<?php $f('online', empty($me['off']) ? 'Jadi offline' : 'Jadi online'); $f('plat', 'Simpan plat', $in('name', $me['plat'] ?? '', 'Plat nomor')) ?></div>
<?php elseif ($role === 'pembeli'): ?><div class="box"><b>Alamat antar</b><?php $f('alamat', 'Simpan alamat', $in('info', $me['alamat'] ?? '', 'Alamat lengkap')) ?></div>
<?php elseif ($role === 'admin' && in_array($tab ?? '', ['pengguna', 'produk'], true)):
    $pilih = fn ($n, $list, $v) => '<select name="' . $n . '">' . implode('', array_map(fn ($k, $l) => '<option value="' . esc($k, 'attr') . '"' . ((string) $k === (string) $v ? ' selected' : '') . '>' . esc($l) . '</option>', array_keys($list), $list)) . '</select>';
    if ($tab === 'pengguna'):
        $roles = array_combine($r = ['pembeli', 'penjual', 'driver', 'kurir', 'admin'], $r);
        foreach (array_merge([['id' => 0, 'name' => '', 'email' => '', 'role' => 'pembeli']], array_values($db['users'])) as $u): if (! empty($u['deleted'])) continue ?>
<details class="box"><summary><?= $u['id'] ? esc("Edit {$u['name']} ({$u['role']})") : 'Tambah pengguna' ?></summary><?php $f('user', 'Simpan', $in('name', $u['name'], 'Nama') . $in('email', $u['email'], 'Email') . $pilih('role', $roles, $u['role']), $u['id']); if ($u['id'] && $u['id'] !== $me['id']) $f('hapususer', 'Hapus pengguna', '', $u['id']) ?></details>
<?php endforeach; else:
        $toko = array_column(array_filter($db['users'], fn ($u) => $u['role'] === 'penjual' && empty($u['deleted'])), 'name', 'id');
        foreach (array_merge([['id' => 0, 'name' => '', 'price' => '', 'seller' => 0, 'cat' => 'Makanan', 'photo' => '']], array_values($db['products'])) as $p): ?>
<details class="box"><summary><?= $p['id'] ? esc($p['name']) . ', ' . $rp($p['price']) : 'Tambah produk' ?></summary><?php $f('produk', 'Simpan', $in('name', $p['name'], 'Nama') . $in('price', $p['price'], 'Harga') . $pilih('seller', $toko, $p['seller']) . $pilih('cat', ['Makanan' => 'Makanan', 'Minuman' => 'Minuman', 'Barang' => 'Barang'], $p['cat']) . $in('photo', $p['photo'], 'URL foto') . '<input type="file" name="file" accept="image/*">', $p['id']) ?></details>
<?php endforeach; endif; endif ?>
