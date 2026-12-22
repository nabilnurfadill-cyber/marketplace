// Telepon suara (WebRTC, sinyal lewat server)
const telp = document.getElementById('telp');
if (telp) {
  const tutup = document.getElementById('tutup'), url = telp.dataset.url;
  let pc, mic, incoming, mengirim;
  const api = async body => (await fetch(url, body ? { method: 'POST', headers: { 'X-CSRF-TOKEN': telp.dataset.csrf, 'X-Requested-With': 'XMLHttpRequest' }, body: new URLSearchParams(body) } : {})).json();
  const selesai = () => { pc?.close(); mic?.getTracks().forEach(t => t.stop()); pc = null; window.calling = false; telp.disabled = false; telp.textContent = 'Telepon'; tutup.hidden = true; };
  const siap = async () => {
    mic = await navigator.mediaDevices.getUserMedia({ audio: true });
    pc = new RTCPeerConnection({ iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] });
    mic.getTracks().forEach(t => pc.addTrack(t, mic));
    pc.ontrack = e => document.getElementById('suara').srcObject = e.streams[0];
    window.calling = true; tutup.hidden = false;
  };
  const sdp = async d => {
    await pc.setLocalDescription(d);
    await new Promise(r => { if (pc.iceGatheringState === 'complete') r(); pc.onicegatheringstatechange = () => pc.iceGatheringState === 'complete' && r(); setTimeout(r, 2500); });
    return JSON.stringify(pc.localDescription);
  };
  telp.onclick = async () => {
    try {
      await siap(); telp.disabled = true;
      if (incoming) { await pc.setRemoteDescription(JSON.parse(incoming)); await api({ type: 'answer', sdp: await sdp(await pc.createAnswer()) }); telp.textContent = 'Tersambung'; incoming = null; }
      else { telp.textContent = 'Memanggil...'; mengirim = true; await api({ type: 'offer', sdp: await sdp(await pc.createOffer()) }); mengirim = false; }
    } catch (e) { selesai(); alert('Mikrofon tidak bisa dipakai. Izinkan akses mikrofon.'); }
  };
  tutup.onclick = async () => { selesai(); await api({ type: 'end' }); };
  setInterval(async () => {
    const { call, me } = await api(); if (mengirim) return;
    if (!call) { if (pc && telp.textContent !== 'Telepon') selesai(); incoming = null; if (!pc) { window.calling = false; telp.textContent = 'Telepon'; } return; }
    if (!pc && call.from !== me && !call.answer) { incoming = call.offer; window.calling = true; telp.textContent = 'Angkat telepon'; }
    if (pc && call.from === me && call.answer && !pc.remoteDescription) { await pc.setRemoteDescription(JSON.parse(call.answer)); telp.textContent = 'Tersambung'; }
  }, 2500);
}
// Mini game
const papan = document.getElementById('papan');
if (papan) {
  const info = document.getElementById('info'), jenis = papan.dataset.game;
  const kotak = (isi, klik, cls = '') => { const b = document.createElement('button'); b.type = 'button'; b.textContent = isi; b.className = cls; b.onclick = klik; papan.append(b); };
  papan.className = jenis;
  if (jenis === 'xo') {
    const s = Array(9).fill(''), garis = ['012','345','678','036','147','258','048','246'];
    const menang = p => garis.some(g => [...g].every(i => s[i] === p));
    let akhir = false;
    const gambar = () => { papan.innerHTML = ''; s.forEach((v, i) => kotak(v, () => {
      if (v || akhir) return; s[i] = 'X';
      const kosong = () => s.map((x, k) => x ? -1 : k).filter(k => k >= 0);
      if (!menang('X') && kosong().length) {
        const cari = p => kosong().find(k => { s[k] = p; const m = menang(p); s[k] = ''; return m; });
        s[cari('O') ?? cari('X') ?? (s[4] ? kosong()[Math.random() * kosong().length | 0] : 4)] = 'O';
      }
      akhir = menang('X') || menang('O') || !kosong().length;
      info.textContent = menang('X') ? 'Kamu menang!' : menang('O') ? 'Komputer menang.' : akhir ? 'Seri.' : '';
      gambar();
    })); };
    gambar();
  }
  if (jenis === 'memori') {
    const kartu = [...'ABCDEFGHABCDEFGH'].sort(() => Math.random() - .5);
    let buka = [], cocok = 0, langkah = 0;
    kartu.forEach(h => kotak('', e => {
      const b = e.target; if (b.textContent || buka.length > 1) return;
      b.textContent = h; buka.push(b);
      if (buka.length === 2) { langkah++; if (buka[0].textContent === buka[1].textContent) { cocok++; buka = []; info.textContent = cocok === 8 ? `Selesai dalam ${langkah} langkah!` : ''; } else setTimeout(() => { buka.forEach(x => x.textContent = ''); buka = []; }, 700); }
    }));
  }
  if (jenis === 'catur') {
    // Huruf besar = pemain (putih). Tanpa rokade dan en passant.
    const B = [...'rnbqkbnrpppppppp................................PPPPPPPPRNBQKBNR'];
    const simbol = { k: '♚', q: '♛', r: '♜', b: '♝', n: '♞', p: '♟' }, nilai = { p: 1, n: 3, b: 3, r: 5, q: 9, k: 100 };
    const putih = p => p !== '.' && p === p.toUpperCase();
    const arah = { r: [[1,0],[-1,0],[0,1],[0,-1]], b: [[1,1],[1,-1],[-1,1],[-1,-1]], n: [[1,2],[2,1],[-1,2],[-2,1],[1,-2],[2,-1],[-1,-2],[-2,-1]] };
    arah.q = arah.k = [...arah.r, ...arah.b];
    const pseudo = w => B.flatMap((p, i) => {
      if (p === '.' || putih(p) !== w) return [];
      const t = p.toLowerCase(), x = i % 8, y = i >> 3, out = [];
      const ada = (a, b) => a >= 0 && a < 8 && b >= 0 && b < 8;
      if (t === 'p') {
        const d = w ? -1 : 1;
        if (ada(x, y + d) && B[(y + d) * 8 + x] === '.') { out.push([i, (y + d) * 8 + x]); if (y === (w ? 6 : 1) && B[(y + 2 * d) * 8 + x] === '.') out.push([i, (y + 2 * d) * 8 + x]); }
        for (const dx of [-1, 1]) if (ada(x + dx, y + d)) { const j = (y + d) * 8 + x + dx; if (B[j] !== '.' && putih(B[j]) !== w) out.push([i, j]); }
      } else for (const [dx, dy] of arah[t]) for (let k = 1; ada(x + dx * k, y + dy * k); k++) {
        const j = (y + dy * k) * 8 + x + dx * k;
        if (B[j] === '.' || putih(B[j]) !== w) out.push([i, j]);
        if (B[j] !== '.' || t === 'n' || t === 'k') break;
      }
      return out;
    });
    const jalan = ([a, b]) => { const old = [a, b, B[a], B[b]]; B[b] = B[a]; B[a] = '.'; if (B[b].toLowerCase() === 'p' && (b < 8 || b > 55)) B[b] = putih(B[b]) ? 'Q' : 'q'; return old; };
    const balik = ([a, b, pa, pb]) => { B[a] = pa; B[b] = pb; };
    const skak = w => { const r = B.indexOf(w ? 'K' : 'k'); return pseudo(!w).some(m => m[1] === r); };
    const legal = w => pseudo(w).filter(m => { const u = jalan(m); const s = skak(w); balik(u); return !s; });
    const skor = () => B.reduce((s, p) => p === '.' ? s : s + (putih(p) ? -1 : 1) * nilai[p.toLowerCase()], 0);
    const cari = (d, w, a, b) => {
      if (!d) return skor();
      const ms = legal(w); if (!ms.length) return skak(w) ? (w ? 1000 : -1000) : 0;
      for (const m of ms) { const u = jalan(m), v = cari(d - 1, !w, a, b); balik(u); if (w) b = Math.min(b, v); else a = Math.max(a, v); if (a >= b) break; }
      return w ? b : a;
    };
    let pilih = null, sibuk = false;
    const cek = w => { if (!legal(w).length) { info.textContent = skak(w) ? (w ? 'Skakmat. Komputer menang.' : 'Skakmat. Kamu menang!') : 'Remis.'; return true; } info.textContent = skak(w) ? 'Skak!' : ''; };
    const komputer = () => {
      let best = -1e9, pil;
      for (const m of legal(false).sort(() => Math.random() - .5)) { const u = jalan(m), v = cari(2, true, -1e9, 1e9); balik(u); if (v > best) { best = v; pil = m; } }
      jalan(pil); sibuk = false; gambar(); cek(true);
    };
    const gambar = () => { papan.innerHTML = ''; const bisa = pilih === null ? [] : legal(true).filter(m => m[0] === pilih).map(m => m[1]);
      B.forEach((p, i) => kotak(simbol[p.toLowerCase()] ? simbol[p.toLowerCase()] + '\uFE0E' : '', () => {
        if (sibuk) return;
        if (bisa.includes(i)) { jalan([pilih, i]); pilih = null; sibuk = true; gambar(); if (!cek(false)) setTimeout(komputer, 250); }
        else { pilih = putih(B[i]) ? i : null; gambar(); }
      }, ((i + (i >> 3)) % 2 ? 'gelap' : 'terang') + (putih(p) ? ' w' : '') + (i === pilih ? ' pilihan' : '') + (bisa.includes(i) ? ' tuju' : '')));
    };
    gambar();
  }
}

// Mini game tambahan
if (papan) {
  const info = document.getElementById('info'), g = papan.dataset.game;
  const tombol = (t, f) => { const b = document.createElement('button'); b.type = 'button'; b.textContent = t; b.onclick = f; papan.append(b); return b; };
  if (g === 'suit') {
    const p = ['Batu', 'Gunting', 'Kertas']; let a = 0, b = 0;
    p.forEach((x, i) => tombol(x, () => { const k = Math.random() * 3 | 0, h = (k - i + 3) % 3; if (h === 1) a++; if (h === 2) b++; info.textContent = `Komputer: ${p[k]}. Kamu ${a}, komputer ${b}`; }));
  }
  if (g === 'tangkap') {
    let skor = 0, aktif = -1, sisa = 30;
    const s = [...Array(9)].map((_, i) => tombol('', () => { if (i === aktif && sisa) { skor++; s[i].className = ''; aktif = -1; } }));
    const t = setInterval(() => { s.forEach(x => x.className = ''); aktif = Math.random() * 9 | 0; s[aktif].className = 'on'; info.textContent = `Skor ${skor}, sisa ${--sisa} detik`; if (!sisa) { clearInterval(t); s[aktif].className = ''; info.textContent = `Selesai. Skor ${skor}`; } }, 1000);
  }
  if (g === 'simon') {
    const urut = []; let posisi = 0, main = false;
    const s = [1, 2, 3, 4].map((n, i) => tombol(n, () => { if (!main) return; if (i !== urut[posisi]) { main = false; info.textContent = `Salah. Skor ${urut.length - 1}`; return; } if (++posisi === urut.length) tambah(); }));
    const tambah = () => { main = false; posisi = 0; urut.push(Math.random() * 4 | 0); info.textContent = `Perhatikan, level ${urut.length}`; urut.forEach((i, n) => { setTimeout(() => s[i].className = 'on', 700 * n + 600); setTimeout(() => s[i].className = '', 700 * n + 1000); }); setTimeout(() => { main = true; info.textContent = 'Giliranmu'; }, 700 * urut.length + 500); };
    tambah();
  }
  if (g === 'ular') {
    const s = [...Array(144)].map(() => { const d = document.createElement('i'); papan.append(d); return d; });
    let ular = [65], arah = 1, makan = 70, t;
    const belok = a => { if (a !== -arah) arah = a; };
    const peta = { ArrowUp: -12, ArrowDown: 12, ArrowLeft: -1, ArrowRight: 1 };
    onkeydown = e => { if (peta[e.key]) { e.preventDefault(); belok(peta[e.key]); } };
    const kontrol = document.createElement('div'); kontrol.className = 'row';
    [['Kiri', -1], ['Atas', -12], ['Bawah', 12], ['Kanan', 1]].forEach(([n, a]) => { const b = document.createElement('button'); b.type = 'button'; b.textContent = n; b.onclick = () => belok(a); kontrol.append(b); });
    papan.after(kontrol);
    t = setInterval(() => {
      const h = ular[0], n = h + arah;
      if (n < 0 || n > 143 || (Math.abs(arah) === 1 && (n / 12 | 0) !== (h / 12 | 0)) || ular.includes(n)) { clearInterval(t); info.textContent = `Game over. Skor ${ular.length - 1}`; return; }
      ular.unshift(n);
      if (n === makan) { do makan = Math.random() * 144 | 0; while (ular.includes(makan)); } else ular.pop();
      s.forEach((d, i) => d.className = ular.includes(i) ? 'on' : i === makan ? 'food' : '');
      info.textContent = `Skor ${ular.length - 1}`;
    }, 220);
  }
}
