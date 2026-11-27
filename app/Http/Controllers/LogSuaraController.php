<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Urutkan;
use App\Models\LogSuara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LogSuaraController extends Controller
{
    use Urutkan;

    public function __invoke(Request $request): View
    {
        [$kolom, $arah] = $this->urutan($request, [
            'waktu' => 'created_at',
            'hasil' => 'hasil',
            'durasi' => 'durasi_total_ms',
        ], 'waktu', 'desc');

        $log = LogSuara::with(['perangkat', 'barang'])
            ->when($request->hasil, fn ($q, $hasil) => $q->where('hasil', $hasil))
            ->orderBy($kolom, $arah)->latest('id')
            ->paginate(30)
            ->withQueryString();

        // Bahan pengujian latensi (KNF-08) dan pengenalan suara, 30 hari terakhir.
        $ringkas = LogSuara::where('created_at', '>=', now()->subDays(30))
            ->select([
                DB::raw('COUNT(*) AS total'),
                DB::raw("COUNT(*) FILTER (WHERE hasil = 'ditemukan') AS ditemukan"),
                DB::raw('ROUND(AVG(durasi_total_ms)) AS rata_ms'),
                DB::raw('PERCENTILE_CONT(0.95) WITHIN GROUP (ORDER BY durasi_total_ms) AS p95_ms'),
                DB::raw('COUNT(*) FILTER (WHERE durasi_total_ms > 3000) AS lewat_3_detik'),
            ])
            ->first();

        return view('log-suara', ['log' => $log, 'ringkas' => $ringkas]);
    }
}
