<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KoperasiProduct extends Model
{
    public $timestamps = false;

    protected $table = 'KOPERASI_PRODUCT';

    protected $primaryKey = 'ID_PRODUK_KOPERASI';

    protected $fillable = ['ID_KATEGORI', 'ID_SATUAN', 'KODE_BARANG', 'NAMA_BARANG', 'BARCODE', 'HARGA_BELI', 'HARGA_JUAL'];

    protected function casts(): array
    {
        return [
            'HARGA_BELI' => 'decimal:2',
            'HARGA_JUAL' => 'decimal:2',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'ID_KATEGORI', 'ID_KATEGORI');
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'ID_SATUAN', 'ID_SATUAN');
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(KoperasiInventory::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }

    public function purchaseRequestItems(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }

    public function purchaseOrderItems(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }

    public function goodsReceiptItems(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }

    public function stocktakeItems(): HasMany
    {
        return $this->hasMany(StocktakeItem::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(KoperasiStockMovement::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(KoperasiSaleItem::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }
}
