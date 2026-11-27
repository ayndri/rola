<?php

namespace App\Services\Suara;

use App\Models\Barang;
use App\Models\BarangAlias;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Mencocokkan transkrip suara ke barang lewat nama dan sebutan (barang_alias) dengan pg_trgm.
 */
class PencariBarang
{
    // Ambang dari uji ke 35 barang contoh: "kopi susu" mentok 0,16, sebutan sah paling rendah 0,45.
    public const SKOR_MINIMUM = 0.45;

    // Selisih skor di bawah ini dianggap ambigu, misalnya "master rem" (Brembo dan R25 sama-sama 0,92).
    public const SELISIH_MINIMUM = 0.08;

    // Kata pengantar pertanyaan, bukan bagian nama barang.
    private const KATA_PENGANTAR = [
        'stok', 'stoknya', 'berapa', 'cek', 'ada', 'masih', 'sisa', 'sisanya', 'tinggal', 'jumlah', 'jumlahnya',
        'tolong', 'coba', 'dong', 'ya', 'yang', 'barang', 'apa', 'apakah', 'kah', 'nggak', 'gak', 'enggak', 'tidak',
        'mas', 'mbak', 'pak', 'bu', 'halo', 'hai', 'rola', 'ini', 'itu', 'untuk', 'buat', 'punya', 'kita', 'kak',
    ];

    /**
     * @return array{hasil: 'ditemukan'|'ambigu'|'tidak_ditemukan', barang: ?Barang, kandidat: Collection<int, Barang>, kueri: string}
     */
    public function cari(string $transkrip): array
    {
        $kueri = $this->bersihkan($transkrip);
        $kosong = ['hasil' => 'tidak_ditemukan', 'barang' => null, 'kandidat' => collect(), 'kueri' => $kueri];

        if ($kueri === '') {
            return $kosong;
        }

        $baris = DB::select(
            'SELECT b.id, MAX(0.6 * word_similarity(?, a.alias) + 0.4 * similarity(?, a.alias)) AS skor
             FROM barang b JOIN barang_alias a ON a.barang_id = b.id
             WHERE b.deleted_at IS NULL
             GROUP BY b.id
             ORDER BY skor DESC, b.id
             LIMIT 3',
            [$kueri, $kueri],
        );

        $baris = array_values(array_filter($baris, fn ($b) => $b->skor >= self::SKOR_MINIMUM));
        if ($baris === []) {
            return $kosong;
        }

        $barang = Barang::whereIn('id', array_column($baris, 'id'))->get()->keyBy('id');
        $kandidat = collect($baris)->map(fn ($b) => $barang[$b->id]);

        $ambigu = isset($baris[1]) && $baris[0]->skor - $baris[1]->skor < self::SELISIH_MINIMUM;

        return [
            'hasil' => $ambigu ? 'ambigu' : 'ditemukan',
            'barang' => $ambigu ? null : $kandidat->first(),
            'kandidat' => $ambigu ? $kandidat->take(2)->values() : collect([$kandidat->first()]),
            'kueri' => $kueri,
        ];
    }

    /**
     * Kata unik dari nama barang aktif, untuk petunjuk ejaan ke STT.
     */
    public function kosakata(): string
    {
        return Barang::pluck('nama')
            ->flatMap(fn ($nama) => preg_split('/[\s,\/]+/u', $nama))
            ->filter(fn ($kata) => mb_strlen($kata) >= 3)
            ->unique(fn ($kata) => mb_strtolower($kata))
            ->implode(', ');
    }

    public function bersihkan(string $transkrip): string
    {
        $teks = BarangAlias::normalisasi($transkrip);
        // Whisper sering menulis "GL 100" atau "GL-100", sedangkan sebutan tersimpan "gl100".
        $teks = preg_replace('/\b([a-z]{1,3}) (\d{2,4})\b/u', '$1$2', $teks);

        $kata = array_filter(explode(' ', $teks), fn ($k) => $k !== '' && ! in_array($k, self::KATA_PENGANTAR, true));

        return implode(' ', $kata);
    }
}
