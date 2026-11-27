<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\LogSuara;
use App\Models\Perangkat;
use App\Models\Transaksi;
use Illuminate\View\View;

class DasborController extends Controller
{
    public function __invoke(): View
    {
        return view('dasbor', [
            'menipis' => Barang::menipis()->with('kategori')->orderByRaw('stok - stok_minimum')->limit(10)->get(),
            'jumlahMenipis' => Barang::menipis()->count(),
            'jumlahBarang' => Barang::count(),
            'transaksiHariIni' => Transaksi::whereDate('tanggal', today())->count(),
            'transaksiTerakhir' => Transaksi::with('user')->withCount('detail')->latest('tanggal')->latest('id')->limit(6)->get(),
            'perangkat' => Perangkat::orderBy('nama')->get(),
            'suaraHariIni' => LogSuara::whereDate('created_at', today())->count(),
        ]);
    }
}
