@php
    // 6281200000000 -> 0812-0000-0000
    $waLokal = '0'.substr($toko['wa'], 2);
    $waTampil = implode('-', array_filter([substr($waLokal, 0, 4), substr($waLokal, 4, 4), substr($waLokal, 8)]));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $toko['nama'] }} · Part custom dan modif, pesan lewat WhatsApp</title>
    <meta name="description" content="Katalog part custom dan modif {{ $toko['nama'] }}, {{ $toko['kota'] }}. Cari part, masukkan ke nota, lalu pesan lewat WhatsApp.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=barlow:400,500,600,700|barlow-condensed:600,700,800|courier-prime:400,700" rel="stylesheet">
    @vite(['resources/css/etalase.css'])
</head>
<body>
<header class="kepala pagar">
  <div class="lebar">
    <span class="logo"><b>R9</b>{{ $toko['nama'] }}</span>
    <nav class="menu" aria-label="Bagian halaman"><a href="#katalog">Katalog</a><a href="#cara-pesan">Cara pesan</a><a href="#tentang">Tentang toko</a></nav>
    <span class="jam"><strong id="statusBuka">&nbsp;</strong><br>{{ $toko['kota'] }}</span>
  </div>
</header>

<section class="hero pagar">
  <div class="lebar">
    <h1><span>Part motor</span> <span>ada,</span> <span class="stabilo">pesan</span> <span>lewat WA.</span></h1>
    <p>Part custom dan modif untuk CB, GL, Megapro, Tiger, sampai Ninja. Masukkan ke nota, lalu kirim pesanannya ke WhatsApp toko. Stok yang tampil diambil langsung dari sistem gudang kami.</p>
  </div>
</section>

<div class="alat pagar">
  <div class="lebar">
    <label class="cari" for="cari">
      <svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="8.5" cy="8.5" r="6"/><path d="m13 13 5 5"/></svg>
      <input id="cari" type="search" placeholder="Cari part atau motor, misalnya: master rem, gl100" autocomplete="off">
    </label>
    <div class="chip-baris" id="kategori" role="group" aria-label="Kategori"></div>
  </div>
</div>

<main class="rak pagar" id="katalog">
  <div class="lebar">
    <div class="info-rak"><span id="hitung"></span><span>Harga bisa berubah, dikonfirmasi admin lewat WhatsApp</span></div>
    <div class="rel" id="rel">
      <noscript><p>Katalog butuh JavaScript. Kamu tetap bisa bertanya langsung lewat WhatsApp {{ $waTampil }}.</p></noscript>
    </div>
  </div>
</main>

<section class="cara pagar" id="cara-pesan" aria-labelledby="judulCara">
  <div class="lebar">
    <h2 id="judulCara">Cara pesan</h2>
    <ol class="langkah">
      <li><b>Cari part-nya</b><span>Ketik nama part atau tipe motormu, atau pilih kategori.</span></li>
      <li><b>Masukkan ke nota</b><span>Tekan Tambah. Jumlahnya bisa diubah di nota.</span></li>
      <li><b>Kirim ke WhatsApp</b><span>Nota terkirim sebagai pesan ke WhatsApp toko.</span></li>
      <li><b>Admin konfirmasi</b><span>Admin mengecek stok, menyebut total akhir, lalu barang diambil atau dikirim.</span></li>
    </ol>
  </div>
</section>

<section class="tentang pagar" id="tentang" aria-labelledby="judulTentang">
  <div class="lebar">
    <div>
      <h2 id="judulTentang">Part custom buat motor klasikmu</h2>
      <p>{{ $toko['nama'] }} berdiri sejak {{ $toko['berdiri'] }}, berawal dari bengkel modif kecil yang sering kehabisan part untuk motor klasik. Sekarang kami menyediakan part custom, kaki-kaki, dan aksesoris untuk CB, GL, Megapro, Tiger, sampai motor sport, untuk bengkel modif maupun pemilik motor yang merakit sendiri.</p>
      <p>Bingung part mana yang pas? Kirim foto motornya lewat WhatsApp, nanti kami bantu cek.</p>
      <p>Stok di halaman ini tersambung langsung ke sistem gudang toko. Jadi barang yang tertulis tersedia memang ada di rak, bukan sekadar daftar lama.</p>
      @if ($merek->isNotEmpty())
        <div class="merek" aria-label="Merek yang dijual">
          @foreach ($merek as $m)<span>{{ $m }}</span>@endforeach
        </div>
      @endif
    </div>

    <aside class="papan" aria-label="Info toko">
      <span class="baut"></span><span class="baut"></span><span class="baut"></span><span class="baut"></span>
      <h3>{{ $toko['nama'] }}</h3>
      <dl>
        <div><dt>Alamat</dt><dd>{{ $toko['alamat'] }}</dd></div>
        <div><dt>Jam buka</dt><dd class="jam-buka" id="jamBuka"></dd></div>
        <div><dt>WhatsApp</dt><dd class="baris-wa"><span id="noWaTampil">{{ $waTampil }}</span><button type="button" class="salin" id="salinWa">Salin</button></dd></div>
      </dl>
      <div class="aksi-papan">
        <a class="wa" id="waPapan" href="https://wa.me/{{ $toko['wa'] }}" target="_blank" rel="noopener">Chat toko</a>
        <a href="{{ $toko['maps_url'] }}" target="_blank" rel="noopener">Buka di Google Maps</a>
      </div>
    </aside>
  </div>
</section>

<footer class="kaki pagar">
  <div class="lebar">
    <strong style="color:var(--tinta)">Toko {{ $toko['nama'] }}</strong>
    <span>{{ $toko['alamat'] }}</span>
    <span>Harga bisa berubah. Admin toko akan mengonfirmasi stok dan total lewat WhatsApp.</span>
    <a href="{{ route('login') }}" style="width:fit-content">Masuk untuk staf toko</a>
  </div>
</footer>

<button class="tombol-nota" id="tombolNota" type="button" hidden>
  <span class="jml" id="jmlNota">0</span> Lihat nota
</button>

<div class="tirai" id="tirai" hidden>
  <div class="panel-nota" role="dialog" aria-modal="true" aria-labelledby="judulNota">
    <div class="mesin"><h2 id="judulNota">Nota pesanan</h2><button class="tutup" id="tutup" type="button">Tutup</button></div>
    <div class="celah" aria-hidden="true"></div>
    <div class="struk" id="struk"></div>
    <a class="kirim" id="kirim" href="#" target="_blank" rel="noopener">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3a.5.5 0 0 0 0-.5l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.4.8 3.2.6a2.8 2.8 0 0 0 1.8-1.3 2.3 2.3 0 0 0 .2-1.3c-.1-.1-.3-.2-.5-.3Z"/></svg>
      Kirim pesanan ke WhatsApp
    </a>
    <p class="kecil-putih">Membuka WhatsApp dengan isi nota ini. Kamu masih bisa mengubah pesannya sebelum dikirim.</p>
  </div>
</div>

@php
    $etalase = ['nama' => $toko['nama'], 'wa' => $toko['wa'], 'jam' => $toko['jam'], 'kategori' => $kategori, 'barang' => $barang];
@endphp
<script>
    window.ETALASE = @json($etalase);
</script>
@vite(['resources/js/etalase.js'])
</body>
</html>
