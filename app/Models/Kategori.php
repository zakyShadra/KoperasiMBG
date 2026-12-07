<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kategori extends Model
{
    public $timestamps = false;

    protected $table = 'KATEGORI';

    protected $primaryKey = 'ID_KATEGORI';

    protected $fillable = ['NAMA_KATEGORI', 'DESKRIPSI'];

    public function koperasiProducts(): HasMany
    {
        return $this->hasMany(KoperasiProduct::class, 'ID_KATEGORI', 'ID_KATEGORI');
    }

    public function warkopProducts(): HasMany
    {
        return $this->hasMany(WarkopProduct::class, 'ID_KATEGORI', 'ID_KATEGORI');
    }
}
