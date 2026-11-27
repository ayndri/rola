<?php

// Titik masuk Vercel: semua request diteruskan ke Laravel.

// Tanpa ini Symfony menganggap "/api" sebagai base URL (karena skripnya di /api/index.php),
// sehingga /api/voice/query terbaca /voice/query dan berakhir 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__.'/../public/index.php';

require __DIR__.'/../public/index.php';
