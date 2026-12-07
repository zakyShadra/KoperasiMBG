<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    public $timestamps = false;

    protected $table = 'NOTIFICATION';

    protected $primaryKey = 'ID_NOTIFIKASI';

    protected $fillable = ['ID_USER', 'JENIS_NOTIFIKASI', 'JUDUL', 'PESAN', 'STATUS_BACA', 'TANGGAL'];

    protected function casts(): array
    {
        return [
            'STATUS_BACA' => 'boolean',
            'TANGGAL' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ID_USER', 'ID_USER');
    }
}
