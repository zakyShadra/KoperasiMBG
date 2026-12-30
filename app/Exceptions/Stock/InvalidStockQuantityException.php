<?php

namespace App\Exceptions\Stock;

class InvalidStockQuantityException extends StockException
{
    public static function notPositive(): self
    {
        return new self('Jumlah harus berupa bilangan bulat lebih dari 0.');
    }

    public static function tooLarge(): self
    {
        return new self('Jumlah terlalu besar untuk disimpan.');
    }
}
