<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WarkopProduct extends Model
{
    public $timestamps = false;

    protected $table = 'WARKOP_PRODUCT';

    protected $primaryKey = 'ID_PRODUK_WARKOP';

    protected $fillable = ['ID_KATEGORI', 'ID_SATUAN', 'KODE_BARANG', 'NAMA_MENU', 'BARCODE', 'HARGA_JUAL', 'STATUS_TERSEDIA'];

    protected function casts(): array
    {
        return [
            'HARGA_JUAL' => 'decimal:2',
            'STATUS_TERSEDIA' => 'boolean',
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
        return $this->hasOne(WarkopInventory::class, 'ID_PRODUK_WARKOP', 'ID_PRODUK_WARKOP');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(WarkopOrderItem::class, 'ID_PRODUK_WARKOP', 'ID_PRODUK_WARKOP');
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(WarkopStockMovement::class, 'ID_PRODUK_WARKOP', 'ID_PRODUK_WARKOP');
    }
}
