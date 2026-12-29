<?php

namespace App\Services;

use App\Models\KoperasiProduct;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use App\Models\User;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\DB;
use LogicException;

class StocktakeService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function createDraft(array $data, ?User $actor = null): Stocktake
    {
        return DB::transaction(function () use ($data, $actor) {
            $stocktake = Stocktake::create([
                'code' => Stocktake::generateCode(),
                'opname_date' => $data['opname_date'],
                'status' => Stocktake::STATUS_DRAFT,
                'created_by' => $actor?->id,
                'notes' => $data['notes'] ?? null,
                'resubmitted_from_id' => $data['resubmitted_from_id'] ?? null,
            ]);

            $this->syncItems($stocktake, $data['items']);

            return $stocktake->load('items.product.baseUnit');
        });
    }

    public function updateDraft(Stocktake $stocktake, array $data): Stocktake
    {
        if (! $stocktake->isDraft()) {
            throw new LogicException('Laporan stock opname sudah terkunci dan tidak dapat diubah.');
        }

        return DB::transaction(function () use ($stocktake, $data) {
            $stocktake->update([
                'opname_date' => $data['opname_date'],
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($stocktake, $data['items']);

            return $stocktake->fresh()->load('items.product.baseUnit');
        });
    }

    public function submit(Stocktake $stocktake): Stocktake
    {
        if (! $stocktake->isDraft()) {
            throw new LogicException('Hanya laporan berstatus Draft yang dapat diserahkan.');
        }

        if (! $stocktake->items()->exists()) {
            throw new LogicException('Laporan stock opname harus memiliki minimal satu item barang.');
        }

        $stocktake->update([
            'status' => Stocktake::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        return $stocktake->fresh();
    }

    /**
     * AC-16 & BR-13: Verifikasi oleh Finance.
     * Selisih stok disesuaikan secara otomatis melalui StockService (stocktake_adjustment).
     */
    public function verify(Stocktake $stocktake, ?string $verificationNote = null, ?User $actor = null): Stocktake
    {
        return DB::transaction(function () use ($stocktake, $verificationNote, $actor) {
            $locked = Stocktake::query()
                ->whereKey($stocktake->id)
                ->lockForUpdate()
                ->with('items.product')
                ->firstOrFail();

            if (! $locked->isSubmitted()) {
                throw new LogicException('Hanya laporan berstatus Diserahkan yang dapat diverifikasi.');
            }

            foreach ($locked->items as $item) {
                $reason = sprintf(
                    'Penyesuaian stock opname %s%s',
                    $locked->code,
                    $item->note ? ' - '.$item->note : ''
                );

                $this->stockService->adjustTo(
                    product: $item->koperasi_product_id,
                    newBaseStock: (int) $item->physical_stock,
                    reason: $reason,
                    reference: $locked,
                    actor: $actor,
                );
            }

            $locked->update([
                'status' => Stocktake::STATUS_VERIFIED,
                'verified_by' => $actor?->id,
                'verified_at' => now(),
                'verification_note' => $verificationNote !== null && trim($verificationNote) !== '' ? trim($verificationNote) : null,
            ]);

            return $locked->fresh();
        });
    }

    /**
     * AC-17: Finance mengembalikan laporan dengan catatan wajib tanpa mengubah stok.
     */
    public function returnWithNote(Stocktake $stocktake, string $verificationNote, ?User $actor = null): Stocktake
    {
        return DB::transaction(function () use ($stocktake, $verificationNote, $actor) {
            $locked = Stocktake::query()
                ->whereKey($stocktake->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isSubmitted()) {
                throw new LogicException('Hanya laporan berstatus Diserahkan yang dapat dikembalikan.');
            }

            $locked->update([
                'status' => Stocktake::STATUS_RETURNED,
                'verified_by' => $actor?->id,
                'verified_at' => now(),
                'verification_note' => trim($verificationNote),
            ]);

            return $locked->fresh();
        });
    }

    /**
     * AC-17: Gudang membuat laporan baru (Draft) berdasarkan laporan yang dikembalikan.
     */
    public function createRevisionDraft(Stocktake $returnedStocktake, ?User $actor = null): Stocktake
    {
        if (! $returnedStocktake->isReturned()) {
            throw new LogicException('Hanya laporan berstatus Dikembalikan yang dapat dibuatkan revisi.');
        }

        $returnedStocktake->loadMissing('items');

        $products = KoperasiProduct::query()
            ->with('inventory')
            ->whereIn('id', $returnedStocktake->items->pluck('koperasi_product_id'))
            ->get()
            ->keyBy('id');

        $items = $returnedStocktake->items->map(function (StocktakeItem $item) use ($products) {
            $currentStock = (int) ($products->get($item->koperasi_product_id)?->inventory?->current_stock ?? 0);

            return [
                'koperasi_product_id' => $item->koperasi_product_id,
                'physical_stock' => $currentStock,
                'note' => $item->note,
            ];
        })->all();

        return $this->createDraft([
            'opname_date' => now()->toDateString(),
            'notes' => 'Revisi dari '.$returnedStocktake->code,
            'resubmitted_from_id' => $returnedStocktake->id,
            'items' => $items,
        ], $actor);
    }

    protected function syncItems(Stocktake $stocktake, array $items): void
    {
        $productIds = collect($items)->pluck('koperasi_product_id')->map(fn ($id) => (int) $id)->unique()->all();

        $inventories = KoperasiProduct::query()
            ->with('inventory')
            ->whereIn('id', $productIds)
            ->get()
            ->mapWithKeys(fn (KoperasiProduct $product) => [
                $product->id => (int) ($product->inventory?->current_stock ?? 0),
            ]);

        $keptProductIds = [];

        foreach ($items as $row) {
            $productId = (int) $row['koperasi_product_id'];
            $systemStock = $inventories->get($productId, 0);
            $physicalStock = (int) $row['physical_stock'];
            $difference = $physicalStock - $systemStock;

            $keptProductIds[] = $productId;

            StocktakeItem::updateOrCreate(
                [
                    'stocktake_id' => $stocktake->id,
                    'koperasi_product_id' => $productId,
                ],
                [
                    'system_stock' => $systemStock,
                    'physical_stock' => $physicalStock,
                    'difference' => $difference,
                    'note' => isset($row['note']) && trim((string) $row['note']) !== '' ? trim((string) $row['note']) : null,
                ]
            );
        }

        StocktakeItem::where('stocktake_id', $stocktake->id)
            ->whereNotIn('koperasi_product_id', $keptProductIds)
            ->delete();
    }
}
