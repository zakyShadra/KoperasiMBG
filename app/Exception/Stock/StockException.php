<?php

namespace App\Exceptions\Stock;

use RuntimeException;

/** Dasar semua kesalahan aturan stok; pesannya aman ditampilkan ke pengguna. */
class StockException extends RuntimeException {}
