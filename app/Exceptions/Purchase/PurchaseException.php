<?php

namespace App\Exceptions\Purchase;

use RuntimeException;

/** Dasar semua kesalahan alur pembelian; pesannya aman ditampilkan ke pengguna. */
class PurchaseException extends RuntimeException
{
    public static function invalidStatus(string $current, string $action): self
    {
        return new self("Tidak dapat melakukan {$action} karena status saat ini adalah {$current}.");
    }

    public static function alreadyRejected(): self
    {
        return new self('Pengajuan pembelian yang sudah ditolak tidak dapat diubah atau ditindaklanjuti.');
    }

    public static function emptyItems(): self
    {
        return new self('Daftar barang tidak boleh kosong.');
    }

    public static function overReceived(string $productName, int $remaining, int $requested): self
    {
        return new self("Jumlah penerimaan {$productName} melebihi sisa pesanan: sisa {$remaining}, diinput {$requested}.");
    }
}
