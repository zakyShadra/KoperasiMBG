<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>RPT-01 Laporan Persediaan Barang</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 15px; margin: 0 0 4px 0; }
        .meta { font-size: 10px; color: #555; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .num { text-align: right; }
        .center { text-align: center; }
        .low { color: #b91c1c; font-weight: bold; }
        .safe { color: #15803d; }
    </style>
</head>
<body>
    <h1>RPT-01: Laporan Persediaan Barang — Koperasi MBG</h1>
    <div class="meta">
        Dicetak: {{ now()->format('d/m/Y H:i') }} |
        Total Produk: {{ $summary['total_products'] }} |
        Total Unit Stok: {{ number_format($summary['total_stock'], 0, ',', '.') }} |
        Menipis: {{ $summary['low_stock_count'] }}
    </div>

    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th class="num">Stok Saat Ini</th>
                <th class="num">Batas Minimum</th>
                <th class="center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($products as $p)
                @php
                    $stock = (int) ($p->inventory?->current_stock ?? 0);
                    $symbol = $p->baseUnit?->symbol ?? '';
                    $isLow = $p->isLowStock();
                @endphp
                <tr>
                    <td>{{ $p->sku }}</td>
                    <td>{{ $p->name }}</td>
                    <td>{{ $p->category?->name ?? '-' }}</td>
                    <td class="num">{{ number_format($stock, 0, ',', '.') }} {{ $symbol }}</td>
                    <td class="num">{{ number_format($p->min_stock, 0, ',', '.') }} {{ $symbol }}</td>
                    <td class="center {{ $isLow ? 'low' : 'safe' }}">{{ $isLow ? 'Menipis' : 'Aman' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="center">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
