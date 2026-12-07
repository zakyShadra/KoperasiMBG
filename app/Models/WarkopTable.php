<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WarkopTable extends Model
{
    public $timestamps = false;

    protected $table = 'WARKOP_TABLE';

    protected $primaryKey = 'ID_MEJA';

    protected $fillable = ['NOMOR_MEJA', 'KODE_QR', 'STATUS'];

    public function orders(): HasMany
    {
        return $this->hasMany(WarkopOrder::class, 'ID_MEJA', 'ID_MEJA');
    }
}
