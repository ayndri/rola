<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Suara\LayananSuara;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class VoiceController extends Controller
{
    // 5 detik WAV 16 kHz mono 16-bit = 160 KB, sisanya ruang untuk header.
    public const MAX_BYTES = 200 * 1024;

    /**
     * Kembalikan audio persis seperti yang dikirim, untuk tes mic, WiFi, dan speaker.
     */
    public function echo(Request $request): Response
    {
        $audio = $request->getContent();

        if ($tolak = $this->periksa($audio)) {
            return $tolak;
        }

        return response($audio, 200, ['Content-Type' => 'audio/wav']);
    }

    /**
     * Pertanyaan stok dari perangkat. Body: WAV mentah. Balasan: WAV jawaban,
     * dengan ringkasan di header supaya firmware bisa menyalakan LED sesuai hasil.
     */
    public function query(Request $request, LayananSuara $layanan): Response
    {
        $audio = $request->getContent();

        if ($tolak = $this->periksa($audio)) {
            return $tolak;
        }

        return $this->balas($layanan->tanya($request->attributes->get('perangkat'), $audio));
    }

    /**
     * Mode dengar terus: perangkat mengirim setiap suara yang terdengar.
     * 204 = bukan panggilan "Hai Rola", perangkat diam saja.
     * X-Hasil "siap" = cuma dipanggil, perangkat lalu merekam pertanyaan ke /query.
     */
    public function panggil(Request $request, LayananSuara $layanan): Response
    {
        $audio = $request->getContent();

        if ($tolak = $this->periksa($audio)) {
            return $tolak;
        }

        $jawaban = $layanan->panggil($request->attributes->get('perangkat'), $audio);

        return $jawaban ? $this->balas($jawaban) : response('', 204);
    }

    private function balas(array $jawaban): Response
    {
        return response($jawaban['wav'], 200, [
            'Content-Type' => 'audio/wav',
            'X-Hasil' => $jawaban['hasil'],
            'X-Stok' => $jawaban['stok'] ?? '',
            // Header HTTP hanya aman untuk ASCII, transkrip bisa berisi apa saja.
            'X-Transkrip' => rawurlencode((string) $jawaban['transkrip']),
            'X-Durasi-Ms' => $jawaban['durasi_total_ms'],
        ]);
    }

    private function periksa(string $audio): ?Response
    {
        if (strlen($audio) > self::MAX_BYTES) {
            return response('Rekaman terlalu besar, maksimal 5 detik.', 413);
        }

        if (! $this->isWav($audio)) {
            return response('Body harus file WAV.', 422);
        }

        return null;
    }

    private function isWav(string $audio): bool
    {
        return strlen($audio) > 44
            && str_starts_with($audio, 'RIFF')
            && substr($audio, 8, 4) === 'WAVE';
    }
}
