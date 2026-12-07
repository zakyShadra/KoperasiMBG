<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\Satuan;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KoperasiProductController extends Controller
{
    public function index(Request $request)
    {
        $produk = KoperasiProduct::with(['kategori', 'satuan', 'inventory'])
            ->when($request->q, fn ($query) => $query->where(fn ($q) => $q
                ->where('NAMA_BARANG', 'like', '%'.$request->q.'%')
                ->orWhere('KODE_BARANG', 'like', '%'.$request->q.'%')))
            ->when($request->kategori, fn ($query) => $query->where('ID_KATEGORI', $request->kategori))
            ->orderBy('NAMA_BARANG')
            ->paginate(10)
            ->withQueryString();

        return view('produk-koperasi.index', [
            'produk' => $produk,
            'q' => $request->q,
            'kategoriTerpilih' => $request->kategori,
            'kategori' => Kategori::orderBy('NAMA_KATEGORI')->get(),
        ]);
    }

    public function create()
    {
        return view('produk-koperasi.form', [
            'produk' => new KoperasiProduct,
            'kategori' => Kategori::orderBy('NAMA_KATEGORI')->get(),
            'satuan' => Satuan::orderBy('NAMA_SATUAN')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $produk = KoperasiProduct::create($data);

        KoperasiInventory::create([
            'ID_PRODUK_KOPERASI' => $produk->ID_PRODUK_KOPERASI,
            'STOK_SAAT_INI' => 0,
            'STOK_MINIMUM' => (int) ($data['stok_minimum'] ?? 0),
            'TERAKHIR_DIPERBARUI' => now(),
        ]);

        return redirect()->route('produk-koperasi.index')->with('sukses', 'Produk koperasi berhasil ditambahkan.');
    }

    public function edit(KoperasiProduct $produkKoperasi)
    {
        return view('produk-koperasi.form', [
            'produk' => $produkKoperasi,
            'kategori' => Kategori::orderBy('NAMA_KATEGORI')->get(),
            'satuan' => Satuan::orderBy('NAMA_SATUAN')->get(),
        ]);
    }

    public function update(Request $request, KoperasiProduct $produkKoperasi)
    {
        $produkKoperasi->update($this->validateData($request, $produkKoperasi));

        return redirect()->route('produk-koperasi.index')->with('sukses', 'Produk koperasi berhasil diubah.');
    }

    public function destroy(KoperasiProduct $produkKoperasi)
    {
        if ($produkKoperasi->stockMovements()->exists() || $produkKoperasi->saleItems()->exists()) {
            return back()->withErrors(['produk' => 'Produk sudah memiliki riwayat stok atau penjualan, tidak bisa dihapus.']);
        }

        $produkKoperasi->inventory?->delete();
        $produkKoperasi->delete();

        return redirect()->route('produk-koperasi.index')->with('sukses', 'Produk koperasi berhasil dihapus.');
    }

    public function updateMinimum(Request $request, KoperasiProduct $produkKoperasi)
    {
        $data = $request->validate(['stok_minimum' => ['required', 'integer', 'min:0']]);

        $inventory = $produkKoperasi->inventory()->firstOrCreate(
            ['ID_PRODUK_KOPERASI' => $produkKoperasi->ID_PRODUK_KOPERASI],
            ['STOK_SAAT_INI' => 0, 'STOK_MINIMUM' => $data['stok_minimum'], 'TERAKHIR_DIPERBARUI' => now()],
        );
        $inventory->update(['STOK_MINIMUM' => $data['stok_minimum']]);

        StockService::checkLowKoperasi($produkKoperasi->fresh());

        return back()->with('sukses', 'Stok minimum berhasil diubah.');
    }

    private function validateData(Request $request, ?KoperasiProduct $produk = null): array
    {
        $data = $request->validate([
            'ID_KATEGORI' => ['required', 'exists:KATEGORI,ID_KATEGORI'],
            'ID_SATUAN' => ['required', 'exists:SATUAN,ID_SATUAN'],
            'KODE_BARANG' => ['required', 'string', 'max:50', Rule::unique('KOPERASI_PRODUCT', 'KODE_BARANG')->ignore($produk?->ID_PRODUK_KOPERASI, 'ID_PRODUK_KOPERASI')],
            'NAMA_BARANG' => ['required', 'string', 'max:150'],
            'BARCODE' => ['nullable', 'string', 'max:50', Rule::unique('KOPERASI_PRODUCT', 'BARCODE')->ignore($produk?->ID_PRODUK_KOPERASI, 'ID_PRODUK_KOPERASI')],
            'HARGA_BELI' => ['nullable', 'numeric', 'min:0'],
            'HARGA_JUAL' => ['required', 'numeric', 'min:0'],
            'stok_minimum' => ['nullable', 'integer', 'min:0'],
        ]);

        return $data;
    }
}
