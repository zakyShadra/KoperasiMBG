<?php

namespace App\Http\Controllers\Gudang;

use App\Http\Controllers\Controller;
use App\Models\KoperasiStockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMovementController extends Controller
{
    /** Riwayat pergerakan stok dengan pencarian, filter, dan pagination (FR-11). */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'in:'.implode(',', array_keys(KoperasiStockMovement::TYPES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $movements = KoperasiStockMovement::query()
            ->with(['product', 'unit', 'creator'])
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $query->whereHas('product', fn ($q) => $q
                    ->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like));
            })
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->where('moved_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->where('moved_at', '<=', $to.' 23:59:59'))
            ->latest('moved_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('gudang.stok.riwayat', [
            'movements' => $movements,
            'filters' => $filters,
            'types' => KoperasiStockMovement::TYPES,
        ]);
    }
}
