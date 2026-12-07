<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoperasiInventory extends Model
{
    public $timestamps = false;

    protected $table = 'KOPERASI_INVENTORY';

    protected $primaryKey = 'ID_PRODUK_KOPERASI';

    public $incrementing = false;

    protected $fillable = ['ID_PRODUK_KOPERASI', 'STOK_SAAT_INI', 'STOK_MINIMUM', 'TERAKHIR_DIPERBARUI'];

    protected function casts(): array
    {
        return ['TERAKHIR_DIPERBARUI' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }
}
