<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\BarangAlias;
use App\Models\Kategori;
use App\Models\LogSuara;
use App\Models\Perangkat;
use App\Models\User;
use App\Services\StokService;
use App\Services\Suara\PenyusunJawaban;
use App\Services\Suara\SuaraNama;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VoiceQueryTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.groq.key' => 'kunci-tes']);
        $this->token = Perangkat::create(['nama' => 'Meja kasir'])->createToken('perangkat')->plainTextToken;

        $kategori = Kategori::create(['nama' => 'Rem']);
        $pemilik = User::factory()->pemilik()->create();
        foreach ([
            ['R-1', 'Kampas Rem Twin Afrika', 'set', 9, ['kampas afrika']],
            ['R-2', 'Master Rem Brembo Copy', 'pcs', 4, []],
            ['R-3', 'Master Rem Yamaha R25', 'pcs', 2, []],
            ['R-4', 'Kick Starter PNP CB', 'pcs', 0, ['selahan']],
        ] as [$kode, $nama, $satuan, $stok, $sebutan]) {
            $barang = Barang::create(['kode' => $kode, 'nama' => $nama, 'kategori_id' => $kategori->id, 'satuan' => $satuan, 'stok_minimum' => 1]);
            foreach ([$nama, ...$sebutan] as $s) {
                $barang->alias()->create(['alias' => BarangAlias::normalisasi($s)]);
            }
            if ($stok) {
                app(StokService::class)->catat($pemilik, ['jenis' => 'penyesuaian'], [['barang_id' => $barang->id, 'jumlah' => $stok]]);
            }
        }
    }

    public function test_barang_ditemukan_dijawab_dengan_wav_dan_dicatat(): void
    {
        $this->groqMenjawab('Stok kampas rem Afrika berapa?');

        $r = $this->kirim();

        $r->assertOk()->assertHeader('Content-Type', 'audio/wav')->assertHeader('X-Hasil', 'ditemukan')->assertHeader('X-Stok', '9');
        $this->assertStringStartsWith('RIFF', $r->getContent());
        $this->assertGreaterThan(16000, strlen($r->getContent()), 'jawaban minimal setengah detik');

        $log = LogSuara::sole();
        $this->assertSame('ditemukan', $log->hasil);
        $this->assertSame('R-1', $log->barang->kode);
        $this->assertSame(9, $log->stok_dijawab);
        $this->assertNotNull($log->durasi_stt_ms);

        // Nama barang ikut dikirim sebagai petunjuk ejaan ke Whisper.
        Http::assertSent(fn ($req) => str_contains($req->body(), 'Brembo'));
    }

    public function test_sebutan_lain_dan_stok_habis(): void
    {
        $this->groqMenjawab('Selahan masih ada?');

        $this->kirim()->assertHeader('X-Hasil', 'ditemukan')->assertHeader('X-Stok', '0');
    }

    public function test_nama_mirip_dijawab_ambigu(): void
    {
        $this->groqMenjawab('Cek stok master rem');

        $this->kirim()->assertOk()->assertHeader('X-Hasil', 'ambigu');
        $this->assertNull(LogSuara::sole()->barang_id);
    }

    public function test_barang_tidak_dikenal(): void
    {
        $this->groqMenjawab('Kopi susu satu');

        $this->kirim()->assertOk()->assertHeader('X-Hasil', 'tidak_ditemukan');
    }

    public function test_transkrip_kosong_dijawab_minta_ulang(): void
    {
        $this->groqMenjawab('');

        $this->kirim()->assertOk()->assertHeader('X-Hasil', 'gagal_stt');
        $this->assertSame('gagal_stt', LogSuara::sole()->hasil);
    }

    public function test_groq_mati_tetap_dijawab_suara(): void
    {
        Http::fake(['api.groq.com/*' => Http::response('down', 503)]);

        $this->kirim()->assertOk()->assertHeader('X-Hasil', 'gangguan');
        $this->assertSame('gagal_stt', LogSuara::sole()->hasil);
    }

    public function test_key_salah_ditolak_sebelum_memanggil_groq(): void
    {
        Http::fake();

        $this->kirim('salah')->assertStatus(401);
        Http::assertNothingSent();
    }

    public function test_suara_nama_disambung_ke_jawaban(): void
    {
        $this->groqMenjawab('kampas afrika');
        $barang = Barang::firstWhere('kode', 'R-1');
        $tanpaNama = strlen($this->kirim()->getContent());

        $namaPcm = str_repeat("\x01\x00", 8000);
        SuaraNama::simpan($barang, PenyusunJawaban::header(strlen($namaPcm)).$namaPcm);
        $this->assertSame(strlen($namaPcm) + 44, strlen(SuaraNama::baca($barang->fresh())));

        $denganNama = strlen($this->kirim()->getContent());
        $this->assertGreaterThan($tanpaNama + strlen($namaPcm), $denganNama);
    }

    public function test_ganti_nama_barang_menghapus_suara_nama(): void
    {
        $barang = Barang::firstWhere('kode', 'R-1');
        SuaraNama::simpan($barang, PenyusunJawaban::header(2)."\0\0");
        $this->actingAs(User::where('role', 'pemilik')->first());

        $this->put("/barang/{$barang->id}", [
            'kode' => 'R-1', 'nama' => 'Kampas Rem Afrika Baru', 'kategori_id' => $barang->kategori_id,
            'satuan' => 'set', 'harga_jual' => 0, 'stok_minimum' => 1,
        ])->assertRedirect();

        $this->assertNull(SuaraNama::baca($barang->fresh()));
    }

    public function test_ejaan_angka(): void
    {
        $p = new PenyusunJawaban;

        $this->assertSame(['angka_7'], $p->ejaan(7));
        $this->assertSame(['frasa_seratus', 'angka_5'], $p->ejaan(105));
        $this->assertSame(['angka_2', 'frasa_ratus', 'angka_50'], $p->ejaan(250));
        $this->assertSame(['frasa_seribu', 'angka_2', 'frasa_ratus'], $p->ejaan(1200));
        $this->assertSame(['angka_12', 'frasa_ribu', 'angka_30'], $p->ejaan(12030));
    }

    public function test_uji_dari_web_dengan_teks(): void
    {
        Http::fake();
        $this->actingAs(User::where('role', 'pemilik')->first());

        $this->postJson('/uji-suara', ['teks' => 'stok kampas afrika'])
            ->assertOk()
            ->assertJsonPath('hasil', 'ditemukan')
            ->assertJsonPath('barang.kode', 'R-1')
            // Belum ada rekaman nama, jadi perangkat menjawab tanpa menyebut nama barang.
            ->assertJsonPath('kalimat', 'Stoknya 9 set.');

        Http::assertNothingSent();
        $this->assertSame('Uji dari web', LogSuara::sole()->perangkat->nama);
    }

    private function groqMenjawab(string $teks): void
    {
        Http::fake(['api.groq.com/*' => Http::response(['text' => $teks])]);
    }

    private function kirim(?string $token = null)
    {
        $data = str_repeat("\0\0", 16000);

        return $this->call('POST', '/api/voice/query', [], [], [], [
            'HTTP_X_DEVICE_KEY' => $token ?? $this->token,
            'CONTENT_TYPE' => 'audio/wav',
        ], PenyusunJawaban::header(strlen($data)).$data);
    }
}
