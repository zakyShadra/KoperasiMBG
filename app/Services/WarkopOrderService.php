<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Payment;
use App\Models\User;
use App\Models\WarkopInventory;
use App\Models\WarkopOrder;
use App\Models\WarkopOrderItem;
use App\Models\WarkopProduct;
use App\Models\WarkopStockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarkopOrderService
{
    public static function create(array $input, ?int $userId = null): WarkopOrder
    {
        $order = DB::transaction(function () use ($input, $userId) {
            $total = 0;
            $items = [];

            foreach ($input['items'] as $item) {
                $produk = WarkopProduct::findOrFail($item['id_produk']);
                $inventory = WarkopInventory::lockForUpdate()->find($produk->ID_PRODUK_WARKOP);
                $stok = $inventory?->STOK_SAAT_INI ?? 0;

                if ($stok < $item['jumlah']) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$produk->NAMA_MENU} tidak cukup (tersisa {$stok}, diminta {$item['jumlah']}).",
                    ]);
                }

                $subtotal = $item['jumlah'] * $produk->HARGA_JUAL;
                $total += $subtotal;
                $items[] = ['produk' => $produk, 'jumlah' => $item['jumlah'], 'harga' => $produk->HARGA_JUAL, 'subtotal' => $subtotal, 'stok_sebelum' => $stok];
            }

            $order = WarkopOrder::create([
                'ID_MEJA' => $input['id_meja'] ?? null,
                'ID_USER_BARISTA' => $userId,
                'NOMOR_PESANAN' => 'WO-'.now()->format('Ymd').'-'.str_pad(WarkopOrder::whereDate('TANGGAL_PESANAN', today())->count() + 1, 3, '0', STR_PAD_LEFT),
                'NAMA_PELANGGAN' => $input['nama_pelanggan'] ?: null,
                'SUMBER_PESANAN' => $input['sumber'],
                'STATUS' => 'baru',
                'TOTAL_HARGA' => $total,
                'TANGGAL_PESANAN' => now(),
            ]);

            foreach ($items as $item) {
                $sesudah = $item['stok_sebelum'] - $item['jumlah'];

                WarkopInventory::where('ID_PRODUK_WARKOP', $item['produk']->ID_PRODUK_WARKOP)
                    ->update(['STOK_SAAT_INI' => $sesudah, 'TERAKHIR_DIPERBARUI' => now()]);

                WarkopOrderItem::create([
                    'ID_PESANAN' => $order->ID_PESANAN,
                    'ID_PRODUK_WARKOP' => $item['produk']->ID_PRODUK_WARKOP,
                    'JUMLAH' => $item['jumlah'],
                    'HARGA_SATUAN' => $item['harga'],
                    'SUBTOTAL' => $item['subtotal'],
                ]);

                WarkopStockMovement::create([
                    'ID_PRODUK_WARKOP' => $item['produk']->ID_PRODUK_WARKOP,
                    'ID_USER' => $userId,
                    'JENIS_PERGERAKAN' => 'keluar',
                    'JUMLAH' => $item['jumlah'],
                    'STOK_SEBELUM' => $item['stok_sebelum'],
                    'STOK_SESUDAH' => $sesudah,
                    'SUMBER' => 'warkop_order',
                    'REFERENSI_ID' => $order->ID_PESANAN,
                    'TANGGAL' => now(),
                ]);
            }

            if (! empty($input['metode_pembayaran'])) {
                Payment::create([
                    'ID_PESANAN' => $order->ID_PESANAN,
                    'METODE_PEMBAYARAN' => $input['metode_pembayaran'],
                    'JUMLAH_BAYAR' => $total,
                    'STATUS' => 'lunas',
                    'TANGGAL_BAYAR' => now(),
                ]);
            }

            return $order;
        });

        foreach ($input['items'] as $item) {
            StockService::checkLowWarkop(WarkopProduct::find($item['id_produk']));
        }

        if ($input['sumber'] === 'dine-in') {
            self::notifyBarista($order);
        }

        return $order;
    }

    private static function notifyBarista(WarkopOrder $order): void
    {
        $userIds = User::whereHas('role', fn ($query) => $query->where('NAMA_ROLE', 'barista'))->pluck('ID_USER');

        foreach ($userIds as $userId) {
            Notification::create([
                'ID_USER' => $userId,
                'JENIS_NOTIFIKASI' => 'pesanan_baru',
                'JUDUL' => "Pesanan dine-in baru {$order->NOMOR_PESANAN}",
                'PESAN' => "Pesanan {$order->NOMOR_PESANAN} dari {$order->NAMA_PELANGGAN} (Meja {$order->table?->NOMOR_MEJA}) total Rp ".number_format($order->TOTAL_HARGA, 0, ',', '.').'.',
                'STATUS_BACA' => 0,
                'TANGGAL' => now(),
            ]);
        }
    }
}
