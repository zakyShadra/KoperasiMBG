<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseRequest extends Model
{
    public $timestamps = false;

    protected $table = 'PURCHASE_REQUEST';

    protected $primaryKey = 'ID_PERMINTAAN';

    protected $fillable = ['ID_USER_GUDANG', 'NOMOR_PERMINTAAN', 'TANGGAL_PERMINTAAN', 'STATUS', 'CATATAN'];

    protected function casts(): array
    {
        return ['TANGGAL_PERMINTAAN' => 'date'];
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER_GUDANG', 'ID_USER');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class, 'ID_PERMINTAAN', 'ID_PERMINTAAN');
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'ID_PERMINTAAN', 'ID_PERMINTAAN');
    }
}
