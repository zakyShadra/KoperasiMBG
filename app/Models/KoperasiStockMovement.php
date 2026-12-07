<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoperasiStockMovement extends Model
{
    public $timestamps = false;

    protected $table = 'KOPERASI_STOCK_MOVEMENT';

    protected $primaryKey = 'ID_PERGERAKAN_KOPERASI';

    protected $fillable = ['ID_PRODUK_KOPERASI', 'ID_USER', 'JENIS_PERGERAKAN', 'JUMLAH', 'STOK_SEBELUM', 'STOK_SESUDAH', 'SUMBER', 'REFERENSI_ID', 'TANGGAL'];

    protected function casts(): array
    {
        return ['TANGGAL' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'ID_PRODUK_KOPERASI', 'ID_PRODUK_KOPERASI');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER', 'ID_USER');
    }
}
