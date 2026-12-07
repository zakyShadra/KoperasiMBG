<?php

namespace App\Http\Controllers;

use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiSale;
use App\Models\KoperasiSaleItem;
use App\Models\KoperasiStockMovement;
use App\Models\Notification;
use App\Models\User;
use App\Models\WarkopProduct;
use App\Models\WarkopStockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    public function createMasuk()
    {
        return view('stok.masuk', ['produk' => KoperasiProduct::orderBy('NAMA_BARANG')->get()]);
    }

    public function storeMasuk(Request $request)
    {
        $data = $request->validate([
            'barcode' => ['nullable', 'string', 'max:50'],
            'id_produk' => ['nullable', 'exists:KOPERASI_PRODUCT,ID_PRODUK_KOPERASI'],
            'jumlah' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $produk = $data['barcode'] ?? null
            ? KoperasiProduct::where('BARCODE', $data['barcode'])->first()
            : KoperasiProduct::find($data['id_produk'] ?? null);

        if (! $produk) {
            throw ValidationException::withMessages([
                'barcode' => 'Produk tidak ditemukan. Isi barcode yang benar atau pilih produk dari daftar.',
            ]);
        }

        DB::transaction(function () use ($data, $produk) {
            $inventory = KoperasiInventory::lockForUpdate()->find($produk->ID_PRODUK_KOPERASI);
            $sebelum = $inventory?->STOK_SAAT_INI ?? 0;
            $sesudah = $sebelum + $data['jumlah'];

            KoperasiInventory::updateOrCreate(
                ['ID_PRODUK_KOPERASI' => $produk->ID_PRODUK_KOPERASI],
                ['STOK_SAAT_INI' => $sesudah, 'STOK_MINIMUM' => $inventory?->STOK_MINIMUM ?? 0, 'TERAKHIR_DIPERBARUI' => now()],
            );

            KoperasiStockMovement::create([
                'ID_PRODUK_KOPERASI' => $produk->ID_PRODUK_KOPERASI,
                'ID_USER' => auth()->id(),
                'JENIS_PERGERAKAN' => 'masuk',
                'JUMLAH' => $data['jumlah'],
                'STOK_SEBELUM' => $sebelum,
                'STOK_SESUDAH' => $sesudah,
                'SUMBER' => 'manual',
                'TANGGAL' => $data['tanggal'],
            ]);
        });

        return redirect()->route('stok.riwayat')->with('sukses', "Barang masuk {$produk->NAMA_BARANG} sebanyak {$data['jumlah']} berhasil dicatat.");
    }

    public function createJual()
    {
        return view('stok.jual', ['produk' => KoperasiProduct::with('inventory')->orderBy('NAMA_BARANG')->get()]);
    }

    public function storeJual(Request $request)
    {
        $data = $request->validate([
            'nama_pembeli' => ['required', 'string', 'max:100'],
            'jenis_pembeli' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_produk' => ['required', 'distinct', 'exists:KOPERASI_PRODUCT,ID_PRODUK_KOPERASI'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga' => ['required', 'numeric', 'min:0'],
        ]);

        $sale = DB::transaction(function () use ($data) {
            $total = 0;
            $items = [];

            foreach ($data['items'] as $item) {
                $produk = KoperasiProduct::findOrFail($item['id_produk']);
                $inventory = KoperasiInventory::lockForUpdate()->find($produk->ID_PRODUK_KOPERASI);
                $stok = $inventory?->STOK_SAAT_INI ?? 0;

                if ($stok < $item['jumlah']) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$produk->NAMA_BARANG} tidak cukup (tersisa {$stok}, diminta {$item['jumlah']}).",
                    ]);
                }

                $subtotal = $item['jumlah'] * $item['harga'];
                $total += $subtotal;
                $items[] = ['produk' => $produk, 'jumlah' => $item['jumlah'], 'harga' => $item['harga'], 'subtotal' => $subtotal, 'stok_sebelum' => $stok];
            }

            $sale = KoperasiSale::create([
                'ID_USER_GUDANG' => auth()->id(),
                'NOMOR_PENJUALAN' => 'PJ-'.now()->format('Ymd').'-'.str_pad(KoperasiSale::whereDate('TANGGAL_PENJUALAN', today())->count() + 1, 3, '0', STR_PAD_LEFT),
                'NAMA_PEMBELI' => $data['nama_pembeli'],
                'JENIS_PEMBELI' => $data['jenis_pembeli'] ?? null,
                'TANGGAL_PENJUALAN' => $data['tanggal'],
                'TOTAL_HARGA' => $total,
                'STATUS' => 'selesai',
            ]);

            foreach ($items as $item) {
                $sesudah = $item['stok_sebelum'] - $item['jumlah'];

                KoperasiInventory::where('ID_PRODUK_KOPERASI', $item['produk']->ID_PRODUK_KOPERASI)
                    ->update(['STOK_SAAT_INI' => $sesudah, 'TERAKHIR_DIPERBARUI' => now()]);

                KoperasiSaleItem::create([
                    'ID_PENJUALAN' => $sale->ID_PENJUALAN,
                    'ID_PRODUK_KOPERASI' => $item['produk']->ID_PRODUK_KOPERASI,
                    'JUMLAH' => $item['jumlah'],
                    'HARGA_SATUAN' => $item['harga'],
                    'SUBTOTAL' => $item['subtotal'],
                ]);

                KoperasiStockMovement::create([
                    'ID_PRODUK_KOPERASI' => $item['produk']->ID_PRODUK_KOPERASI,
                    'ID_USER' => auth()->id(),
                    'JENIS_PERGERAKAN' => 'keluar',
                    'JUMLAH' => $item['jumlah'],
                    'STOK_SEBELUM' => $item['stok_sebelum'],
                    'STOK_SESUDAH' => $sesudah,
                    'SUMBER' => 'penjualan',
                    'REFERENSI_ID' => $sale->ID_PENJUALAN,
                    'TANGGAL' => $data['tanggal'],
                ]);
            }

            return $sale;
        });

        foreach ($data['items'] as $item) {
            StockService::checkLowKoperasi(KoperasiProduct::find($item['id_produk']));
        }

        foreach (User::whereHas('role', fn ($query) => $query->where('NAMA_ROLE', 'manager'))->pluck('ID_USER') as $userId) {
            Notification::create([
                'ID_USER' => $userId,
                'JENIS_NOTIFIKASI' => 'penjualan_koperasi',
                'JUDUL' => "Penjualan {$sale->NOMOR_PENJUALAN} dicatat",
                'PESAN' => "Penjualan koperasi {$sale->NOMOR_PENJUALAN} kepada {$data['nama_pembeli']} total Rp ".number_format($sale->TOTAL_HARGA, 0, ',', '.').'.',
                'STATUS_BACA' => 0,
                'TANGGAL' => now(),
            ]);
        }

        return redirect()->route('stok.riwayat')->with('sukses', "Penjualan {$sale->NOMOR_PENJUALAN} berhasil dicatat. Total Rp ".number_format($sale->TOTAL_HARGA, 0, ',', '.').'.');
    }

    public function showPenjualan(KoperasiSale $penjualan)
    {
        $penjualan->load(['gudang', 'items.product.satuan', 'financialTransactions.finance']);

        return view('stok.penjualan', ['penjualan' => $penjualan]);
    }

    public function riwayat(Request $request)
    {
        $tipe = $request->tipe === 'warkop' ? 'warkop' : 'koperasi';

        if ($tipe === 'warkop') {
            $movements = WarkopStockMovement::with('product')
                ->when($request->produk, fn ($query) => $query->where('ID_PRODUK_WARKOP', $request->produk))
                ->when($request->jenis, fn ($query) => $query->where('JENIS_PERGERAKAN', $request->jenis))
                ->when($request->dari, fn ($query) => $query->whereDate('TANGGAL', '>=', $request->dari))
                ->when($request->sampai, fn ($query) => $query->whereDate('TANGGAL', '<=', $request->sampai))
                ->orderByDesc('TANGGAL')
                ->paginate(15)
                ->withQueryString();
            $produk = WarkopProduct::orderBy('NAMA_MENU')->get();
        } else {
            $movements = KoperasiStockMovement::with('product')
                ->when($request->produk, fn ($query) => $query->where('ID_PRODUK_KOPERASI', $request->produk))
                ->when($request->jenis, fn ($query) => $query->where('JENIS_PERGERAKAN', $request->jenis))
                ->when($request->dari, fn ($query) => $query->whereDate('TANGGAL', '>=', $request->dari))
                ->when($request->sampai, fn ($query) => $query->whereDate('TANGGAL', '<=', $request->sampai))
                ->orderByDesc('TANGGAL')
                ->paginate(15)
                ->withQueryString();
            $produk = KoperasiProduct::orderBy('NAMA_BARANG')->get();
        }

        return view('stok.riwayat', [
            'tipe' => $tipe,
            'movements' => $movements,
            'produk' => $produk,
            'filter' => $request->only(['produk', 'jenis', 'dari', 'sampai']),
        ]);
    }
}
