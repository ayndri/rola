<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Urutkan;
use App\Models\Barang;
use App\Models\BarangAlias;
use App\Models\Kategori;
use App\Models\Merek;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BarangController extends Controller
{
    use Urutkan;

    public function index(Request $request): View
    {
        [$kolom, $arah] = $this->urutan($request, [
            'nama' => 'nama',
            'kategori' => Kategori::select('nama')->whereColumn('kategori.id', 'barang.kategori_id'),
            'stok' => 'stok',
            'harga' => 'harga_jual',
        ], 'nama');

        $barang = Barang::with(['kategori', 'merek'])
            ->when($request->q, function ($q, $cari) {
                $q->where(fn ($w) => $w->where('nama', 'ilike', "%{$cari}%")
                    ->orWhere('kode', 'ilike', "%{$cari}%")
                    ->orWhereHas('alias', fn ($a) => $a->where('alias', 'ilike', '%'.BarangAlias::normalisasi($cari).'%')));
            })
            ->when($request->kategori, fn ($q, $id) => $q->where('kategori_id', $id))
            ->when($request->boolean('menipis'), fn ($q) => $q->menipis())
            ->orderBy($kolom, $arah)
            ->orderBy('nama')
            ->paginate(25)
            ->withQueryString();

        return view('barang.index', [
            'barang' => $barang,
            'kategori' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('barang.form', ['barang' => new Barang(['satuan' => 'pcs']), ...$this->pilihan()]);
    }

    public function store(Request $request, StokService $stok): RedirectResponse
    {
        $data = $this->validasi($request);
        $stokAwal = (int) $request->validate(['stok_awal' => ['nullable', 'integer', 'min:0']])['stok_awal'];

        $barang = DB::transaction(function () use ($data, $request, $stokAwal, $stok) {
            $barang = Barang::create($data);
            $this->simpanAlias($barang, $request->input('alias', ''));

            // Stok awal tetap dicatat sebagai penyesuaian supaya asal-usulnya terlacak (aturan bisnis nomor 1).
            if ($stokAwal > 0) {
                $stok->catat($request->user(), ['jenis' => 'penyesuaian', 'keterangan' => 'Saldo awal'], [
                    ['barang_id' => $barang->id, 'jumlah' => $stokAwal],
                ]);
            }

            return $barang;
        });

        return redirect()->route('barang.show', $barang)->with('status', 'Barang ditambahkan.');
    }

    public function show(Barang $barang): View
    {
        $barang->load(['kategori', 'merek', 'alias']);

        $kartu = $barang->detailTransaksi()
            ->with('transaksi.user', 'transaksi.supplier')
            ->join('transaksi', 'transaksi.id', '=', 'detail_transaksi.transaksi_id')
            ->orderByDesc('transaksi.tanggal')->orderByDesc('detail_transaksi.id')
            ->select('detail_transaksi.*')
            ->paginate(20);

        return view('barang.show', ['barang' => $barang, 'kartu' => $kartu]);
    }

    public function edit(Barang $barang): View
    {
        $barang->load('alias');

        return view('barang.form', ['barang' => $barang, ...$this->pilihan()]);
    }

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $data = $this->validasi($request, $barang);

        DB::transaction(function () use ($barang, $data, $request) {
            $barang->update($data);
            $this->simpanAlias($barang, $request->input('alias', ''));

            // Rekaman nama lama sudah tidak cocok; perangkat menjawab tanpa nama sampai `php artisan suara:nama` dijalankan.
            if ($barang->wasChanged('nama')) {
                DB::table('barang')->where('id', $barang->id)->update(['suara_nama' => null]);
            }
        });

        return redirect()->route('barang.show', $barang)->with('status', 'Perubahan disimpan.');
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        // Hapus lunak: riwayat transaksi dan laporan lama tetap utuh (aturan bisnis nomor 5).
        $barang->delete();

        return redirect()->route('barang.index')->with('status', "{$barang->nama} dihapus dari daftar barang.");
    }

    private function validasi(Request $request, ?Barang $barang = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:30', Rule::unique('barang', 'kode')->ignore($barang)],
            'nama' => ['required', 'string', 'max:150'],
            'kategori_id' => ['required', 'exists:kategori,id'],
            'merek_id' => ['nullable', 'exists:merek,id'],
            'satuan' => ['required', 'string', 'max:20'],
            'harga_jual' => ['required', 'integer', 'min:0'],
            'stok_minimum' => ['required', 'integer', 'min:0'],
            'cocok_untuk' => ['nullable', 'string', 'max:150'],
        ]) + ['tampil_katalog' => $request->boolean('tampil_katalog')];
    }

    /**
     * Satu alias per baris atau dipisah koma. Nama barang sendiri ikut jadi alias.
     */
    private function simpanAlias(Barang $barang, ?string $teks): void
    {
        $alias = collect(preg_split('/[\n,]+/', (string) $teks))
            ->push($barang->nama)
            ->map(fn ($a) => BarangAlias::normalisasi($a))
            ->filter(fn ($a) => $a !== '' && mb_strlen($a) <= 100)
            ->unique()
            ->values();

        $barang->alias()->whereNotIn('alias', $alias)->delete();
        $ada = $barang->alias()->pluck('alias');

        $alias->diff($ada)->each(fn ($a) => $barang->alias()->create(['alias' => $a]));
    }

    private function pilihan(): array
    {
        return [
            'kategori' => Kategori::orderBy('nama')->get(),
            'merek' => Merek::orderBy('nama')->get(),
        ];
    }
}
