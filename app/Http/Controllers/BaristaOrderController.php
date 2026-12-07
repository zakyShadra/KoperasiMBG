<?php

namespace App\Http\Controllers;

use App\Models\WarkopInventory;
use App\Models\WarkopOrder;
use App\Models\WarkopProduct;
use App\Models\WarkopStockMovement;
use App\Services\WarkopOrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BaristaOrderController extends Controller
{
    public function index(Request $request)
    {
        $pesanan = WarkopOrder::with(['table', 'payment'])
            ->when($request->status, fn ($query) => $query->where('STATUS', $request->status))
            ->when($request->sumber, fn ($query) => $query->where('SUMBER_PESANAN', $request->sumber))
            ->when($request->q, fn ($query) => $query->where(fn ($sub) => $sub
                ->where('NAMA_PELANGGAN', 'like', '%'.$request->q.'%')
                ->orWhere('NOMOR_PESANAN', 'like', '%'.$request->q.'%')))
            ->orderByDesc('TANGGAL_PESANAN')
            ->paginate(15)
            ->withQueryString();

        return view('barista.pesanan.index', [
            'pesanan' => $pesanan,
            'filter' => $request->only(['status', 'sumber', 'q']),
        ]);
    }

    public function show(WarkopOrder $pesanan)
    {
        $pesanan->load(['items.product', 'table', 'payment', 'barista']);

        return view('barista.pesanan.show', ['pesanan' => $pesanan]);
    }

    public function create()
    {
        $produk = WarkopProduct::with('inventory')
            ->where('STATUS_TERSEDIA', 1)
            ->orderBy('NAMA_MENU')
            ->get();

        return view('barista.pesanan.create', ['produk' => $produk]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'sumber' => ['required', 'in:walk-in,ShopeeFood'],
            'nama_pelanggan' => ['required_if:sumber,walk-in', 'nullable', 'string', 'max:100'],
            'metode_pembayaran' => ['required_if:sumber,walk-in', 'nullable', 'in:QRIS,tunai'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_produk' => ['required', 'distinct', 'exists:WARKOP_PRODUCT,ID_PRODUK_WARKOP'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $order = WarkopOrderService::create([
            'sumber' => $data['sumber'],
            'nama_pelanggan' => $data['nama_pelanggan'] ?? null,
            'metode_pembayaran' => $data['sumber'] === 'walk-in' ? $data['metode_pembayaran'] : null,
            'items' => $data['items'],
        ], auth()->id());

        return redirect()->route('barista.pesanan.show', $order)
            ->with('sukses', "Pesanan {$order->NOMOR_PESANAN} berhasil dicatat.");
    }

    public function updateStatus(Request $request, WarkopOrder $pesanan)
    {
        $data = $request->validate(['status' => ['required', 'in:diproses,selesai']]);

        $berikutnya = ['baru' => 'diproses', 'diproses' => 'selesai'];

        if (($berikutnya[$pesanan->STATUS] ?? null) !== $data['status']) {
            return back()->withErrors(['status' => "Pesanan dengan status {$pesanan->STATUS} tidak bisa diubah menjadi {$data['status']}."]);
        }

        $pesanan->update(['STATUS' => $data['status']]);

        return back()->with('sukses', "Pesanan {$pesanan->NOMOR_PESANAN} diubah menjadi {$data['status']}.");
    }

    public function cancel(WarkopOrder $pesanan)
    {
        if (! in_array($pesanan->STATUS, ['baru', 'diproses'], true)) {
            return back()->withErrors(['status' => "Pesanan dengan status {$pesanan->STATUS} tidak bisa dibatalkan."]);
        }

        DB::transaction(function () use ($pesanan) {
            foreach ($pesanan->items as $item) {
                $inventory = WarkopInventory::lockForUpdate()->find($item->ID_PRODUK_WARKOP);
                $sebelum = $inventory?->STOK_SAAT_INI ?? 0;
                $sesudah = $sebelum + $item->JUMLAH;

                WarkopInventory::where('ID_PRODUK_WARKOP', $item->ID_PRODUK_WARKOP)
                    ->update(['STOK_SAAT_INI' => $sesudah, 'TERAKHIR_DIPERBARUI' => now()]);

                WarkopStockMovement::create([
                    'ID_PRODUK_WARKOP' => $item->ID_PRODUK_WARKOP,
                    'ID_USER' => auth()->id(),
                    'JENIS_PERGERAKAN' => 'masuk',
                    'JUMLAH' => $item->JUMLAH,
                    'STOK_SEBELUM' => $sebelum,
                    'STOK_SESUDAH' => $sesudah,
                    'SUMBER' => 'pembatalan',
                    'REFERENSI_ID' => $pesanan->ID_PESANAN,
                    'TANGGAL' => now(),
                ]);
            }

            $pesanan->update(['STATUS' => 'dibatalkan']);
        });

        return back()->with('sukses', "Pesanan {$pesanan->NOMOR_PESANAN} dibatalkan dan stok dikembalikan.");
    }
}
