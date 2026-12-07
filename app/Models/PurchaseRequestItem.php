<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequestItem extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'PURCHASE_REQUEST_ITEM';

    protected $primaryKey = 'ID_PERMINTAAN';

    protected $fillable = ['ID_PERMINTAAN', 'ID_PRODUK_KOPERASI', 'JUMLAH_DIMINTA', 'KETERANGAN'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class, 'ID_PERMINTAAN', 'ID_PERMINTAAN');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }
}
