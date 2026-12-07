<?php

namespace App\Http\Controllers;

use App\Models\KoperasiInventory;
use App\Models\KoperasiProduct;
use App\Models\KoperasiStockMovement;
use App\Models\Notification;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StocktakeController extends Controller
{
    public function index(Request $request)
    {
        $opname = Stocktake::with('gudang')
            ->when($request->status, fn ($query) => $query->where('STATUS', $request->status))
            ->orderByDesc('TANGGAL_OPNAME')
            ->orderByDesc('ID_OPNAME')
            ->paginate(15)
            ->withQueryString();

        return view('stock-opname.index', [
            'opname' => $opname,
            'status' => $request->status,
        ]);
    }

    public function create()
    {
        return view('stock-opname.form', [
            'opname' => null,
            'produk' => KoperasiProduct::with('inventory')->orderBy('NAMA_BARANG')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_produk' => ['required', 'distinct', 'exists:KOPERASI_PRODUCT,ID_PRODUK_KOPERASI'],
            'items.*.stok_fisik' => ['required', 'integer', 'min:0'],
        ]);

        $opname = DB::transaction(function () use ($data) {
            $opname = Stocktake::create([
                'ID_USER_GUDANG' => auth()->id(),
                'NOMOR_OPNAME' => 'OP-'.now()->format('Ymd').'-'.str_pad(Stocktake::whereDate('TANGGAL_OPNAME', today())->count() + 1, 3, '0', STR_PAD_LEFT),
                'TANGGAL_OPNAME' => $data['tanggal'],
                'STATUS' => 'draft',
            ]);

            $this->simpanItems($opname->ID_OPNAME, $data['items']);

            return $opname;
        });

        return redirect()->route('stock-opname.show', $opname)->with('sukses', "Opname {$opname->NOMOR_OPNAME} berhasil dibuat.");
    }

    public function show(Stocktake $opname)
    {
        $opname->load(['gudang', 'finance', 'items.product.satuan']);

        return view('stock-opname.show', ['opname' => $opname]);
    }

    public function edit(Stocktake $opname)
    {
        $this->pastikanDraft($opname);

        $opname->load('items');

        return view('stock-opname.form', [
            'opname' => $opname,
            'produk' => KoperasiProduct::with('inventory')->orderBy('NAMA_BARANG')->get(),
        ]);
    }

    public function update(Request $request, Stocktake $opname)
    {
        $this->pastikanDraft($opname);

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_produk' => ['required', 'distinct', 'exists:KOPERASI_PRODUCT,ID_PRODUK_KOPERASI'],
            'items.*.stok_fisik' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $opname) {
            $opname->update(['TANGGAL_OPNAME' => $data['tanggal']]);

            StocktakeItem::where('ID_OPNAME', $opname->ID_OPNAME)->delete();

            $this->simpanItems($opname->ID_OPNAME, $data['items']);
        });

        return redirect()->route('stock-opname.show', $opname)->with('sukses', "Opname {$opname->NOMOR_OPNAME} berhasil diubah.");
    }

    public function destroy(Stocktake $opname)
    {
        $this->pastikanDraft($opname);

        StocktakeItem::where('ID_OPNAME', $opname->ID_OPNAME)->delete();
        $opname->delete();

        return redirect()->route('stock-opname.index')->with('sukses', "Opname {$opname->NOMOR_OPNAME} berhasil dihapus.");
    }

    public function submit(Stocktake $opname)
    {
        if ($opname->STATUS !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Hanya opname berstatus draft yang bisa diserahkan.']);
        }

        $opname->update(['STATUS' => 'diserahkan']);

        $userIds = User::whereHas('role', fn ($query) => $query->whereIn('NAMA_ROLE', ['finance', 'manager']))->pluck('ID_USER');

        foreach ($userIds as $userId) {
            Notification::create([
                'ID_USER' => $userId,
                'JENIS_NOTIFIKASI' => 'stocktake_diserahkan',
                'JUDUL' => "Opname {$opname->NOMOR_OPNAME} menunggu verifikasi",
                'PESAN' => "Stock opname {$opname->NOMOR_OPNAME} dari Gudang menunggu verifikasi Finance.",
                'STATUS_BACA' => 0,
                'TANGGAL' => now(),
            ]);
        }

        return redirect()->route('stock-opname.show', $opname)->with('sukses', "Opname {$opname->NOMOR_OPNAME} berhasil diserahkan ke Finance.");
    }

    public function verify()
    {
        $opname = Stocktake::with(['gudang', 'items'])
            ->where('STATUS', 'diserahkan')
            ->orderByDesc('TANGGAL_OPNAME')
            ->orderByDesc('ID_OPNAME')
            ->paginate(15);

        return view('verifikasi-opname.index', ['opname' => $opname]);
    }

    public function decide(Request $request, Stocktake $opname)
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:verifikasi,kembalikan'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($opname->STATUS !== 'diserahkan') {
            throw ValidationException::withMessages(['status' => 'Opname ini sudah diverifikasi atau dikembalikan.']);
        }

        if ($data['keputusan'] === 'kembalikan' && empty($data['catatan'])) {
            throw ValidationException::withMessages(['catatan' => 'Catatan Finance wajib diisi saat mengembalikan opname.']);
        }

        $diverifikasi = $data['keputusan'] === 'verifikasi';

        DB::transaction(function () use ($data, $opname, $diverifikasi) {
            if ($diverifikasi) {
                foreach ($opname->items as $item) {
                    if ($item->SELISIH === 0) {
                        continue;
                    }

                    $inventory = KoperasiInventory::lockForUpdate()->find($item->ID_PRODUK_KOPERASI);
                    $sebelum = $inventory?->STOK_SAAT_INI ?? 0;

                    KoperasiInventory::updateOrCreate(
                        ['ID_PRODUK_KOPERASI' => $item->ID_PRODUK_KOPERASI],
                        ['STOK_SAAT_INI' => $item->STOK_FISIK, 'STOK_MINIMUM' => $inventory?->STOK_MINIMUM ?? 0, 'TERAKHIR_DIPERBARUI' => now()],
                    );

                    KoperasiStockMovement::create([
                        'ID_PRODUK_KOPERASI' => $item->ID_PRODUK_KOPERASI,
                        'ID_USER' => auth()->id(),
                        'JENIS_PERGERAKAN' => 'opname',
                        'JUMLAH' => $item->SELISIH,
                        'STOK_SEBELUM' => $sebelum,
                        'STOK_SESUDAH' => $item->STOK_FISIK,
                        'SUMBER' => 'stocktake',
                        'REFERENSI_ID' => $opname->ID_OPNAME,
                        'TANGGAL' => now(),
                    ]);
                }
            }

            $opname->update([
                'STATUS' => $diverifikasi ? 'diverifikasi' : 'dikembalikan',
                'ID_USER_FINANCE' => auth()->id(),
                'TANGGAL_VERIFIKASI' => today(),
                'CATATAN_FINANCE' => $data['catatan'] ?? null,
            ]);
        });

        if ($diverifikasi) {
            foreach ($opname->items as $item) {
                StockService::checkLowKoperasi(KoperasiProduct::find($item->ID_PRODUK_KOPERASI));
            }
        }

        $notifikasi = [
            'JENIS_NOTIFIKASI' => $diverifikasi ? 'stocktake_diverifikasi' : 'stocktake_dikembalikan',
            'JUDUL' => "Opname {$opname->NOMOR_OPNAME} ".($diverifikasi ? 'diverifikasi' : 'dikembalikan'),
            'PESAN' => $diverifikasi
                ? "Stock opname {$opname->NOMOR_OPNAME} sudah diverifikasi Finance, stok disesuaikan ke hasil fisik."
                : "Stock opname {$opname->NOMOR_OPNAME} dikembalikan Finance. Catatan: ".($data['catatan'] ?? '-').' Buat opname baru untuk mengirim ulang.',
            'STATUS_BACA' => 0,
            'TANGGAL' => now(),
        ];

        Notification::create(['ID_USER' => $opname->ID_USER_GUDANG] + $notifikasi);

        foreach (User::whereHas('role', fn ($query) => $query->where('NAMA_ROLE', 'manager'))->pluck('ID_USER') as $userId) {
            Notification::create(['ID_USER' => $userId] + $notifikasi);
        }

        return redirect()->route('stock-opname.show', $opname)->with('sukses', "Opname {$opname->NOMOR_OPNAME} berhasil ".($diverifikasi ? 'diverifikasi.' : 'dikembalikan.'));
    }

    private function pastikanDraft(Stocktake $opname): void
    {
        if ($opname->STATUS !== 'draft') {
            throw ValidationException::withMessages(['status' => 'Opname yang sudah diserahkan tidak bisa diubah atau dihapus.']);
        }
    }

    private function simpanItems(int $idOpname, array $items): void
    {
        foreach ($items as $item) {
            $sistem = KoperasiInventory::find($item['id_produk'])?->STOK_SAAT_INI ?? 0;
            $fisik = $item['stok_fisik'];

            StocktakeItem::create([
                'ID_OPNAME' => $idOpname,
                'ID_PRODUK_KOPERASI' => $item['id_produk'],
                'STOK_SISTEM' => $sistem,
                'STOK_FISIK' => $fisik,
                'SELISIH' => $fisik - $sistem,
            ]);
        }
    }
}
