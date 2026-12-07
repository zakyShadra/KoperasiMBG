<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public $timestamps = false;

    protected $table = 'USER';

    protected $primaryKey = 'ID_USER';

    protected $fillable = ['ID_ROLE', 'NAMA', 'EMAIL', 'PASSWORD', 'NO_HP', 'STATUS_AKTIF'];

    protected $hidden = ['PASSWORD'];

    protected function casts(): array
    {
        return [
            'PASSWORD' => 'hashed',
            'STATUS_AKTIF' => 'boolean',
        ];
    }

    public function getAuthPassword(): string
    {
        return $this->PASSWORD;
    }

    public function getAuthIdentifierName(): string
    {
        return 'ID_USER';
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'ID_ROLE', 'ID_ROLE');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'ID_USER', 'ID_USER');
    }

    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class, 'ID_USER_GUDANG', 'ID_USER');
    }

    public function purchaseOrdersFinance(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'ID_USER_FINANCE', 'ID_USER');
    }

    public function purchaseOrdersManager(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'ID_USER_MANAGER', 'ID_USER');
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'ID_USER_GUDANG', 'ID_USER');
    }

    public function stocktakesGudang(): HasMany
    {
        return $this->hasMany(Stocktake::class, 'ID_USER_GUDANG', 'ID_USER');
    }

    public function stocktakesFinance(): HasMany
    {
        return $this->hasMany(Stocktake::class, 'ID_USER_FINANCE', 'ID_USER');
    }

    public function koperasiSales(): HasMany
    {
        return $this->hasMany(KoperasiSale::class, 'ID_USER_GUDANG', 'ID_USER');
    }

    public function financialTransactions(): HasMany
    {
        return $this->hasMany(FinancialTransaction::class, 'ID_USER_FINANCE', 'ID_USER');
    }

    public function warkopOrders(): HasMany
    {
        return $this->hasMany(WarkopOrder::class, 'ID_USER_BARISTA', 'ID_USER');
    }

    public function koperasiStockMovements(): HasMany
    {
        return $this->hasMany(KoperasiStockMovement::class, 'ID_USER', 'ID_USER');
    }

    public function warkopStockMovements(): HasMany
    {
        return $this->hasMany(WarkopStockMovement::class, 'ID_USER', 'ID_USER');
    }
}
