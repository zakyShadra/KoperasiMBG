@extends('layouts.app', ['title' => 'Laporan Keuangan'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Laporan Keuangan</h1>
    <p class="mt-1 text-sm text-muted">Ringkasan uang masuk dan keluar koperasi.</p>

    <div class="mt-5 grid gap-3 sm:grid-cols-3">
        <div class="rounded-[14px] border border-white/[0.07] bg-surface p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Total Masuk</p>
            <p class="mt-1 text-xl font-bold text-mint">Rp {{ number_format($totalMasuk, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-[14px] border border-white/[0.07] bg-surface p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Total Keluar</p>
            <p class="mt-1 text-xl font-bold text-amber2">Rp {{ number_format($totalKeluar, 0, ',', '.') }}</p>
        </div>
        <div class="rounded-[14px] border border-white/[0.07] bg-surface p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Selisih Bersih</p>
            <p class="mt-1 text-xl font-bold">Rp {{ number_format($selisih, 0, ',', '.') }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('laporan.keuangan') }}" class="mt-5 flex flex-wrap gap-2">
        <select name="jenis" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua jenis</option>
            <option value="masuk" @selected(($filter['jenis'] ?? '') === 'masuk')>Masuk</option>
            <option value="keluar" @selected(($filter['jenis'] ?? '') === 'keluar')>Keluar</option>
        </select>
        <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
        <span class="self-center text-sm text-muted">s.d.</span>
        <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
        <button type="submit" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Filter</button>
    </form>

    <div class="mt-3 flex gap-2">
        <a href="{{ route('laporan.keuangan.ekspor', array_merge($filter, ['format' => 'pdf'])) }}" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Unduh PDF</a>
        <a href="{{ route('laporan.keuangan.ekspor', array_merge($filter, ['format' => 'csv'])) }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-semibold hover:bg-white/10">Unduh CSV (Excel)</a>
    </div>

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">ID</th>
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">Jenis</th>
                    <th class="px-5 py-3">Nominal</th>
                    <th class="px-5 py-3">Keterangan</th>
                    <th class="px-5 py-3">Referensi</th>
                    <th class="px-5 py-3">Finance</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transaksi as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">TR-{{ $item->ID_TRANSAKSI_KEUANGAN }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->TANGGAL_TRANSAKSI->format('d M Y') }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item->JENIS_TRANSAKSI === 'masuk' ? 'bg-mint/10 text-mint' : 'bg-amber2/10 text-amber2' }}">{{ $item->JENIS_TRANSAKSI }}</span>
                        </td>
                        <td class="px-5 py-3">Rp {{ number_format($item->NOMINAL, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->KETERANGAN ?? '-' }}</td>
                        <td class="px-5 py-3 text-muted">
                            @if($item->sale)
                                <a href="{{ route('stok.penjualan.show', $item->sale) }}" class="text-mint hover:underline">{{ $item->sale->NOMOR_PENJUALAN }}</a>
                            @elseif($item->order)
                                <a href="{{ route('pengajuan-pembelian.show', $item->order) }}" class="text-mint hover:underline">{{ $item->order->NOMOR_PENGAJUAN }}</a>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-5 py-3 text-muted">{{ $item->finance?->NAMA }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-muted">Belum ada transaksi pada rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transaksi->links() }}</div>
@endsection
