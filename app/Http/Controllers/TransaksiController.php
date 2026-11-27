<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Urutkan;
use App\Models\Barang;
use App\Models\Supplier;
use App\Models\Transaksi;
use App\Models\User;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Transaksi hanya bisa dibuat dan dilihat. Koreksi dilakukan dengan penyesuaian baru (aturan bisnis nomor 4).
 */
class TransaksiController extends Controller
{
    use Urutkan;

    public function index(Request $request): View
    {
        [$kolom, $arah] = $this->urutan($request, [
            'kode' => 'kode',
            'tanggal' => 'tanggal',
            'jenis' => 'jenis',
            'barang' => 'detail_count',
            'pencatat' => User::select('nama')->whereColumn('users.id', 'transaksi.user_id'),
        ], 'tanggal', 'desc');

        $transaksi = Transaksi::with(['user', 'supplier'])
            ->withCount('detail')
            ->when($request->jenis, fn ($q, $jenis) => $q->where('jenis', $jenis))
            ->when($request->dari, fn ($q, $d) => $q->whereDate('tanggal', '>=', $d))
            ->when($request->sampai, fn ($q, $s) => $q->whereDate('tanggal', '<=', $s))
            ->when($request->q, fn ($q, $cari) => $q->where(fn ($w) => $w->where('kode', 'ilike', "%{$cari}%")
                ->orWhere('no_nota', 'ilike', "%{$cari}%")))
            ->orderBy($kolom, $arah)
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('transaksi.index', ['transaksi' => $transaksi]);
    }

    public function create(string $jenis): View
    {
        $barang = Barang::orderBy('nama')->get(['id', 'kode', 'nama', 'satuan', 'stok', 'harga_jual']);

        return view('transaksi.create', [
            'jenis' => $jenis,
            'barang' => $barang,
            'supplier' => $jenis === 'masuk' ? Supplier::orderBy('nama')->get() : collect(),
        ]);
    }

    public function store(Request $request, StokService $stok): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', 'in:masuk,keluar,penyesuaian'],
            'tanggal' => ['required', 'date', 'before_or_equal:now'],
            'supplier_id' => ['nullable', 'exists:supplier,id'],
            'no_nota' => ['nullable', 'string', 'max:50'],
            'keterangan' => [$request->jenis === 'penyesuaian' ? 'required' : 'nullable', 'string', 'max:1000'],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.barang_id' => ['required', 'integer'],
            'baris.*.jumlah' => ['required', 'integer', 'min:0'],
            'baris.*.harga_satuan' => ['nullable', 'integer', 'min:0'],
        ], [
            'keterangan.required' => 'Tulis alasan penyesuaian, misalnya "stock opname" atau "barang rusak".',
            'baris.required' => 'Tambahkan minimal satu barang.',
        ]);

        $transaksi = $stok->catat($request->user(), $data, $data['baris']);

        return redirect()->route('transaksi.show', $transaksi)->with('status', "Transaksi {$transaksi->kode} tersimpan.");
    }

    public function show(Transaksi $transaksi): View
    {
        $transaksi->load(['detail.barang', 'user', 'supplier']);

        return view('transaksi.show', ['transaksi' => $transaksi]);
    }
}
