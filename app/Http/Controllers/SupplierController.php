<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Urutkan;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    use Urutkan;

    public function index(Request $request): View
    {
        [$kolom, $arah] = $this->urutan($request, [
            'nama' => 'nama',
            'masuk' => 'transaksi_count',
            'terakhir' => 'transaksi_max_tanggal',
        ], 'nama');

        return view('supplier.index', [
            'supplier' => Supplier::withCount('transaksi')->withMax('transaksi', 'tanggal')
                ->orderByRaw('"'.$kolom.'" '.$arah.' NULLS LAST')->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('supplier.form', ['supplier' => new Supplier]);
    }

    public function store(Request $request): RedirectResponse
    {
        Supplier::create($this->validasi($request));

        return redirect()->route('supplier.index')->with('status', 'Supplier ditambahkan.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('supplier.form', ['supplier' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validasi($request));

        return redirect()->route('supplier.index')->with('status', 'Supplier diubah.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->transaksi()->exists()) {
            return back()->withErrors(['supplier' => "{$supplier->nama} sudah punya riwayat barang masuk, jadi tidak bisa dihapus."]);
        }

        $supplier->delete();

        return redirect()->route('supplier.index')->with('status', 'Supplier dihapus.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
