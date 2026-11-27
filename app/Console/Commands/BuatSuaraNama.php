<?php

namespace App\Console\Commands;

use App\Models\Barang;
use App\Services\Suara\SuaraNama;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Jalankan dari laptop (bukan di Vercel): butuh Python + edge-tts + imageio-ffmpeg.
 */
class BuatSuaraNama extends Command
{
    protected $signature = 'suara:nama {--semua : Buat ulang juga barang yang sudah punya suara} {--python=python}';

    protected $description = 'Buat rekaman nama barang untuk jawaban perangkat suara';

    public function handle(): int
    {
        $barang = Barang::query()
            ->unless($this->option('semua'), fn ($q) => $q->whereNull('suara_nama'))
            ->orderBy('id')
            ->get(['id', 'nama']);

        if ($barang->isEmpty()) {
            $this->info('Semua barang sudah punya suara nama.');

            return self::SUCCESS;
        }

        $folder = storage_path('app/suara-nama');
        File::ensureDirectoryExists($folder);

        $daftar = $barang->map(fn (Barang $b) => ['teks' => $b->nama, 'file' => "{$folder}/{$b->id}.wav"])->all();

        $this->info("Membuat {$barang->count()} suara nama...");
        $proses = Process::timeout(600)
            ->input(json_encode($daftar))
            ->run([$this->option('python'), base_path('tools/suara/tts.py'), 'batch']);

        if ($proses->failed()) {
            $this->error($proses->errorOutput());

            return self::FAILURE;
        }

        foreach ($barang as $b) {
            SuaraNama::simpan($b, File::get("{$folder}/{$b->id}.wav"));
            File::delete("{$folder}/{$b->id}.wav");
            $this->line("  {$b->nama}");
        }

        $this->info('Selesai.');

        return self::SUCCESS;
    }
}
