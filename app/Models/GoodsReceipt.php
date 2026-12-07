<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GoodsReceipt extends Model
{
    public $timestamps = false;

    protected $table = 'GOODS_RECEIPT';

    protected $primaryKey = 'ID_PENERIMAAN';

    protected $fillable = ['ID_PENGAJUAN', 'ID_USER_GUDANG', 'NOMOR_PENERIMAAN', 'TANGGAL_TERIMA', 'CATATAN'];

    protected function casts(): array
    {
        return ['TANGGAL_TERIMA' => 'date'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'ID_PENGAJUAN', 'ID_PENGAJUAN');
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER_GUDANG', 'ID_USER');
    }

    public function items(): HasMany
    {
        return $this->hasMany(GoodsReceiptItem::class, 'ID_PENERIMAAN', 'ID_PENERIMAAN');
    }
}
