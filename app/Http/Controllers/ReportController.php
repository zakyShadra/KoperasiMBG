<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\StocktakeItem;
use App\Models\WarkopProduct;
use App\Models\WarkopStockMovement;
use App\Services\ReportExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index()
    {
        return view('laporan.index', ['role' => auth()->user()->role?->NAMA_ROLE]);
    }

    public function persediaan(Request $request)
    {
        $koperasi = $this->produkKoperasi($request);
        $warkop = $this->produkWarkop($request);

        return view('laporan.persediaan', [
            'koperasi' => (clone $koperasi)->paginate(15, ['*'], 'koperasi_page')->withQueryString(),
            'warkop' => (clone $warkop)->paginate(15, ['*'], 'warkop_page')->withQueryString(),
            'totalKoperasi' => $this->totalProduk($koperasi, 'KOPERASI_INVENTORY.STOK_SAAT_INI'),
            'totalWarkop' => $this->totalProduk($warkop, 'WARKOP_INVENTORY.STOK_SAAT_INI'),
            'kategori' => Kategori::orderBy('NAMA_KATEGORI')->get(),
            'filter' => $request->only(['q', 'kategori', 'status']),
        ]);
    }

    public function persediaanEkspor(Request $request)
    {
        $rows = [];

        foreach ($this->produkKoperasi($request)->get() as $item) {
            $rows[] = $this->barisPersediaan('Koperasi', $item, $item->NAMA_BARANG);
        }

        foreach ($this->produkWarkop($request)->get() as $item) {
            $rows[] = $this->barisPersediaan('Warkop', $item, $item->NAMA_MENU);
        }

        return ReportExport::unduh($request, 'laporan-persediaan', 'Laporan Persediaan Barang',
            ['Bagian', 'Kode', 'Barang', 'Kategori', 'Satuan', 'Harga Jual', 'Stok', 'Minimum', 'Status'], $rows);
    }

    public function pergerakan(Request $request)
    {
        $tipe = $request->tipe === 'warkop' ? 'warkop' : 'koperasi';
        $query = $tipe === 'warkop' ? $this->pergerakanWarkop($request) : $this->pergerakanKoperasi($request);

        return view('laporan.pergerakan', [
            'tipe' => $tipe,
            'movements' => $query->paginate(15)->withQueryString(),
            'produk' => $tipe === 'warkop'
                ? WarkopProduct::orderBy('NAMA_MENU')->get()
                : KoperasiProduct::orderBy('NAMA_BARANG')->get(),
            'filter' => $request->only(['tipe', 'produk', 'jenis', 'dari', 'sampai', 'sumber', 'status']),
        ]);
    }

    public function pergerakanEkspor(Request $request)
    {
        $tipe = $request->tipe === 'warkop' ? 'warkop' : 'koperasi';

        if ($tipe === 'warkop') {
            $headers = ['Tanggal', 'Barang', 'Jenis', 'Jumlah', 'Pencatat', 'Sumber', 'No. Pesanan', 'Sumber Pesanan', 'Status Pesanan'];
            $rows = [];

            foreach ($this->pergerakanWarkop($request)->get() as $item) {
                $rows[] = [
                    $item->TANGGAL->format('Y-m-d H:i'),
                    $item->product?->NAMA_MENU ?? '-',
                    $item->JENIS_PERGERAKAN,
                    $item->JUMLAH,
                    $item->user?->NAMA ?? '-',
                    $item->SUMBER ?? '-',
                    $item->NOMOR_PESANAN ?? '-',
                    $item->SUMBER_PESANAN ?? '-',
                    $item->STATUS ?? '-',
                ];
            }
        } else {
            $headers = ['Tanggal', 'Barang', 'Jenis', 'Jumlah', 'Pencatat', 'Sumber', 'No. Penjualan', 'Status Penjualan'];
            $rows = [];

            foreach ($this->pergerakanKoperasi($request)->get() as $item) {
                $rows[] = [
                    $item->TANGGAL->format('Y-m-d H:i'),
                    $item->product?->NAMA_BARANG ?? '-',
                    $item->JENIS_PERGERAKAN,
                    $item->JUMLAH,
                    $item->user?->NAMA ?? '-',
                    $item->SUMBER ?? '-',
                    $item->NOMOR_PENJUALAN ?? '-',
                    $item->STATUS ?? '-',
                ];
            }
        }

        return ReportExport::unduh($request, 'laporan-pergerakan-'.$tipe,
            'Laporan Barang Masuk dan Keluar ('.ucfirst($tipe).')', $headers, $rows);
    }

    public function opname(Request $request)
    {
        $query = $this->opnameQuery($request);

        $items = (clone $query)
            ->with(['product', 'stocktake.finance'])
            ->orderByDesc('STOCKTAKE.TANGGAL_OPNAME')
            ->orderByDesc('STOCKTAKE.ID_OPNAME')
            ->orderBy('KOPERASI_PRODUCT.NAMA_BARANG')
            ->paginate(15)
            ->withQueryString();

        return view('laporan.opname', [
            'items' => $items,
            'produk' => KoperasiProduct::orderBy('NAMA_BARANG')->get(),
            'totalItemSelisih' => (clone $query)->where('STOCKTAKE_ITEM.SELISIH', '!=', 0)->count(),
            'totalNilaiSelisih' => (float) ((clone $query)->sum(DB::raw('ABS(STOCKTAKE_ITEM.SELISIH) * KOPERASI_PRODUCT.HARGA_BELI')) ?? 0),
            'filter' => $request->only(['dari', 'sampai', 'status', 'produk']),
        ]);
    }

    public function opnameEkspor(Request $request)
    {
        $rows = [];

        foreach ($this->opnameQuery($request)->with(['product', 'stocktake.finance'])
            ->orderByDesc('STOCKTAKE.TANGGAL_OPNAME')
            ->orderByDesc('STOCKTAKE.ID_OPNAME')
            ->orderBy('KOPERASI_PRODUCT.NAMA_BARANG')->get() as $item) {
            $rows[] = [
                $item->TANGGAL_OPNAME,
                $item->NOMOR_OPNAME,
                $item->product?->NAMA_BARANG ?? '-',
                $item->STOK_SISTEM,
                $item->STOK_FISIK,
                $item->SELISIH,
                $item->STATUS,
                $item->stocktake?->finance?->NAMA ?? '-',
            ];
        }

        return ReportExport::unduh($request, 'laporan-opname', 'Laporan Stock Opname',
            ['Tanggal', 'No. Opname', 'Barang', 'Stok Sistem', 'Stok Fisik', 'Selisih', 'Status Verifikasi', 'Verifikator'], $rows);
    }

    private function produkKoperasi(Request $request)
    {
        return KoperasiProduct::query()
            ->leftJoin('KOPERASI_INVENTORY', 'KOPERASI_INVENTORY.ID_PRODUK_KOPERASI', '=', 'KOPERASI_PRODUCT.ID_PRODUK_KOPERASI')
            ->with(['kategori', 'satuan'])
            ->when($request->q, fn ($query) => $query->where(fn ($sub) => $sub
                ->where('KOPERASI_PRODUCT.NAMA_BARANG', 'like', '%'.$request->q.'%')
                ->orWhere('KOPERASI_PRODUCT.KODE_BARANG', 'like', '%'.$request->q.'%')))
            ->when($request->kategori, fn ($query) => $query->where('KOPERASI_PRODUCT.ID_KATEGORI', $request->kategori))
            ->when($request->status === 'menipis', fn ($query) => $query->whereRaw('COALESCE(KOPERASI_INVENTORY.STOK_SAAT_INI, 0) <= COALESCE(KOPERASI_INVENTORY.STOK_MINIMUM, 0)'))
            ->when($request->status === 'aman', fn ($query) => $query->whereRaw('COALESCE(KOPERASI_INVENTORY.STOK_SAAT_INI, 0) > COALESCE(KOPERASI_INVENTORY.STOK_MINIMUM, 0)'))
            ->orderBy('KOPERASI_PRODUCT.NAMA_BARANG');
    }

    private function produkWarkop(Request $request)
    {
        return WarkopProduct::query()
            ->leftJoin('WARKOP_INVENTORY', 'WARKOP_INVENTORY.ID_PRODUK_WARKOP', '=', 'WARKOP_PRODUCT.ID_PRODUK_WARKOP')
            ->with(['kategori', 'satuan'])
            ->when($request->q, fn ($query) => $query->where(fn ($sub) => $sub
                ->where('WARKOP_PRODUCT.NAMA_MENU', 'like', '%'.$request->q.'%')
                ->orWhere('WARKOP_PRODUCT.KODE_BARANG', 'like', '%'.$request->q.'%')))
            ->when($request->kategori, fn ($query) => $query->where('WARKOP_PRODUCT.ID_KATEGORI', $request->kategori))
            ->when($request->status === 'menipis', fn ($query) => $query->whereRaw('COALESCE(WARKOP_INVENTORY.STOK_SAAT_INI, 0) <= COALESCE(WARKOP_INVENTORY.STOK_MINIMUM, 0)'))
            ->when($request->status === 'aman', fn ($query) => $query->whereRaw('COALESCE(WARKOP_INVENTORY.STOK_SAAT_INI, 0) > COALESCE(WARKOP_INVENTORY.STOK_MINIMUM, 0)'))
            ->orderBy('WARKOP_PRODUCT.NAMA_MENU');
    }

    private function totalProduk($query, string $kolomStok): array
    {
        return [
            'barang' => (clone $query)->count(),
            'stok' => (int) ((clone $query)->sum($kolomStok) ?? 0),
        ];
    }

    private function barisPersediaan(string $bagian, $item, string $nama): array
    {
        $stok = (int) ($item->STOK_SAAT_INI ?? 0);
        $minimum = (int) ($item->STOK_MINIMUM ?? 0);

        return [
            $bagian,
            $item->KODE_BARANG,
            $nama,
            $item->kategori?->NAMA_KATEGORI ?? '-',
            $item->satuan?->NAMA_SATUAN ?? '-',
            (float) $item->HARGA_JUAL,
            $stok,
            $minimum,
            $stok <= $minimum ? 'Menipis' : 'Aman',
        ];
    }

    private function pergerakanKoperasi(Request $request)
    {
        return KoperasiStockMovement::query()
            ->leftJoin('KOPERASI_SALE', function ($join) {
                $join->on('KOPERASI_SALE.ID_PENJUALAN', '=', 'KOPERASI_STOCK_MOVEMENT.REFERENSI_ID')
                    ->where('KOPERASI_STOCK_MOVEMENT.SUMBER', 'penjualan');
            })
            ->with(['product', 'user'])
            ->when($request->produk, fn ($query) => $query->where('KOPERASI_STOCK_MOVEMENT.ID_PRODUK_KOPERASI', $request->produk))
            ->when($request->jenis, fn ($query) => $query->where('KOPERASI_STOCK_MOVEMENT.JENIS_PERGERAKAN', $request->jenis))
            ->when($request->dari, fn ($query) => $query->whereDate('KOPERASI_STOCK_MOVEMENT.TANGGAL', '>=', $request->dari))
            ->when($request->sampai, fn ($query) => $query->whereDate('KOPERASI_STOCK_MOVEMENT.TANGGAL', '<=', $request->sampai))
            ->when($request->status, fn ($query) => $query->where('KOPERASI_SALE.STATUS', $request->status))
            ->orderByDesc('KOPERASI_STOCK_MOVEMENT.TANGGAL')
            ->orderByDesc('KOPERASI_STOCK_MOVEMENT.ID_PERGERAKAN_KOPERASI');
    }

    private function pergerakanWarkop(Request $request)
    {
        return WarkopStockMovement::query()
            ->leftJoin('WARKOP_ORDER', 'WARKOP_ORDER.ID_PESANAN', '=', 'WARKOP_STOCK_MOVEMENT.REFERENSI_ID')
            ->with(['product', 'user'])
            ->when($request->produk, fn ($query) => $query->where('WARKOP_STOCK_MOVEMENT.ID_PRODUK_WARKOP', $request->produk))
            ->when($request->jenis, fn ($query) => $query->where('WARKOP_STOCK_MOVEMENT.JENIS_PERGERAKAN', $request->jenis))
            ->when($request->dari, fn ($query) => $query->whereDate('WARKOP_STOCK_MOVEMENT.TANGGAL', '>=', $request->dari))
            ->when($request->sampai, fn ($query) => $query->whereDate('WARKOP_STOCK_MOVEMENT.TANGGAL', '<=', $request->sampai))
            ->when($request->sumber, fn ($query) => $query->where('WARKOP_ORDER.SUMBER_PESANAN', $request->sumber))
            ->when($request->status, fn ($query) => $query->where('WARKOP_ORDER.STATUS', $request->status))
            ->orderByDesc('WARKOP_STOCK_MOVEMENT.TANGGAL')
            ->orderByDesc('WARKOP_STOCK_MOVEMENT.ID_PERGERAKAN_WARKOP');
    }

    private function opnameQuery(Request $request)
    {
        return StocktakeItem::query()
            ->join('STOCKTAKE', 'STOCKTAKE.ID_OPNAME', '=', 'STOCKTAKE_ITEM.ID_OPNAME')
            ->join('KOPERASI_PRODUCT', 'KOPERASI_PRODUCT.ID_PRODUK_KOPERASI', '=', 'STOCKTAKE_ITEM.ID_PRODUK_KOPERASI')
            ->when($request->dari, fn ($query) => $query->whereDate('STOCKTAKE.TANGGAL_OPNAME', '>=', $request->dari))
            ->when($request->sampai, fn ($query) => $query->whereDate('STOCKTAKE.TANGGAL_OPNAME', '<=', $request->sampai))
            ->when($request->status, fn ($query) => $query->where('STOCKTAKE.STATUS', $request->status))
            ->when($request->produk, fn ($query) => $query->where('STOCKTAKE_ITEM.ID_PRODUK_KOPERASI', $request->produk));
    }
}
