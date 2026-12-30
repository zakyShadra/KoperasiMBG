<?php

namespace App\Http\Controllers\Gudang;

use App\Exceptions\Stock\StockException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Gudang\Concerns\LoadsProductOptions;
use App\Http\Requests\Gudang\StockOutRequest;
use App\Services\Stock\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StockOutController extends Controller
{
    use LoadsProductOptions;

    public function create(): View
    {
        return view('gudang.stok.keluar', ['products' => $this->productOptions()]);
    }

    public function store(StockOutRequest $request, StockService $stock): RedirectResponse
    {
        $data = $request->validated();

        try {
            $stock->stockOut(
                product: (int) $data['koperasi_product_id'],
                quantity: (int) $data['quantity'],
                unit: isset($data['unit_id']) ? (int) $data['unit_id'] : null,
                type: $data['type'],
                reason: $data['reason'] ?? null,
            );
        } catch (StockException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }

        return redirect()
            ->route('gudang.stok.riwayat')
            ->with('status', 'Barang keluar berhasil dicatat dan stok diperbarui.');
    }
}
