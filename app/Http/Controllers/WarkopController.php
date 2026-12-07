<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\WarkopOrder;
use App\Models\WarkopProduct;
use App\Models\WarkopTable;
use App\Services\WarkopOrderService;
use Illuminate\Http\Request;

class WarkopController extends Controller
{
    public function index(Request $request)
    {
        $produk = WarkopProduct::with(['kategori', 'inventory'])
            ->where('STATUS_TERSEDIA', 1)
            ->when($request->kategori, fn ($query) => $query->where('ID_KATEGORI', $request->kategori))
            ->orderBy('ID_KATEGORI')
            ->orderBy('NAMA_MENU')
            ->get();

        return view('warkop.index', [
            'produk' => $produk->groupBy(fn ($item) => $item->kategori?->NAMA_KATEGORI ?? 'Lainnya'),
            'kategori' => Kategori::whereHas('warkopProducts', fn ($query) => $query->where('STATUS_TERSEDIA', 1))->orderBy('NAMA_KATEGORI')->get(),
            'kategoriAktif' => $request->kategori,
            'meja' => WarkopTable::where('STATUS', 'tersedia')->orderBy('NOMOR_MEJA')->get(),
        ]);
    }

    public function meja(string $kodeQr)
    {
        $meja = WarkopTable::where('KODE_QR', $kodeQr)->firstOrFail();

        $produk = WarkopProduct::with(['kategori', 'inventory'])
            ->where('STATUS_TERSEDIA', 1)
            ->orderBy('ID_KATEGORI')
            ->orderBy('NAMA_MENU')
            ->get();

        return view('warkop.meja', [
            'meja' => $meja,
            'produk' => $produk->groupBy(fn ($item) => $item->kategori?->NAMA_KATEGORI ?? 'Lainnya'),
        ]);
    }

    public function pesan(Request $request)
    {
        $data = $request->validate([
            'id_meja' => ['required', 'exists:WARKOP_TABLE,ID_MEJA'],
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'metode_pembayaran' => ['required', 'in:QRIS,tunai'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_produk' => ['required', 'distinct', 'exists:WARKOP_PRODUCT,ID_PRODUK_WARKOP'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $order = WarkopOrderService::create([
            'sumber' => 'dine-in',
            'id_meja' => $data['id_meja'],
            'nama_pelanggan' => $data['nama_pelanggan'],
            'metode_pembayaran' => $data['metode_pembayaran'],
            'items' => $data['items'],
        ]);

        return redirect()->route('warkop.pesanan.konfirmasi', $order)
            ->with('sukses', "Pesanan {$order->NOMOR_PESANAN} berhasil dibuat.");
    }

    public function konfirmasi(WarkopOrder $pesanan)
    {
        $pesanan->load(['items.product', 'table', 'payment']);

        return view('warkop.konfirmasi', ['pesanan' => $pesanan]);
    }
}
