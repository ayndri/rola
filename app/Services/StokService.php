<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya jalan untuk mengubah stok (aturan bisnis nomor 1 dan 2 di dokumen ERD).
 */
class StokService
{
    /**
     * @param  array{jenis: string, tanggal?: mixed, supplier_id?: int|null, no_nota?: string|null, keterangan?: string|null}  $data
     * @param  array<int, array{barang_id: int, jumlah: int, harga_satuan?: int|null}>  $baris
     *                                                                                     Untuk penyesuaian, "jumlah" berisi stok fisik hasil hitung.
     */
    public function catat(User $user, array $data, array $baris): Transaksi
    {
        $jenis = $data['jenis'];
        $tanggal = Carbon::parse($data['tanggal'] ?? now());

        $ids = array_column($baris, 'barang_id');
        if (count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['baris' => 'Satu barang hanya boleh muncul sekali dalam satu transaksi.']);
        }

        return DB::transaction(function () use ($user, $data, $baris, $jenis, $tanggal, $ids) {
            // Kunci berurutan menurut id supaya dua transaksi bersamaan tidak saling menunggu (deadlock).
            $barang = Barang::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $detail = [];
            $error = [];

            foreach ($baris as $i => $b) {
                $item = $barang->get($b['barang_id']);
                if (! $item) {
                    $error["baris.$i.barang_id"] = 'Barang tidak ditemukan.';

                    continue;
                }

                $jumlah = (int) $b['jumlah'];
                $perubahan = match ($jenis) {
                    'masuk' => $jumlah,
                    'keluar' => -$jumlah,
                    'penyesuaian' => $jumlah - $item->stok,
                };

                if ($jenis !== 'penyesuaian' && $jumlah <= 0) {
                    $error["baris.$i.jumlah"] = 'Jumlah harus lebih dari nol.';

                    continue;
                }

                if ($item->stok + $perubahan < 0) {
                    $error["baris.$i.jumlah"] = "Stok {$item->nama} tinggal {$item->stok} {$item->satuan}.";

                    continue;
                }

                // Hasil hitung fisik yang sama dengan sistem tidak perlu dicatat.
                if ($perubahan === 0) {
                    continue;
                }

                $detail[] = [
                    'barang' => $item,
                    'perubahan' => $perubahan,
                    'harga_satuan' => $b['harga_satuan'] ?? ($jenis === 'keluar' ? $item->harga_jual : null),
                ];
            }

            if ($error) {
                throw ValidationException::withMessages($error);
            }

            if (! $detail) {
                throw ValidationException::withMessages(['baris' => 'Tidak ada perubahan stok yang perlu dicatat.']);
            }

            $transaksi = Transaksi::create([
                'kode' => $this->kodeBaru($jenis, $tanggal),
                'jenis' => $jenis,
                'tanggal' => $tanggal,
                'supplier_id' => $jenis === 'masuk' ? ($data['supplier_id'] ?? null) : null,
                'user_id' => $user->id,
                'no_nota' => $data['no_nota'] ?? null,
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            foreach ($detail as $d) {
                $d['barang']->stok += $d['perubahan'];
                $d['barang']->save();

                $transaksi->detail()->create([
                    'barang_id' => $d['barang']->id,
                    'perubahan' => $d['perubahan'],
                    'harga_satuan' => $d['harga_satuan'],
                    'stok_setelah' => $d['barang']->stok,
                ]);
            }

            return $transaksi->load('detail.barang');
        });
    }

    /**
     * Contoh: BM-20261029-001. Advisory lock menjaga nomor urut tetap unik walau ada transaksi bersamaan.
     */
    private function kodeBaru(string $jenis, Carbon $tanggal): string
    {
        $awalan = Transaksi::AWALAN[$jenis].'-'.$tanggal->format('Ymd').'-';

        DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', [$awalan]);

        $terakhir = Transaksi::where('kode', 'like', $awalan.'%')->max('kode');
        $urut = $terakhir ? ((int) substr($terakhir, -3)) + 1 : 1;

        return $awalan.str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }
}
