<?php

namespace App\Services\Suara;

use App\Models\Barang;
use Illuminate\Support\Collection;

/**
 * Menyusun jawaban suara dari potongan WAV yang sudah dibuat sebelumnya (tools/suara/tts.py),
 * sehingga server tidak perlu memanggil layanan TTS saat perangkat bertanya.
 *
 * Semua potongan: WAV PCM 16 kHz, mono, 16-bit.
 */
class PenyusunJawaban
{
    public const SAMPLE_RATE = 16000;

    private const JEDA_KATA_MS = 60;

    private const JEDA_KALIMAT_MS = 250;

    /** @var list<string|int> potongan PCM mentah atau jeda (int = milidetik) */
    private array $bagian = [];

    private array $teks = [];

    private array $cacheSuara = [];

    /**
     * @param  Collection<int, Barang>  $kandidat
     * @return array{kalimat: string, wav: string}
     */
    public function susun(string $hasil, ?Barang $barang = null, ?Collection $kandidat = null): array
    {
        $this->bagian = [];
        $this->teks = [];

        match ($hasil) {
            'ditemukan' => $this->stok($barang),
            'siap' => $this->frasa('siap', 'Ya, mau cek stok apa?'),
            'ambigu' => $this->ambigu($kandidat ?? collect()),
            'tidak_ditemukan' => $this->frasa('tidak_ditemukan', 'Maaf, barangnya tidak ditemukan. Coba sebut nama lain.'),
            'gagal_stt' => $this->frasa('gagal_stt', 'Maaf, suaranya kurang jelas. Coba ulangi.'),
            default => $this->frasa('gangguan', 'Maaf, server sedang gangguan. Coba lagi sebentar.'),
        };

        return ['kalimat' => trim(implode(' ', $this->teks)), 'wav' => $this->wav()];
    }

    private function stok(Barang $barang): void
    {
        $adaNama = $this->nama($barang);

        if ($barang->stok <= 0) {
            $this->frasa('stok_habis', $adaNama ? 'stoknya habis.' : 'Stoknya habis.');

            return;
        }

        $this->frasa('stoknya', $adaNama ? 'stoknya' : 'Stoknya', jeda: self::JEDA_KATA_MS);
        $this->angka($barang->stok);

        $satuan = mb_strtolower($barang->satuan);
        if ($this->ada("satuan_{$satuan}")) {
            $this->potongan("satuan_{$satuan}", $barang->satuan);
        }
        $this->teks[count($this->teks) - 1] .= '.';
        $this->bagian[] = self::JEDA_KALIMAT_MS;

        if ($barang->isMenipis()) {
            $this->frasa('menipis', 'Stok sudah menipis.');
        }
    }

    private function ambigu(Collection $kandidat): void
    {
        $this->frasa('ada_mirip', 'Ada beberapa barang yang mirip.');

        $punyaSuara = $kandidat->filter(fn (Barang $b) => $this->suaraNama($b) !== null);
        if ($punyaSuara->count() >= 2) {
            $this->nama($punyaSuara->first(), jeda: self::JEDA_KATA_MS);
            $this->frasa('atau', 'atau', jeda: self::JEDA_KATA_MS);
            $this->nama($punyaSuara->skip(1)->first(), jeda: self::JEDA_KALIMAT_MS);
            $this->teks[count($this->teks) - 1] = rtrim($this->teks[count($this->teks) - 1], ',').'?';
        }

        $this->frasa('sebut_lengkap', 'Coba sebut lebih lengkap.');
    }

    /**
     * Ejaan angka Indonesia dari potongan 0-99 ditambah seratus/ratus/seribu/ribu.
     */
    public function ejaan(int $n): array
    {
        if ($n < 100) {
            return ["angka_{$n}"];
        }
        if ($n < 1000) {
            $ratus = intdiv($n, 100);
            $kepala = $ratus === 1 ? ['frasa_seratus'] : ["angka_{$ratus}", 'frasa_ratus'];

            return $n % 100 ? [...$kepala, ...$this->ejaan($n % 100)] : $kepala;
        }

        $ribu = min(intdiv($n, 1000), 999);
        $kepala = $ribu === 1 ? ['frasa_seribu'] : [...$this->ejaan($ribu), 'frasa_ribu'];

        return $n % 1000 ? [...$kepala, ...$this->ejaan($n % 1000)] : $kepala;
    }

    private function angka(int $n): void
    {
        foreach ($this->ejaan($n) as $kunci) {
            $this->potongan($kunci, null);
        }
        $this->teks[] = (string) $n;
    }

    private function nama(Barang $barang, int $jeda = self::JEDA_KALIMAT_MS): bool
    {
        $suara = $this->suaraNama($barang);

        // Kalimat teks mengikuti apa yang benar-benar terdengar dari speaker.
        if ($suara === null) {
            return false;
        }

        $this->teks[] = $barang->nama.($jeda === self::JEDA_KALIMAT_MS ? ',' : '');
        $this->bagian[] = self::pcm($suara);
        $this->bagian[] = $jeda;

        return true;
    }

    private function frasa(string $kunci, string $teks, int $jeda = self::JEDA_KALIMAT_MS): void
    {
        $this->potongan("frasa_{$kunci}", $teks);
        $this->bagian[] = $jeda;
    }

    private function potongan(string $kunci, ?string $teks): void
    {
        if ($teks !== null) {
            $this->teks[] = $teks;
        }
        $this->bagian[] = self::pcm(file_get_contents($this->path($kunci)));
        $this->bagian[] = self::JEDA_KATA_MS;
    }

    private function ada(string $kunci): bool
    {
        return is_file($this->path($kunci));
    }

    private function path(string $kunci): string
    {
        return resource_path("audio/{$kunci}.wav");
    }

    private function suaraNama(Barang $barang): ?string
    {
        return $this->cacheSuara[$barang->id] ??= SuaraNama::baca($barang);
    }

    private function wav(): string
    {
        // Jeda terakhir tidak perlu.
        while ($this->bagian && is_int(end($this->bagian))) {
            array_pop($this->bagian);
        }

        $pcm = '';
        foreach ($this->bagian as $b) {
            $pcm .= is_int($b) ? str_repeat("\0\0", intdiv(self::SAMPLE_RATE * $b, 1000)) : $b;
        }

        return self::header(strlen($pcm)).$pcm;
    }

    /**
     * Header WAV kanonik 44 byte. Firmware ESP32 mengandalkan panjang 44 ini.
     */
    public static function header(int $panjangData): string
    {
        return 'RIFF'.pack('V', 36 + $panjangData).'WAVE'
            .'fmt '.pack('VvvVVvv', 16, 1, 1, self::SAMPLE_RATE, self::SAMPLE_RATE * 2, 2, 16)
            .'data'.pack('V', $panjangData);
    }

    /**
     * Ambil isi chunk "data" dari file WAV, apa pun chunk lain di depannya.
     */
    public static function pcm(string $wav): string
    {
        $posisi = 12;
        while ($posisi + 8 <= strlen($wav)) {
            $id = substr($wav, $posisi, 4);
            $ukuran = unpack('V', substr($wav, $posisi + 4, 4))[1];
            if ($id === 'data') {
                return substr($wav, $posisi + 8, $ukuran);
            }
            $posisi += 8 + $ukuran + ($ukuran % 2);
        }

        return '';
    }
}
