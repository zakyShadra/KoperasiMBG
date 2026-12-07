@extends('layouts.app', ['title' => 'Detail Transaksi Keuangan'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">TR-{{ $transaksi->ID_TRANSAKSI_KEUANGAN }}</h1>
            <p class="mt-1 text-sm text-muted">Dicatat oleh {{ $transaksi->finance?->NAMA }} pada {{ $transaksi->TANGGAL_TRANSAKSI->format('d M Y') }}</p>
        </div>
        <span class="rounded-full px-3 py-1.5 text-xs font-medium capitalize {{ $transaksi->JENIS_TRANSAKSI === 'masuk' ? 'bg-mint/10 text-mint' : 'bg-amber2/10 text-amber2' }}">Uang {{ $transaksi->JENIS_TRANSAKSI }}</span>
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif

    <div class="mt-5 max-w-xl overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <tbody>
                <tr class="border-b border-white/[0.05]">
                    <td class="px-5 py-3 text-muted">Nominal</td>
                    <td class="px-5 py-3 font-bold">Rp {{ number_format($transaksi->NOMINAL, 0, ',', '.') }}</td>
                </tr>
                <tr class="border-b border-white/[0.05]">
                    <td class="px-5 py-3 text-muted">Tanggal</td>
                    <td class="px-5 py-3">{{ $transaksi->TANGGAL_TRANSAKSI->format('d M Y') }}</td>
                </tr>
                <tr class="border-b border-white/[0.05]">
                    <td class="px-5 py-3 text-muted">Keterangan</td>
                    <td class="px-5 py-3">{{ $transaksi->KETERANGAN ?? '-' }}</td>
                </tr>
                <tr class="border-b border-white/[0.05]">
                    <td class="px-5 py-3 text-muted">Penjualan MBG</td>
                    <td class="px-5 py-3">
                        @if($transaksi->sale)
                            <a href="{{ route('stok.penjualan.show', $transaksi->sale) }}" class="text-mint hover:underline">{{ $transaksi->sale->NOMOR_PENJUALAN }}</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="px-5 py-3 text-muted">Pengajuan Pembelian</td>
                    <td class="px-5 py-3">
                        @if($transaksi->order)
                            <a href="{{ route('pengajuan-pembelian.show', $transaksi->order) }}" class="text-mint hover:underline">{{ $transaksi->order->NOMOR_PENGAJUAN }}</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mt-5 flex flex-wrap gap-2">
        <a href="{{ route('keuangan.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Kembali</a>
    </div>
@endsection
