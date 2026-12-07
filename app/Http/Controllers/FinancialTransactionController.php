<?php

namespace App\Http\Controllers;

use App\Models\FinancialTransaction;
use App\Models\KoperasiSale;
use App\Models\PurchaseOrder;
use App\Services\ReportExport;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FinancialTransactionController extends Controller
{
    public function index(Request $request)
    {
        $transaksi = $this->filtered($request)
            ->orderByDesc('TANGGAL_TRANSAKSI')
            ->orderByDesc('ID_TRANSAKSI_KEUANGAN')
            ->paginate(15)
            ->withQueryString();

        return view('keuangan.index', [
            'transaksi' => $transaksi,
            'filter' => $request->only(['jenis', 'dari', 'sampai']),
        ]);
    }

    public function create(Request $request)
    {
        $jenis = in_array($request->jenis, ['masuk', 'keluar'], true) ? $request->jenis : null;
        $sale = $request->id_penjualan ? KoperasiSale::findOrFail($request->id_penjualan) : null;
        $order = $request->id_pengajuan ? PurchaseOrder::findOrFail($request->id_pengajuan) : null;

        return view('keuangan.form', [
            'jenis' => $jenis,
            'sale' => $sale,
            'order' => $order,
            'daftarPenjualan' => KoperasiSale::orderByDesc('TANGGAL_PENJUALAN')->orderByDesc('ID_PENJUALAN')->limit(100)->get(),
            'daftarPengajuan' => PurchaseOrder::orderByDesc('TANGGAL_PENGAJUAN')->orderByDesc('ID_PENGAJUAN')->limit(100)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis_transaksi' => ['required', 'in:masuk,keluar'],
            'tanggal_transaksi' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'id_penjualan' => ['nullable', 'exists:KOPERASI_SALE,ID_PENJUALAN'],
            'id_pengajuan' => ['nullable', 'exists:PURCHASE_ORDER,ID_PENGAJUAN'],
        ]);

        if (($data['id_penjualan'] ?? null) && ($data['id_pengajuan'] ?? null)) {
            throw ValidationException::withMessages(['id_pengajuan' => 'Satu transaksi hanya boleh merujuk satu referensi: penjualan atau pengajuan, bukan keduanya.']);
        }

        $transaksi = FinancialTransaction::create([
            'ID_USER_FINANCE' => auth()->id(),
            'ID_PENJUALAN' => $data['id_penjualan'] ?? null,
            'ID_PENGAJUAN' => $data['id_pengajuan'] ?? null,
            'JENIS_TRANSAKSI' => $data['jenis_transaksi'],
            'TANGGAL_TRANSAKSI' => $data['tanggal_transaksi'],
            'NOMINAL' => $data['nominal'],
            'KETERANGAN' => $data['keterangan'] ?? null,
        ]);

        return redirect()->route('keuangan.show', $transaksi)->with('sukses', 'Transaksi keuangan berhasil dicatat.');
    }

    public function show(FinancialTransaction $transaksi)
    {
        $transaksi->load(['finance', 'sale', 'order']);

        return view('keuangan.show', ['transaksi' => $transaksi]);
    }

    public function laporan(Request $request)
    {
        $query = $this->filtered($request);
        $totalMasuk = (clone $query)->where('JENIS_TRANSAKSI', 'masuk')->sum('NOMINAL');
        $totalKeluar = (clone $query)->where('JENIS_TRANSAKSI', 'keluar')->sum('NOMINAL');

        $transaksi = $query
            ->orderByDesc('TANGGAL_TRANSAKSI')
            ->orderByDesc('ID_TRANSAKSI_KEUANGAN')
            ->paginate(15)
            ->withQueryString();

        return view('laporan.keuangan', [
            'transaksi' => $transaksi,
            'totalMasuk' => $totalMasuk,
            'totalKeluar' => $totalKeluar,
            'selisih' => $totalMasuk - $totalKeluar,
            'filter' => $request->only(['jenis', 'dari', 'sampai']),
        ]);
    }

    public function ekspor(Request $request)
    {
        $rows = $this->filtered($request)
            ->orderByDesc('TANGGAL_TRANSAKSI')
            ->orderByDesc('ID_TRANSAKSI_KEUANGAN')
            ->get()
            ->map(fn ($item) => [
                'TR-'.$item->ID_TRANSAKSI_KEUANGAN,
                $item->TANGGAL_TRANSAKSI->format('Y-m-d'),
                $item->JENIS_TRANSAKSI,
                (float) $item->NOMINAL,
                $item->KETERANGAN ?? '-',
                $item->sale?->NOMOR_PENJUALAN ?? $item->order?->NOMOR_PENGAJUAN ?? '-',
                $item->finance?->NAMA ?? '-',
            ])->all();

        return ReportExport::unduh($request, 'laporan-keuangan', 'Laporan Keuangan',
            ['ID', 'Tanggal', 'Jenis', 'Nominal', 'Keterangan', 'Referensi', 'Finance'], $rows);
    }

    private function filtered(Request $request)
    {
        return FinancialTransaction::with(['finance', 'sale', 'order'])
            ->when($request->jenis, fn ($query) => $query->where('JENIS_TRANSAKSI', $request->jenis))
            ->when($request->dari, fn ($query) => $query->whereDate('TANGGAL_TRANSAKSI', '>=', $request->dari))
            ->when($request->sampai, fn ($query) => $query->whereDate('TANGGAL_TRANSAKSI', '<=', $request->sampai));
    }
}
