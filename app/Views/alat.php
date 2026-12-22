<?php
$bln = date('M Y'); $pakai = 0;
foreach ($db['trx'] ?? [] as $t) if ($t['user'] === $me['id'] && str_contains($t['at'], $bln)) $pakai += $t['total'];
foreach ($db['orders'] as $o) if ($o['buyer'] === $me['id'] && $o['pay'] !== 'cod' && str_contains($o['at'], $bln) && ! str_starts_with($o['status'], 'Ditolak') && $o['status'] !== 'Dibatalkan') $pakai += $o['total'];
$batas = $me['anggaran'] ?? 0;
?>
<main><h2>Alat</h2>
<div class="box"><small>Pengeluaran bulan ini</small><b class="big"><?= $rp($pakai) ?></b><?php if ($batas): ?><progress max="<?= $batas ?>" value="<?= min($pakai, $batas) ?>"></progress><span><?= $pakai > $batas ? 'Lewat anggaran ' . $rp($pakai - $batas) : 'Sisa ' . $rp($batas - $pakai) ?></span><?php endif ?>
<form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="aksi" value="anggaran"><input name="anggaran" type="number" min="0" placeholder="Anggaran bulanan"><button>Simpan</button></form><a href="<?= site_url('csv') ?>">Unduh riwayat (CSV)</a></div>
<form class="box" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="meter"><b>Mesin meter listrik</b><input name="meter" inputmode="numeric" placeholder="ID pelanggan" required><input name="token" inputmode="numeric" maxlength="14" placeholder="Token 12 angka" required><button>Masukkan token</button></form>
<?php foreach (array_reverse($db['token'] ?? []) as $x): if ($x['user'] !== $me['id']) continue ?><div class="box"><b class="token"><?= trim(chunk_split($x['token'], 4, ' ')) ?></b><span>Meter <?= esc($x['meter']) ?>, <?= $x['kwh'] ?> kWh, <?= $x['dipakai'] ? 'sudah dipakai' : 'belum dipakai' ?></span><button type="button" data-salin="<?= $x['token'] ?>">Salin</button></div><?php endforeach ?>
<form class="box" id="patungan" onsubmit="return false"><b>Hitung patungan</b><input type="number" min="0" placeholder="Total tagihan"><input type="number" min="1" placeholder="Jumlah orang"><output></output></form>
<form class="box" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="pin"><b>Ganti PIN</b><input name="baru" type="password" inputmode="numeric" maxlength="3" placeholder="PIN baru (3 angka)" required><input name="pin" type="password" placeholder="PIN lama" required><button>Ganti PIN</button></form></main>
