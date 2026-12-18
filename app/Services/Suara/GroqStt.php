<?php

namespace App\Services\Suara;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Speech-to-text lewat Groq Whisper. Dipilih karena gratis tanpa kartu kredit
 * dan bisa dipanggil dari Vercel (Vosk tidak bisa jalan di serverless).
 */
class GroqStt
{
    private const URL = 'https://api.groq.com/openai/v1/audio/transcriptions';

    private const MODEL = 'whisper-large-v3-turbo';

    // Batas prompt Whisper sekitar 224 token; kata di luar batas diabaikan Groq.
    private const PANJANG_PROMPT = 700;

    /**
     * @param  string  $kosakata  kata-kata dari nama barang, supaya Whisper memakai ejaan toko
     *                            ("Daymaker", bukan "Dye marker").
     *
     * @throws RuntimeException kalau kunci belum diisi atau Groq gagal menjawab.
     */
    public function transkrip(string $audio, string $namaFile = 'suara.wav', string $kosakata = '', string $pembuka = 'Cek stok spare part motor: '): string
    {
        $kunci = config('services.groq.key');
        if (! $kunci) {
            throw new RuntimeException('GROQ_API_KEY belum diisi.');
        }

        $respons = Http::withToken($kunci)
            ->timeout(8)
            ->attach('file', $audio, $namaFile)
            ->post(self::URL, [
                'model' => self::MODEL,
                'language' => 'id',
                'response_format' => 'json',
                'temperature' => 0,
                'prompt' => mb_substr($pembuka.$kosakata, 0, self::PANJANG_PROMPT),
            ]);

        if ($respons->failed()) {
            throw new RuntimeException('Groq STT gagal: HTTP '.$respons->status());
        }

        return trim((string) $respons->json('text'));
    }
}
