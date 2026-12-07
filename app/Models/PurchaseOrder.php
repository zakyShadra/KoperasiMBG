<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    public $timestamps = false;

    protected $table = 'PURCHASE_ORDER';

    protected $primaryKey = 'ID_PENGAJUAN';

    protected $fillable = ['ID_PERMINTAAN', 'ID_USER_FINANCE', 'ID_USER_MANAGER', 'NOMOR_PENGAJUAN', 'TANGGAL_PENGAJUAN', 'STATUS', 'TANGGAL_KEPUTUSAN', 'CATATAN_KEPUTUSAN'];

    protected function casts(): array
    {
        return [
            'TANGGAL_PENGAJUAN' => 'date',
            'TANGGAL_KEPUTUSAN' => 'date',
        ];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class, 'ID_PERMINTAAN', 'ID_PERMINTAAN');
    }

    public function finance(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER_FINANCE', 'ID_USER');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER_MANAGER', 'ID_USER');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }

    public function jumlahDiterima(int $idProduk): int
    {
        return (int) GoodsReceiptItem::where('ID_PRODUK_KOPERASI', $idProduk)
            ->whereIn('ID_PENERIMAAN', $this->goodsReceipts()->select('ID_PENERIMAAN'))
            ->sum('JUMLAH_DITERIMA');
    }

    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }
}
