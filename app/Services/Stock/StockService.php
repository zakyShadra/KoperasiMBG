<?php

namespace App\Services\Stock;

use App\Exceptions\Stock\InsufficientStockException;
use App\Exceptions\Stock\InvalidStockMovementException;
use App\Exceptions\Stock\InvalidStockQuantityException;
use App\Exceptions\Stock\InvalidStockUnitException;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\ProductUnit;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StockService
{
    public const MAX_STOCK = 4294967295; // batas unsignedInteger

    private const INCOMING_TYPES = [
        KoperasiStockMovement::TYPE_GOODS_RECEIPT,
        KoperasiStockMovement::TYPE_MANUAL_IN,
    ];

    private const OUTGOING_TYPES = [
        KoperasiStockMovement::TYPE_SALE,
        KoperasiStockMovement::TYPE_MANUAL_OUT,
    ];

    /** Jenis yang wajib disertai alasan. */
    private const REASON_REQUIRED_TYPES = [
        KoperasiStockMovement::TYPE_MANUAL_IN,
        KoperasiStockMovement::TYPE_MANUAL_OUT,
        KoperasiStockMovement::TYPE_STOCKTAKE_ADJUSTMENT,
    ];

    /**
     * Catat barang masuk (FR-01).
     *
     * @param  int  $quantity  jumlah dalam $unit (atau satuan dasar bila $unit null)
     * @param  string  $type  goods_receipt atau manual_in
     * @param  Model|null  $reference  mis. penerimaan barang
     * @param  Model|int|null  $actor  pengguna pelaku; null = pengguna yang sedang login
     */
    public function stockIn(
        KoperasiProduct|int $product,
        int $quantity,
        Unit|int|null $unit = null,
        string $type = KoperasiStockMovement::TYPE_MANUAL_IN,
        ?string $reason = null,
        ?Model $reference = null,
        Model|int|null $actor = null,
    ): KoperasiStockMovement {
        if (! in_array($type, self::INCOMING_TYPES, true)) {
            $this->failType($type, 'masuk');
        }

        return $this->record(1, $product, $quantity, $unit, $type, $reason, $reference, $actor);
    }

    /**
     * Catat barang keluar / penjualan (FR-02). Ditolak bila stok kurang (BR-10).
     */
    public function stockOut(
        KoperasiProduct|int $product,
        int $quantity,
        Unit|int|null $unit = null,
        string $type = KoperasiStockMovement::TYPE_MANUAL_OUT,
        ?string $reason = null,
        ?Model $reference = null,
        Model|int|null $actor = null,
    ): KoperasiStockMovement {
        if (! in_array($type, self::OUTGOING_TYPES, true)) {
            $this->failType($type, 'keluar');
        }

        return $this->record(-1, $product, $quantity, $unit, $type, $reason, $reference, $actor);
    }

    /**
     * Setel stok ke angka hasil stock opname (satuan dasar).
     * Mengembalikan null bila tidak ada selisih.
     */
    public function adjustTo(
        KoperasiProduct|int $product,
        int $newBaseStock,
        ?string $reason = null,
        ?Model $reference = null,
        Model|int|null $actor = null,
    ): ?KoperasiStockMovement {
        if ($newBaseStock < 0) {
            throw InvalidStockQuantityException::notPositive();
        }
        if ($newBaseStock > self::MAX_STOCK) {
            throw InvalidStockQuantityException::tooLarge();
        }
        $this->requireReason(KoperasiStockMovement::TYPE_STOCKTAKE_ADJUSTMENT, $reason);

        return DB::transaction(function () use ($product, $newBaseStock, $reason, $reference, $actor) {
            $productModel = $this->resolveProduct($product);
            $inventory = $this->lockInventory($productModel->id);
            $before = (int) $inventory->current_stock;
            $delta = $newBaseStock - $before;

            if ($delta === 0) {
                return null;
            }

            return $this->apply(
                $inventory,
                $productModel,
                KoperasiStockMovement::TYPE_STOCKTAKE_ADJUSTMENT,
                abs($delta),
                $productModel->base_unit_id,
                1,
                $delta,
                $before,
                $reason,
                $reference,
                $actor,
            );
        });
    }

    private function record(
        int $direction,
        KoperasiProduct|int $product,
        int $quantity,
        Unit|int|null $unit,
        string $type,
        ?string $reason,
        ?Model $reference,
        Model|int|null $actor,
    ): KoperasiStockMovement {
        if ($quantity < 1) {
            throw InvalidStockQuantityException::notPositive();
        }
        $this->requireReason($type, $reason);

        return DB::transaction(function () use ($direction, $product, $quantity, $unit, $type, $reason, $reference, $actor) {
            $productModel = $this->resolveProduct($product);
            [$unitId, $factor] = $this->resolveUnit($productModel, $unit);

            $baseQuantity = $quantity * $factor;
            if ($baseQuantity > self::MAX_STOCK) {
                throw InvalidStockQuantityException::tooLarge();
            }

            $inventory = $this->lockInventory($productModel->id);
            $before = (int) $inventory->current_stock;

            if ($direction < 0 && $baseQuantity > $before) {
                throw new InsufficientStockException($before, $baseQuantity);
            }

            return $this->apply(
                $inventory,
                $productModel,
                $type,
                $quantity,
                $unitId,
                $factor,
                $direction * $baseQuantity,
                $before,
                $reason,
                $reference,
                $actor,
            );
        });
    }

    private function apply(
        KoperasiInventory $inventory,
        KoperasiProduct $product,
        string $type,
        int $quantity,
        int $unitId,
        int $factor,
        int $signedBaseQuantity,
        int $before,
        ?string $reason,
        ?Model $reference,
        Model|int|null $actor,
    ): KoperasiStockMovement {
        $after = $before + $signedBaseQuantity;

        if ($after < 0) {
            throw new InsufficientStockException($before, abs($signedBaseQuantity));
        }
        if ($after > self::MAX_STOCK) {
            throw InvalidStockQuantityException::tooLarge();
        }

        $now = now();

        $inventory->current_stock = $after;
        $inventory->last_movement_at = $now;
        $inventory->save();

        return KoperasiStockMovement::create([
            'koperasi_product_id' => $product->id,
            'type' => $type,
            'quantity' => $quantity,
            'unit_id' => $unitId,
            'conversion_factor' => $factor,
            'base_quantity' => $signedBaseQuantity,
            'stock_before' => $before,
            'stock_after' => $after,
            'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'created_by' => $this->resolveActorId($actor),
            'moved_at' => $now,
        ]);
    }

    private function resolveProduct(KoperasiProduct|int $product): KoperasiProduct
    {
        return $product instanceof KoperasiProduct
            ? $product
            : KoperasiProduct::query()->findOrFail($product);
    }

    /**
     * @return array{0:int,1:int} [unit_id, conversion_factor]
     */
    private function resolveUnit(KoperasiProduct $product, Unit|int|null $unit): array
    {
        $unitId = $unit instanceof Unit ? $unit->id : $unit;

        if ($unitId === null || $unitId === $product->base_unit_id) {
            return [$product->base_unit_id, 1];
        }

        $productUnit = ProductUnit::query()
            ->where('koperasi_product_id', $product->id)
            ->where('unit_id', $unitId)
            ->first();

        if ($productUnit === null || $productUnit->conversion_factor < 1) {
            throw InvalidStockUnitException::notOwnedByProduct();
        }

        return [$unitId, (int) $productUnit->conversion_factor];
    }

    private function lockInventory(int $productId): KoperasiInventory
    {
        $query = fn () => KoperasiInventory::query()
            ->where('koperasi_product_id', $productId)
            ->lockForUpdate()
            ->first();

        $inventory = $query();

        if ($inventory === null) {
            try {
                KoperasiInventory::query()->create([
                    'koperasi_product_id' => $productId,
                    'current_stock' => 0,
                ]);
            } catch (UniqueConstraintViolationException) {
                // Proses lain sudah membuatnya; cukup ambil ulang.
            }
            $inventory = $query();
        }

        return $inventory;
    }

    private function resolveActorId(Model|int|null $actor): ?int
    {
        if ($actor instanceof Model) {
            return (int) $actor->getKey();
        }

        return $actor ?? (Auth::id() !== null ? (int) Auth::id() : null);
    }

    private function requireReason(string $type, ?string $reason): void
    {
        if (in_array($type, self::REASON_REQUIRED_TYPES, true) && trim((string) $reason) === '') {
            throw InvalidStockMovementException::reasonRequired();
        }
    }

    private function failType(string $type, string $direction): never
    {
        if (! array_key_exists($type, KoperasiStockMovement::TYPES)) {
            throw InvalidStockMovementException::unknownType($type);
        }

        throw InvalidStockMovementException::wrongDirection($type, $direction);
    }
}
