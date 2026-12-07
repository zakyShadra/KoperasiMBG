<?php

namespace App\Http\Controllers;

use App\Models\KoperasiProduct;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $pengajuan = PurchaseOrder::with(['finance', 'request'])
            ->when($request->status, fn ($query) => $query->where('STATUS', $request->status))
            ->orderByDesc('TANGGAL_PENGAJUAN')
            ->orderByDesc('ID_PENGAJUAN')
            ->paginate(15)
            ->withQueryString();

        return view('pengajuan-pembelian.index', [
            'pengajuan' => $pengajuan,
            'status' => $request->status,
        ]);
    }

    public function create(Request $request)
    {
        $permintaan = $request->permintaan
            ? PurchaseRequest::with('items.product')->findOrFail($request->permintaan)
            : null;

        if ($permintaan && $permintaan->STATUS !== 'diajukan') {
            return redirect()->route('pengajuan-pembelian.create')->withErrors(['permintaan' => 'Permintaan sudah tidak berstatus diajukan.']);
        }

        return view('pengajuan-pembelian.form', [
            'produk' => KoperasiProduct::orderBy('NAMA_BARANG')->get(),
            'daftarPermintaan' => PurchaseRequest::where('STATUS', 'diajukan')->orderByDesc('TANGGAL_PERMINTAAN')->get(),
            'permintaan' => $permintaan,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_permintaan' => ['nullable', 'exists:PURCHASE_REQUEST,ID_PERMINTAAN'],
            'tanggal' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_produk' => ['required', 'distinct', 'exists:KOPERASI_PRODUCT,ID_PRODUK_KOPERASI'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga' => ['required', 'numeric', 'min:0'],
        ]);

        $permintaan = ($data['id_permintaan'] ?? null) ? PurchaseRequest::findOrFail($data['id_permintaan']) : null;

        if ($permintaan && $permintaan->STATUS !== 'diajukan') {
            throw ValidationException::withMessages(['id_permintaan' => 'Permintaan sudah tidak berstatus diajukan.']);
        }

        $pengajuan = DB::transaction(function () use ($data, $permintaan) {
            $pengajuan = PurchaseOrder::create([
                'ID_PERMINTAAN' => $permintaan?->ID_PERMINTAAN,
                'ID_USER_FINANCE' => auth()->id(),
                'NOMOR_PENGAJUAN' => 'PO-'.now()->format('Ymd').'-'.str_pad(PurchaseOrder::whereDate('TANGGAL_PENGAJUAN', today())->count() + 1, 3, '0', STR_PAD_LEFT),
                'TANGGAL_PENGAJUAN' => $data['tanggal'],
                'STATUS' => 'draft',
            ]);

            foreach ($data['items'] as $item) {
                PurchaseOrderItem::create([
                    'ID_PENGAJUAN' => $pengajuan->ID_PENGAJUAN,
                    'ID_PRODUK_KOPERASI' => $item['id_produk'],
                    'JUMLAH_DIPESAN' => $item['jumlah'],
                    'HARGA_SATUAN' => $item['harga'],
                    'SUBTOTAL' => $item['jumlah'] * $item['harga'],
                ]);
            }

            $permintaan?->update(['STATUS' => 'diproses']);

            return $pengajuan;
        });

        return redirect()->route('pengajuan-pembelian.show', $pengajuan)->with('sukses', "Pengajuan {$pengajuan->NOMOR_PENGAJUAN} berhasil dibuat.");
    }

    public function show(PurchaseOrder $pengajuan)
    {
        $pengajuan->load(['finance', 'manager', 'request.gudang', 'items.product.satuan', 'goodsReceipts.items.product', 'goodsReceipts.gudang']);

        return view('pengajuan-pembelian.show', ['pengajuan' => $pengajuan]);
    }

    public function submit(PurchaseOrder $pengajuan)
    {
        if ($pengajuan->STATUS !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Hanya pengajuan berstatus draft yang bisa disubmit.']);
        }

        $pengajuan->update(['STATUS' => 'menunggu persetujuan']);

        $managerIds = User::whereHas('role', fn ($query) => $query->where('NAMA_ROLE', 'manager'))->pluck('ID_USER');

        foreach ($managerIds as $userId) {
            Notification::create([
                'ID_USER' => $userId,
                'JENIS_NOTIFIKASI' => 'pengajuan_pembelian',
                'JUDUL' => "Pengajuan {$pengajuan->NOMOR_PENGAJUAN} menunggu persetujuan",
                'PESAN' => "Pengajuan pembelian {$pengajuan->NOMOR_PENGAJUAN} dari Finance menunggu keputusan Anda.",
                'STATUS_BACA' => 0,
                'TANGGAL' => now(),
            ]);
        }

        return redirect()->route('pengajuan-pembelian.show', $pengajuan)->with('sukses', "Pengajuan {$pengajuan->NOMOR_PENGAJUAN} berhasil disubmit dan menunggu persetujuan Manager.");
    }

    public function approval()
    {
        $pengajuan = PurchaseOrder::with(['finance', 'request', 'items'])
            ->where('STATUS', 'menunggu persetujuan')
            ->orderByDesc('TANGGAL_PENGAJUAN')
            ->orderByDesc('ID_PENGAJUAN')
            ->paginate(15);

        return view('pengajuan-pembelian.approval', ['pengajuan' => $pengajuan]);
    }

    public function decide(Request $request, PurchaseOrder $pengajuan)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:setuju,tolak'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($pengajuan->STATUS !== 'menunggu persetujuan') {
            throw ValidationException::withMessages(['status' => 'Pengajuan ini sudah diputuskan.']);
        }

        $disetujui = $data['keputusan'] === 'setuju';

        $pengajuan->update([
            'STATUS' => $disetujui ? 'disetujui' : 'ditolak',
            'ID_USER_MANAGER' => auth()->id(),
            'TANGGAL_KEPUTUSAN' => today(),
            'CATATAN_KEPUTUSAN' => $data['catatan'] ?? null,
        ]);

        $penerima = collect([$pengajuan->ID_USER_FINANCE]);

        if ($disetujui) {
            $penerima = $penerima->merge($pengajuan->ID_PERMINTAAN
                ? [$pengajuan->request->ID_USER_GUDANG]
                : User::whereHas('role', fn ($query) => $query->where('NAMA_ROLE', 'gudang'))->pluck('ID_USER'));
        }

        foreach ($penerima->unique() as $userId) {
            Notification::create([
                'ID_USER' => $userId,
                'JENIS_NOTIFIKASI' => 'keputusan_pembelian',
                'JUDUL' => "Pengajuan {$pengajuan->NOMOR_PENGAJUAN} ".($disetujui ? 'disetujui' : 'ditolak'),
                'PESAN' => "Pengajuan pembelian {$pengajuan->NOMOR_PENGAJUAN} ".($disetujui ? 'disetujui' : 'ditolak').' oleh Manager.',
                'STATUS_BACA' => 0,
                'TANGGAL' => now(),
            ]);
        }

        return redirect()->route('pengajuan-pembelian.show', $pengajuan)->with('sukses', "Pengajuan {$pengajuan->NOMOR_PENGAJUAN} berhasil ".($disetujui ? 'disetujui' : 'ditolak').'.');
    }
}
