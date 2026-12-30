<?php

namespace App\Exceptions\Stock;

class InvalidStockMovementException extends StockException
{
    public static function unknownType(string $type): self
    {
        return new self("Jenis pergerakan stok tidak dikenal: {$type}.");
    }

    public static function wrongDirection(string $type, string $direction): self
    {
        return new self("Jenis {$type} tidak dapat dipakai untuk barang {$direction}.");
    }

    public static function reasonRequired(): self
    {
        return new self('Alasan wajib diisi untuk pencatatan ini.');
    }
}
