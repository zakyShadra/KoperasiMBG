<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialTransaction extends Model
{
    public $timestamps = false;

    protected $table = 'FINANCIAL_TRANSACTION';

    protected $primaryKey = 'ID_TRANSAKSI_KEUANGAN';

    protected $fillable = ['ID_USER_FINANCE', 'ID_PENJUALAN', 'ID_PENGAJUAN', 'JENIS_TRANSAKSI', 'TANGGAL_TRANSAKSI', 'NOMINAL', 'KETERANGAN'];

    protected function casts(): array
    {
        return [
            'TANGGAL_TRANSAKSI' => 'date',
            'NOMINAL' => 'decimal:2',
        ];
    }

    public function finance(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER_FINANCE', 'ID_USER');
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(KoperasiSale::class, 'ID_PENJUALAN', 'ID_PENJUALAN');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }
}
