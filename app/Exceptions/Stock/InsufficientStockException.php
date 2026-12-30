<?php

namespace App\Exceptions\Stock;

class InsufficientStockException extends StockException
{
    public function __construct(public readonly int $available, public readonly int $requested)
    {
        parent::__construct("Stok tidak mencukupi: tersedia {$available}, diminta {$requested} (dalam satuan dasar).");
    }
}
