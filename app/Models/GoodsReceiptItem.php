<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsReceiptItem extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'GOODS_RECEIPT_ITEM';

    protected $primaryKey = 'ID_PENERIMAAN';

    protected $fillable = ['ID_PENERIMAAN', 'ID_PRODUK_KOPERASI', 'JUMLAH_DITERIMA'];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class, 'ID_PENERIMAAN', 'ID_PENERIMAAN');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }
}
