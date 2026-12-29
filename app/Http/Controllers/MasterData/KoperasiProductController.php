<?php

namespace App\Http\Controllers\MasterData;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKoperasiProductRequest;
use App\Http\Requests\UpdateKoperasiProductRequest;
use App\Http\Requests\UpdateMinStockRequest;
use App\Models\Category;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\ProductUnit;
use App\Models\Unit;
use App\Policies\KoperasiProductPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KoperasiProductController extends Controller
{
    public function __construct(
        protected KoperasiProductPolicy $policy
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->policy->viewAny($request->user()), 403);

        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $stockStatus = (string) $request->query('stock_status', '');
        $status = (string) $request->query('status', '');
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $products = KoperasiProduct::query()
            ->with(['category', 'baseUnit', 'productUnits.unit', 'inventory'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== null && $categoryId !== '', fn ($query) => $query->where('category_id', $categoryId))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($stockStatus === 'low', function ($query) {
                $query->whereHas('inventory', function ($sub) {
                    $sub->whereColumn('koperasi_inventories.current_stock', '<=', 'koperasi_products.min_stock');
                });
            })
            ->when($stockStatus === 'safe', function ($query) {
                $query->whereHas('inventory', function ($sub) {
                    $sub->whereColumn('koperasi_inventories.current_stock', '>', 'koperasi_products.min_stock');
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $categories = Category::orderBy('name')->get();
        $canManage = $this->policy->create($request->user());
        $canUpdateMinStock = $this->policy->updateMinStock($request->user());

        return view('master-data.products.index', compact(
            'products',
            'categories',
            'canManage',
            'canUpdateMinStock'
        ));
    }

    public function create(Request $request): View
    {
        abort_unless($this->policy->create($request->user()), 403);

        $categories = Category::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();
        $canUpdateMinStock = $this->policy->updateMinStock($request->user());

        return view('master-data.products.create', compact('categories', 'units', 'canUpdateMinStock'));
    }

    public function store(StoreKoperasiProductRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $product = KoperasiProduct::create([
                'category_id' => $data['category_id'],
                'base_unit_id' => $data['base_unit_id'],
                'sku' => $data['sku'],
                'name' => $data['name'],
                'barcode' => $data['barcode'] ?? null,
                'min_stock' => $data['min_stock'],
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->syncProductUnits($product, $data);

            KoperasiInventory::create([
                'koperasi_product_id' => $product->id,
                'current_stock' => 0,
                'last_movement_at' => null,
            ]);
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk Koperasi berhasil ditambahkan.');
    }

    public function show(Request $request, KoperasiProduct $product): View
    {
        abort_unless($this->policy->view($request->user(), $product), 403);

        $product->load(['category', 'baseUnit', 'productUnits.unit', 'inventory']);
        $canManage = $this->policy->update($request->user(), $product);
        $canUpdateMinStock = $this->policy->updateMinStock($request->user(), $product);

        return view('master-data.products.show', compact('product', 'canManage', 'canUpdateMinStock'));
    }

    public function edit(Request $request, KoperasiProduct $product): View
    {
        abort_unless($this->policy->update($request->user(), $product), 403);

        $product->load(['productUnits.unit', 'inventory']);
        $categories = Category::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();
        $canUpdateMinStock = $this->policy->updateMinStock($request->user(), $product);

        $baseProductUnit = $product->productUnits->firstWhere('is_base', true);
        $conversionUnits = $product->productUnits->where('is_base', false)->values();

        return view('master-data.products.edit', compact(
            'product',
            'categories',
            'units',
            'canUpdateMinStock',
            'baseProductUnit',
            'conversionUnits'
        ));
    }

    public function update(UpdateKoperasiProductRequest $request, KoperasiProduct $product): RedirectResponse
    {
        $data = $request->validated();

        $canUpdateMinStock = $this->policy->updateMinStock($request->user(), $product);
        if (array_key_exists('min_stock', $data) && (int) $data['min_stock'] !== (int) $product->min_stock && ! $canUpdateMinStock) {
            abort(403, 'Hanya Gudang dan Manager yang boleh mengubah batas minimum stok.');
        }

        DB::transaction(function () use ($product, $data, $canUpdateMinStock) {
            $updatePayload = [
                'category_id' => $data['category_id'],
                'base_unit_id' => $data['base_unit_id'],
                'sku' => $data['sku'],
                'name' => $data['name'],
                'barcode' => $data['barcode'] ?? null,
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'] ?? false,
            ];

            if ($canUpdateMinStock && array_key_exists('min_stock', $data)) {
                $updatePayload['min_stock'] = $data['min_stock'];
            }

            $product->update($updatePayload);
            $this->syncProductUnits($product, $data);
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk Koperasi berhasil diperbarui.');
    }

    public function updateMinStock(UpdateMinStockRequest $request, KoperasiProduct $product): RedirectResponse|JsonResponse
    {
        $product->update([
            'min_stock' => $request->validated()['min_stock'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Batas minimum stok berhasil diperbarui.',
                'min_stock' => $product->min_stock,
            ]);
        }

        return redirect()
            ->route('products.show', $product)
            ->with('success', 'Batas minimum stok berhasil diperbarui.');
    }

    public function destroy(Request $request, KoperasiProduct $product): RedirectResponse
    {
        abort_unless($this->policy->delete($request->user(), $product), 403);

        $currentStock = $product->inventory?->current_stock ?? 0;
        if ($currentStock > 0) {
            return redirect()
                ->route('products.index')
                ->with('error', 'Produk tidak dapat dihapus karena masih memiliki stok.');
        }

        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk Koperasi berhasil dihapus.');
    }

    protected function syncProductUnits(KoperasiProduct $product, array $data): void
    {
        $keptUnitIds = [(int) $data['base_unit_id']];

        ProductUnit::updateOrCreate(
            [
                'koperasi_product_id' => $product->id,
                'unit_id' => $data['base_unit_id'],
            ],
            [
                'conversion_factor' => 1,
                'purchase_price' => $data['base_purchase_price'] ?? null,
                'selling_price' => $data['base_selling_price'] ?? null,
                'is_base' => true,
            ]
        );

        foreach ($data['conversions'] ?? [] as $conversion) {
            $unitId = (int) $conversion['unit_id'];
            $keptUnitIds[] = $unitId;

            ProductUnit::updateOrCreate(
                [
                    'koperasi_product_id' => $product->id,
                    'unit_id' => $unitId,
                ],
                [
                    'conversion_factor' => (int) $conversion['conversion_factor'],
                    'purchase_price' => $conversion['purchase_price'] ?? null,
                    'selling_price' => $conversion['selling_price'] ?? null,
                    'is_base' => false,
                ]
            );
        }

        ProductUnit::where('koperasi_product_id', $product->id)
            ->whereNotIn('unit_id', $keptUnitIds)
            ->delete();
    }
}
