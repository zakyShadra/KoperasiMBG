<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public $timestamps = false;

    protected $table = 'ROLE';

    protected $primaryKey = 'ID_ROLE';

    protected $fillable = ['NAMA_ROLE', 'DESKRIPSI'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'ID_ROLE', 'ID_ROLE');
    }
}
