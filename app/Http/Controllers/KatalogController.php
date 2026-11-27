<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Merek;
use Illuminate\View\View;

/**
 * Halaman depan untuk pembeli. Stok tampil sebagai status, bukan angka.
 */
class KatalogController extends Controller
{
    public function __invoke(): View
    {
        $barang = Barang::with(['kategori:id,nama', 'merek:id,nama', 'alias:barang_id,alias'])
            ->where('tampil_katalog', true)
            ->orderBy('nama')
            ->get(['id', 'nama', 'kategori_id', 'merek_id', 'satuan', 'harga_jual', 'stok', 'stok_minimum', 'cocok_untuk']);

        $daftar = $barang->map(fn (Barang $b) => [
            'id' => $b->id,
            'nama' => $b->nama,
            'kat' => $b->kategori->nama,
            'cocok' => $b->cocok_untuk ?: 'universal',
            'harga' => $b->harga_jual,
            'status' => match (true) {
                $b->stok === 0 => 'habis',
                $b->isMenipis() => 'sedikit',
                default => 'ada',
            },
            'satuan' => $b->satuan,
            'kata' => trim($b->merek?->nama.' '.$b->alias->pluck('alias')->implode(' ')),
        ])->values();

        return view('landing', [
            'barang' => $daftar,
            'kategori' => Kategori::whereIn('id', $barang->pluck('kategori_id'))->orderBy('nama')->pluck('nama'),
            'merek' => Merek::whereIn('id', $barang->pluck('merek_id')->filter())->orderBy('nama')->pluck('nama'),
            'toko' => config('toko'),
        ]);
    }
}
