<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarangAlias extends Model
{
    protected $table = 'barang_alias';

    public $timestamps = false;

    protected $fillable = ['barang_id', 'alias'];

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class);
    }

    /**
     * Huruf kecil, tanpa tanda baca, spasi tunggal: bentuk yang sama dengan transkrip suara.
     */
    public static function normalisasi(string $teks): string
    {
        $teks = mb_strtolower($teks);
        $teks = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $teks);

        return trim(preg_replace('/\s+/', ' ', $teks));
    }
}
