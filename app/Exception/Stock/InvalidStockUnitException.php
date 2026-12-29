<?php

namespace App\Exceptions\Stock;

class InvalidStockUnitException extends StockException
{
    public static function notOwnedByProduct(): self
    {
        return new self('Satuan yang dipilih bukan satuan milik barang ini.');
    }
}
