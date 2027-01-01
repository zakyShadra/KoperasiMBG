<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Stocktake;
use App\Policies\ReportPolicy;
use App\Services\ReportExcelExporter;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService,
        protected ReportExcelExporter $excelExporter,
        protected ReportPolicy $policy,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($this->policy->viewAny($request->user()), 403);

        $access = [
            'inventory' => $this->policy->viewInventory($request->user()),
            'movements' => $this->policy->viewMovements($request->user()),
            'financial' => $this->policy->viewFinancial($request->user()),
            'stocktakes' => $this->policy->viewStocktakes($request->user()),
        ];

        return view('reports.index', compact('access'));
    }

    // ==================== RPT-01: LAPORAN PERSEDIAAN ====================

    public function inventory(Request $request): View
    {
        abort_unless($this->policy->viewInventory($request->user()), 403);

        $filters = $request->only(['search', 'category_id', 'stock_status']);
        $perPage = $this->resolvePerPage($request);

        $allMatching = $this->reportService->inventoryQuery($filters)->get();
        $summary = $this->reportService->inventorySummary($allMatching);
        $products = $this->reportService->inventoryQuery($filters)->paginate($perPage)->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('reports.inventory', compact('products', 'summary', 'categories', 'filters'));
    }

    public function exportInventoryPdf(Request $request): Response
    {
        abort_unless($this->policy->viewInventory($request->user()), 403);

        $filters = $request->only(['search', 'category_id', 'stock_status']);
        $products = $this->reportService->inventoryQuery($filters)->get();
        $summary = $this->reportService->inventorySummary($products);

        $pdf = Pdf::loadView('reports.pdf.inventory', compact('products', 'summary', 'filters'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('RPT-01-laporan-persediaan-'.now()->format('Ymd').'.pdf');
    }

    public function exportInventoryExcel(Request $request): BinaryFileResponse
    {
        abort_unless($this->policy->viewInventory($request->user()), 403);

        $filters = $request->only(['search', 'category_id', 'stock_status']);
        $products = $this->reportService->inventoryQuery($filters)->get();

        $rows = $products->map(fn (KoperasiProduct $p) => [
            $p->sku,
            $p->name,
            $p->category?->name ?? '-',
            (int) ($p->inventory?->current_stock ?? 0),
            (int) $p->min_stock,
            $p->baseUnit?->symbol ?? '-',
            $p->isLowStock() ? 'Menipis' : 'Aman',
        ]);

        return $this->excelExporter->download(
            'RPT-01-laporan-persediaan-'.now()->format('Ymd').'.xlsx',
            ['SKU', 'Nama Produk', 'Kategori', 'Stok Saat Ini', 'Batas Minimum', 'Satuan', 'Status Stok'],
            $rows,
        );
    }

    // ==================== RPT-02: LAPORAN BARANG MASUK & KELUAR ====================

    public function movements(Request $request): View
    {
        abort_unless($this->policy->viewMovements($request->user()), 403);

        $filters = $request->only(['search', 'date_from', 'date_to', 'product_id', 'type']);
        $perPage = $this->resolvePerPage($request);

        $allMatching = $this->reportService->movementQuery($filters)->get();
        $summary = $this->reportService->movementSummary($allMatching);
        $movements = $this->reportService->movementQuery($filters)->paginate($perPage)->withQueryString();
        $products = KoperasiProduct::orderBy('name')->get();
        $types = KoperasiStockMovement::TYPES;

        return view('reports.movements', compact('movements', 'summary', 'products', 'types', 'filters'));
    }

    public function exportMovementsPdf(Request $request): Response
    {
        abort_unless($this->policy->viewMovements($request->user()), 403);

        $filters = $request->only(['search', 'date_from', 'date_to', 'product_id', 'type']);
        $movements = $this->reportService->movementQuery($filters)->get();
        $summary = $this->reportService->movementSummary($movements);

        $pdf = Pdf::loadView('reports.pdf.movements', compact('movements', 'summary', 'filters'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('RPT-02-laporan-barang-masuk-keluar-'.now()->format('Ymd').'.pdf');
    }

    public function exportMovementsExcel(Request $request): BinaryFileResponse
    {
        abort_unless($this->policy->viewMovements($request->user()), 403);

        $filters = $request->only(['search', 'date_from', 'date_to', 'product_id', 'type']);
        $movements = $this->reportService->movementQuery($filters)->get();

        $rows = $movements->map(fn (KoperasiStockMovement $m) => [
            $m->moved_at?->format('Y-m-d H:i') ?? '-',
            $m->product?->sku ?? '-',
            $m->product?->name ?? '-',
            $m->typeLabel(),
            (int) $m->base_quantity,
            $m->product?->baseUnit?->symbol ?? '-',
            (int) $m->stock_before,
            (int) $m->stock_after,
            $m->creator?->name ?? '-',
            $m->reason ?? '-',
        ]);

        return $this->excelExporter->download(
            'RPT-02-laporan-barang-masuk-keluar-'.now()->format('Ymd').'.xlsx',
            ['Tanggal', 'SKU', 'Produk', 'Jenis Transaksi', 'Perubahan (Satuan Dasar)', 'Satuan', 'Stok Sebelum', 'Stok Sesudah', 'Pencatat', 'Keterangan'],
            $rows,
        );
    }

    // ==================== RPT-03: LAPORAN KEUANGAN ====================

    public function financial(Request $request): View
    {
        abort_unless($this->policy->viewFinancial($request->user()), 403);

        $filters = $request->only(['search', 'date_from', 'date_to', 'type']);
        $perPage = $this->resolvePerPage($request);
        $tableReady = $this->reportService->hasFinancialTable();

        if ($tableReady) {
            $allMatching = $this->reportService->financialQuery($filters)->get();
            $summary = $this->reportService->financialSummary($allMatching);
            $transactions = $this->reportService->financialQuery($filters)->paginate($perPage)->withQueryString();
        } else {
            $summary = $this->reportService->financialSummary(collect());
            $transactions = new LengthAwarePaginator([], 0, $perPage, 1, ['path' => $request->url()]);
        }

        return view('reports.financial', compact('transactions', 'summary', 'filters', 'tableReady'));
    }

    public function exportFinancialPdf(Request $request): Response
    {
        abort_unless($this->policy->viewFinancial($request->user()), 403);

        $filters = $request->only(['search', 'date_from', 'date_to', 'type']);
        $tableReady = $this->reportService->hasFinancialTable();
        $transactions = $tableReady ? $this->reportService->financialQuery($filters)->get() : collect();
        $summary = $this->reportService->financialSummary($transactions);

        $pdf = Pdf::loadView('reports.pdf.financial', compact('transactions', 'summary', 'filters', 'tableReady'))
            ->setPaper('a4', 'portrait');

        return $pdf->download('RPT-03-laporan-keuangan-'.now()->format('Ymd').'.pdf');
    }

    public function exportFinancialExcel(Request $request): BinaryFileResponse
    {
        abort_unless($this->policy->viewFinancial($request->user()), 403);

        $filters = $request->only(['search', 'date_from', 'date_to', 'type']);
        $transactions = $this->reportService->hasFinancialTable()
            ? $this->reportService->financialQuery($filters)->get()
            : collect();

        $rows = $transactions->map(fn ($row) => [
            (string) ($row->transaction_date ?? $row->created_at ?? '-'),
            (string) ($row->type ?? '-'),
            (float) ($row->amount ?? 0),
            (string) ($row->description ?? $row->notes ?? '-'),
        ]);

        return $this->excelExporter->download(
            'RPT-03-laporan-keuangan-'.now()->format('Ymd').'.xlsx',
            ['Tanggal', 'Jenis Transaksi', 'Nominal (Rp)', 'Keterangan'],
            $rows,
        );
    }

    // ==================== RPT-04: LAPORAN STOCK OPNAME ====================

    public function stocktakes(Request $request): View
    {
        abort_unless($this->policy->viewStocktakes($request->user()), 403);

        $filters = $request->only(['search', 'date_from', 'date_to', 'status', 'product_id']);
        $perPage = $this->resolvePerPage($request);

        $allMatching = $this->reportService->stocktakeItemQuery($filters)->get();
        $summary = $this->reportService->stocktakeSummary($allMatching);
        $items = $this->reportService->stocktakeItemQuery($filters)->paginate($perPage)->withQueryString();
        $products = KoperasiProduct::orderBy('name')->get();
        $statuses = Stocktake::STATUS_LABELS;

        return view('reports.stocktakes', compact('items', 'summary', 'products', 'statuses', 'filters'));
    }

    public function exportStocktakesPdf(Request $request): Response
    {
        abort_unless($this->policy->viewStocktakes($request->user()), 403);

        $filters = $request->only(['search', 'date_from', 'date_to', 'status', 'product_id']);
        $items = $this->reportService->stocktakeItemQuery($filters)->get();
        $summary = $this->reportService->stocktakeSummary($items);

        $pdf = Pdf::loadView('reports.pdf.stocktakes', compact('items', 'summary', 'filters'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('RPT-04-laporan-stock-opname-'.now()->format('Ymd').'.pdf');
    }

    public function exportStocktakesExcel(Request $request): BinaryFileResponse
    {
        abort_unless($this->policy->viewStocktakes($request->user()), 403);

        $filters = $request->only(['search', 'date_from', 'date_to', 'status', 'product_id']);
        $items = $this->reportService->stocktakeItemQuery($filters)->get();

        $rows = $items->map(fn ($item) => [
            $item->stocktake?->code ?? '-',
            $item->stocktake?->opname_date?->format('Y-m-d') ?? '-',
            $item->product?->sku ?? '-',
            $item->product?->name ?? '-',
            (int) $item->system_stock,
            (int) $item->physical_stock,
            (int) $item->difference,
            $item->product?->baseUnit?->symbol ?? '-',
            $item->stocktake?->statusLabel() ?? '-',
            $item->stocktake?->verifier?->name ?? '-',
        ]);

        return $this->excelExporter->download(
            'RPT-04-laporan-stock-opname-'.now()->format('Ymd').'.xlsx',
            ['Kode Opname', 'Tanggal', 'SKU', 'Produk', 'Stok Sistem', 'Stok Fisik', 'Selisih', 'Satuan', 'Status', 'Verifikator'],
            $rows,
        );
    }

    protected function resolvePerPage(Request $request): int
    {
        $perPage = (int) $request->query('per_page', 10);

        return in_array($perPage, [10, 25, 50], true) ? $perPage : 10;
    }
}
