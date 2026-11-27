<?php

namespace App\Http\Controllers;

use App\Models\Merek;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MerekController extends Controller
{
    public function index(): View
    {
        return view('master-nama', [
            'judul' => 'Merek',
            'contoh' => 'NGK, Denso, AHM',
            'rute' => 'merek',
            'daftar' => Merek::withCount('barang')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Merek::create($request->validate(['nama' => ['required', 'string', 'max:50', 'unique:merek,nama']]));

        return back()->with('status', 'Merek ditambahkan.');
    }

    public function update(Request $request, Merek $merek): RedirectResponse
    {
        $merek->update($request->validate([
            'nama' => ['required', 'string', 'max:50', Rule::unique('merek', 'nama')->ignore($merek)],
        ]));

        return back()->with('status', 'Merek diubah.');
    }

    public function destroy(Merek $merek): RedirectResponse
    {
        // Barang boleh tanpa merek, jadi merek yang dihapus cukup dilepas dari barangnya.
        $merek->delete();

        return back()->with('status', 'Merek dihapus.');
    }
}
