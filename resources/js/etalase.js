// Data katalog dikirim server lewat window.ETALASE (lihat landing.blade.php).
const E = window.ETALASE;
const NO_WA = E.wa;
const esc = t => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const IKON_LAIN = '<svg class="ikon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M8 16l16-8 16 8v16l-16 8-16-8z"/><path d="M8 16l16 8 16-8M24 24v16"/></svg>';
const IKON = {
  Rem: '<svg class="ikon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="24" cy="24" r="17"/><circle cx="24" cy="24" r="5"/><path d="M10 16a17 17 0 0 1 14-9v8a9 9 0 0 0-7 4z" fill="currentColor"/></svg>',
  Lampu: '<svg class="ikon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="20" cy="24" r="12"/><circle cx="20" cy="24" r="5"/><path d="M36 16l8-3M37 24h8M36 32l8 3"/></svg>',
  'Kaki-kaki': '<svg class="ikon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><circle cx="24" cy="7" r="3"/><circle cx="24" cy="41" r="3"/><path d="M24 10v4M24 34v4M18 14h12v20H18z"/><path d="M18 18l12 3M18 23l12 3M18 28l12 3"/></svg>',
  Body: '<svg class="ikon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"><path d="M5 32c2-12 10-18 19-18s17 6 19 18"/><path d="M5 32h7c1-6 6-10 12-10s11 4 12 10h7"/></svg>',
  Aksesoris: '<svg class="ikon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><ellipse cx="30" cy="15" rx="12" ry="8" transform="rotate(-15 30 15)"/><path d="M24 22l-9 18M11 40h8"/></svg>',
  Mesin: '<svg class="ikon" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M8 18h32v12H8z"/><circle cx="14" cy="24" r="2.5"/><circle cx="24" cy="24" r="2.5"/><circle cx="34" cy="24" r="2.5"/><path d="M8 18c0-5 4-8 8-8h16c4 0 8 3 8 8M8 30c0 5 4 8 8 8h16c4 0 8-3 8-8"/></svg>',
};
const KATEGORI = E.kategori;
const BARANG = E.barang;
const STATUS = { ada: 'Tersedia', sedikit: 'Sisa sedikit', habis: 'Habis' };
const rp = n => 'Rp ' + n.toLocaleString('id-ID');
const gerakBoleh = () => !matchMedia('(prefers-reduced-motion: reduce)').matches;

let kategori = 'Semua';
let kata = '';
const nota = new Map(); // id -> jumlah

const elRel = document.getElementById('rel');
const elKat = document.getElementById('kategori');
const elHitung = document.getElementById('hitung');
const elTombol = document.getElementById('tombolNota');
const elJml = document.getElementById('jmlNota');
const elTirai = document.getElementById('tirai');
const elStruk = document.getElementById('struk');
const elKirim = document.getElementById('kirim');
let pembeli = { nama: '', cara: 'ambil' };

['Semua', ...KATEGORI].forEach(k => {
  const c = document.createElement('button');
  c.type = 'button'; c.className = 'chip'; c.textContent = k;
  c.setAttribute('aria-pressed', k === kategori);
  c.onclick = () => { kategori = k; elKat.querySelectorAll('.chip').forEach(x => x.setAttribute('aria-pressed', x === c)); gambar(true); };
  elKat.appendChild(c);
});
document.getElementById('cari').addEventListener('input', e => { kata = e.target.value.toLowerCase().trim(); gambar(true); });

function cocok(b) {
  if (kategori !== 'Semua' && b.kat !== kategori) return false;
  if (!kata) return true;
  const teks = (b.nama + ' ' + b.cocok + ' ' + b.kat + ' ' + b.kata).toLowerCase();
  return kata.split(/\s+/).every(k => teks.includes(k));
}

function gambar(animasi) {
  const daftar = BARANG.filter(cocok);
  elHitung.textContent = daftar.length + ' barang' + (kategori !== 'Semua' ? ' di ' + kategori : '') + (kata ? ' cocok dengan "' + kata + '"' : '');
  elRel.innerHTML = '';
  if (!daftar.length) {
    elRel.innerHTML = '<div class="kosong">Belum ketemu part yang cocok. Coba kata lain, atau tanya langsung lewat WhatsApp.<br><button type="button" id="reset">Tampilkan semua barang</button></div>';
    document.getElementById('reset').onclick = () => { kata = ''; document.getElementById('cari').value = ''; kategori = 'Semua'; elKat.querySelectorAll('.chip').forEach((x, i) => x.setAttribute('aria-pressed', i === 0)); gambar(true); };
    return;
  }
  daftar.forEach((b, i) => {
    const el = document.createElement('article');
    el.className = 'label' + (b.status === 'habis' ? ' habis' : '') + (animasi && gerakBoleh() ? ' muncul' : '');
    if (animasi) el.style.animationDelay = Math.min(i, 8) * 35 + 'ms';
    const diNota = nota.has(b.id);
    el.innerHTML = `
      <div class="kartu">
        ${IKON[b.kat] || IKON_LAIN}
        ${b.status === 'habis' ? '<span class="stempel">HABIS</span>' : ''}
        <span class="kat">${esc(b.kat)}</span>
        <h3 class="nama">${esc(b.nama)}</h3>
        <p class="cocok">${esc(b.cocok.startsWith('universal') ? 'U' + b.cocok.slice(1) : 'Untuk ' + b.cocok)}</p>
        <div class="harga">${rp(b.harga)} <small>/ ${esc(b.satuan)}</small></div>
        <div class="bawah">
          <span class="status ${b.status}">${STATUS[b.status]}</span>
          ${b.status === 'habis'
            ? `<a class="tambah" style="text-decoration:none;text-align:center" target="_blank" rel="noopener" href="${esc(linkWa('Halo ' + E.nama + ', apakah ' + b.nama + ' (' + b.cocok + ') akan ada lagi?'))}">Tanya stok</a>`
            : `<button type="button" class="tambah ${diNota ? 'masuk' : ''}">${diNota ? 'Di nota (' + nota.get(b.id) + ')' : 'Tambah'}</button>`}
        </div>
      </div>`;
    el.addEventListener('animationend', () => el.classList.remove('muncul', 'ayun'));
    if (b.status !== 'habis') el.querySelector('.tambah').onclick = ev => tambah(b, ev.currentTarget, el);
    elRel.appendChild(el);
  });
}

function tambah(b, tombol, label) {
  nota.set(b.id, (nota.get(b.id) || 0) + 1);
  tombol.classList.add('masuk');
  tombol.textContent = 'Di nota (' + nota.get(b.id) + ')';
  segarkanTombol();
  if (!gerakBoleh()) return;
  label.classList.remove('ayun'); void label.offsetWidth; label.classList.add('ayun');
  // label kecil terbang ke tombol nota, sejalan dengan aksi (tidak menahan apa pun)
  const a = tombol.getBoundingClientRect(), t = elTombol.getBoundingClientRect();
  const f = document.createElement('div');
  f.className = 'terbang';
  f.style.left = a.left + 'px'; f.style.top = a.top + 'px';
  document.body.appendChild(f);
  f.animate([
    { transform: 'translate(0,0) rotate(0) scale(1)', opacity: 1 },
    { transform: `translate(${(t.left - a.left) * .5}px, ${(t.top - a.top) * .5 - 80}px) rotate(-12deg) scale(.9)`, opacity: 1, offset: .55 },
    { transform: `translate(${t.left - a.left + 6}px, ${t.top - a.top}px) rotate(8deg) scale(.4)`, opacity: .2 },
  ], { duration: 420, easing: 'cubic-bezier(.3,.6,.4,1)' }).onfinish = () => {
    f.remove();
    elTombol.classList.remove('denyut'); void elTombol.offsetWidth; elTombol.classList.add('denyut');
  };
}

function segarkanTombol() {
  const total = [...nota.values()].reduce((a, b) => a + b, 0);
  elJml.textContent = total;
  elTombol.hidden = total === 0;
}

function linkWa(pesan) { return 'https://wa.me/' + NO_WA + '?text=' + encodeURIComponent(pesan); }

function pesanNota() {
  const baris = [...nota].map(([id, q], i) => {
    const b = BARANG.find(x => x.id === id);
    return `${i + 1}. ${b.nama} x${q} = ${rp(b.harga * q)}`;
  });
  const total = [...nota].reduce((s, [id, q]) => s + BARANG.find(x => x.id === id).harga * q, 0);
  return ['Halo ' + E.nama + ', saya mau pesan:', ...baris, '', 'Perkiraan total: ' + rp(total),
    'Nama: ' + (pembeli.nama || '-'), pembeli.cara === 'ambil' ? 'Diambil di toko' : 'Minta dikirim, alamat: '].join('\n');
}

function gambarNota() {
  const total = [...nota].reduce((s, [id, q]) => s + BARANG.find(x => x.id === id).harga * q, 0);
  const tgl = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
  elStruk.innerHTML = `
    <div class="tengah"><strong>${esc(E.nama.toUpperCase())}</strong><br>Spare part motor<br>${tgl}</div>
    <hr>
    ${nota.size ? [...nota].map(([id, q]) => {
      const b = BARANG.find(x => x.id === id);
      return `<div class="item"><span class="n">${esc(b.nama)}</span><span>${rp(b.harga * q)}</span>
        <span class="qty"><button type="button" data-id="${id}" data-d="-1" aria-label="Kurangi ${esc(b.nama)}">-</button>${q} ${esc(b.satuan)}<button type="button" data-id="${id}" data-d="1" aria-label="Tambah ${esc(b.nama)}">+</button></span><span>@${rp(b.harga)}</span></div>`;
    }).join('') : '<p class="tengah">Nota masih kosong.</p>'}
    <hr>
    <div class="total"><span>PERKIRAAN</span><span>${rp(total)}</span></div>
    <p class="catatan">Total final dikonfirmasi admin toko.</p>
    <div class="isian">
      <label for="namaPembeli">Nama<input id="namaPembeli" value="${pembeli.nama.replace(/"/g, '&quot;')}" placeholder="Nama kamu"></label>
      <div class="pilih" role="radiogroup" aria-label="Cara ambil">
        <label><input type="radio" name="cara" value="ambil" ${pembeli.cara === 'ambil' ? 'checked' : ''}> Ambil di toko</label>
        <label><input type="radio" name="cara" value="kirim" ${pembeli.cara === 'kirim' ? 'checked' : ''}> Minta dikirim</label>
      </div>
    </div>`;
  elStruk.querySelectorAll('.qty button').forEach(bt => bt.onclick = () => {
    const id = +bt.dataset.id, q = (nota.get(id) || 0) + +bt.dataset.d;
    q > 0 ? nota.set(id, q) : nota.delete(id);
    segarkanTombol(); gambarNota(); gambar(false);
  });
  elStruk.querySelector('#namaPembeli').oninput = e => { pembeli.nama = e.target.value; perbaruiLink(); };
  elStruk.querySelectorAll('input[name=cara]').forEach(r => r.onchange = () => { pembeli.cara = r.value; perbaruiLink(); });
  perbaruiLink();
}
function perbaruiLink() {
  elKirim.href = linkWa(pesanNota());
  elKirim.setAttribute('aria-disabled', nota.size === 0);
}

elTombol.onclick = () => { elTirai.hidden = false; gambarNota(); document.getElementById('tutup').focus(); };
const tutup = () => { elTirai.hidden = true; elTombol.focus(); };
document.getElementById('tutup').onclick = tutup;
elTirai.onclick = e => { if (e.target === elTirai) tutup(); };
document.addEventListener('keydown', e => { if (e.key === 'Escape' && !elTirai.hidden) tutup(); });

// Jam buka dari config/toko.php: indeks 0 = Minggu, null = tutup.
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const titik = j => j.replace(':', '.');
const jamTeks = i => E.jam[i] ? titik(E.jam[i][0]) + '–' + titik(E.jam[i][1]) : 'Tutup';
const sekarang = new Date(), hariIni = sekarang.getDay();
const jamSkrg = String(sekarang.getHours()).padStart(2, '0') + ':' + String(sekarang.getMinutes()).padStart(2, '0');
document.getElementById('jamBuka').innerHTML = [1, 2, 3, 4, 5, 6, 0].map(i =>
  `<span class="${i === hariIni ? 'hari-ini' : ''}">${HARI[i]}</span><span class="${i === hariIni ? 'hari-ini' : ''}">${jamTeks(i)}</span>`).join('');
const jamIni = E.jam[hariIni];
document.getElementById('statusBuka').textContent = !jamIni ? 'Hari ini tutup'
  : jamSkrg < jamIni[0] ? 'Buka hari ini pukul ' + titik(jamIni[0])
  : jamSkrg < jamIni[1] ? 'Buka sampai ' + titik(jamIni[1])
  : 'Sudah tutup, buka lagi besok';

document.getElementById('waPapan').href = linkWa('Halo ' + E.nama + ', saya mau tanya part.');
document.getElementById('salinWa').onclick = async e => {
  const t = document.getElementById('noWaTampil');
  try { await navigator.clipboard.writeText(t.textContent); e.target.textContent = 'Tersalin'; }
  catch { const r = document.createRange(); r.selectNodeContents(t); getSelection().removeAllRanges(); getSelection().addRange(r); e.target.textContent = 'Tekan Ctrl+C'; }
};

gambar(false);
