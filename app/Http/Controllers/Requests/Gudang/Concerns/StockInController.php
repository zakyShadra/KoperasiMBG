<?php

namespace App\Http\Controllers\Gudang;

use App\Exceptions\Stock\StockException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Gudang\Concerns\LoadsProductOptions;
use App\Http\Requests\Gudang\StockInRequest;
use App\Models\KoperasiStockMovement;
use App\Services\Stock\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockInController extends Controller
{
    use LoadsProductOptions;

    public function create(): View
    {
        return view('gudang.stok.masuk', ['products' => $this->productOptions()]);
    }

    public function store(StockInRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();

        try {
            $stock->stockIn(
                product: (int) $data['koperasi_product_id'],
                quantity: (int) $data['quantity'],
                unit: isset($data['unit_id']) ? (int) $data['unit_id'] : null,
                type: KoperasiStockMovement::TYPE_MANUAL_IN,
                reason: $data['reason'],
            );
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect()
            ->route('gudang.stok.riwayat')
            ->with('status', 'Barang masuk berhasil dicatat dan stok diperbarui.');
    }
}
