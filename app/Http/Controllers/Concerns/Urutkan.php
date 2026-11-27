<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait Urutkan
{
    /**
     * Baca ?urut= dan ?arah= dari URL, hanya untuk kolom yang diizinkan.
     *
     * @param  array<string, mixed>  $boleh  nama di URL => kolom SQL (atau apa pun yang dipakai pemanggil)
     * @return array{0: mixed, 1: string, 2: string}  [kolom, arah, nama di URL]
     */
    protected function urutan(Request $request, array $boleh, string $bawaan, string $arahBawaan = 'asc'): array
    {
        $nama = array_key_exists($request->query('urut'), $boleh) ? $request->query('urut') : $bawaan;
        $arah = in_array($request->query('arah'), ['asc', 'desc'], true)
            ? $request->query('arah')
            : ($nama === $bawaan ? $arahBawaan : 'asc');

        return [$boleh[$nama], $arah, $nama];
    }
}
