<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Akun pemilik pertama. Password diambil dari SEED_PEMILIK_PASSWORD, atau dibuat acak dan ditampilkan sekali.
     */
    public function run(): void
    {
        if (User::where('role', 'pemilik')->exists()) {
            $this->command->info('Akun pemilik sudah ada, dilewati.');

            return;
        }

        $password = env('SEED_PEMILIK_PASSWORD') ?: Str::password(12, symbols: false);

        User::create([
            'nama' => 'Pemilik Toko',
            'username' => 'pemilik',
            'password' => $password,
            'role' => 'pemilik',
            'aktif' => true,
        ]);

        $this->command->warn("Akun pemilik dibuat. Username: pemilik  Password: {$password}");
        $this->command->warn('Simpan password ini, lalu ganti lewat menu Pengguna.');
    }
}
