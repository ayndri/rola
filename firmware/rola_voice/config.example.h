// Salin file ini jadi config.h (satu folder), lalu isi. config.h tidak ikut ke git.

#pragma once

#define WIFI_SSID "nama-wifi-toko"
#define WIFI_PASS "password-wifi"

// Alamat web Rola di Vercel, tanpa garis miring di akhir.
#define SERVER_URL "https://rola-xxxx.vercel.app"

// Token dari halaman Kelola > Perangkat > "Daftarkan perangkat" (hanya tampil sekali).
#define DEVICE_KEY "1|isi-token-dari-web"

// true = tes mic dan speaker saja: suara kamu diputar ulang lewat /api/voice/echo.
// false = mode normal, tanya stok lewat /api/voice/query.
#define MODE_ECHO false

// true = perangkat mendengar terus dan menjawab kalau dipanggil "Hai Rola".
//        Tombol tetap bisa dipakai. Setiap suara di dekat mic dikirim ke server untuk
//        diperiksa, jadi pakai internet lebih banyak dan dibatasi 20 kali per menit.
// false = hanya lewat tombol.
#define MODE_PANGGIL true
