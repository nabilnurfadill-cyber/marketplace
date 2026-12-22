<?php
namespace App\Controllers;

use App\Libraries\Store;

trait Extra
{
    public const TIKET = ['Kereta Jakarta - Bandung' => 150000, 'Kereta Jakarta - Yogyakarta' => 320000, 'Bioskop reguler' => 45000, 'Konser musik kampus' => 120000, 'Ancol masuk' => 30000];

    private function pinOk(array $me): bool { return password_verify($this->in('pin'), $me['pin']); }

    public function tiket()
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli dulu.');
        if (! $this->request->is('post')) return $this->page('tiket');
        $t = $this->in('tiket'); $q = (int) $this->in('jumlah');
        if (! isset(self::TIKET[$t]) || $q < 1 || $q > 6 || ! $this->pinOk($me)) return $this->go('tiket', 'PIN salah atau pilihan tidak valid (maksimal 6).');
        $total = self::TIKET[$t] * $q;
        $err = Store::run(function (&$d) use ($me, $t, $q, $total) {
            if ($d['users'][$me['id']]['saldo'] < $total) return 'Saldo tidak cukup.';
            $d['users'][$me['id']]['saldo'] -= $total;
            $kode = strtoupper(bin2hex(random_bytes(4)));
            $d['tiket'][] = ['user' => $me['id'], 'nama' => $t, 'jumlah' => $q, 'kode' => $kode, 'at' => date('d M Y H:i')];
            $d['trx'][] = ['user' => $me['id'], 'label' => "Tiket $t", 'total' => $total, 'at' => date('d M Y H:i')];
            Store::notify($d, $me['id'], "Tiket $t siap. Kode $kode");
        });
        return $this->go('tiket', $err ?: 'Tiket berhasil dibeli.');
    }

    public function donasi()
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli dulu.');
        if (! $this->request->is('post')) return $this->page('donasi');
        $n = (int) $this->in('nominal'); $u = $this->in('untuk');
        if ($n < 1000 || $n > 1000000 || ! $this->pinOk($me)) return $this->go('donasi', 'PIN salah atau nominal di luar Rp1.000 sampai Rp1.000.000.');
        $err = Store::run(function (&$d) use ($me, $n, $u) {
            if ($d['users'][$me['id']]['saldo'] < $n) return 'Saldo tidak cukup.';
            $d['users'][$me['id']]['saldo'] -= $n;
            $d['trx'][] = ['user' => $me['id'], 'label' => 'Donasi ' . mb_substr($u, 0, 40), 'total' => $n, 'at' => date('d M Y H:i')];
        });
        return $this->go('donasi', $err ?: 'Terima kasih, donasi tercatat (simulasi).');
    }

    public function promo()
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli dulu.');
        if (! $this->request->is('post')) return $this->page('promo');
        $k = strtoupper($this->in('kode'));
        $msg = Store::run(function (&$d) use ($me, $k) {
            $p = $d['promo'][$k] ?? null;
            if (! $p || $p['sisa'] < 1 || in_array($me['id'], $p['dipakai'], true)) return 'Kode tidak berlaku.';
            $d['promo'][$k]['sisa']--; $d['promo'][$k]['dipakai'][] = $me['id'];
            $d['users'][$me['id']]['saldo'] += $p['nilai'];
            return 'Saldo bertambah Rp' . number_format($p['nilai'], 0, ',', '.');
        });
        return $this->go('promo', $msg);
    }

    public function riwayat() { return $this->me() ? $this->page('riwayat') : $this->go('login', 'Masuk dulu.'); }

    public function profil()
    {
        $me = $this->me();
        if (! $me) return $this->go('login', 'Masuk dulu.');
        if (! $this->request->is('post')) return $this->page('profil');
        $nama = mb_substr($this->in('name'), 0, 40); $pin = $this->in('pinbaru'); $pw = $this->in('passbaru');
        if (! password_verify($this->in('passlama'), $me['password']) || $nama === '' || ($pin !== '' && ! preg_match('/^\d{3}$/', $pin)) || ($pw !== '' && strlen($pw) < 6)) return $this->go('profil', 'Periksa password lama, PIN 3 angka, password baru minimal 6.');
        Store::run(function (&$d) use ($me, $nama, $pin, $pw) {
            $u = &$d['users'][$me['id']]; $u['name'] = $nama;
            if ($pin !== '') $u['pin'] = password_hash($pin, PASSWORD_DEFAULT);
            if ($pw !== '') $u['password'] = password_hash($pw, PASSWORD_DEFAULT);
        });
        return $this->go('profil', 'Profil disimpan.');
    }

    public function notif()
    {
        $me = $this->me();
        if (! $me) return $this->response->setJSON(['list' => []]);
        Store::run(function (&$d) use ($me) { $d['users'][$me['id']]['seen'] = time(); });
        $since = (float) $this->request->getGet('since');
        $list = array_values(array_filter($this->db()['notif'] ?? [], fn ($n) => $n['to'] === $me['id'] && $n['id'] > $since));
        return $this->response->setJSON(['list' => array_slice($list, -5)]);
    }

    public function admin()
    {
        if (($this->me()['role'] ?? '') !== 'admin') return $this->go('login', 'Khusus admin.');
        if ($this->request->getGet('csv')) {
            $csv = "waktu,pengguna,keterangan,total\n";
            foreach ($this->db()['trx'] ?? [] as $t) $csv .= '"' . $t['at'] . '",' . $t['user'] . ',"' . str_replace('"', '""', ltrim($t['label'], '=+-@')) . '",' . $t['total'] . "\n";
            return $this->response->download('transaksi.csv', $csv);
        }
        return $this->page('admin', ['tab' => (string) ($this->request->getGet('tab') ?? 'ringkasan')]);
    }

    public function adminAksi(string $act)
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'admin') return $this->go('login', 'Khusus admin.');
        $id = (int) $this->in('id'); $v = $this->in('nilai'); $tab = $this->in('tab');
        $msg = Store::run(function (&$d) use ($act, $id, $v, $me) {
            $u = isset($d['users'][$id]) && $id !== $me['id'];
            if ($act === 'blokir' && $u) $d['users'][$id]['blocked'] = empty($d['users'][$id]['blocked']);
            elseif ($act === 'resetpin' && $u) $d['users'][$id]['pin'] = password_hash('123', PASSWORD_DEFAULT);
            elseif ($act === 'resetpass' && $u) $d['users'][$id]['password'] = password_hash('password123', PASSWORD_DEFAULT);
            elseif ($act === 'saldo' && $u) { $d['users'][$id]['saldo'] = max(0, $d['users'][$id]['saldo'] + (int) $v); Store::notify($d, $id, 'Admin mengubah saldo kamu.'); }
            elseif ($act === 'role' && $u && in_array($v, ['pembeli', 'penjual', 'driver', 'kurir'], true)) $d['users'][$id]['role'] = $v;
            elseif ($act === 'pesan' && $u && $v !== '') Store::notify($d, $id, $v);
            elseif ($act === 'siaran' && $v !== '') foreach (array_keys($d['users']) as $x) Store::notify($d, $x, $v);
            elseif ($act === 'pengumuman') $d['pengumuman'] = mb_substr($v, 0, 200);
            elseif ($act === 'pemeliharaan') $d['maintenance'] = empty($d['maintenance']);
            elseif ($act === 'promo' && preg_match('/^([A-Za-z0-9]{3,12}) (\d{3,6}) (\d{1,4})$/', $v, $m)) $d['promo'][strtoupper($m[1])] = ['nilai' => (int) $m[2], 'sisa' => (int) $m[3], 'dipakai' => []];
            elseif ($act === 'hapuspromo') unset($d['promo'][$v]);
            elseif ($act === 'hapusproduk') unset($d['products'][$id]);
            elseif ($act === 'harga' && isset($d['products'][$id]) && (int) $v > 0) $d['products'][$id]['price'] = (int) $v;
            elseif ($act === 'batal' && isset($d['orders'][$id]) && in_array($d['orders'][$id]['status'], ['Menunggu', 'Mencari driver', 'Diantar'], true)) {
                $o = $d['orders'][$id];
                if ($o['pay'] === 'saldo') $d['users'][$o['buyer']]['saldo'] += $o['total'];
                $d['orders'][$id]['status'] = 'Dibatalkan admin';
                Store::notify($d, $o['buyer'], "Pesanan #$id dibatalkan admin.");
            }
            elseif ($act === 'hapusulasan') unset($d['orders'][$id]['rating']);
            elseif ($act === 'selesai' && isset($d['lapor'][$id])) { $d['lapor'][$id]['status'] = 'Selesai'; Store::notify($d, $d['lapor'][$id]['user'], 'Laporan kamu sudah ditangani.'); }
            elseif ($act === 'hapuslog') $d['log'] = [];
            else return 'Aksi tidak bisa dijalankan.';
            return 'Berhasil.';
        });
        return $this->go('admin?tab=' . urlencode($tab), $msg);
    }
}
