<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stocktake extends Model
{
    public $timestamps = false;

    protected $table = 'STOCKTAKE';

    protected $primaryKey = 'ID_OPNAME';

    protected $fillable = ['ID_USER_GUDANG', 'ID_USER_FINANCE', 'NOMOR_OPNAME', 'TANGGAL_OPNAME', 'STATUS', 'CATATAN_FINANCE', 'TANGGAL_VERIFIKASI'];

    protected function casts(): array
    {
        return [
            'TANGGAL_OPNAME' => 'date',
            'TANGGAL_VERIFIKASI' => 'date',
        ];
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER_GUDANG', 'ID_USER');
    }

    public function finance(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER_FINANCE', 'ID_USER');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StocktakeItem::class, 'ID_OPNAME', 'ID_OPNAME');
    }
}
