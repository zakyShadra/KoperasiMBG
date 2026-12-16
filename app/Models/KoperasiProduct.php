<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class KoperasiProduct extends Model
{
    protected $fillable = [
        'category_id',
        'base_unit_id',
        'sku',
        'name',
        'barcode',
        'min_stock',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_unit_id');
    }

    public function productUnits(): HasMany
    {
        return $this->hasMany(ProductUnit::class);
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(KoperasiInventory::class);
    }

    public function isLowStock(): bool
    {
        $currentStock = $this->inventory?->current_stock ?? 0;

        return $currentStock <= $this->min_stock;
    }
}
