@extends('layouts.app', ['title' => 'Detail Permintaan'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">{{ $permintaan->NOMOR_PERMINTAAN }}</h1>
            <p class="mt-1 text-sm text-muted">Dibuat oleh {{ $permintaan->gudang?->NAMA }} pada {{ $permintaan->TANGGAL_PERMINTAAN->format('d M Y') }}</p>
        </div>
        <span class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium capitalize">Status: {{ $permintaan->STATUS }}</span>
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    @if($permintaan->CATATAN)
        <p class="mt-4 text-sm text-muted">Catatan: {{ $permintaan->CATATAN }}</p>
    @endif

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Produk</th>
                    <th class="px-5 py-3">Jumlah Diminta</th>
                    <th class="px-5 py-3">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($permintaan->items as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->product?->NAMA_BARANG }} <span class="text-xs font-normal text-dim">{{ $item->product?->satuan?->SINGKATAN }}</span></td>
                        <td class="px-5 py-3">{{ $item->JUMLAH_DIMINTA }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->KETERANGAN ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($permintaan->purchaseOrders->isNotEmpty())
        <h2 class="mt-6 text-sm font-bold">Pengajuan Pembelian Terkait</h2>
        <div class="mt-2 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                        <th class="px-5 py-3">Nomor</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($permintaan->purchaseOrders as $pengajuan)
                        <tr class="border-b border-white/[0.05] last:border-b-0">
                            <td class="px-5 py-3 font-semibold">{{ $pengajuan->NOMOR_PENGAJUAN }}</td>
                            <td class="px-5 py-3 text-muted">{{ $pengajuan->TANGGAL_PENGAJUAN->format('d M Y') }}</td>
                            <td class="px-5 py-3"><span class="rounded-full bg-white/5 px-3 py-1 text-xs font-medium capitalize">{{ $pengajuan->STATUS }}</span></td>
                            <td class="px-5 py-3 text-right"><a href="{{ route('pengajuan-pembelian.show', $pengajuan) }}" class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium hover:bg-white/10">Lihat</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="mt-5 flex gap-2">
        @if($permintaan->STATUS === 'draft' && auth()->user()->role?->NAMA_ROLE === 'gudang')
            <form method="POST" action="{{ route('permintaan-kebutuhan.submit', $permintaan) }}">
                @csrf
                <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Ajukan ke Finance</button>
            </form>
        @endif
        @if($permintaan->STATUS === 'diajukan' && auth()->user()->role?->NAMA_ROLE === 'finance')
            <a href="{{ route('pengajuan-pembelian.create', ['permintaan' => $permintaan->ID_PERMINTAAN]) }}" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Buat Pengajuan Pembelian</a>
        @endif
        <a href="{{ route('permintaan-kebutuhan.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Kembali</a>
    </div>
@endsection
