<?php

namespace App\Services\Suara;

use App\Models\Barang;
use App\Models\LogSuara;
use App\Models\Perangkat;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Alur satu pertanyaan suara: transkrip -> cari barang -> catat log -> susun jawaban.
 * Dipakai endpoint perangkat (/api/voice/query dan /api/voice/panggil) dan halaman uji suara di web.
 */
class LayananSuara
{
    public function __construct(
        private GroqStt $stt,
        private PencariBarang $pencari,
        private PenyusunJawaban $penyusun,
        private PanggilanRola $panggilan,
    ) {}

    /**
     * @param  string|null  $teks  diisi kalau pertanyaan diketik (uji dari web), STT dilewati.
     * @return array{hasil: string, transkrip: ?string, barang: ?Barang, kandidat: array, stok: ?int, kalimat: string, wav: string, durasi_stt_ms: ?int, durasi_total_ms: int}
     */
    public function tanya(Perangkat $perangkat, ?string $audio, ?string $teks = null, string $namaFile = 'suara.wav'): array
    {
        $mulai = hrtime(true);
        $durasiStt = null;
        $transkrip = $teks;

        try {
            if ($teks === null) {
                $transkrip = $this->stt->transkrip($audio, $namaFile, $this->pencari->kosakata());
                $durasiStt = intdiv(hrtime(true) - $mulai, 1_000_000);
            }
        } catch (Throwable $e) {
            Log::warning('Pertanyaan suara gagal: '.$e->getMessage());

            return $this->jawab($perangkat, $mulai, null, null, $durasiStt, gangguan: true);
        }

        return $this->jawab($perangkat, $mulai, $transkrip, $transkrip, $durasiStt);
    }

    /**
     * Mode dengar terus: suara yang tidak diawali "Hai Rola" diabaikan (null, tanpa log).
     * "Hai Rola" saja dijawab "siap" supaya perangkat merekam pertanyaannya;
     * "Hai Rola, stok kampas rem" langsung dijawab seperti tanya().
     */
    public function panggil(Perangkat $perangkat, string $audio): ?array
    {
        $mulai = hrtime(true);

        try {
            $transkrip = $this->stt->transkrip($audio, 'suara.wav', $this->pencari->kosakata(), 'Hai Rola, cek stok spare part motor: ');
        } catch (Throwable $e) {
            // Belum tahu ini panggilan atau obrolan biasa, jadi perangkat lebih baik diam.
            Log::warning('Panggilan suara gagal: '.$e->getMessage());

            return null;
        }
        $durasiStt = intdiv(hrtime(true) - $mulai, 1_000_000);

        $pertanyaan = $this->panggilan->pisahkan($transkrip);
        if ($pertanyaan === null) {
            return null;
        }

        if ($pertanyaan === '') {
            $jawaban = $this->penyusun->susun('siap');

            return [
                'hasil' => 'siap',
                'transkrip' => $transkrip,
                'barang' => null,
                'kandidat' => [],
                'stok' => null,
                'kalimat' => $jawaban['kalimat'],
                'wav' => $jawaban['wav'],
                'durasi_stt_ms' => $durasiStt,
                'durasi_total_ms' => intdiv(hrtime(true) - $mulai, 1_000_000),
            ];
        }

        return $this->jawab($perangkat, $mulai, $transkrip, $pertanyaan, $durasiStt);
    }

    private function jawab(Perangkat $perangkat, int $mulai, ?string $transkrip, ?string $pertanyaan, ?int $durasiStt, bool $gangguan = false): array
    {
        $hasil = ['hasil' => $gangguan ? 'gangguan' : 'gagal_stt', 'barang' => null, 'kandidat' => collect()];

        if (! $gangguan && trim((string) $pertanyaan) !== '') {
            try {
                $hasil = $this->pencari->cari($pertanyaan);
            } catch (Throwable $e) {
                Log::warning('Pencarian barang gagal: '.$e->getMessage());
                $hasil['hasil'] = 'gangguan';
            }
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
