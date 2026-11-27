<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(): View
    {
        return view('master-nama', [
            'judul' => 'Kategori',
            'contoh' => 'Oli, Rem, Kelistrikan',
            'rute' => 'kategori',
            'daftar' => Kategori::withCount('barang')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Kategori::create($request->validate(['nama' => ['required', 'string', 'max:50', 'unique:kategori,nama']]));

        return back()->with('status', 'Kategori ditambahkan.');
    }

    public function update(Request $request, Kategori $kategori): RedirectResponse
    {
        $kategori->update($request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('kategori', 'nama')->ignore($kategori)],
        ]));

        return back()->with('status', 'Kategori diubah.');
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        if ($kategori->barang()->withTrashed()->exists()) {
            return back()->withErrors(['nama' => "Kategori {$kategori->nama} masih dipakai barang, jadi tidak bisa dihapus."]);
        }

        $kategori->delete();

        return back()->with('status', 'Kategori dihapus.');
    }
}
