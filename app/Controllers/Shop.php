<?php
namespace App\Controllers;

use App\Libraries\Store;
use CodeIgniter\Controller;

class Shop extends Controller
{
    use Extra;
    use Mac;
    use Peran;

    private function db(): array { return Store::run(fn (&$d) => $d); }
    private function me(): ?array
    {
        $db = $this->db(); $u = $db['users'][session('uid') ?? 0] ?? null;
        return ! $u || ! empty($u['blocked']) || (! empty($db['maintenance']) && $u['role'] !== 'admin') ? null : $u;
    }

    private function catat(string $hasil): void
    {
        $l = ['at' => date('d M Y H:i:s'), 'email' => mb_substr($this->in('email'), 0, 60), 'hasil' => $hasil, 'ip' => $this->request->getIPAddress(), 'ua' => mb_substr((string) $this->request->getUserAgent(), 0, 60)];
        Store::run(function (&$d) use ($l) { $d['log'][] = $l; $d['log'] = array_slice($d['log'], -200); });
    }
    private function page(string $p, array $data = []) { return view('app', $data + ['page' => $p, 'me' => $this->me(), 'db' => $this->db(), 'cart' => session('cart') ?? []]); }
    private function go(string $to, string $msg) { return redirect()->to(site_url($to))->with('msg', $msg); }
    private function in(string $k): string { return trim((string) $this->request->getPost($k)); }

    public function index() { return $this->page('landing'); }
    public function voucher() { return $this->page('voucher'); }
    public function menu() { return $this->page('home', ['cat' => $this->request->getGet('cat') ?? 'Makanan', 'q' => (string) $this->request->getGet('q')]); }

    public function login()
    {
        if (! $this->request->is('post')) return $this->page('login');
        foreach ($this->db()['users'] as $u) {
            if (strcasecmp($u['email'], $this->in('email')) === 0 && password_verify($this->in('password'), $u['password'])) {
                if (! empty($u['blocked'])) { $this->catat('Diblokir'); return $this->go('login', 'Akun diblokir admin.'); }
                $this->catat('Berhasil');
                session()->regenerate();
                session()->set('uid', $u['id']);
                return $this->go($u['role'] === 'penjual' ? 'toko' : ($u['role'] === 'pembeli' ? '/' : 'pesanan'), 'Halo, ' . $u['name']);
            }
        }
        $this->catat('Gagal'); return $this->go('login', 'Email atau password salah.');
    }

    public const KENDARAAN = ['Motor' => [10000, 2500], 'Motor XL' => [13000, 3200], 'Motor XXL' => [16000, 4000], 'Mobil' => [20000, 5000], 'Mobil XL' => [28000, 6500], 'Mobil XXL' => [38000, 8500]];

    public function register()
    {
        $reg = session('reg');
        if (! $this->request->is('post')) return $this->page('register', ['reg' => $reg]);
        if ($this->in('ulang')) { session()->remove('reg'); return redirect()->to(site_url('register')); }
        if (! $reg || $this->in('otp') === '') {
            $email = strtolower($this->in('email'));
            if ($this->in('name') === '' || ! str_ends_with($email, '@gmail.com') || strlen($this->in('password')) < 6) return $this->go('register', 'Isi nama, email @gmail.com, dan password minimal 6 huruf.');
            if (in_array($email, array_column($this->db()['users'], 'email'), true)) return $this->go('register', 'Email sudah terdaftar.');
            session()->set('reg', ['name' => $this->in('name'), 'email' => $email, 'password' => password_hash($this->in('password'), PASSWORD_DEFAULT), 'otp' => (string) random_int(1000, 9999), 'coba' => 0]);
            return $this->go('register', 'Kode verifikasi sudah dikirim.');
        }
        if ($this->in('otp') !== $reg['otp']) {
            if (++$reg['coba'] >= 5) { session()->remove('reg'); return $this->go('register', 'Terlalu banyak percobaan. Daftar ulang.'); }
            session()->set('reg', $reg); return $this->go('register', 'Kode salah.');
        }
        Store::run(function (&$d) use ($reg) {
            $id = max(array_keys($d['users'])) + 1;
            $d['users'][$id] = ['id' => $id, 'name' => $reg['name'], 'email' => $reg['email'], 'role' => 'pembeli', 'password' => $reg['password'], 'pin' => password_hash('123', PASSWORD_DEFAULT), 'saldo' => 0];
        });
        session()->remove('reg');
        return $this->go('login', 'Akun terverifikasi. Silakan masuk.');
    }

    public function lapor()
    {
        $me = $this->me();
        if (! $me) return $this->go('login', 'Masuk dulu.');
        if (! $this->request->is('post')) return $this->page('lapor');
        $isi = mb_substr($this->in('isi'), 0, 500); $jenis = $this->in('jenis');
        if ($isi === '') return $this->go('lapor', 'Tulis dulu laporannya.');
        Store::run(function (&$d) use ($me, $isi, $jenis) { $d['lapor'][] = ['user' => $me['id'], 'jenis' => $jenis, 'isi' => $isi, 'at' => date('d M Y H:i')]; });
        return $this->go('lapor', 'Laporan terkirim ke admin.');
    }

    public function main(string $game) { return $this->page('main', ['game' => $game]); }

    public function call(int $id)
    {
        $me = $this->me(); $o = $this->db()['orders'][$id] ?? null;
        if (! $me || ! $o || empty($o['driver']) || ! in_array($me['id'], [$o['buyer'], $o['driver']], true)) return $this->response->setStatusCode(403);
        if ($this->request->is('post')) {
            $t = $this->in('type'); $sdp = (string) $this->request->getPost('sdp');
            Store::run(function (&$d) use ($id, $me, $t, $sdp) {
                if ($t === 'offer') $d['orders'][$id]['call'] = ['from' => $me['id'], 'offer' => $sdp, 'at' => time()];
                if ($t === 'answer' && isset($d['orders'][$id]['call'])) $d['orders'][$id]['call']['answer'] = $sdp;
                if ($t === 'end') unset($d['orders'][$id]['call']);
            });
        }
        $c = $this->db()['orders'][$id]['call'] ?? null;
        if ($c && time() - $c['at'] > 3600) $c = null;
        return $this->response->setJSON(['call' => $c, 'me' => $me['id']]);
    }

    public function panggilan()
    {
        $me = $this->me();
        if ($me) foreach ($this->db()['orders'] as $o) {
            $c = $o['call'] ?? null;
            if ($c && empty($c['answer']) && time() - $c['at'] < 60 && $c['from'] !== $me['id'] && in_array($me['id'], [$o['buyer'], $o['driver'] ?? 0], true))
                return $this->response->setJSON(['id' => $o['id'], 'nama' => $this->db()['users'][$c['from']]['name'], 'csrf' => csrf_hash()]);
        }
        return $this->response->setJSON(['id' => null]);
    }

    /** Simpan foto unggahan (JPG/PNG/WEBP, maks 2 MB); selain itu pakai nilai lama. */
    private function unggah(string $lama): string
    {
        $f = $this->request->getFile('file');
        if (! $f || ! $f->isValid() || $f->getSize() > 2000000) return $lama;
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][@getimagesize($f->getTempName())[2] ?? 0] ?? '';
        if (! $ext) return $lama;
        $nama = bin2hex(random_bytes(8)) . '.' . $ext;
        $f->move(FCPATH . 'img/produk', $nama);
        return 'img/produk/' . $nama;
    }

    public function logout() { session()->destroy(); return redirect()->to(site_url('/')); }

    public function add(int $id)
    {
        if (($this->me()['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli untuk memesan.');
        $p = $this->db()['products'][$id] ?? null;
        if ($p && (! empty($p['habis']) || ! empty($this->db()['users'][$p['seller']]['tutup']))) return redirect()->back()->with('msg', 'Menu habis atau toko sedang tutup.');
        if ($p) { $c = session('cart') ?? []; $c[$id] = ($c[$id] ?? 0) + 1; session()->set('cart', $c); }
        return redirect()->back()->with('msg', ($p['name'] ?? 'Produk') . ' masuk keranjang.');
    }

    public function checkout()
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli dulu.');
        if (! $this->request->is('post')) return $this->page('checkout');
        if ($this->in('clear')) { session()->remove('cart'); return $this->go('checkout', 'Keranjang dikosongkan.'); }
        $pay = $this->in('pay'); $cart = session('cart') ?? [];
        if (! $cart || ! $this->metode($pay)) return $this->go('checkout', 'Keranjang kosong atau metode belum dipilih.');
        if ($pay !== 'cod' && ! password_verify($this->in('pin'), $me['pin'])) return $this->go('checkout', 'PIN salah.');
        $err = Store::run(function (&$d) use ($me, $pay, $cart) {
            $groups = [];
            foreach ($cart as $id => $qty) if (($p = $d['products'][$id] ?? null) && (! empty($p['habis']) || ! empty($d['users'][$p['seller']]['tutup']))) return $p['name'] . ' sedang tidak tersedia. Kosongkan keranjang lalu pilih lagi.';
            foreach ($cart as $id => $qty) if ($p = $d['products'][$id] ?? null) $groups[$p['seller']][] = ['id' => $id, 'name' => $p['name'], 'qty' => $qty, 'price' => $p['price']];
            if (! $groups) return 'Produk sudah tidak tersedia.';
            $totals = array_map(fn ($g) => array_sum(array_map(fn ($i) => $i['qty'] * $i['price'], $g)), $groups);
            if ($pay === 'saldo') {
                if ($d['users'][$me['id']]['saldo'] < array_sum($totals)) return 'Saldo tidak cukup.';
                $d['users'][$me['id']]['saldo'] -= array_sum($totals);
            }
            foreach ($groups as $seller => $items) {
                $id = count($d['orders']) + 1;
                $d['orders'][$id] = ['id' => $id, 'buyer' => $me['id'], 'seller' => $seller, 'items' => $items, 'total' => $totals[$seller], 'pay' => $pay, 'status' => 'Menunggu', 'catatan' => mb_substr($this->in('catatan'), 0, 200), 'alamat' => $d['users'][$me['id']]['alamat'] ?? '', 'at' => date('d M Y H:i')];
                Store::notify($d, $seller, "Pesanan baru #$id");
            }
            return null;
        });
        if ($err) return $this->go('checkout', $err);
        session()->remove('cart');
        return $this->go('pesanan', 'Pesanan tersimpan. Menunggu penjual.');
    }

    public const LOKASI = [
        'Universitas Indonesia Salemba' => [-6.1954, 106.8491], 'Universitas Trisakti' => [-6.1676, 106.7905],
        'Universitas Atma Jaya' => [-6.2188, 106.8148], 'Gedung Sate Khas Sarinah' => [-6.1875, 106.8241],
        'Hotel Indonesia Kempinski' => [-6.1949, 106.8221], 'Hotel Borobudur' => [-6.1704, 106.8370],
        'Grand Indonesia' => [-6.1951, 106.8200], 'Stasiun Gambir' => [-6.1767, 106.8306],
        'Gelora Bung Karno' => [-6.2186, 106.8019], 'Blok M Plaza' => [-6.2444, 106.7976],
    ];

    private function metode(string $pay): bool { return in_array($pay, ['saldo', 'qris', 'va', 'cod'], true); }

    public function ojek()
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli untuk pesan ojek.');
        if (! $this->request->is('post')) return $this->page('ojek', ['lokasi' => self::LOKASI]);
        $a = self::LOKASI[$this->in('dari')] ?? null; $b = self::LOKASI[$this->in('ke')] ?? null; $pay = $this->in('pay');
        if (! $a || ! $b || $a === $b || ! $this->metode($pay)) return $this->go('ojek', 'Pilih dua lokasi yang berbeda dan metode bayar.');
        if ($pay !== 'cod' && ! password_verify($this->in('pin'), $me['pin'])) return $this->go('ojek', 'PIN salah.');
        $jenis = isset(self::KENDARAAN[$this->in('jenis')]) ? $this->in('jenis') : 'Motor'; [$min, $per] = self::KENDARAAN[$jenis];
        $km = hypot(($a[0] - $b[0]) * 111, ($a[1] - $b[1]) * 110.4);
        $total = (int) max($min, ceil($km) * $per);
        $err = Store::run(function (&$d) use ($me, $pay, $total, $jenis) {
            if ($pay === 'saldo') {
                if ($d['users'][$me['id']]['saldo'] < $total) return 'Saldo belum cukup, top up dulu yuk.';
                $d['users'][$me['id']]['saldo'] -= $total;
            }
            $id = count($d['orders']) + 1;
            $item = $jenis . ': ' . $this->in('dari') . ' ke ' . $this->in('ke');
            $d['orders'][$id] = ['id' => $id, 'buyer' => $me['id'], 'seller' => 3, 'ride' => $jenis, 'items' => [['name' => $item, 'qty' => 1, 'price' => $total]], 'total' => $total, 'pay' => $pay, 'status' => 'Mencari driver', 'at' => date('d M Y H:i')];
        });
        return $err ? $this->go('ojek', $err) : $this->go('pesanan', 'Ojek dipesan. Tunggu driver terima, ya.');
    }

    public function topup()
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli dulu.');
        if (! $this->request->is('post')) return $this->page('topup');
        $n = (int) $this->in('nominal');
        if ($n < 10000 || $n > 2000000 || ! password_verify($this->in('pin'), $me['pin'])) return $this->go('topup', 'PIN salah, atau nominal di luar Rp10.000 sampai Rp2.000.000.');
        Store::run(function (&$d) use ($me, $n) { $d['users'][$me['id']]['saldo'] += $n; });
        return $this->go('topup', 'Asyik, saldo bertambah!');
    }

    public const LAYANAN = ['listrik' => 'Bayar Listrik', 'pulsa' => 'Beli Pulsa', 'paket' => 'Paket Data', 'transfer' => 'Transfer', 'mlbb' => 'Mobile Legends', 'pubg' => 'PUBG Mobile', 'ff' => 'Free Fire'];
    public const VOUCHER = [
        'mlbb' => [20000 => '86 Diamond', 40000 => '172 Diamond', 60000 => '257 Diamond', 160000 => '706 Diamond'],
        'pubg' => [15000 => '60 UC', 75000 => '325 UC', 150000 => '660 UC', 370000 => '1800 UC'],
        'ff' => [10000 => '70 Diamond', 20000 => '140 Diamond', 50000 => '355 Diamond', 100000 => '720 Diamond'],
    ];
    public const BANK = ['Nabil Pay', 'GoPay', 'BRI', 'BNI', 'BCA', 'Mandiri', 'CIMB'];
    public const PAKET = [25000 => '5 GB, 7 hari', 50000 => '12 GB, 30 hari', 100000 => '30 GB, 30 hari', 150000 => '60 GB, 30 hari'];

    public function bayar(string $jenis)
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli dulu.');
        if (! isset(self::LAYANAN[$jenis])) return redirect()->to(site_url('/'));
        if (! $this->request->is('post')) return $this->page('bayar', ['jenis' => $jenis, 'cek' => null]);
        $back = 'bayar/' . $jenis; $to = $this->in('tujuan'); $bank = $this->in('bank');
        $pola = ['listrik' => '/^\d{11,12}$/', 'pulsa' => '/^08\d{8,11}$/', 'paket' => '/^08\d{8,11}$/', 'transfer' => '/^\d{8,16}$/', 'mlbb' => '/^\d{5,14}$/', 'pubg' => '/^\d{5,14}$/', 'ff' => '/^\d{5,14}$/'][$jenis];
        $target = null;
        if ($jenis === 'transfer' && $bank === 'Nabil Pay') {
            foreach ($this->db()['users'] as $u) if (strcasecmp($u['email'], $to) === 0 && $u['id'] !== $me['id']) $target = $u;
            if (! $target) return $this->go($back, 'Email penerima tidak ditemukan.');
        } elseif (! preg_match($pola, $to) || ($jenis === 'transfer' && ! in_array($bank, self::BANK, true))) {
            return $this->go($back, 'Nomor tujuan tidak sesuai.');
        }
        $dummy = ['Pak Priyono', 'Bu Lestari', 'Pak Budiman', 'Bu Ratna', 'Pak Hendra', 'Bu Wulan'];
        $nama = $target['name'] ?? $dummy[crc32($to) % count($dummy)];
        if ($this->in('aksi') === 'cek') return $this->page('bayar', ['jenis' => $jenis, 'cek' => compact('to', 'bank', 'nama')]);
        $n = (int) $this->in('nominal');
        $ok = isset(self::VOUCHER[$jenis]) ? isset(self::VOUCHER[$jenis][$n]) : ($jenis === 'paket' ? isset(self::PAKET[$n]) : ($n >= ($jenis === 'listrik' ? 50000 : 10000) && $n <= ($jenis === 'listrik' ? 1000000 : 2000000)));
        if (! $ok) return $this->go($back, 'Nominal di luar batas.');
        if (! password_verify($this->in('pin'), $me['pin'])) return $this->go($back, 'PIN salah.');
        $token = null;
        $err = Store::run(function (&$d) use ($me, $jenis, $to, $n, $target, $nama, $bank, &$token) {
            if ($d['users'][$me['id']]['saldo'] < $n) return 'Saldo tidak cukup, top up dulu.';
            if ($target) { $d['users'][$target['id']]['saldo'] += $n; Store::notify($d, $target['id'], "Transfer masuk dari {$me['name']}"); }
            $d['users'][$me['id']]['saldo'] -= $n;
            if ($jenis === 'listrik') {
                do { $token = sprintf('%06d%06d', random_int(0, 999999), random_int(0, 999999)); } while (in_array($token, array_column($d['token'] ?? [], 'token'), true));
                $d['token'][] = ['user' => $me['id'], 'meter' => $to, 'token' => $token, 'kwh' => round($n / 1444.7, 2), 'dipakai' => false];
            }
            $d['trx'][] = ['user' => $me['id'], 'label' => self::LAYANAN[$jenis] . ' ' . ($jenis === 'transfer' ? $bank . ' ' : '') . $to . ' a.n. ' . $nama, 'total' => $n, 'at' => date('d M Y H:i')];
        });
        $r = $this->go($back, $err ?: self::LAYANAN[$jenis] . ' berhasil.');
        return $token ? $r->with('token', $token) : $r;
    }

    public function aksi(int $id, string $act)
    {
        $me = $this->me();
        if (! $me) return $this->go('login', 'Masuk dulu.');
        $stars = max(1, min(5, (int) $this->in('bintang'))); $komen = mb_substr($this->in('komentar'), 0, 300);
        Store::run(function (&$d) use ($id, $act, $me, $stars, $komen) {
            if (! isset($d['orders'][$id])) return;
            $o = &$d['orders'][$id];
            if ($act === 'ambil' && in_array($me['role'], ['driver', 'kurir'], true) && $o['status'] === 'Mencari driver' && empty($me['off']) && (! isset($o['ride']) || empty($me['armada']) || str_starts_with($o['ride'], $me['armada']))) { $o['driver'] = $me['id']; $o['status'] = 'Diantar'; Store::notify($d, $o['buyer'], "Driver {$me['name']} mengambil pesanan #$id"); }
            if ($act === 'sampai' && ($o['driver'] ?? 0) === $me['id'] && $o['status'] === 'Diantar') { $o['status'] = 'Selesai'; Store::notify($d, $o['buyer'], "Pesanan #$id sudah sampai."); }
            if ($act === 'nilai' && $o['buyer'] === $me['id'] && $o['status'] === 'Selesai' && empty($o['rating'])) $o['rating'] = ['bintang' => $stars, 'komentar' => $komen, 'nama' => $me['name']];
        });
        return $this->go('pesanan', 'Pesanan diperbarui.');
    }

    public function chat(int $id)
    {
        $me = $this->me(); $o = $this->db()['orders'][$id] ?? null;
        if (! $me || ! $o || empty($o['driver']) || ! in_array($me['id'], [$o['buyer'], $o['driver']], true)) return $this->go('pesanan', 'Chat tidak tersedia.');
        if (! $this->request->is('post')) return $this->page('chat', ['o' => $o]);
        $text = mb_substr($this->in('text'), 0, 500); $img = '';
        $f = $this->request->getFile('gambar');
        if ($f && $f->isValid()) {
            $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][@getimagesize($f->getTempName())[2] ?? 0] ?? '';
            if (! $ext || $f->getSize() > 2000000) return $this->go("chat/$id", 'Gambar harus JPG, PNG, atau WEBP, maksimal 2 MB.');
            $name = bin2hex(random_bytes(8)) . '.' . $ext;
            $f->move(FCPATH . 'img/chat', $name); $img = 'img/chat/' . $name;
        }
        if ($text !== '' || $img) Store::run(function (&$d) use ($id, $me, $text, $img) { Store::notify($d, $d['orders'][$id]['buyer'] === $me['id'] ? $d['orders'][$id]['driver'] : $d['orders'][$id]['buyer'], "Pesan baru dari {$me['name']}"); $d['orders'][$id]['chat'][] = ['from' => $me['id'], 'text' => $text, 'img' => $img, 'at' => date('H:i')]; });
        return redirect()->to(site_url("chat/$id"));
    }

    public function game()
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'pembeli') return $this->go('login', 'Masuk sebagai pembeli untuk main.');
        if (! $this->request->is('post')) return $this->page('game');
        $aksi = $this->in('aksi');
        if ($aksi === 'tukar' && ! password_verify($this->in('pin'), $me['pin'])) return $this->go('game', 'PIN salah.');
        $msg = Store::run(function (&$d) use ($me, $aksi) {
            $u = &$d['users'][$me['id']]; $today = date('Y-m-d');
            $u['poin'] ??= 0; $u['hari'] ??= 0;
            if ($aksi === 'klaim') {
                if (($u['klaim'] ?? '') === $today) return 'Hadiah hari ini sudah diambil.';
                $u['klaim'] = $today; $u['hari']++;
                $bonus = $u['hari'] % 30 === 0 ? 500 : 0;
                $u['poin'] += 10 + $bonus;
                return $bonus ? 'Hari ke-30! Bonus 500 poin.' : 'Dapat 10 poin.';
            }
            if ($aksi === 'tebak') {
                if (($u['tgl'] ?? '') !== $today) { $u['tgl'] = $today; $u['main'] = 0; }
                if ($u['main'] >= 3) return 'Jatah 3 tebakan hari ini habis.';
                $u['main']++; $angka = random_int(1, 5);
                if ((int) $this->in('angka') !== $angka) return "Belum pas, angkanya $angka.";
                $u['poin'] += 20; return 'Tepat! Dapat 20 poin.';
            }
            if ($aksi === 'tukar') {
                if ($u['poin'] < 100) return 'Butuh minimal 100 poin.';
                $u['poin'] -= 100; $u['saldo'] += 10000; return '100 poin jadi saldo Rp10.000.';
            }
            return 'Aksi tidak dikenal.';
        });
        return $this->go('game', $msg);
    }

    public function orders() { return $this->me() ? $this->page('orders') : $this->go('login', 'Masuk dulu.'); }

    public function decide(int $id, string $act)
    {
        $me = $this->me();
        Store::run(function (&$d) use ($id, $act, $me) {
            $o = $d['orders'][$id] ?? null;
            if (! $o || ! $me || $o['seller'] !== $me['id'] || $o['status'] !== 'Menunggu' || ! in_array($act, ['terima', 'tolak'], true)) return;
            $d['orders'][$id]['status'] = $act === 'terima' ? 'Mencari driver' : 'Ditolak';
            Store::notify($d, $o['buyer'], "Pesanan #$id " . ($act === 'terima' ? 'disetujui toko.' : 'ditolak toko.'));
            if ($act === 'tolak' && $o['pay'] === 'saldo') {
                $d['users'][$o['buyer']]['saldo'] += $o['total'];
                $d['orders'][$id]['status'] = 'Ditolak, saldo dikembalikan';
            }
        });
        return $this->go('pesanan', 'Status pesanan diperbarui.');
    }

    public function store()
    {
        $me = $this->me();
        if (($me['role'] ?? '') !== 'penjual') return $this->go('login', 'Masuk sebagai penjual.');
        if (! $this->request->is('post')) return $this->page('store');
        $name = $this->in('name'); $price = (int) $this->in('price'); $cat = $this->in('cat'); $photo = $this->in('photo');
        if ($name === '' || $price < 1 || ! isset(Store::names()[$cat])) return $this->go('toko', 'Lengkapi nama, harga, dan kategori.');
        Store::run(function (&$d) use ($me, $name, $price, $cat, $photo) {
            $id = (int) $this->in('id');
            if (($d['products'][$id]['seller'] ?? null) !== $me['id']) $id = $d['products'] ? max(array_keys($d['products'])) + 1 : 1;
            $old = $d['products'][$id]['photo'] ?? '';
            $d['products'][$id] = ['id' => $id, 'seller' => $me['id'], 'cat' => $cat, 'name' => $name, 'price' => $price, 'photo' => $this->unggah(preg_match('#^https?://#', $photo) ? $photo : $old)] + ($d['products'][$id] ?? []);
        });
        return $this->go('toko', 'Produk disimpan.');
    }

    public function delete(int $id)
    {
        $me = $this->me();
        Store::run(function (&$d) use ($id, $me) { if ($me && ($d['products'][$id]['seller'] ?? null) === $me['id']) unset($d['products'][$id]); });
        return $this->go('toko', 'Produk dihapus.');
    }
}
