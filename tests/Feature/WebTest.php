<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_dan_login_bisa_dibuka_tamu(): void
    {
        $this->get('/')->assertOk()->assertSee('Rola 9 Part');
        $this->get('/masuk')->assertOk();
        $this->get('/dasbor')->assertRedirect('/masuk');
    }

    public function test_katalog_hanya_menampilkan_barang_terpilih_dan_stok_sebagai_status(): void
    {
        $kategori = Kategori::create(['nama' => 'Rem']);
        Barang::create(['kode' => 'A', 'nama' => 'Master Rem R25', 'kategori_id' => $kategori->id, 'stok_minimum' => 2, 'cocok_untuk' => 'R25']);
        Barang::create(['kode' => 'B', 'nama' => 'Barang Rahasia', 'kategori_id' => $kategori->id, 'tampil_katalog' => false]);

        $response = $this->get('/')->assertOk()->assertSee('Master Rem R25')->assertDontSee('Barang Rahasia');

        $data = $response->viewData('barang');
        $this->assertSame('habis', $data[0]['status']);
        $this->assertArrayNotHasKey('stok', $data[0]);
    }

    public function test_tabel_bisa_diurutkan_dan_kolom_asing_diabaikan(): void
    {
        $this->actingAs(User::factory()->pemilik()->create());
        $kategori = Kategori::create(['nama' => 'Rem']);
        foreach (['Kampas' => 50000, 'Master' => 380000, 'Selang' => 75000] as $nama => $harga) {
            Barang::create(['kode' => $nama, 'nama' => $nama, 'kategori_id' => $kategori->id, 'harga_jual' => $harga]);
        }

        $this->get('/barang?urut=harga&arah=desc')->assertOk()->assertSeeInOrder(['Master', 'Selang', 'Kampas']);
        $this->get('/barang?urut=harga&arah=asc')->assertOk()->assertSeeInOrder(['Kampas', 'Selang', 'Master']);
        $this->get('/barang?urut=kategori&arah=desc')->assertOk();
        $this->get('/barang?urut=password;drop&arah=sideways')->assertOk()->assertSeeInOrder(['Kampas', 'Master', 'Selang']);

        foreach (['/transaksi?urut=pencatat', '/transaksi?urut=barang&arah=asc', '/supplier?urut=terakhir&arah=desc',
            '/pengguna?urut=transaksi&arah=desc', '/laporan?urut=nilai&arah=desc', '/log-suara?urut=durasi'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_login_dengan_username(): void
    {
        User::factory()->create(['username' => 'rio', 'password' => 'rahasia123']);

        $this->post('/masuk', ['username' => 'rio', 'password' => 'rahasia123'])->assertRedirect('/dasbor');
        $this->assertAuthenticated();
    }

    public function test_akun_nonaktif_tidak_bisa_masuk(): void
    {
        User::factory()->nonaktif()->create(['username' => 'lama', 'password' => 'rahasia123']);

        $this->post('/masuk', ['username' => 'lama', 'password' => 'rahasia123'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_akun_yang_dinonaktifkan_saat_login_langsung_keluar(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->update(['aktif' => false]);

        $this->get('/dasbor')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_staf_tidak_bisa_membuka_halaman_pemilik(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/pengguna', '/perangkat', '/kategori', '/barang/baru', '/log-suara'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/barang')->assertOk();
        $this->get('/transaksi/baru/keluar')->assertOk();
    }

    public function test_semua_halaman_pemilik_terbuka(): void
    {
        $this->actingAs(User::factory()->pemilik()->create());

        foreach (['/dasbor', '/barang', '/barang/baru', '/transaksi', '/transaksi/baru/masuk', '/transaksi/baru/penyesuaian',
            '/laporan', '/kategori', '/merek', '/supplier', '/supplier/create', '/pengguna', '/pengguna/create', '/perangkat', '/log-suara', '/uji-suara'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_tambah_barang_dengan_stok_awal_jadi_penyesuaian_dan_alias(): void
    {
        $this->actingAs(User::factory()->pemilik()->create());
        $kategori = Kategori::create(['nama' => 'Oli']);

        $this->post('/barang', [
            'kode' => 'OLI-1', 'nama' => 'Oli MPX 2', 'kategori_id' => $kategori->id, 'satuan' => 'botol',
            'harga_jual' => 52000, 'stok_minimum' => 5, 'stok_awal' => 12, 'alias' => "MPX dua 800,\noli mpx",
        ])->assertRedirect();

        $barang = Barang::firstWhere('kode', 'OLI-1');
        $this->assertSame(12, $barang->stok);
        $this->assertDatabaseHas('transaksi', ['jenis' => 'penyesuaian', 'keterangan' => 'Saldo awal']);
        $this->assertEqualsCanonicalizing(['oli mpx 2', 'mpx dua 800', 'oli mpx'], $barang->alias()->pluck('alias')->all());
    }

    public function test_ubah_barang_tidak_bisa_mengubah_stok(): void
    {
        $this->actingAs(User::factory()->pemilik()->create());
        $barang = Barang::create(['kode' => 'X', 'nama' => 'X', 'kategori_id' => Kategori::create(['nama' => 'K'])->id, 'stok_minimum' => 0]);

        $this->put("/barang/{$barang->id}", [
            'kode' => 'X', 'nama' => 'X baru', 'kategori_id' => $barang->kategori_id, 'satuan' => 'pcs',
            'harga_jual' => 1, 'stok_minimum' => 0, 'stok' => 999,
        ])->assertRedirect();

        $this->assertSame(0, $barang->fresh()->stok);
        $this->assertSame('X baru', $barang->fresh()->nama);
    }

    public function test_staf_mencatat_barang_keluar_lewat_form(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $this->actingAs($pemilik)->post('/barang', [
            'kode' => 'B', 'nama' => 'Busi', 'kategori_id' => Kategori::create(['nama' => 'K'])->id, 'satuan' => 'pcs',
            'harga_jual' => 20000, 'stok_minimum' => 1, 'stok_awal' => 5,
        ]);
        $barang = Barang::firstWhere('kode', 'B');

        $this->actingAs(User::factory()->create())->post('/transaksi', [
            'jenis' => 'keluar', 'tanggal' => now()->subMinute()->format('Y-m-d\TH:i'),
            'baris' => [['barang_id' => $barang->id, 'jumlah' => 2]],
        ])->assertRedirect();

        $this->assertSame(3, $barang->fresh()->stok);
        $this->get("/barang/{$barang->id}")->assertOk()->assertSee('Kartu stok');
        $this->get('/laporan')->assertOk()->assertSee('Busi');
    }

    public function test_perangkat_baru_mendapat_token_sekali(): void
    {
        $this->actingAs(User::factory()->pemilik()->create());

        $this->post('/perangkat', ['nama' => 'Meja kasir'])->assertSessionHas('token');
        $this->get('/perangkat')->assertOk();
    }

    public function test_pemilik_tidak_bisa_menonaktifkan_diri_sendiri(): void
    {
        $pemilik = User::factory()->pemilik()->create();
        $this->actingAs($pemilik);

        $this->put("/pengguna/{$pemilik->id}", [
            'nama' => $pemilik->nama, 'username' => $pemilik->username, 'role' => 'pemilik', 'aktif' => '0',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($pemilik->fresh()->aktif);
    }
}
