<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KoperasiSale extends Model
{
    public $timestamps = false;

    protected $table = 'KOPERASI_SALE';

    protected $primaryKey = 'ID_PENJUALAN';

    protected $fillable = ['ID_USER_GUDANG', 'NOMOR_PENJUALAN', 'NAMA_PEMBELI', 'JENIS_PEMBELI', 'TANGGAL_PENJUALAN', 'TOTAL_HARGA', 'STATUS'];

    protected function casts(): array
    {
        return [
            'TANGGAL_PENJUALAN' => 'datetime',
            'TOTAL_HARGA' => 'decimal:2',
        ];
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER_GUDANG', 'ID_USER');
    }

    public function items(): HasMany
    {
        return $this->hasMany(KoperasiSaleItem::class, 'ID_PENJUALAN', 'ID_PENJUALAN');
    }

    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'ID_PENJUALAN', 'ID_PENJUALAN');
    }
}
