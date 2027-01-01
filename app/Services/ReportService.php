<?php

namespace App\Services;

use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportService
{
    /**
     * RPT-01: Query Laporan Persediaan Barang.
     */
    public function inventoryQuery(array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $categoryId = $filters['category_id'] ?? null;
        $stockStatus = (string) ($filters['stock_status'] ?? '');

        return KoperasiProduct::query()
            ->with(['category', 'baseUnit', 'inventory'])
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== null && $categoryId !== '', fn (Builder $query) => $query->where('category_id', $categoryId))
            ->when($stockStatus === 'low', function (Builder $query) {
                $query->whereHas('inventory', function (Builder $sub) {
                    $sub->whereColumn('koperasi_inventories.current_stock', '<=', 'koperasi_products.min_stock');
                });
            })
            ->when($stockStatus === 'safe', function (Builder $query) {
                $query->whereHas('inventory', function (Builder $sub) {
                    $sub->whereColumn('koperasi_inventories.current_stock', '>', 'koperasi_products.min_stock');
                });
            })
            ->orderBy('name');
    }

    public function inventorySummary(Collection $products): array
    {
        $lowCount = $products->filter(fn (KoperasiProduct $p) => $p->isLowStock())->count();
        $totalStock = $products->sum(fn (KoperasiProduct $p) => (int) ($p->inventory?->current_stock ?? 0));

        return [
            'total_products' => $products->count(),
            'total_stock' => $totalStock,
            'low_stock_count' => $lowCount,
            'safe_stock_count' => $products->count() - $lowCount,
        ];
    }

    /**
     * RPT-02: Query Laporan Barang Masuk & Keluar / Penjualan.
     */
    public function movementQuery(array $filters): Builder
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $productId = $filters['product_id'] ?? null;
        $type = (string) ($filters['type'] ?? '');
        $search = trim((string) ($filters['search'] ?? ''));

        return KoperasiStockMovement::query()
            ->with(['product.baseUnit', 'unit', 'creator'])
            ->when($dateFrom, fn (Builder $q) => $q->whereDate('moved_at', '>=', $dateFrom))
            ->when($dateTo, fn (Builder $q) => $q->whereDate('moved_at', '<=', $dateTo))
            ->when($productId !== null && $productId !== '', fn (Builder $q) => $q->where('koperasi_product_id', $productId))
            ->when(array_key_exists($type, KoperasiStockMovement::TYPES), fn (Builder $q) => $q->where('type', $type))
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->where('reason', 'like', "%{$search}%")
                        ->orWhereHas('product', function (Builder $pq) use ($search) {
                            $pq->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('moved_at')
            ->orderByDesc('id');
    }

    public function movementSummary(Collection $movements): array
    {
        $totalIn = $movements->where('base_quantity', '>', 0)->sum('base_quantity');
        $totalOut = abs($movements->where('base_quantity', '<', 0)->sum('base_quantity'));

        return [
            'total_transactions' => $movements->count(),
            'total_in' => (int) $totalIn,
            'total_out' => (int) $totalOut,
            'net_change' => (int) ($totalIn - $totalOut),
        ];
    }

    /**
     * RPT-03: Laporan Keuangan (aman bila tabel financial_transactions belum di-merge Zaky).
     */
    public function hasFinancialTable(): bool
    {
        return Schema::hasTable('financial_transactions');
    }

    public function financialQuery(array $filters): ?QueryBuilder
    {
        if (! $this->hasFinancialTable()) {
            return null;
        }

        $columns = Schema::getColumnListing('financial_transactions');
        $dateColumn = in_array('transaction_date', $columns, true) ? 'transaction_date' : 'created_at';
        $typeColumn = in_array('type', $columns, true) ? 'type' : null;
        $descColumn = in_array('description', $columns, true) ? 'description' : (in_array('notes', $columns, true) ? 'notes' : null);

        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $type = (string) ($filters['type'] ?? '');
        $search = trim((string) ($filters['search'] ?? ''));

        return DB::table('financial_transactions')
            ->when($dateFrom, fn (QueryBuilder $q) => $q->whereDate($dateColumn, '>=', $dateFrom))
            ->when($dateTo, fn (QueryBuilder $q) => $q->whereDate($dateColumn, '<=', $dateTo))
            ->when($typeColumn && $type !== '', function (QueryBuilder $q) use ($typeColumn, $type) {
                if ($type === 'in') {
                    $q->whereIn($typeColumn, ['in', 'income', 'masuk']);
                } elseif ($type === 'out') {
                    $q->whereIn($typeColumn, ['out', 'expense', 'keluar']);
                } else {
                    $q->where($typeColumn, $type);
                }
            })
            ->when($descColumn && $search !== '', fn (QueryBuilder $q) => $q->where($descColumn, 'like', "%{$search}%"))
            ->orderByDesc($dateColumn)
            ->orderByDesc('id');
    }

    public function financialSummary(Collection $rows): array
    {
        $totalIn = 0.0;
        $totalOut = 0.0;

        foreach ($rows as $row) {
            $type = strtolower((string) ($row->type ?? ''));
            $amount = (float) ($row->amount ?? 0);

            if (in_array($type, ['in', 'income', 'masuk'], true)) {
                $totalIn += $amount;
            } elseif (in_array($type, ['out', 'expense', 'keluar'], true)) {
                $totalOut += $amount;
            }
        }

        return [
            'total_transactions' => $rows->count(),
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'net_balance' => $totalIn - $totalOut,
        ];
    }

    /**
     * RPT-04: Query Laporan Stock Opname.
     */
    public function stocktakeItemQuery(array $filters): Builder
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $status = (string) ($filters['status'] ?? '');
        $productId = $filters['product_id'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));

        return StocktakeItem::query()
            ->with(['stocktake.creator', 'stocktake.verifier', 'product.baseUnit'])
            ->whereHas('stocktake', function (Builder $q) use ($dateFrom, $dateTo, $status) {
                $q->when($dateFrom, fn (Builder $sub) => $sub->whereDate('opname_date', '>=', $dateFrom))
                    ->when($dateTo, fn (Builder $sub) => $sub->whereDate('opname_date', '<=', $dateTo))
                    ->when(array_key_exists($status, Stocktake::STATUS_LABELS), fn (Builder $sub) => $sub->where('status', $status));
            })
            ->when($productId !== null && $productId !== '', fn (Builder $q) => $q->where('koperasi_product_id', $productId))
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $sub) use ($search) {
                    $sub->whereHas('stocktake', fn (Builder $sq) => $sq->where('code', 'like', "%{$search}%"))
                        ->orWhereHas('product', function (Builder $pq) use ($search) {
                            $pq->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%");
                        });
                });
            })
            ->orderByDesc('id');
    }

    public function stocktakeSummary(Collection $items): array
    {
        $positiveDiff = $items->where('difference', '>', 0)->sum('difference');
        $negativeDiff = $items->where('difference', '<', 0)->sum('difference');

        return [
            'total_items' => $items->count(),
            'discrepancy_count' => $items->where('difference', '!=', 0)->count(),
            'total_surplus' => (int) $positiveDiff,
            'total_shortage' => (int) abs($negativeDiff),
            'net_difference' => (int) ($positiveDiff + $negativeDiff),
        ];
    }
}
