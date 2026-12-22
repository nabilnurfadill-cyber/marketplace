<?php
namespace App\Controllers;
use App\Libraries\Store;

trait Mac
{
    public function alat()
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli dulu.');
        if (! $this->request->is('post')) return $this->page('alat');
        $msg = Store::run(function (&$d) use ($me) {
            $u = &$d['users'][$me['id']];
            if ($this->in('aksi') === 'meter') {
                $m = $this->in('meter'); $t = preg_replace('/\D/', '', $this->in('token'));
                foreach ($d['token'] ?? [] as $i => $x) if ($x['token'] === $t && $x['meter'] === $m && $x['user'] === $me['id']) {
                    if ($x['dipakai']) return 'Token sudah pernah dipakai.';
                    $d['token'][$i]['dipakai'] = true;
                    $d['meter'][$m] = round(($d['meter'][$m] ?? 0) + $x['kwh'], 2);
                    return "Berhasil. Meter $m sekarang {$d['meter'][$m]} kWh.";
                }
                return 'Token tidak cocok dengan nomor meter ini.';
            }
            if ($this->in('aksi') === 'pin') {
                if (! password_verify($this->in('pin'), $u['pin'])) return 'PIN lama salah.';
                if (! preg_match('/^\d{3}$/', $this->in('baru'))) return 'PIN baru harus 3 angka.';
                $u['pin'] = password_hash($this->in('baru'), PASSWORD_DEFAULT); return 'PIN diganti.';
            }
            if ($this->in('aksi') === 'anggaran') { $u['anggaran'] = max(0, (int) $this->in('anggaran')); return 'Anggaran disimpan.'; }
            return 'Aksi tidak dikenal.';
        });
        return $this->go('alat', $msg);
    }

    public function batal(int $id)
    {
        $me = $this->me();
        $msg = Store::run(function (&$d) use ($id, $me) {
            $o = $d['orders'][$id] ?? null;
            if (! $me || ! $o || $o['buyer'] !== $me['id'] || ! in_array($o['status'], ['Menunggu', 'Mencari driver'], true)) return 'Pesanan tidak bisa dibatalkan.';
            if ($o['pay'] === 'saldo') $d['users'][$me['id']]['saldo'] += $o['total'];
            $d['orders'][$id]['status'] = 'Dibatalkan';
            return $o['pay'] === 'saldo' ? 'Dibatalkan, saldo dikembalikan.' : 'Pesanan dibatalkan.';
        });
        return $this->go('pesanan', $msg);
    }

    public function ulang(int $id)
    {
        $me = $this->me(); $db = $this->db(); $o = $db['orders'][$id] ?? null;
        if (! $me || ! $o || $o['buyer'] !== $me['id'] || isset($o['ride'])) return $this->go('pesanan', 'Tidak bisa dipesan ulang.');
        $c = session('cart') ?? []; $n = 0;
        foreach ($o['items'] as $i) if (isset($db['products'][$i['id']])) { $c[$i['id']] = ($c[$i['id']] ?? 0) + $i['qty']; $n++; }
        session()->set('cart', $c);
        return $this->go('checkout', $n ? 'Masuk keranjang lagi (harga terbaru).' : 'Produknya sudah tidak tersedia.');
    }

    public function csv()
    {
        $me = $this->me();
        if (! $me) return $this->go('login', 'Masuk dulu.');
        $out = "Waktu,Keterangan,Jumlah\n";
        foreach ($this->db()['trx'] ?? [] as $t) if ($t['user'] === $me['id']) $out .= $t['at'] . ',"' . str_replace('"', '""', ltrim($t['label'], '=+-@')) . '",' . $t['total'] . "\n";
        return $this->response->download('riwayat.csv', $out);
    }
}
