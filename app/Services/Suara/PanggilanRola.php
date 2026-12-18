<?php

namespace App\Services\Suara;

use App\Models\BarangAlias;

/**
 * Mengenali panggilan "Hai Rola" di awal transkrip.
 *
 * Perangkat yang mendengar terus mengirim setiap potongan suara yang terdengar.
 * Obrolan biasa di toko tidak diawali nama "Rola", jadi diabaikan tanpa dijawab.
 */
class PanggilanRola
{
    // Ejaan yang pernah keluar dari Whisper untuk "Rola", termasuk yang menempel ke sapaan.
    private const NAMA = ['rola', 'rolla', 'roula', 'rolah', 'lola', 'rula', 'hairola', 'hayrola', 'halorola', 'hirola'];

    private const SAPAAN = ['hai', 'hay', 'hei', 'hey', 'he', 'ai', 'halo', 'hallo', 'helo', 'hello', 'hi', 'oi', 'eh', 'mbak', 'mba'];

    // Nama boleh didahului paling banyak dua kata sapaan ("eh halo Rola").
    private const MAKS_SAPAAN = 2;

    /**
     * @return string|null null = bukan panggilan; '' = cuma memanggil; selain itu = pertanyaan sesudah nama.
     */
    public function pisahkan(string $transkrip): ?string
    {
        $kata = array_values(array_filter(explode(' ', BarangAlias::normalisasi($transkrip)), 'strlen'));

        foreach ($kata as $i => $k) {
            if ($i > self::MAKS_SAPAAN) {
                return null;
            }
            if (in_array($k, self::NAMA, true)) {
                $sisa = array_slice($kata, $i + 1);
                // Nama lengkap toko: "Hai Rola 9 Part, ..."
                while ($sisa && in_array($sisa[0], ['9', 'sembilan', 'part', 'parts', 'pat'], true)) {
                    array_shift($sisa);
                }

                return implode(' ', $sisa);
            }
            if (! in_array($k, self::SAPAAN, true)) {
                return null;
            }
        }

        return null;
    }
}
