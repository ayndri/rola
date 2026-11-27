<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogSuara extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'log_suara';

    protected $fillable = ['perangkat_id', 'transkrip', 'barang_id', 'hasil', 'stok_dijawab', 'durasi_stt_ms', 'durasi_total_ms'];

    public function perangkat(): BelongsTo
    {
        return $this->belongsTo(Perangkat::class);
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class)->withTrashed();
    }
}
