<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Urutkan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LaporanController extends Controller
{
    use Urutkan;

    public function __invoke(Request $request): View
    {
        $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        [$kolom, $arah] = $this->urutan($request, [
            'barang' => 'b.nama',
            'masuk' => 'masuk',
            'keluar' => 'keluar',
            'penyesuaian' => 'penyesuaian',
            'nilai' => 'nilai_keluar',
            'stok' => 'b.stok',
        ], 'barang');

        $dari = Carbon::parse($request->input('dari', now()->startOfMonth()))->startOfDay();
        $sampai = Carbon::parse($request->input('sampai', now()))->endOfDay();

        // Satu baris per barang yang bergerak dalam periode, dihitung dari detail_transaksi.
        $rekap = DB::table('detail_transaksi as d')
            ->join('transaksi as t', 't.id', '=', 'd.transaksi_id')
            ->join('barang as b', 'b.id', '=', 'd.barang_id')
            ->whereBetween('t.tanggal', [$dari, $sampai])
            ->groupBy('b.id', 'b.kode', 'b.nama', 'b.satuan', 'b.stok')
            ->orderBy($kolom, $arah)
            ->orderBy('b.nama')
            ->select([
                'b.id', 'b.kode', 'b.nama', 'b.satuan', 'b.stok',
                DB::raw("COALESCE(SUM(d.perubahan) FILTER (WHERE t.jenis = 'masuk'), 0) AS masuk"),
                DB::raw("COALESCE(-SUM(d.perubahan) FILTER (WHERE t.jenis = 'keluar'), 0) AS keluar"),
                DB::raw("COALESCE(SUM(d.perubahan) FILTER (WHERE t.jenis = 'penyesuaian'), 0) AS penyesuaian"),
                DB::raw("COALESCE(-SUM(d.perubahan * d.harga_satuan) FILTER (WHERE t.jenis = 'keluar'), 0) AS nilai_keluar"),
            ])
            ->get();

        return view('laporan', [
            'rekap' => $rekap,
            'dari' => $dari,
            'sampai' => $sampai,
            'total' => [
                'masuk' => $rekap->sum('masuk'),
                'keluar' => $rekap->sum('keluar'),
                'nilai_keluar' => $rekap->sum('nilai_keluar'),
            ],
        ]);
    }
}
