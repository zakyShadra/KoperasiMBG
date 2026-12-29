<?php

namespace App\Http\Controllers\Stocktake;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReturnStocktakeRequest;
use App\Http\Requests\StoreStocktakeRequest;
use App\Http\Requests\UpdateStocktakeRequest;
use App\Http\Requests\VerifyStocktakeRequest;
use App\Models\KoperasiProduct;
use App\Models\Stocktake;
use App\Policies\StocktakePolicy;
use App\Services\StocktakeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StocktakeController extends Controller
{
    public function __construct(
        protected StocktakeService $stocktakeService,
        protected StocktakePolicy $policy,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->policy->viewAny($request->user()), 403);

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $stocktakes = Stocktake::query()
            ->with(['creator', 'verifier'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when(array_key_exists($status, Stocktake::STATUS_LABELS), fn ($query) => $query->where('status', $status))
            ->orderByDesc('opname_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $canCreate = $this->policy->create($request->user());

        return view('stocktakes.index', compact('stocktakes', 'canCreate'));
    }

    public function create(Request $request): View
    {
        abort_unless($this->policy->create($request->user()), 403);

        $products = KoperasiProduct::query()
            ->with(['category', 'baseUnit', 'inventory'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('stocktakes.create', compact('products'));
    }

    public function store(StoreStocktakeRequest $request): RedirectResponse
    {
        $stocktake = $this->stocktakeService->createDraft($request->validated(), $request->user());

        return redirect()
            ->route('stocktakes.show', $stocktake)
            ->with('success', "Draft stock opname {$stocktake->code} berhasil disimpan.");
    }

    public function show(Request $request, Stocktake $stocktake): View
    {
        abort_unless($this->policy->view($request->user(), $stocktake), 403);

        $stocktake->load(['items.product.baseUnit', 'items.product.category', 'creator', 'verifier', 'resubmittedFrom', 'revisions']);

        $canEdit = $this->policy->update($request->user(), $stocktake);
        $canSubmit = $this->policy->submit($request->user(), $stocktake);
        $canVerify = $this->policy->verify($request->user(), $stocktake);
        $canReturn = $this->policy->returnToGudang($request->user(), $stocktake);
        $canRevise = $this->policy->revise($request->user(), $stocktake);

        return view('stocktakes.show', compact(
            'stocktake',
            'canEdit',
            'canSubmit',
            'canVerify',
            'canReturn',
            'canRevise',
        ));
    }

    public function edit(Request $request, Stocktake $stocktake): View
    {
        abort_unless($this->policy->update($request->user(), $stocktake), 403);

        $stocktake->load(['items.product.baseUnit', 'items.product.category', 'items.product.inventory']);

        return view('stocktakes.edit', compact('stocktake'));
    }

    public function update(UpdateStocktakeRequest $request, Stocktake $stocktake): RedirectResponse
    {
        $this->stocktakeService->updateDraft($stocktake, $request->validated());

        return redirect()
            ->route('stocktakes.show', $stocktake)
            ->with('success', "Draft stock opname {$stocktake->code} berhasil diperbarui.");
    }

    public function submit(Request $request, Stocktake $stocktake): RedirectResponse
    {
        abort_unless($this->policy->submit($request->user(), $stocktake), 403);

        $this->stocktakeService->submit($stocktake);

        return redirect()
            ->route('stocktakes.show', $stocktake)
            ->with('success', "Stock opname {$stocktake->code} telah diserahkan dan terkunci. Menunggu verifikasi Finance.");
    }

    public function verify(VerifyStocktakeRequest $request, Stocktake $stocktake): RedirectResponse
    {
        $this->stocktakeService->verify(
            $stocktake,
            $request->validated()['verification_note'] ?? null,
            $request->user()
        );

        return redirect()
            ->route('stocktakes.show', $stocktake)
            ->with('success', "Stock opname {$stocktake->code} berhasil diverifikasi dan selisih stok telah disesuaikan.");
    }

    public function returnToGudang(ReturnStocktakeRequest $request, Stocktake $stocktake): RedirectResponse
    {
        $this->stocktakeService->returnWithNote(
            $stocktake,
            $request->validated()['verification_note'],
            $request->user()
        );

        return redirect()
            ->route('stocktakes.show', $stocktake)
            ->with('success', "Stock opname {$stocktake->code} dikembalikan ke Gudang dengan catatan.");
    }

    public function revise(Request $request, Stocktake $stocktake): RedirectResponse
    {
        abort_unless($this->policy->revise($request->user(), $stocktake), 403);

        $newDraft = $this->stocktakeService->createRevisionDraft($stocktake, $request->user());

        return redirect()
            ->route('stocktakes.edit', $newDraft)
            ->with('success', "Laporan revisi {$newDraft->code} dibuat dari {$stocktake->code}. Silakan periksa dan input ulang stok fisik.");
    }
}
