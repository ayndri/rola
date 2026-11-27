<?php

namespace App\Services\Suara;

use App\Models\Barang;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Baca dan tulis kolom bytea barang.suara_nama (rekaman nama barang, WAV 16 kHz mono 16-bit).
 */
class SuaraNama
{
    public static function baca(Barang $barang): ?string
    {
        $suara = $barang->getRawOriginal('suara_nama');

        // Driver pgsql mengembalikan bytea sebagai stream.
        if (is_resource($suara)) {
            $suara = stream_get_contents($suara, -1, 0);
        }

        return $suara ?: null;
    }

    public static function simpan(Barang $barang, ?string $wav): void
    {
        // Binding biasa dikirim sebagai teks dan ditolak Postgres karena byte nol, jadi pakai PARAM_LOB.
        $stmt = DB::connection()->getPdo()->prepare('UPDATE barang SET suara_nama = :suara WHERE id = :id');
        $stmt->bindValue(':suara', $wav, $wav === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
        $stmt->bindValue(':id', $barang->id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
