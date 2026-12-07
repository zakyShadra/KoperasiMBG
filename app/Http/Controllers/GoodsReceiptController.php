<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Notification;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoodsReceiptController extends Controller
{
    public function create(PurchaseOrder $pengajuan)
    {
        if (! in_array($pengajuan->STATUS, ['disetujui', 'dalam pemenuhan'], true)) {
            return redirect()->route('pengajuan-pembelian.show', $pengajuan)->withErrors(['status' => 'Penerimaan barang hanya bisa untuk pengajuan yang sudah disetujui.']);
        }

        $pengajuan->load(['items.product.satuan']);

        return view('penerimaan-barang.form', [
            'pengajuan' => $pengajuan,
            'produk' => KoperasiProduct::orderBy('NAMA_BARANG')->get(),
        ]);
    }

    public function store(Request $request, PurchaseOrder $pengajuan)
    {
        if (! in_array($pengajuan->STATUS, ['disetujui', 'dalam pemenuhan'], true)) {
            throw ValidationException::withMessages(['status' => 'Penerimaan barang hanya bisa untuk pengajuan yang sudah disetujui.']);
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.barcode' => ['nullable', 'string', 'max:50'],
            'items.*.id_produk' => ['nullable', 'exists:KOPERASI_PRODUCT,ID_PRODUK_KOPERASI'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $dipesan = $pengajuan->items()->pluck('JUMLAH_DIPESAN', 'ID_PRODUK_KOPERASI');
        $rows = [];

        foreach ($data['items'] as $item) {
            $produk = ! empty($item['barcode'])
                ? KoperasiProduct::where('BARCODE', $item['barcode'])->first()
                : KoperasiProduct::find($item['id_produk'] ?? null);

            if (! $produk) {
                throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan. Isi barcode yang benar atau pilih produk dari daftar.']);
            }

            if (! $dipesan->has($produk->ID_PRODUK_KOPERASI)) {
                throw ValidationException::withMessages(['items' => "Produk {$produk->NAMA_BARANG} tidak ada di pengajuan ini."]);
            }

            if (isset($rows[$produk->ID_PRODUK_KOPERASI])) {
                throw ValidationException::withMessages(['items' => "Produk {$produk->NAMA_BARANG} hanya boleh satu baris."]);
            }

            $sisa = $dipesan[$produk->ID_PRODUK_KOPERASI] - $pengajuan->jumlahDiterima($produk->ID_PRODUK_KOPERASI);

            if ($item['jumlah'] > $sisa) {
                throw ValidationException::withMessages(['items' => "Jumlah diterima {$produk->NAMA_BARANG} melebihi sisa {$sisa}."]);
            }

            $rows[$produk->ID_PRODUK_KOPERASI] = $item['jumlah'];
        }

        $penerimaan = DB::transaction(function () use ($data, $pengajuan, $rows) {
            $penerimaan = GoodsReceipt::create([
                'ID_PENGAJUAN' => $pengajuan->ID_PENGAJUAN,
                'ID_USER_GUDANG' => auth()->id(),
                'NOMOR_PENERIMAAN' => 'GR-'.now()->format('Ymd').'-'.str_pad(GoodsReceipt::whereDate('TANGGAL_TERIMA', today())->count() + 1, 3, '0', STR_PAD_LEFT),
                'TANGGAL_TERIMA' => $data['tanggal'],
                'CATATAN' => $data['catatan'] ?? null,
            ]);

            foreach ($rows as $idProduk => $jumlah) {
                GoodsReceiptItem::create([
                    'ID_PENERIMAAN' => $penerimaan->ID_PENERIMAAN,
                    'ID_PRODUK_KOPERASI' => $idProduk,
                    'JUMLAH_DITERIMA' => $jumlah,
                ]);

                $inventory = KoperasiInventory::lockForUpdate()->find($idProduk);
                $sebelum = $inventory?->STOK_SAAT_INI ?? 0;
                $sesudah = $sebelum + $jumlah;

                KoperasiInventory::updateOrCreate(
                    ['ID_PRODUK_KOPERASI' => $idProduk],
                    ['STOK_SAAT_INI' => $sesudah, 'STOK_MINIMUM' => $inventory?->STOK_MINIMUM ?? 0, 'TERAKHIR_DIPERBARUI' => now()],
                );

                KoperasiStockMovement::create([
                    'ID_PRODUK_KOPERASI' => $idProduk,
                    'ID_USER' => auth()->id(),
                    'JENIS_PERGERAKAN' => 'masuk',
                    'JUMLAH' => $jumlah,
                    'STOK_SEBELUM' => $sebelum,
                    'STOK_SESUDAH' => $sesudah,
                    'SUMBER' => 'goods_receipt',
                    'REFERENSI_ID' => $penerimaan->ID_PENERIMAAN,
                    'TANGGAL' => $data['tanggal'],
                ]);
            }

            $selesai = true;

            foreach ($pengajuan->items as $item) {
                if ($pengajuan->jumlahDiterima($item->ID_PRODUK_KOPERASI) < $item->JUMLAH_DIPESAN) {
                    $selesai = false;
                    break;
                }
            }

            $pengajuan->update(['STATUS' => $selesai ? 'selesai' : 'dalam pemenuhan']);

            if ($selesai && $pengajuan->ID_PERMINTAAN) {
                $pengajuan->request()->update(['STATUS' => 'selesai']);
            }

            return $penerimaan;
        });

        foreach (array_keys($rows) as $idProduk) {
            StockService::checkLowKoperasi(KoperasiProduct::find($idProduk));
        }

        foreach (User::whereHas('role', fn ($query) => $query->where('NAMA_ROLE', 'manager'))->pluck('ID_USER') as $userId) {
            Notification::create([
                'ID_USER' => $userId,
                'JENIS_NOTIFIKASI' => 'penerimaan_barang',
                'JUDUL' => "Penerimaan {$penerimaan->NOMOR_PENERIMAAN} dicatat",
                'PESAN' => "Penerimaan barang {$penerimaan->NOMOR_PENERIMAAN} dari pengajuan {$pengajuan->NOMOR_PENGAJUAN} sudah dicatat Gudang.",
                'STATUS_BACA' => 0,
                'TANGGAL' => now(),
            ]);
        }

        return redirect()->route('pengajuan-pembelian.show', $pengajuan)->with('sukses', "Penerimaan {$penerimaan->NOMOR_PENERIMAAN} berhasil dicatat.");
    }
}
