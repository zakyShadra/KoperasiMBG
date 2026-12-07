<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StocktakeItem extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'STOCKTAKE_ITEM';

    protected $primaryKey = 'ID_OPNAME';

    protected $fillable = ['ID_OPNAME', 'ID_PRODUK_KOPERASI', 'STOK_SISTEM', 'STOK_FISIK', 'SELISIH'];

    public function stocktake(): BelongsTo
    {
        return $this->belongsTo(Stocktake::class, 'ID_OPNAME', 'ID_OPNAME');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }
}
