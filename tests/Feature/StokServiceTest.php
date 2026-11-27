<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use App\Services\StokService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Aturan bisnis di Bagian 5 dokumen ERD.
 */
class StokServiceTest extends TestCase
{
    use RefreshDatabase;

    private StokService $stok;

    private User $user;

    private Barang $barang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stok = app(StokService::class);
        $this->user = User::factory()->create();
        $this->barang = Barang::create([
            'kode' => 'B-1', 'nama' => 'Busi', 'kategori_id' => Kategori::create(['nama' => 'Kelistrikan'])->id,
            'satuan' => 'pcs', 'harga_jual' => 25000, 'stok_minimum' => 2,
        ]);
    }

    public function test_masuk_dan_keluar_mengubah_stok_dan_mencatat_stok_setelah(): void
    {
        $masuk = $this->stok->catat($this->user, ['jenis' => 'masuk'], [['barang_id' => $this->barang->id, 'jumlah' => 10]]);
        $keluar = $this->stok->catat($this->user, ['jenis' => 'keluar'], [['barang_id' => $this->barang->id, 'jumlah' => 3]]);

        $this->assertSame(7, $this->barang->fresh()->stok);
        $this->assertSame(10, $masuk->detail->first()->stok_setelah);
        $this->assertSame(-3, $keluar->detail->first()->perubahan);
        $this->assertSame(7, $keluar->detail->first()->stok_setelah);
        $this->assertSame(25000, $keluar->detail->first()->harga_satuan);
    }

    public function test_keluar_melebihi_stok_ditolak_dan_tidak_ada_yang_tersimpan(): void
    {
        $this->stok->catat($this->user, ['jenis' => 'masuk'], [['barang_id' => $this->barang->id, 'jumlah' => 2]]);

        try {
            $this->stok->catat($this->user, ['jenis' => 'keluar'], [['barang_id' => $this->barang->id, 'jumlah' => 3]]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
        }

        $this->assertSame(2, $this->barang->fresh()->stok);
        $this->assertDatabaseCount('transaksi', 1);
    }

    public function test_penyesuaian_mencatat_selisih_stok_fisik(): void
    {
        $this->stok->catat($this->user, ['jenis' => 'masuk'], [['barang_id' => $this->barang->id, 'jumlah' => 10]]);

        $ps = $this->stok->catat($this->user, ['jenis' => 'penyesuaian', 'keterangan' => 'opname'], [
            ['barang_id' => $this->barang->id, 'jumlah' => 8],
        ]);

        $this->assertSame(-2, $ps->detail->first()->perubahan);
        $this->assertSame(8, $this->barang->fresh()->stok);
    }

    public function test_penyesuaian_tanpa_selisih_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        $this->stok->catat($this->user, ['jenis' => 'penyesuaian', 'keterangan' => 'opname'], [
            ['barang_id' => $this->barang->id, 'jumlah' => 0],
        ]);
    }

    public function test_kode_transaksi_berurutan_per_hari_dan_jenis(): void
    {
        $tanggal = '2026-10-29 10:00:00';
        $a = $this->stok->catat($this->user, ['jenis' => 'masuk', 'tanggal' => $tanggal], [['barang_id' => $this->barang->id, 'jumlah' => 1]]);
        $b = $this->stok->catat($this->user, ['jenis' => 'masuk', 'tanggal' => $tanggal], [['barang_id' => $this->barang->id, 'jumlah' => 1]]);
        $c = $this->stok->catat($this->user, ['jenis' => 'keluar', 'tanggal' => $tanggal], [['barang_id' => $this->barang->id, 'jumlah' => 1]]);

        $this->assertSame('BM-20261029-001', $a->kode);
        $this->assertSame('BM-20261029-002', $b->kode);
        $this->assertSame('BK-20261029-001', $c->kode);
    }

    public function test_database_menolak_stok_negatif_walau_kode_lalai(): void
    {
        $this->expectException(QueryException::class);

        DB::table('barang')->where('id', $this->barang->id)->update(['stok' => -1]);
    }

    public function test_barang_dengan_riwayat_tidak_bisa_dihapus_permanen(): void
    {
        $this->stok->catat($this->user, ['jenis' => 'masuk'], [['barang_id' => $this->barang->id, 'jumlah' => 1]]);

        $this->expectException(QueryException::class);

        $this->barang->forceDelete();
    }

    public function test_barang_sama_dua_kali_dalam_satu_transaksi_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        $this->stok->catat($this->user, ['jenis' => 'masuk'], [
            ['barang_id' => $this->barang->id, 'jumlah' => 1],
            ['barang_id' => $this->barang->id, 'jumlah' => 2],
        ]);
    }
}
