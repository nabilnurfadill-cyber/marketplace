<?php
namespace App\Libraries;

/** Database JSON: writable/database.json, dibuat otomatis. Hapus file itu untuk reset. */
class Store
{
    public static function run(callable $fn)
    {
        $h = fopen(WRITEPATH . 'database_v3.json', 'c+');
        flock($h, LOCK_EX);
        $db = json_decode(stream_get_contents($h), true) ?: self::seed();
        if (empty($db['armada'])) self::armada($db);
        $out = $fn($db);
        ftruncate($h, 0); rewind($h);
        fwrite($h, json_encode($db, JSON_PRETTY_PRINT));
        fclose($h);
        return $out;
    }

    /** Tambah 20 driver sekali saja, juga ke database lama. */
    private static function armada(array &$d): void
    {
        $hash = password_hash('password123', PASSWORD_DEFAULT); $pin = password_hash('123', PASSWORD_DEFAULT);
        foreach (explode(',', 'Agus,Bayu,Cahyo,Deni,Eko,Fajar,Galih,Hendra,Irfan,Joni,Kurnia,Lutfi,Mamat,Nanang,Opik,Putra,Rizki,Slamet,Tono,Wawan') as $i => $n) {
            $id = max(array_keys($d['users'])) + 1;
            $d['users'][$id] = ['id' => $id, 'name' => $n, 'email' => sprintf('driver%02d@gmail.com', $i + 1), 'role' => 'driver', 'password' => $hash, 'pin' => $pin, 'saldo' => 0,
                'armada' => $i < 10 ? 'Motor' : 'Mobil', 'plat' => 'B ' . (3101 + $i * 37) . ' ND'];
        }
        $d['armada'] = true;
    }

    public static function notify(array &$d, int $to, string $text): void
    {
        $d['notif'][] = ['id' => microtime(true), 'to' => $to, 'text' => mb_substr($text, 0, 200)];
        $d['notif'] = array_slice($d['notif'], -300);
    }

    public static function names(): array
    {
        return [
            'Makanan' => explode(',', 'Nasi Goreng,Mie Goreng,Ayam Geprek,Sate Ayam,Bakso,Soto Ayam,Rendang,Gado-gado,Nasi Uduk,Bubur Ayam,Pempek,Siomay,Martabak,Ketoprak,Rawon,Nasi Padang,Ayam Bakar,Ikan Bakar,Capcay,Kwetiau Goreng,Burger,Pizza,Kentang Goreng,Dimsum,Ramen,Sushi,Spaghetti,Roti Bakar,Pisang Goreng,Batagor,Lontong Sayur'),
            'Minuman' => explode(',', 'Es Teh,Es Jeruk,Kopi Susu,Cappuccino,Americano,Caffe Latte,Matcha Latte,Thai Tea,Es Cendol,Es Campur,Es Doger,Wedang Jahe,Bajigur,Jus Alpukat,Jus Mangga,Jus Jambu,Jus Stroberi,Jus Melon,Jus Semangka,Es Kelapa Muda,Susu Cokelat,Milkshake,Boba Milk Tea,Lemon Tea,Teh Tarik,Es Kopi Aren,Air Mineral,Yogurt,Soda Gembira,Espresso,Hot Chocolate'),
            'Barang' => explode(',', 'Kaos,Kemeja,Hoodie,Jaket,Celana Jeans,Sepatu Sneakers,Sandal,Tas Ransel,Dompet,Topi,Jam Tangan,Kacamata,Earphone,Headphone,Speaker,Power Bank,Charger,Kabel USB,Mouse,Keyboard,Flashdisk,Lampu Meja,Botol Minum,Kotak Makan,Payung,Buku Tulis,Pulpen,Boneka,Bantal,Helm,Sarung'),
        ];
    }

    private static function seed(): array
    {
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $pin  = password_hash('123', PASSWORD_DEFAULT);
        $db = ['users' => [], 'products' => [], 'orders' => []];
        $add = function (string $name, string $email, string $role) use (&$db, $hash, $pin) {
            $id = count($db['users']) + 1;
            $db['users'][$id] = compact('id', 'name', 'email', 'role') + ['password' => $hash, 'pin' => $pin, 'saldo' => 0];
            return $id;
        };
        $add('Nabil', 'nabil@gmail.com', 'admin');
        $add('Bani', 'bani@gmail.com', 'pembeli');
        $add('Dodi', 'dodi@gmail.com', 'driver');
        $add('Sari', 'sari@gmail.com', 'kurir');
        $sellers = [];
        foreach (explode(',', 'Dapur Ayu,Warung Bima,Kedai Citra,Toko Dimas,Rasa Eka,Kopi Fajar,Sajian Gita,Gerai Hadi,Pojok Intan,Lapak Joko,Resto Kirana,Depot Lukman,Kios Maya,Dapoer Nanda,Teras Oki,Saung Putri,Bengkel Rasa Qori,Toko Rani,Kedai Surya,Galeri Tari') as $i => $n) {
            $sellers[] = $add($n, strtolower(substr(strrchr($n, ' '), 1)) . '@gmail.com', 'penjual');
        }
        foreach (self::names() as $cat => $list) {
            foreach ($list as $i => $n) {
                $id = count($db['products']) + 1;
                $price = $cat === 'Barang' ? 25000 + ($i * 37 % 40) * 5000 : ($cat === 'Makanan' ? 12000 : 6000) + ($i * 7 % 20) * 1000;
                $db['products'][$id] = ['id' => $id, 'seller' => $sellers[$i % 20], 'cat' => $cat, 'name' => $n, 'price' => $price, 'photo' => ''];
            }
        }
        return $db;
    }
}
