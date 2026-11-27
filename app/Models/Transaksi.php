<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaksi extends Model
{
    public const UPDATED_AT = null;

    public const AWALAN = ['masuk' => 'BM', 'keluar' => 'BK', 'penyesuaian' => 'PS'];

    protected $table = 'transaksi';

    protected $fillable = ['kode', 'jenis', 'tanggal', 'supplier_id', 'user_id', 'no_nota', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal' => 'datetime'];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
