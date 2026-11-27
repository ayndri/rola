<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

class Perangkat extends Model
{
    use HasApiTokens;

    protected $table = 'perangkat';

    protected $fillable = ['nama', 'lokasi', 'aktif'];

    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'terakhir_aktif' => 'datetime',
        ];
    }

    public function logSuara(): HasMany
    {
        return $this->hasMany(LogSuara::class);
    }
}
