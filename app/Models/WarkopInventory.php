<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarkopInventory extends Model
{
    public $timestamps = false;

    protected $table = 'WARKOP_INVENTORY';

    protected $primaryKey = 'ID_PRODUK_WARKOP';

    public $incrementing = false;

    protected $fillable = ['ID_PRODUK_WARKOP', 'STOK_SAAT_INI', 'STOK_MINIMUM', 'TERAKHIR_DIPERBARUI'];

    protected function casts(): array
    {
        return ['TERAKHIR_DIPERBARUI' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(WarkopProduct::class, 'ID_PRODUK_WARKOP', 'ID_PRODUK_WARKOP');
    }
}
