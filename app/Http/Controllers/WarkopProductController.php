<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Satuan;
use App\Models\WarkopInventory;
use App\Models\WarkopProduct;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WarkopProductController extends Controller
{
    public function index(Request $request)
    {
        $produk = WarkopProduct::with(['kategori', 'satuan', 'inventory'])
            ->when($request->q, fn ($query) => $query->where(fn ($q) => $q
                ->where('NAMA_MENU', 'like', '%'.$request->q.'%')
                ->orWhere('KODE_BARANG', 'like', '%'.$request->q.'%')))
            ->when($request->kategori, fn ($query) => $query->where('ID_KATEGORI', $request->kategori))
            ->orderBy('NAMA_MENU')
            ->paginate(10)
            ->withQueryString();

        return view('produk-warkop.index', [
            'produk' => $produk,
            'q' => $request->q,
            'kategoriTerpilih' => $request->kategori,
            'kategori' => Kategori::orderBy('NAMA_KATEGORI')->get(),
        ]);
    }

    public function create()
    {
        return view('produk-warkop.form', [
            'produk' => new WarkopProduct,
            'kategori' => Kategori::orderBy('NAMA_KATEGORI')->get(),
            'satuan' => Satuan::orderBy('NAMA_SATUAN')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $produk = WarkopProduct::create($data);

        WarkopInventory::create([
            'ID_PRODUK_WARKOP' => $produk->ID_PRODUK_WARKOP,
            'STOK_SAAT_INI' => 0,
            'STOK_MINIMUM' => (int) ($data['stok_minimum'] ?? 0),
            'TERAKHIR_DIPERBARUI' => now(),
        ]);

        return redirect()->route('produk-warkop.index')->with('sukses', 'Produk warkop berhasil ditambahkan.');
    }

    public function edit(WarkopProduct $produkWarkop)
    {
        return view('produk-warkop.form', [
            'produk' => $produkWarkop,
            'kategori' => Kategori::orderBy('NAMA_KATEGORI')->get(),
            'satuan' => Satuan::orderBy('NAMA_SATUAN')->get(),
        ]);
    }

    public function update(Request $request, WarkopProduct $produkWarkop)
    {
        $produkWarkop->update($this->validateData($request, $produkWarkop));

        return redirect()->route('produk-warkop.index')->with('sukses', 'Produk warkop berhasil diubah.');
    }

    public function destroy(WarkopProduct $produkWarkop)
    {
        if ($produkWarkop->stockMovements()->exists() || $produkWarkop->orderItems()->exists()) {
            return back()->withErrors(['produk' => 'Produk sudah memiliki riwayat stok atau pesanan, tidak bisa dihapus.']);
        }

        $produkWarkop->inventory?->delete();
        $produkWarkop->delete();

        return redirect()->route('produk-warkop.index')->with('sukses', 'Produk warkop berhasil dihapus.');
    }

    public function updateMinimum(Request $request, WarkopProduct $produkWarkop)
    {
        $data = $request->validate(['stok_minimum' => ['required', 'integer', 'min:0']]);

        $inventory = $produkWarkop->inventory()->firstOrCreate(
            ['ID_PRODUK_WARKOP' => $produkWarkop->ID_PRODUK_WARKOP],
            ['STOK_SAAT_INI' => 0, 'STOK_MINIMUM' => $data['stok_minimum'], 'TERAKHIR_DIPERBARUI' => now()],
        );
        $inventory->update(['STOK_MINIMUM' => $data['stok_minimum']]);

        StockService::checkLowWarkop($produkWarkop->fresh());

        return back()->with('sukses', 'Stok minimum berhasil diubah.');
    }

    private function validateData(Request $request, ?WarkopProduct $produk = null): array
    {
        return $request->validate([
            'ID_KATEGORI' => ['required', 'exists:KATEGORI,ID_KATEGORI'],
            'ID_SATUAN' => ['required', 'exists:SATUAN,ID_SATUAN'],
            'KODE_BARANG' => ['nullable', 'string', 'max:50', Rule::unique('WARKOP_PRODUCT', 'KODE_BARANG')->ignore($produk?->ID_PRODUK_WARKOP, 'ID_PRODUK_WARKOP')],
            'NAMA_MENU' => ['required', 'string', 'max:150'],
            'BARCODE' => ['nullable', 'string', 'max:50', Rule::unique('WARKOP_PRODUCT', 'BARCODE')->ignore($produk?->ID_PRODUK_WARKOP, 'ID_PRODUK_WARKOP')],
            'HARGA_JUAL' => ['required', 'numeric', 'min:0'],
            'STATUS_TERSEDIA' => ['required', 'boolean'],
            'stok_minimum' => ['nullable', 'integer', 'min:0'],
        ]);
    }
}
