<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satuan extends Model
{
    public $timestamps = false;

    protected $table = 'SATUAN';

    protected $primaryKey = 'ID_SATUAN';

    protected $fillable = ['NAMA_SATUAN', 'SINGKATAN'];

    public function koperasiProducts(): HasMany
    {
        return $this->hasMany(KoperasiProduct::class, 'ID_SATUAN', 'ID_SATUAN');
    }

    public function warkopProducts(): HasMany
    {
        return $this->hasMany(WarkopProduct::class, 'ID_SATUAN', 'ID_SATUAN');
    }
}
