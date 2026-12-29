<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUnitRequest;
use App\Http\Requests\UpdateUnitRequest;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $usage = (string) $request->query('usage', '');
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $units = Unit::query()
            ->withCount(['baseProducts', 'productUnits'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('symbol', 'like', "%{$search}%");
                });
            })
            ->when($usage === 'used', function ($query) {
                $query->where(function ($sub) {
                    $sub->has('baseProducts')->orHas('productUnits');
                });
            })
            ->when($usage === 'unused', function ($query) {
                $query->doesntHave('baseProducts')->doesntHave('productUnits');
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return view('master-data.units.index', compact('units'));
    }

    public function create(): View
    {
        return view('master-data.units.create');
    }

    public function store(StoreUnitRequest $request): RedirectResponse
    {
        Unit::create($request->validated());

        return redirect()
            ->route('units.index')
            ->with('success', 'Satuan berhasil ditambahkan.');
    }

    public function edit(Unit $unit): View
    {
        return view('master-data.units.edit', compact('unit'));
    }

    public function update(UpdateUnitRequest $request, Unit $unit): RedirectResponse
    {
        $unit->update($request->validated());

        return redirect()
            ->route('units.index')
            ->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        if ($unit->baseProducts()->exists() || $unit->productUnits()->exists()) {
            return redirect()
                ->route('units.index')
                ->with('error', 'Satuan tidak dapat dihapus karena masih digunakan oleh produk.');
        }

        $unit->delete();

        return redirect()
            ->route('units.index')
            ->with('success', 'Satuan berhasil dihapus.');
    }
}
