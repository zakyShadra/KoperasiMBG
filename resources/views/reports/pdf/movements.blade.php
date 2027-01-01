<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>RPT-02 Laporan Barang Masuk dan Keluar</title>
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
    <h1>RPT-02: Laporan Barang Masuk &amp; Keluar — Koperasi MBG</h1>
    <div class="meta">
        Dicetak: {{ now()->format('d/m/Y H:i') }} |
        Total Transaksi: {{ $summary['total_transactions'] }} |
        Masuk: +{{ number_format($summary['total_in'], 0, ',', '.') }} |
        Keluar: -{{ number_format($summary['total_out'], 0, ',', '.') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>SKU</th>
                <th>Produk</th>
                <th>Jenis Transaksi</th>
                <th class="num">Perubahan</th>
                <th class="num">Stok Akhir</th>
                <th>Pencatat</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $m)
                @php $symbol = $m->product?->baseUnit?->symbol ?? ''; @endphp
                <tr>
                    <td>{{ $m->moved_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $m->product?->sku ?? '-' }}</td>
                    <td>{{ $m->product?->name ?? '-' }}</td>
                    <td>{{ $m->typeLabel() }}</td>
                    <td class="num">{{ $m->base_quantity > 0 ? '+' . $m->base_quantity : $m->base_quantity }} {{ $symbol }}</td>
                    <td class="num">{{ $m->stock_after }} {{ $symbol }}</td>
                    <td>{{ $m->creator?->name ?? '-' }}</td>
                    <td>{{ $m->reason ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="center">Tidak ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
