<?php

use App\Http\Controllers\Api\VoiceController;
use Illuminate\Support\Facades\Route;

Route::middleware('device')->prefix('voice')->group(function () {
    Route::post('/echo', [VoiceController::class, 'echo']);
    // Batas per menit menjaga kuota gratis Groq kalau tombol perangkat macet tertekan.
    Route::post('/query', [VoiceController::class, 'query'])->middleware('throttle:30,1');
});
