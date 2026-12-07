@extends('layouts.warkop', ['title' => 'Katalog Warkop'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Menu Warkop</h1>
    <p class="mt-1 text-sm text-muted">Pesan langsung dari meja, tanpa perlu login.</p>

    <div class="mt-4 flex flex-wrap gap-2">
        <a href="{{ route('warkop.katalog') }}" class="rounded-full px-4 py-2 text-sm font-medium {{ empty($kategoriAktif) ? 'bg-mint font-semibold text-ink' : 'bg-white/5 hover:bg-white/10' }}">Semua</a>
        @foreach($kategori as $kat)
            <a href="{{ route('warkop.katalog', ['kategori' => $kat->ID_KATEGORI]) }}" class="rounded-full px-4 py-2 text-sm font-medium {{ (string) $kategoriAktif === (string) $kat->ID_KATEGORI ? 'bg-mint font-semibold text-ink' : 'bg-white/5 hover:bg-white/10' }}">{{ $kat->NAMA_KATEGORI }}</a>
        @endforeach
    </div>

    @forelse($produk as $namaKategori => $items)
        <h2 class="mt-8 text-sm font-bold uppercase tracking-wider text-muted">{{ $namaKategori }}</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            @foreach($items as $item)
                <div class="rounded-[14px] border border-white/[0.07] bg-surface p-4">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-semibold">{{ $item->NAMA_MENU }}</p>
                        <p class="shrink-0 font-bold text-mint">Rp {{ number_format($item->HARGA_JUAL, 0, ',', '.') }}</p>
                    </div>
                    <p class="mt-1 text-sm {{ ($item->inventory?->STOK_SAAT_INI ?? 0) > 0 ? 'text-muted' : 'font-semibold text-red-300' }}">{{ ($item->inventory?->STOK_SAAT_INI ?? 0) > 0 ? 'Stok '.$item->inventory->STOK_SAAT_INI : 'Habis' }}</p>
                </div>
            @endforeach
        </div>
    @empty
        <p class="mt-6 text-sm text-muted">Belum ada menu yang tersedia.</p>
    @endforelse

    @if($meja->isNotEmpty())
        <h2 class="mt-10 text-sm font-bold uppercase tracking-wider text-muted">Pesan dari Meja</h2>
        <p class="mt-1 text-sm text-muted">Duduk di meja, buka tautan meja, lalu pesan langsung.</p>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach($meja as $m)
                <a href="{{ route('warkop.meja', $m->KODE_QR) }}" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Meja {{ $m->NOMOR_MEJA }}</a>
            @endforeach
        </div>
    @endif
@endsection
