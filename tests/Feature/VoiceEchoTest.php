<?php

namespace Tests\Feature;

use App\Models\Perangkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoiceEchoTest extends TestCase
{
    use RefreshDatabase;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->token = Perangkat::create(['nama' => 'Meja kasir'])->createToken('perangkat')->plainTextToken;
    }

    public function test_wav_dikembalikan_persis(): void
    {
        $wav = $this->wav(16000);

        $response = $this->kirim($wav, $this->token);

        $response->assertOk();
        $response->assertHeader('Content-Type', 'audio/wav');
        $this->assertSame($wav, $response->getContent());
        $this->assertNotNull(Perangkat::first()->terakhir_aktif);
    }

    public function test_key_salah_ditolak(): void
    {
        $this->kirim($this->wav(100), 'salah')->assertStatus(401);
    }

    public function test_perangkat_nonaktif_ditolak(): void
    {
        Perangkat::first()->update(['aktif' => false]);

        $this->kirim($this->wav(100), $this->token)->assertStatus(401);
    }

    public function test_rekaman_terlalu_besar_ditolak(): void
    {
        $this->kirim($this->wav(16000 * 7), $this->token)->assertStatus(413);
    }

    public function test_bukan_wav_ditolak(): void
    {
        $this->kirim(str_repeat('x', 500), $this->token)->assertStatus(422);
    }

    private function kirim(string $body, string $token)
    {
        return $this->call('POST', '/api/voice/echo', [], [], [], [
            'HTTP_X_DEVICE_KEY' => $token,
            'CONTENT_TYPE' => 'audio/wav',
        ], $body);
    }

    /**
     * WAV 16 kHz mono 16-bit berisi hening sebanyak $samples sampel.
     */
    private function wav(int $samples): string
    {
        $data = str_repeat("\0\0", $samples);

        return 'RIFF'.pack('V', 36 + strlen($data)).'WAVE'
            .'fmt '.pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16)
            .'data'.pack('V', strlen($data)).$data;
    }
}
