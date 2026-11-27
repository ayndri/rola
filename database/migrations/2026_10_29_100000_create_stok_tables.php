<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');

        Schema::create('kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50)->unique();
        });

        Schema::create('merek', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50)->unique();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->foreignId('kategori_id')->constrained('kategori')->restrictOnDelete();
            $table->foreignId('merek_id')->nullable()->constrained('merek')->nullOnDelete();
            $table->string('satuan', 20)->default('pcs');
            $table->integer('harga_jual')->default(0);
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            // Tambahan di luar ERD untuk katalog pembeli di halaman depan.
            $table->string('cocok_untuk', 150)->nullable();
            $table->boolean('tampil_katalog')->default(true);
            // Tambahan di luar ERD: rekaman suara nama barang untuk jawaban perangkat.
            $table->binary('suara_nama')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Postgres tidak punya unsigned, jadi pengaman terakhir aturan bisnis nomor 3 pakai CHECK.
        DB::statement('ALTER TABLE barang ADD CONSTRAINT barang_stok_tidak_negatif CHECK (stok >= 0)');
        DB::statement('ALTER TABLE barang ADD CONSTRAINT barang_stok_minimum_tidak_negatif CHECK (stok_minimum >= 0)');

        Schema::create('barang_alias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->string('alias', 100);
            $table->unique(['barang_id', 'alias']);
        });

        DB::statement('CREATE INDEX barang_alias_trgm ON barang_alias USING gin (alias gin_trgm_ops)');

        Schema::create('supplier', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('telepon', 20)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->enum('jenis', ['masuk', 'keluar', 'penyesuaian']);
            $table->dateTime('tanggal');
            $table->foreignId('supplier_id')->nullable()->constrained('supplier')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('no_nota', 50)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['jenis', 'tanggal']);
        });

        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksi')->restrictOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
            $table->integer('perubahan');
            $table->integer('harga_satuan')->nullable();
            $table->integer('stok_setelah');
            $table->unique(['transaksi_id', 'barang_id']);
        });

        DB::statement('ALTER TABLE detail_transaksi ADD CONSTRAINT detail_perubahan_bukan_nol CHECK (perubahan <> 0)');

        Schema::create('perangkat', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 50);
            $table->string('lokasi', 100)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamp('terakhir_aktif')->nullable();
            $table->timestamps();
        });

        Schema::create('log_suara', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perangkat_id')->constrained('perangkat')->restrictOnDelete();
            $table->text('transkrip')->nullable();
            $table->foreignId('barang_id')->nullable()->constrained('barang')->nullOnDelete();
            $table->enum('hasil', ['ditemukan', 'ambigu', 'tidak_ditemukan', 'gagal_stt']);
            $table->integer('stok_dijawab')->nullable();
            $table->integer('durasi_stt_ms')->nullable();
            $table->integer('durasi_total_ms')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_suara');
        Schema::dropIfExists('perangkat');
        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('supplier');
        Schema::dropIfExists('barang_alias');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('merek');
        Schema::dropIfExists('kategori');
    }
};
