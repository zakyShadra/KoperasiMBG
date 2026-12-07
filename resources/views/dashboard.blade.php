@extends('layouts.app', ['title' => 'Dashboard'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Dashboard</h1>
    <p class="mt-1 text-sm text-muted">Selamat datang, {{ auth()->user()->NAMA }}. Ringkasan aktivitas koperasi hari ini.</p>

    @if($pengingatOpname ?? false)
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-[10px] border border-amber-400/30 bg-amber-400/10 px-4 py-3 text-sm text-amber-200">
            <p>Hari ini Jumat dan belum ada stock opname yang diserahkan minggu ini. Yuk, buat dan serahkan stock opname minggu ini.</p>
            <a href="{{ route('stock-opname.create') }}" class="rounded-full bg-mint px-4 py-2 text-xs font-semibold text-ink">Buat Opname</a>
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-[14px] border border-white/[0.07] bg-surface p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Produk Koperasi</p>
            <p class="mt-2 text-[28px] font-bold leading-none">{{ $totalProdukKoperasi }}</p>
            <p class="mt-2 text-xs text-dim">Total produk terdaftar</p>
        </div>
        <div class="rounded-[14px] border border-white/[0.07] bg-surface p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Menu Warkop</p>
            <p class="mt-2 text-[28px] font-bold leading-none">{{ $totalProdukWarkop }}</p>
            <p class="mt-2 text-xs text-dim">Total menu terdaftar</p>
        </div>
        <div class="rounded-[14px] border border-white/[0.07] bg-surface p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Pesanan Hari Ini</p>
            <p class="mt-2 text-[28px] font-bold leading-none text-mint">{{ $pesananHariIni }}</p>
            <p class="mt-2 text-xs text-dim">Pesanan warkop hari ini</p>
        </div>
        <div class="rounded-[14px] border border-white/[0.07] bg-surface p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted">Notifikasi Belum Dibaca</p>
            <p class="mt-2 text-[28px] font-bold leading-none text-amber2">{{ $notifikasiBelumDibaca }}</p>
            <p class="mt-2 text-xs text-dim">Menunggu dibaca</p>
        </div>
    </div>

    <div class="mt-6 rounded-[14px] border border-white/[0.07] bg-surface p-5">
        <h2 class="text-base font-bold">Notifikasi Terbaru</h2>
        @forelse($notifikasi as $item)
            <div class="mt-4 flex items-start justify-between gap-4 border-t border-white/[0.07] pt-4 first:mt-2 first:border-t-0 first:pt-2">
                <div class="min-w-0">
                    <p class="text-sm font-semibold">{{ $item->JUDUL }}</p>
                    @if($item->PESAN)
                        <p class="mt-0.5 text-sm text-muted">{{ $item->PESAN }}</p>
                    @endif
                    <p class="mt-1 text-xs text-dim">{{ $item->TANGGAL->format('d M Y H:i') }}</p>
                </div>
                @if(! $item->STATUS_BACA)
                    <form method="POST" action="{{ route('notifikasi.baca', $item) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ink">Tandai dibaca</button>
                    </form>
                @else
                    <span class="shrink-0 rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium text-muted">Sudah dibaca</span>
                @endif
            </div>
        @empty
            <p class="mt-3 text-sm text-muted">Belum ada notifikasi.</p>
        @endforelse
    </div>
@endsection
