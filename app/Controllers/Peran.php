<?php
namespace App\Controllers;
use App\Libraries\Store;

trait Peran
{
    public function peran(string $act)
    {
        $me = $this->me();
        if (! $me) return $this->go('login', 'Masuk dulu.');
        $role = $me['role']; $id = (int) $this->in('id');
        $msg = Store::run(function (&$d) use ($act, $me, $role, $id) {
            $u = &$d['users'][$me['id']];
            $nama = mb_substr($this->in('name'), 0, 60);
            if ($role === 'penjual') {
                if ($act === 'toko' && $nama !== '') { $u['name'] = $nama; $u['info'] = mb_substr($this->in('info'), 0, 120); $u['tutup'] = false; return 'Toko disimpan.'; }
                if ($act === 'buka') { $u['tutup'] = empty($u['tutup']); return $u['tutup'] ? 'Toko ditutup.' : 'Toko dibuka.'; }
                if ($act === 'stok' && ($d['products'][$id]['seller'] ?? 0) === $me['id']) { $d['products'][$id]['habis'] = empty($d['products'][$id]['habis']); return 'Stok diperbarui.'; }
                if ($act === 'hapustoko') { $d['products'] = array_filter($d['products'], fn ($p) => $p['seller'] !== $me['id']); $u['tutup'] = true; $u['info'] = ''; return 'Toko dan semua menunya dihapus. Simpan nama toko untuk membuka lagi.'; }
            }
            if ($role === 'driver') {
                if ($act === 'online') { $u['off'] = empty($u['off']); return $u['off'] ? 'Kamu offline.' : 'Kamu online.'; }
                if ($act === 'plat' && $nama !== '') { $u['plat'] = strtoupper($nama); return 'Plat disimpan.'; }
            }
            if ($role === 'pembeli' && $act === 'alamat') { $u['alamat'] = mb_substr($this->in('info'), 0, 160); return 'Alamat disimpan.'; }
            if ($role !== 'admin') return 'Aksi tidak diizinkan.';
            if ($act === 'user') {
                $email = strtolower($this->in('email')); $r = $this->in('role');
                if ($nama === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! in_array($r, ['admin', 'pembeli', 'penjual', 'driver', 'kurir'], true)) return 'Data belum lengkap.';
                foreach ($d['users'] as $x) if ($x['email'] === $email && $x['id'] !== $id) return 'Email sudah dipakai.';
                if ($id === $me['id']) $r = 'admin';
                if (! isset($d['users'][$id])) { $id = max(array_keys($d['users'])) + 1; $d['users'][$id] = ['id' => $id, 'saldo' => 0, 'password' => password_hash('password123', PASSWORD_DEFAULT), 'pin' => password_hash('123', PASSWORD_DEFAULT)]; }
                $d['users'][$id] = ['name' => $nama, 'email' => $email, 'role' => $r] + $d['users'][$id];
                return 'Pengguna disimpan.';
            }
            if ($act === 'hapususer' && isset($d['users'][$id]) && $id !== $me['id']) {
                $d['users'][$id] = ['email' => '', 'blocked' => true, 'deleted' => true, 'armada' => null] + $d['users'][$id];
                $d['products'] = array_filter($d['products'], fn ($p) => $p['seller'] !== $id);
                return 'Pengguna dihapus.';
            }
            if ($act === 'produk') {
                $price = (int) $this->in('price'); $seller = (int) $this->in('seller'); $cat = $this->in('cat'); $photo = $this->in('photo');
                if ($nama === '' || $price < 1 || ($d['users'][$seller]['role'] ?? '') !== 'penjual' || ! isset(Store::names()[$cat])) return 'Data produk belum lengkap.';
                if (! isset($d['products'][$id])) $id = $d['products'] ? max(array_keys($d['products'])) + 1 : 1;
                $d['products'][$id] = ['id' => $id, 'name' => $nama, 'price' => $price, 'seller' => $seller, 'cat' => $cat, 'photo' => $this->unggah(preg_match('#^https?://#', $photo) ? $photo : ($d['products'][$id]['photo'] ?? ''))] + ($d['products'][$id] ?? []);
                return 'Produk disimpan.';
            }
            if ($act === 'hapuspesanan' && isset($d['orders'][$id])) {
                if (! in_array($d['orders'][$id]['status'], ['Menunggu', 'Mencari driver', 'Diantar'], true)) { $d['orders'][$id]['arsip'] = true; return 'Pesanan dihapus dari daftar.'; }
                return 'Batalkan dulu pesanan yang masih berjalan.';
            }
            return 'Aksi tidak bisa dijalankan.';
        });
        return redirect()->back()->with('msg', $msg);
    }
}
