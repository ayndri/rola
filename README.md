# Rola 9 Part — Sistem Informasi Manajemen Stok dengan IoT Voice Command

Capstone PPS Kelompok 2, Teknik Informatika UNTAG Surabaya. Mitra: Rola 9 Part, toko spare part motor.

- **Web**: katalog pembeli di `/`, admin stok (barang, transaksi, laporan, perangkat, log suara) setelah login.
- **Perangkat suara**: ESP32 + mic INMP441 + speaker MAX98357A. Tahan tombol, sebut nama barang, perangkat menjawab stoknya.

Stack: Laravel 12, Postgres (Neon), Tailwind v4 + Alpine, deploy ke Vercel (`vercel-php`). Speech-to-text: Groq Whisper.

## Menjalankan di laptop

```bash
composer install && npm install
cp .env.example .env        # isi DB_* (Neon) dan GROQ_API_KEY
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Tes memakai database `rola_test` di Neon: `php artisan test`.

## Alur suara

```
ESP32 --(WAV 16 kHz mono 16-bit, maks 5 dtk)--> POST /api/voice/query
      Laravel --> Groq Whisper (teks) --> cocokkan ke nama & sebutan barang (pg_trgm)
      <--(WAV jawaban)-- "Kampas Rem Twin Afrika, stoknya 9 set."
```

Server tidak memanggil TTS saat runtime. Jawaban disusun dari potongan WAV yang dibuat sekali di laptop:

| Isi | Tempat | Cara membuat |
|---|---|---|
| Angka 0–99, ratus/ribu, satuan, kalimat tetap | `resources/audio/*.wav` (ikut di repo) | `python tools/suara/tts.py potongan` |
| Nama tiap barang | kolom `barang.suara_nama` | `php artisan suara:nama` |

Keduanya butuh `pip install edge-tts imageio-ffmpeg`. Jalankan `php artisan suara:nama` setiap ada barang baru atau nama barang diubah. Barang tanpa rekaman nama tetap dijawab, hanya tanpa menyebut namanya.

### Kontrak API perangkat

Semua request memakai header `X-Device-Key: <token>`. Token dibuat di menu **Kelola → Perangkat**.

| Endpoint | Body | Balasan |
|---|---|---|
| `POST /api/voice/echo` | WAV | WAV yang sama (tes mic, WiFi, speaker) |
| `POST /api/voice/query` | WAV | WAV jawaban + header `X-Hasil`, `X-Stok`, `X-Transkrip` (URL-encoded), `X-Durasi-Ms` |

`X-Hasil`: `ditemukan`, `ambigu`, `tidak_ditemukan`, `gagal_stt`, atau `gangguan`. Header WAV balasan selalu 44 byte. Batas 30 pertanyaan per menit per perangkat.

### Mencoba tanpa ESP32

Menu **Kelola → Uji suara**: rekam dari mic laptop/HP atau ketik pertanyaannya. Jalurnya sama dengan perangkat dan hasilnya tercatat di **Log suara**.

## Firmware ESP32

Ada di `firmware/rola_voice/`. Board ESP32 DevKit (ESP32 klasik), Arduino core esp32 2.x atau 3.x, tanpa pustaka tambahan.

1. Salin `config.example.h` jadi `config.h`, isi WiFi, alamat web, dan token perangkat.
2. Upload lewat Arduino IDE (board: *ESP32 Dev Module*), buka Serial Monitor 115200.
3. Coba dulu `MODE_ECHO true`: suara kamu harus terdengar ulang dari speaker.
4. Setelah itu `MODE_ECHO false` untuk tanya stok.

| Komponen | Pin | Ke board |
|---|---|---|
| INMP441 | VDD / GND, L/R / WS / SCK / SD | 3V3 / GND / P25 / P26 / P34 |
| MAX98357A | VIN / GND / BCLK / LRC / DIN | 5V / GND / P27 / P14 / P22 |
| Tombol | dua kaki | P32 dan GND |
| LED | anoda lewat 220 Ω / katoda | P33 / GND |

## Deploy ke Vercel

Isi environment variable di Vercel: `APP_KEY`, `APP_URL`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `GROQ_API_KEY`. Sisanya sudah ada di `vercel.json`. Migrasi dijalankan dari laptop ke database Neon yang sama.
