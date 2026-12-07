<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WarkopOrderItem extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'WARKOP_ORDER_ITEM';

    protected $primaryKey = 'ID_PESANAN';

    protected $fillable = ['ID_PESANAN', 'ID_PRODUK_WARKOP', 'JUMLAH', 'HARGA_SATUAN', 'SUBTOTAL'];

    protected function casts(): array
    {
        return [
            'HARGA_SATUAN' => 'decimal:2',
            'SUBTOTAL' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(WarkopOrder::class, 'ID_PESANAN', 'ID_PESANAN');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(WarkopProduct::class, 'ID_PRODUK_WARKOP', 'ID_PRODUK_WARKOP');
    }
}
