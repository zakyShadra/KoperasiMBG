<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class KoperasiStockMovement extends Model
{
    public const TYPE_GOODS_RECEIPT = 'goods_receipt';

    public const TYPE_MANUAL_IN = 'manual_in';

    public const TYPE_SALE = 'sale';

    public const TYPE_MANUAL_OUT = 'manual_out';

    public const TYPE_STOCKTAKE_ADJUSTMENT = 'stocktake_adjustment';

    /** Jenis pergerakan beserta label tampilan. */
    public const TYPES = [
        self::TYPE_GOODS_RECEIPT => 'Penerimaan pembelian',
        self::TYPE_MANUAL_IN => 'Barang masuk manual',
        self::TYPE_SALE => 'Penjualan MBG',
        self::TYPE_MANUAL_OUT => 'Barang keluar lainnya',
        self::TYPE_STOCKTAKE_ADJUSTMENT => 'Penyesuaian stock opname',
    ];

    protected $fillable = [
        'koperasi_product_id',
        'type',
        'quantity',
        'unit_id',
        'conversion_factor',
        'base_quantity',
        'stock_before',
        'stock_after',
        'reason',
        'reference_type',
        'reference_id',
        'created_by',
        'moved_at',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'conversion_factor' => 'integer',
            'base_quantity' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'moved_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'koperasi_product_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function isIncoming(): bool
    {
        return $this->base_quantity > 0;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
