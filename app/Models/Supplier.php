<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $table = 'supplier';

    protected $fillable = ['nama', 'telepon', 'alamat'];

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class);
    }
}
