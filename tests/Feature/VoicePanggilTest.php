<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\BarangAlias;
use App\Models\Kategori;
use App\Models\LogSuara;
use App\Models\Perangkat;
use App\Models\User;
use App\Services\StokService;
use App\Services\Suara\PanggilanRola;
use App\Services\Suara\PenyusunJawaban;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VoicePanggilTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.groq.key' => 'kunci-tes']);
        $this->token = Perangkat::create(['nama' => 'Meja kasir'])->createToken('perangkat')->plainTextToken;

        $barang = Barang::create([
            'kode' => 'R-1', 'nama' => 'Kampas Rem Twin Afrika', 'kategori_id' => Kategori::create(['nama' => 'Rem'])->id,
            'satuan' => 'set', 'stok_minimum' => 1,
        ]);
        foreach (['Kampas Rem Twin Afrika', 'kampas afrika'] as $s) {
            $barang->alias()->create(['alias' => BarangAlias::normalisasi($s)]);
        }
        app(StokService::class)->catat(User::factory()->pemilik()->create(), ['jenis' => 'penyesuaian'], [['barang_id' => $barang->id, 'jumlah' => 9]]);
    }

    public function test_obrolan_biasa_diabaikan_tanpa_log(): void
    {
        $this->groqMenjawab('Mas, yang ini harganya berapa ya?');

        $this->kirim()->assertNoContent();
        $this->assertSame(0, LogSuara::count());
    }

    public function test_cuma_memanggil_dijawab_siap(): void
    {
        $this->groqMenjawab('Hai, Rola.');

        $r = $this->kirim();

        $r->assertOk()->assertHeader('X-Hasil', 'siap');
        $this->assertGreaterThan(16000, strlen($r->getContent()), 'ada suara "Ya, mau cek stok apa?"');
        $this->assertSame(0, LogSuara::count());
        // Whisper diberi contoh ejaan "Rola" supaya tidak ditulis "Lola" atau "Rolla".
        Http::assertSent(fn ($req) => str_contains($req->body(), 'Hai Rola'));
    }

    public function test_panggil_sekaligus_bertanya(): void
    {
        $this->groqMenjawab('Hai Rola, stok kampas rem Afrika berapa?');

        $this->kirim()->assertOk()->assertHeader('X-Hasil', 'ditemukan')->assertHeader('X-Stok', '9');

        $log = LogSuara::sole();
        $this->assertSame('ditemukan', $log->hasil);
        $this->assertSame('Hai Rola, stok kampas rem Afrika berapa?', $log->transkrip);
    }

    public function test_groq_mati_perangkat_diam(): void
    {
        Http::fake(['api.groq.com/*' => Http::response('down', 503)]);

        $this->kirim()->assertNoContent();
    }

    public function test_pengenal_panggilan(): void
    {
        $p = new PanggilanRola;

        $this->assertSame('', $p->pisahkan('Hai Rola!'));
        $this->assertSame('', $p->pisahkan('Halo, Rolla.'));
        $this->assertSame('', $p->pisahkan('Hairola'));
        $this->assertSame('', $p->pisahkan('Eh halo Rola'));
        $this->assertSame('stok kampas afrika', $p->pisahkan('Rola, stok kampas afrika'));
        $this->assertSame('master rem', $p->pisahkan('Hai Rola 9 Part, master rem'));

        $this->assertNull($p->pisahkan(''));
        $this->assertNull($p->pisahkan('Hai mas'));
        $this->assertNull($p->pisahkan('Yang kemarin beli di Rola itu'));
        $this->assertNull($p->pisahkan('Hai mas Rola'));
    }

    private function groqMenjawab(string $teks): void
    {
        Http::fake(['api.groq.com/*' => Http::response(['text' => $teks])]);
    }

    private function kirim()
    {
        $data = str_repeat("\0\0", 16000);

        return $this->call('POST', '/api/voice/panggil', [], [], [], [
            'HTTP_X_DEVICE_KEY' => $this->token,
            'CONTENT_TYPE' => 'audio/wav',
        ], PenyusunJawaban::header(strlen($data)).$data);
    }
}
