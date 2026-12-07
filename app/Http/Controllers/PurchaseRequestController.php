<?php

namespace App\Http\Controllers;

use App\Models\KoperasiProduct;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseRequestController extends Controller
{
    public function index(Request $request)
    {
        $permintaan = PurchaseRequest::with('gudang')
            ->when($request->status, fn ($query) => $query->where('STATUS', $request->status))
            ->orderByDesc('TANGGAL_PERMINTAAN')
            ->orderByDesc('ID_PERMINTAAN')
            ->paginate(15)
            ->withQueryString();

        return view('permintaan-kebutuhan.index', [
            'permintaan' => $permintaan,
            'status' => $request->status,
        ]);
    }

    public function create()
    {
        return view('permintaan-kebutuhan.form', ['produk' => KoperasiProduct::orderBy('NAMA_BARANG')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_produk' => ['required', 'distinct', 'exists:KOPERASI_PRODUCT,ID_PRODUK_KOPERASI'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $permintaan = DB::transaction(function () use ($data) {
            $permintaan = PurchaseRequest::create([
                'ID_USER_GUDANG' => auth()->id(),
                'NOMOR_PERMINTAAN' => 'PR-'.now()->format('Ymd').'-'.str_pad(PurchaseRequest::whereDate('TANGGAL_PERMINTAAN', today())->count() + 1, 3, '0', STR_PAD_LEFT),
                'TANGGAL_PERMINTAAN' => $data['tanggal'],
                'STATUS' => 'draft',
                'CATATAN' => $data['catatan'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                PurchaseRequestItem::create([
                    'ID_PERMINTAAN' => $permintaan->ID_PERMINTAAN,
                    'ID_PRODUK_KOPERASI' => $item['id_produk'],
                    'JUMLAH_DIMINTA' => $item['jumlah'],
                    'KETERANGAN' => $item['keterangan'] ?? null,
                ]);
            }

            return $permintaan;
        });

        return redirect()->route('permintaan-kebutuhan.show', $permintaan)->with('sukses', "Permintaan {$permintaan->NOMOR_PERMINTAAN} berhasil dibuat.");
    }

    public function show(PurchaseRequest $permintaan)
    {
        $permintaan->load(['gudang', 'items.product.satuan', 'purchaseOrders.finance']);

        return view('permintaan-kebutuhan.show', ['permintaan' => $permintaan]);
    }

    public function submit(PurchaseRequest $permintaan)
    {
        if ($permintaan->STATUS !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Hanya permintaan berstatus draft yang bisa diajukan.']);
        }

        $permintaan->update(['STATUS' => 'diajukan']);

        return redirect()->route('permintaan-kebutuhan.show', $permintaan)->with('sukses', "Permintaan {$permintaan->NOMOR_PERMINTAAN} berhasil diajukan ke Finance.");
    }
}
