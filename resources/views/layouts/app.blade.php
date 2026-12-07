<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Dashboard' }} - Koperasi MBG</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ink text-paper font-sans antialiased">
<div class="flex min-h-screen">
    <aside class="fixed inset-y-0 left-0 flex w-[232px] flex-col border-r border-white/[0.07] bg-surface/80 backdrop-blur-xl">
        <div class="flex items-center gap-3 px-5 pt-6 pb-5">
            <div class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-mint text-sm font-bold text-ink">KM</div>
            <div>
                <p class="text-sm font-bold leading-tight">Koperasi MBG</p>
                <p class="text-[11px] text-muted">Warkop &amp; Koperasi</p>
            </div>
        </div>

        <nav class="flex-1 space-y-1 px-3">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10"/></svg>
                Beranda
            </a>
            @if(in_array(auth()->user()?->role?->NAMA_ROLE, ['gudang', 'manager', 'direktur', 'finance'], true))
                <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-dim">Master Data</p>
                <a href="{{ route('kategori.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('kategori.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Kategori</a>
                <a href="{{ route('satuan.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('satuan.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Satuan</a>
                <a href="{{ route('produk-koperasi.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('produk-koperasi.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Produk Koperasi</a>
                <a href="{{ route('produk-warkop.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('produk-warkop.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Produk Warkop</a>
                <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-dim">Stok</p>
                @if(auth()->user()?->role?->NAMA_ROLE === 'gudang')
                    <a href="{{ route('stok.masuk.create') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('stok.masuk.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Barang Masuk</a>
                    <a href="{{ route('stok.jual.create') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('stok.jual.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Penjualan MBG</a>
                @endif
                <a href="{{ route('stok.riwayat') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('stok.riwayat') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Riwayat Stok</a>
                <a href="{{ route('stock-opname.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('stock-opname.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Stock Opname</a>
                @if(auth()->user()?->role?->NAMA_ROLE === 'finance')
                    <a href="{{ route('verifikasi-opname.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('verifikasi-opname.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Verifikasi Opname</a>
                @endif
                <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-dim">Pembelian</p>
                <a href="{{ route('permintaan-kebutuhan.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('permintaan-kebutuhan.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Permintaan Kebutuhan</a>
                <a href="{{ route('pengajuan-pembelian.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('pengajuan-pembelian.index', 'pengajuan-pembelian.show', 'pengajuan-pembelian.create') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Pengajuan Pembelian</a>
                @if(auth()->user()?->role?->NAMA_ROLE === 'manager')
                    <a href="{{ route('pengajuan-pembelian.approval') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('pengajuan-pembelian.approval') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Persetujuan Pembelian</a>
                @endif
                @if(in_array(auth()->user()?->role?->NAMA_ROLE, ['finance', 'manager', 'direktur'], true))
                    <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-dim">Keuangan</p>
                    <a href="{{ route('keuangan.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('keuangan.*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Transaksi Keuangan</a>
                @endif
                <p class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-dim">Laporan</p>
                <a href="{{ route('laporan.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('laporan.index') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Semua Laporan</a>
                @if(in_array(auth()->user()?->role?->NAMA_ROLE, ['direktur', 'manager', 'gudang'], true))
                    <a href="{{ route('laporan.persediaan') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('laporan.persediaan*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Laporan Persediaan</a>
                @endif
                @if(in_array(auth()->user()?->role?->NAMA_ROLE, ['direktur', 'manager', 'finance'], true))
                    <a href="{{ route('laporan.pergerakan') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('laporan.pergerakan*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Laporan Pergerakan</a>
                    <a href="{{ route('laporan.keuangan') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('laporan.keuangan*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Laporan Keuangan</a>
                @endif
                <a href="{{ route('laporan.opname') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('laporan.opname*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Laporan Opname</a>
            @endif
            <a href="{{ route('notifikasi.index') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('notifikasi.index') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">Notifikasi</a>
            @if(in_array(auth()->user()?->role?->NAMA_ROLE, ['barista', 'manager', 'direktur'], true))
                <a href="{{ route('barista.pesanan') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('barista.pesanan*') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5h11M9 12h11M9 19h11M4 5h.01M4 12h.01M4 19h.01"/></svg>
                    Pesanan
                </a>
                <a href="{{ route('barista.meja') }}" class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-sm font-medium {{ request()->routeIs('barista.meja') ? 'bg-white text-ink' : 'text-muted hover:bg-white/5 hover:text-paper' }}">
                    Daftar Meja
                </a>
            @endif
        </nav>

        <div class="p-3">
            <div class="flex items-center gap-3 rounded-[14px] border border-white/[0.07] bg-surface2 p-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-mint text-sm font-bold text-ink">{{ strtoupper(substr(auth()->user()->NAMA ?? '?', 0, 1)) }}</div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold">{{ auth()->user()->NAMA }}</p>
                    <p class="text-[11px] capitalize text-muted">{{ auth()->user()->role?->NAMA_ROLE }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" title="Keluar" class="rounded-lg p-2 text-muted hover:bg-white/5 hover:text-paper">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col pl-[232px]">
        <header class="sticky top-0 z-10 flex items-center gap-4 border-b border-white/[0.07] bg-ink/85 px-8 py-4 backdrop-blur-xl">
            <p class="text-sm text-muted">Beranda <span class="mx-1 text-dim">/</span> <span class="font-semibold text-paper">{{ $title ?? 'Dashboard' }}</span></p>
            <div class="mx-auto hidden w-full max-w-md md:block">
                <input type="search" placeholder="Cari..." class="w-full rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm text-paper placeholder:text-dim focus:border-mint/50 focus:outline-none">
            </div>
            <div class="ml-auto flex items-center gap-3 md:ml-0">
                <a href="{{ route('notifikasi.index') }}" title="Notifikasi" class="relative rounded-full border border-white/[0.07] bg-surface p-2.5 text-muted hover:text-paper">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if(($notifikasiBelumDibaca ?? 0) > 0)
                        <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-mint px-1 text-[10px] font-bold text-ink">{{ $notifikasiBelumDibaca }}</span>
                    @endif
                </a>
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-mint text-sm font-bold text-ink">{{ strtoupper(substr(auth()->user()->NAMA ?? '?', 0, 1)) }}</div>
            </div>
        </header>

        <main class="flex-1 px-8 py-6">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
