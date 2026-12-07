@extends('layouts.app', ['title' => 'Detail Penjualan'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">{{ $penjualan->NOMOR_PENJUALAN }}</h1>
            <p class="mt-1 text-sm text-muted">Pembeli {{ $penjualan->NAMA_PEMBELI }} &middot; {{ $penjualan->TANGGAL_PENJUALAN->format('d M Y') }} &middot; dicatat oleh {{ $penjualan->gudang?->NAMA }}</p>
        </div>
        <span class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium capitalize">Status: {{ $penjualan->STATUS }}</span>
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Produk</th>
                    <th class="px-5 py-3">Jumlah</th>
                    <th class="px-5 py-3">Harga Satuan</th>
                    <th class="px-5 py-3">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($penjualan->items as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->product?->NAMA_BARANG }} <span class="text-xs font-normal text-dim">{{ $item->product?->satuan?->SINGKATAN }}</span></td>
                        <td class="px-5 py-3">{{ $item->JUMLAH }}</td>
                        <td class="px-5 py-3">Rp {{ number_format($item->HARGA_SATUAN, 0, ',', '.') }}</td>
                        <td class="px-5 py-3">Rp {{ number_format($item->SUBTOTAL, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t border-white/[0.07] font-bold">
                    <td colspan="3" class="px-5 py-3 text-right">Total</td>
                    <td class="px-5 py-3">Rp {{ number_format($penjualan->TOTAL_HARGA, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if($penjualan->financialTransactions->isNotEmpty())
        <h2 class="mt-6 text-sm font-bold">Uang Masuk yang Sudah Dicatat</h2>
        <div class="mt-2 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                        <th class="px-5 py-3">ID</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Nominal</th>
                        <th class="px-5 py-3">Finance</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($penjualan->financialTransactions as $transaksi)
                        <tr class="border-b border-white/[0.05] last:border-b-0">
                            <td class="px-5 py-3 font-semibold"><a href="{{ route('keuangan.show', $transaksi) }}" class="text-mint hover:underline">TR-{{ $transaksi->ID_TRANSAKSI_KEUANGAN }}</a></td>
                            <td class="px-5 py-3 text-muted">{{ $transaksi->TANGGAL_TRANSAKSI->format('d M Y') }}</td>
                            <td class="px-5 py-3">Rp {{ number_format($transaksi->NOMINAL, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-muted">{{ $transaksi->finance?->NAMA }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="mt-5 flex flex-wrap gap-2">
        @if(auth()->user()->role?->NAMA_ROLE === 'finance')
            <a href="{{ route('keuangan.create', ['jenis' => 'masuk', 'id_penjualan' => $penjualan->ID_PENJUALAN]) }}" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Catat Uang Masuk</a>
        @endif
        <a href="{{ route('stok.riwayat') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Kembali</a>
    </div>
@endsection
