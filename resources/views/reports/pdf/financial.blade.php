<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>RPT-03 Laporan Keuangan</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        h1 { font-size: 15px; margin: 0 0 4px 0; }
        .meta { font-size: 10px; color: #555; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; font-weight: bold; }
        .num { text-align: right; }
        .center { text-align: center; }
    </style>
</head>
<body>
    <h1>RPT-03: Laporan Keuangan — Koperasi MBG</h1>
    <div class="meta">
        Dicetak: {{ now()->format('d/m/Y H:i') }} |
        Uang Masuk: Rp{{ number_format($summary['total_in'], 0, ',', '.') }} |
        Uang Keluar: Rp{{ number_format($summary['total_out'], 0, ',', '.') }} |
        Selisih Bersih: Rp{{ number_format($summary['net_balance'], 0, ',', '.') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Jenis</th>
                <th class="num">Nominal (Rp)</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $row)
                <tr>
                    <td>{{ $row->transaction_date ?? $row->created_at ?? '-' }}</td>
                    <td>{{ $row->type ?? '-' }}</td>
                    <td class="num">Rp{{ number_format((float) ($row->amount ?? 0), 0, ',', '.') }}</td>
                    <td>{{ $row->description ?? $row->notes ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="center">Tidak ada data transaksi keuangan.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
