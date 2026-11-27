<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\Urutkan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Akun tidak pernah dihapus, hanya dinonaktifkan, supaya transaksi lama tetap punya nama pencatat.
 */
class PenggunaController extends Controller
{
    use Urutkan;

    public function index(Request $request): View
    {
        [$kolom, $arah] = $this->urutan($request, [
            'nama' => 'nama',
            'username' => 'username',
            'peran' => 'role',
            'status' => 'aktif',
            'transaksi' => 'transaksi_count',
        ], 'nama');

        return view('pengguna.index', [
            'pengguna' => User::withCount('transaksi')
                // Tanpa urutan pilihan, akun nonaktif ditaruh di bawah.
                ->when(! $request->has('urut'), fn ($q) => $q->orderByDesc('aktif'))
                ->orderBy($kolom, $arah)->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('pengguna.form', ['user' => new User(['role' => 'staf', 'aktif' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', 'unique:users,username'],
            'role' => ['required', 'in:pemilik,staf'],
            'password' => ['required', Password::min(8)],
        ]);

        User::create([...$data, 'aktif' => true]);

        return redirect()->route('pengguna.index')->with('status', "Akun {$data['username']} dibuat.");
    }

    public function edit(User $user): View
    {
        return view('pengguna.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($user)],
            'role' => ['required', 'in:pemilik,staf'],
            'aktif' => ['boolean'],
            'password' => ['nullable', Password::min(8)],
        ]);

        $data['aktif'] = $request->boolean('aktif');

        if ($user->is($request->user()) && (! $data['aktif'] || $data['role'] !== 'pemilik')) {
            return back()->withErrors(['role' => 'Kamu tidak bisa menonaktifkan atau menurunkan peran akunmu sendiri.']);
        }

        if (blank($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('pengguna.index')->with('status', "Akun {$user->username} diperbarui.");
    }
}
