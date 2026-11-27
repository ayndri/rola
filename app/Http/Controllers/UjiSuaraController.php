<?php

namespace App\Http\Controllers;

use App\Models\Perangkat;
use App\Services\Suara\LayananSuara;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Coba alur suara dari browser tanpa ESP32: rekam lewat mic laptop/HP, atau ketik pertanyaannya.
 * Hasilnya ikut tercatat di log suara atas nama perangkat "Uji dari web".
 */
class UjiSuaraController extends Controller
{
    public const NAMA_PERANGKAT = 'Uji dari web';

    public function index(): View
    {
        return view('uji-suara');
    }

    public function store(Request $request, LayananSuara $layanan): JsonResponse
    {
        $request->validate([
            'teks' => ['nullable', 'string', 'max:200', 'required_without:audio'],
            'audio' => ['nullable', 'file', 'max:1024', 'required_without:teks'],
        ]);

        $perangkat = Perangkat::firstOrCreate(['nama' => self::NAMA_PERANGKAT], ['lokasi' => 'Browser']);
        $perangkat->forceFill(['terakhir_aktif' => now()])->save();

        $audio = $request->file('audio');
        $jawaban = $audio
            ? $layanan->tanya($perangkat, $audio->get(), namaFile: 'suara.'.($audio->getClientOriginalExtension() ?: 'webm'))
            : $layanan->tanya($perangkat, null, teks: $request->string('teks')->trim()->value());

        return response()->json([
            'hasil' => $jawaban['hasil'],
            'transkrip' => $jawaban['transkrip'],
            'barang' => $jawaban['barang']?->only(['id', 'kode', 'nama', 'stok', 'satuan']),
            'kandidat' => $jawaban['kandidat'],
            'kalimat' => $jawaban['kalimat'],
            'durasi_stt_ms' => $jawaban['durasi_stt_ms'],
            'durasi_total_ms' => $jawaban['durasi_total_ms'],
            'audio' => 'data:audio/wav;base64,'.base64_encode($jawaban['wav']),
        ]);
    }
}
