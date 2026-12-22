<?php
// Unduh foto produk dari Pexels. Pakai: php ambil-foto.php API_KEY  (gratis di pexels.com/api)
require __DIR__ . '/app/Libraries/Store.php';
$key = $argv[1] ?? exit("Pakai: php ambil-foto.php API_KEY\n");
@mkdir($dir = __DIR__ . '/public/img/menu', 0777, true);
foreach (\App\Libraries\Store::names() as $cat => $list) foreach ($list as $n) {
    $file = $dir . '/' . strtolower(str_replace(' ', '-', $n)) . '.jpg';
    if (is_file($file)) continue;
    $en = ['Nasi Goreng'=>'fried rice','Mie Goreng'=>'fried noodles','Ayam Geprek'=>'crispy fried chicken chili','Sate Ayam'=>'chicken satay','Bakso'=>'meatball soup','Soto Ayam'=>'chicken soup','Rendang'=>'beef curry','Es Teh'=>'iced tea','Es Jeruk'=>'orange juice','Kopi Susu'=>'iced milk coffee','Kaos'=>'t-shirt','Kemeja'=>'shirt','Tas Ransel'=>'backpack','Jam Tangan'=>'wristwatch','Kacamata'=>'eyeglasses','Topi'=>'cap','Payung'=>'umbrella','Bantal'=>'pillow','Boneka'=>'teddy bear','Sepatu Sneakers'=>'sneakers'];
    $q = ($en[$n] ?? $n) . ($cat === 'Barang' ? ' product' : ($cat === 'Minuman' ? ' drink' : ' food'));
    $res = @file_get_contents('https://api.pexels.com/v1/search?orientation=landscape&per_page=15&query=' . rawurlencode($q), false, stream_context_create(['http' => ['header' => "Authorization: $key"]]));
    if ($res === false) exit("Gagal menghubungi Pexels. Cek API key dan internet.\n");
    $list2 = json_decode($res, true)['photos'] ?? [];
    foreach ($list2 as $p) {
        if (preg_match('/\b(man|woman|person|people|girl|boy|hand|hands|chef)\b/i', $p['alt'] ?? '')) continue;
        if ($img = @file_get_contents($p['src']['large'])) { file_put_contents($file, $img); echo "OK $n\n"; break; }
    }
}
$kurang = 0; foreach (\App\Libraries\Store::names() as $l) foreach ($l as $n) if (!is_file($dir . '/' . strtolower(str_replace(' ', '-', $n)) . '.jpg')) { $kurang++; echo "Belum ada: $n\n"; }
echo "Kurang: $kurang\n";
