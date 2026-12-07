<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoperasiSaleItem extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'KOPERASI_SALE_ITEM';

    protected $primaryKey = 'ID_PENJUALAN';

    protected $fillable = ['ID_PENJUALAN', 'ID_PRODUK_KOPERASI', 'JUMLAH', 'HARGA_SATUAN', 'SUBTOTAL'];

    protected function casts(): array
    {
        return [
            'HARGA_SATUAN' => 'decimal:2',
            'SUBTOTAL' => 'decimal:2',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(KoperasiSale::class, 'ID_PENJUALAN', 'ID_PENJUALAN');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }
}
