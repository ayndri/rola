<?php

/*
 * Info toko untuk halaman katalog pembeli. Nilai bawaan di sini masih data contoh;
 * isi yang asli lewat .env setelah dikonfirmasi pemilik.
 */
return [
    'nama' => env('TOKO_NAMA', 'Rola 9 Part'),
    'kota' => env('TOKO_KOTA', 'Mojokerto'),
    'alamat' => env('TOKO_ALAMAT', 'Jl. Raya Contoh No. 9, Sooko, Mojokerto'),

    // Format internasional tanpa tanda plus, dipakai untuk link wa.me.
    'wa' => env('TOKO_WA', '6281200000000'),

    'maps_url' => env('TOKO_MAPS_URL', 'https://www.google.com/maps/search/?api=1&query=Rola+9+Part+Mojokerto'),

    'berdiri' => env('TOKO_BERDIRI', '2016'),

    // Indeks 0 = Minggu, sama dengan Carbon::dayOfWeek. null = tutup.
    'jam' => [
        0 => null,
        1 => ['08:00', '17:00'],
        2 => ['08:00', '17:00'],
        3 => ['08:00', '17:00'],
        4 => ['08:00', '17:00'],
        5 => ['08:00', '17:00'],
        6 => ['08:00', '15:00'],
    ],
];
