// Foto produk dari Wikipedia (urutan judul sama dengan daftar di Store::names)
(async () => {
const imgs = [...document.querySelectorAll('img[data-foto]')], hero = document.querySelector('.hero');
if (!imgs.length && !hero) return;
const nama = JSON.parse(document.body.dataset.nama);
const judul = 'Nasi goreng|Mie goreng|Ayam geprek|Satay|Bakso|Soto (food)|Rendang|Gado-gado|Nasi uduk|Bubur ayam|Pempek|Siomay|Murtabak|Ketoprak|Rawon|Nasi Padang|Ayam bakar|Ikan bakar|Cap cai|Char kway teow|Hamburger|Pizza|French fries|Dim sum|Ramen|Sushi|Spaghetti|Roti bakar|Pisang goreng|Batagor|Lontong sayur|Teh botol|Orange juice|Kopi susu|Cappuccino|Caffè americano|Latte|Matcha|Thai tea|Cendol|Es campur|Es doger|Ginger tea|Bajigur|Avocado|Mango|Guava|Strawberry juice|Cantaloupe|Watermelon|Coconut water|Chocolate milk|Milkshake|Bubble tea|Lemon tea|Teh tarik|Iced coffee|Bottled water|Yogurt|Soft drink|Espresso|Hot chocolate|T-shirt|Dress shirt|Hoodie|Jacket|Jeans|Sneakers|Sandal|Backpack|Wallet|Cap|Watch|Glasses|Headphones|Headset (audio)|Loudspeaker|Battery charger|AC adapter|USB|Computer mouse|Computer keyboard|USB flash drive|Balanced-arm lamp|Water bottle|Lunchbox|Umbrella|Notebook|Ballpoint pen|Stuffed toy|Pillow|Motorcycle helmet|Sarong'.split('|');
const semua = [...judul, 'Rice terrace'], url = {};
for (let i = 0; i < semua.length; i += 50) {
  const q = new URLSearchParams({ action: 'query', format: 'json', origin: '*', redirects: 1, prop: 'pageimages', piprop: 'thumbnail', pilicense: 'any', pilimit: 50, pithumbsize: 960, titles: semua.slice(i, i + 50).join('|') });
  try {
    const r = (await (await fetch('https://en.wikipedia.org/w/api.php?' + q)).json()).query;
    const asal = {}; [...(r.normalized || []), ...(r.redirects || [])].forEach(x => asal[x.to] = asal[x.from] || x.from);
    Object.values(r.pages).forEach(p => p.thumbnail && (url[asal[p.title] || p.title] = p.thumbnail.source));
  } catch {}
}
imgs.forEach(im => { const u = url[judul[nama.indexOf(im.dataset.foto)]]; if (u) im.src = u; });
if (hero && url['Rice terrace']) hero.style.setProperty('--foto', `url("${url['Rice terrace']}")`);
})();
