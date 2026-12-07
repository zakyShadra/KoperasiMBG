<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderItem extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'PURCHASE_ORDER_ITEM';

    protected $primaryKey = 'ID_PENGAJUAN';

    protected $fillable = ['ID_PENGAJUAN', 'ID_PRODUK_KOPERASI', 'JUMLAH_DIPESAN', 'HARGA_SATUAN', 'SUBTOTAL'];

    protected function casts(): array
    {
        return [
            'HARGA_SATUAN' => 'decimal:2',
            'SUBTOTAL' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }
}
