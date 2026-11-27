<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use SoftDeletes;

    protected $table = 'barang';

    // stok sengaja tidak ada di sini: stok hanya berubah lewat transaksi (aturan bisnis nomor 1).
    protected $fillable = ['kode', 'nama', 'kategori_id', 'merek_id', 'satuan', 'harga_jual', 'stok_minimum', 'cocok_untuk', 'tampil_katalog'];

    protected $hidden = ['suara_nama'];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'integer',
            'stok' => 'integer',
            'stok_minimum' => 'integer',
            'tampil_katalog' => 'boolean',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function merek(): BelongsTo
    {
        return $this->belongsTo(Merek::class);
    }

    public function alias(): HasMany
    {
        return $this->hasMany(BarangAlias::class);
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    public function logSuara(): HasMany
    {
        return $this->hasMany(LogSuara::class);
    }

    public function scopeMenipis(Builder $query): void
    {
        $query->whereColumn('stok', '<=', 'stok_minimum');
    }

    public function isMenipis(): bool
    {
        return $this->stok <= $this->stok_minimum;
    }
}
