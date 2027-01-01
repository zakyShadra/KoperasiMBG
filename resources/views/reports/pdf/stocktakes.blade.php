<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>RPT-04 Laporan Stock Opname</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        h1 { font-size: 15px; margin: 0 0 4px 0; }
        .meta { font-size: 10px; color: #555; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .num { text-align: right; }
        .center { text-align: center; }
    </style>
</head>
<body>
    <h1>RPT-04: Laporan Stock Opname — Koperasi MBG</h1>
    <div class="meta">
        Dicetak: {{ now()->format('d/m/Y H:i') }} |
        Total Baris: {{ $summary['total_items'] }} |
        Berselisih: {{ $summary['discrepancy_count'] }} |
        Surplus: +{{ $summary['total_surplus'] }} |
        Kekurangan: -{{ $summary['total_shortage'] }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Kode Opname</th>
                <th>Tanggal</th>
                <th>SKU</th>
                <th>Produk</th>
                <th class="num">Stok Sistem</th>
                <th class="num">Stok Fisik</th>
                <th class="num">Selisih</th>
                <th>Status</th>
                <th>Verifikator</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                @php $symbol = $item->product?->baseUnit?->symbol ?? ''; @endphp
                <tr>
                    <td>{{ $item->stocktake?->code ?? '-' }}</td>
                    <td>{{ $item->stocktake?->opname_date?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $item->product?->sku ?? '-' }}</td>
                    <td>{{ $item->product?->name ?? '-' }}</td>
                    <td class="num">{{ $item->system_stock }} {{ $symbol }}</td>
                    <td class="num">{{ $item->physical_stock }} {{ $symbol }}</td>
                    <td class="num">{{ $item->difference > 0 ? '+' . $item->difference : $item->difference }} {{ $symbol }}</td>
                    <td>{{ $item->stocktake?->statusLabel() ?? '-' }}</td>
                    <td>{{ $item->stocktake?->verifier?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="center">Tidak ada data stock opname.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
