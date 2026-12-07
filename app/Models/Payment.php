<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public $timestamps = false;

    protected $table = 'PAYMENT';

    protected $primaryKey = 'ID_PEMBAYARAN';

    protected $fillable = ['ID_PESANAN', 'METODE_PEMBAYARAN', 'JUMLAH_BAYAR', 'STATUS', 'TANGGAL_BAYAR'];

    protected function casts(): array
    {
        return [
            'JUMLAH_BAYAR' => 'decimal:2',
            'TANGGAL_BAYAR' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(WarkopOrder::class, 'ID_PESANAN', 'ID_PESANAN');
    }
}
