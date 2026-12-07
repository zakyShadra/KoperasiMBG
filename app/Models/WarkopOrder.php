<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WarkopOrder extends Model
{
    public $timestamps = false;

    protected $table = 'WARKOP_ORDER';

    protected $primaryKey = 'ID_PESANAN';

    protected $fillable = ['ID_MEJA', 'ID_USER_BARISTA', 'NOMOR_PESANAN', 'NAMA_PELANGGAN', 'SUMBER_PESANAN', 'STATUS', 'TOTAL_HARGA', 'TANGGAL_PESANAN'];

    protected function casts(): array
    {
        return [
            'TOTAL_HARGA' => 'decimal:2',
            'TANGGAL_PESANAN' => 'datetime',
        ];
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(WarkopTable::class, 'ID_MEJA', 'ID_MEJA');
    }

    public function barista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER_BARISTA', 'ID_USER');
    }

    public function items(): HasMany
    {
        return $this->hasMany(WarkopOrderItem::class, 'ID_PESANAN', 'ID_PESANAN');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'ID_PESANAN', 'ID_PESANAN');
    }
}
