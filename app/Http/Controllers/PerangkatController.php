<?php

namespace App\Http\Controllers;

use App\Models\Perangkat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerangkatController extends Controller
{
    public function index(): View
    {
        return view('perangkat.index', [
            'perangkat' => Perangkat::withCount('logSuara')->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $perangkat = Perangkat::create($request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'lokasi' => ['nullable', 'string', 'max:100'],
        ]));

        return $this->tampilkanToken($perangkat, 'Perangkat didaftarkan.');
    }

    public function update(Request $request, Perangkat $perangkat): RedirectResponse
    {
        $perangkat->update($request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'lokasi' => ['nullable', 'string', 'max:100'],
        ]) + ['aktif' => $request->boolean('aktif')]);

        return back()->with('status', "{$perangkat->nama} diperbarui.");
    }

    /**
     * Token lama langsung dicabut, misalnya saat perangkat hilang atau token bocor.
     */
    public function token(Perangkat $perangkat): RedirectResponse
    {
        $perangkat->tokens()->delete();

        return $this->tampilkanToken($perangkat, 'Token lama dicabut. Pasang token baru ini di perangkat.');
    }

    private function tampilkanToken(Perangkat $perangkat, string $pesan): RedirectResponse
    {
        $token = $perangkat->createToken('perangkat')->plainTextToken;

        // Token hanya ditampilkan sekali; yang tersimpan di database hanya hash-nya.
        return redirect()->route('perangkat.index')
            ->with('status', $pesan)
            ->with('token', ['perangkat' => $perangkat->nama, 'nilai' => $token]);
    }
}
