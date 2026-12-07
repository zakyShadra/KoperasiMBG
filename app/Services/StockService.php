<?php

namespace App\Services;

use App\Models\KoperasiProduct;
use App\Models\Notification;
use App\Models\User;
use App\Models\WarkopProduct;

class StockService
{
    public static function checkLowKoperasi(KoperasiProduct $product): void
    {
        $inventory = $product->inventory;

        if (! $inventory || $inventory->STOK_SAAT_INI > $inventory->STOK_MINIMUM) {
            return;
        }

        self::notify('Koperasi', $product->NAMA_BARANG, $inventory->STOK_SAAT_INI, $inventory->STOK_MINIMUM);
    }

    public static function checkLowWarkop(WarkopProduct $product): void
    {
        $inventory = $product->inventory;

        if (! $inventory || $inventory->STOK_SAAT_INI > $inventory->STOK_MINIMUM) {
            return;
        }

        self::notify('Warkop', $product->NAMA_MENU, $inventory->STOK_SAAT_INI, $inventory->STOK_MINIMUM);
    }

    private static function notify(string $asal, string $nama, int $stok, int $minimum): void
    {
        $sudahAda = Notification::where('JENIS_NOTIFIKASI', 'stok_menipis')
            ->where('STATUS_BACA', 0)
            ->where('PESAN', 'like', '%'.$nama.'%')
            ->exists();

        if ($sudahAda) {
            return;
        }

        $userIds = User::whereHas('role', fn ($query) => $query->whereIn('NAMA_ROLE', ['finance', 'manager', 'gudang']))
            ->pluck('ID_USER');

        foreach ($userIds as $userId) {
            Notification::create([
                'ID_USER' => $userId,
                'JENIS_NOTIFIKASI' => 'stok_menipis',
                'JUDUL' => "Stok {$nama} menipis",
                'PESAN' => "Stok {$asal} {$nama} tersisa {$stok} (minimum {$minimum}).",
                'STATUS_BACA' => 0,
                'TANGGAL' => now(),
            ]);
        }
    }
}
