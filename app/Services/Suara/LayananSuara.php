<?php

namespace App\Services\Suara;

use App\Models\Barang;
use App\Models\LogSuara;
use App\Models\Perangkat;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Alur satu pertanyaan suara: transkrip -> cari barang -> catat log -> susun jawaban.
 * Dipakai endpoint perangkat (/api/voice/query) dan halaman uji suara di web.
 */
class LayananSuara
{
    public function __construct(
        private GroqStt $stt,
        private PencariBarang $pencari,
        private PenyusunJawaban $penyusun,
    ) {}

    /**
     * @param  string|null  $teks  diisi kalau pertanyaan diketik (uji dari web), STT dilewati.
     * @return array{hasil: string, transkrip: ?string, barang: ?Barang, kandidat: array, stok: ?int, kalimat: string, wav: string, durasi_stt_ms: ?int, durasi_total_ms: int}
     */
    public function tanya(Perangkat $perangkat, ?string $audio, ?string $teks = null, string $namaFile = 'suara.wav'): array
    {
        $mulai = hrtime(true);
        $durasiStt = null;
        $hasil = ['hasil' => 'gagal_stt', 'barang' => null, 'kandidat' => collect()];
        $transkrip = $teks;

        try {
            if ($teks === null) {
                $transkrip = $this->stt->transkrip($audio, $namaFile, $this->pencari->kosakata());
                $durasiStt = intdiv(hrtime(true) - $mulai, 1_000_000);
            }

            if (trim((string) $transkrip) !== '') {
                $hasil = $this->pencari->cari($transkrip);
            }
        } catch (Throwable $e) {
            Log::warning('Pertanyaan suara gagal: '.$e->getMessage());
            $hasil['hasil'] = 'gangguan';
        }

        $jawaban = $this->penyusun->susun($hasil['hasil'], $hasil['barang'], $hasil['kandidat']);
        $durasiTotal = intdiv(hrtime(true) - $mulai, 1_000_000);

        // Enum log_suara tidak punya "gangguan"; dari sisi pengguna sama-sama suara tidak terbaca.
        LogSuara::create([
            'perangkat_id' => $perangkat->id,
            'transkrip' => $transkrip ?: null,
            'barang_id' => $hasil['barang']?->id,
            'hasil' => $hasil['hasil'] === 'gangguan' ? 'gagal_stt' : $hasil['hasil'],
            'stok_dijawab' => $hasil['barang']?->stok,
            'durasi_stt_ms' => $durasiStt,
            'durasi_total_ms' => $durasiTotal,
        ]);

        return [
            'hasil' => $hasil['hasil'],
            'transkrip' => $transkrip ?: null,
            'barang' => $hasil['barang'],
            'kandidat' => $hasil['kandidat']->pluck('nama')->all(),
            'stok' => $hasil['barang']?->stok,
            'kalimat' => $jawaban['kalimat'],
            'wav' => $jawaban['wav'],
            'durasi_stt_ms' => $durasiStt,
            'durasi_total_ms' => $durasiTotal,
        ];
    }
}
