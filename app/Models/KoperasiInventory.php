<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KoperasiInventory extends Model
{
    protected $fillable = [
        'koperasi_product_id',
        'current_stock',
        'last_movement_at',
    ];

    protected function casts(): array
    {
        return [
            'current_stock' => 'integer',
            'last_movement_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(KoperasiProduct::class, 'koperasi_product_id');
    }
}
