@extends('layouts.app', ['title' => 'Laporan'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Laporan</h1>
    <p class="mt-1 text-sm text-muted">Daftar laporan koperasi dan warkop.</p>

    <div class="mt-5 grid gap-3 sm:grid-cols-2">
        @if(in_array($role, ['direktur', 'manager', 'gudang'], true))
            <a href="{{ route('laporan.persediaan') }}" class="rounded-[14px] border border-white/[0.07] bg-surface p-5 hover:border-mint/40">
                <p class="text-xs font-semibold uppercase tracking-wider text-mint">RPT-01</p>
                <p class="mt-1 text-base font-bold">Laporan Persediaan Barang</p>
                <p class="mt-1 text-sm text-muted">Stok koperasi dan warkop saat ini, batas minimum, dan penanda stok menipis.</p>
                <p class="mt-3 text-sm font-semibold text-mint">Buka laporan</p>
            </a>
        @endif
        @if(in_array($role, ['direktur', 'manager', 'finance'], true))
            <a href="{{ route('laporan.pergerakan') }}" class="rounded-[14px] border border-white/[0.07] bg-surface p-5 hover:border-mint/40">
                <p class="text-xs font-semibold uppercase tracking-wider text-mint">RPT-02</p>
                <p class="mt-1 text-base font-bold">Laporan Barang Masuk dan Keluar</p>
                <p class="mt-1 text-sm text-muted">Riwayat pergerakan stok koperasi dan warkop, termasuk penjualan.</p>
                <p class="mt-3 text-sm font-semibold text-mint">Buka laporan</p>
            </a>
            <a href="{{ route('laporan.keuangan') }}" class="rounded-[14px] border border-white/[0.07] bg-surface p-5 hover:border-mint/40">
                <p class="text-xs font-semibold uppercase tracking-wider text-mint">RPT-03</p>
                <p class="mt-1 text-base font-bold">Laporan Keuangan</p>
                <p class="mt-1 text-sm text-muted">Uang masuk, uang keluar, dan selisih bersih koperasi.</p>
                <p class="mt-3 text-sm font-semibold text-mint">Buka laporan</p>
            </a>
        @endif
        <a href="{{ route('laporan.opname') }}" class="rounded-[14px] border border-white/[0.07] bg-surface p-5 hover:border-mint/40">
            <p class="text-xs font-semibold uppercase tracking-wider text-mint">RPT-04</p>
            <p class="mt-1 text-base font-bold">Laporan Stock Opname</p>
            <p class="mt-1 text-sm text-muted">Hasil opname, selisih stok sistem dan fisik, serta status verifikasi.</p>
            <p class="mt-3 text-sm font-semibold text-mint">Buka laporan</p>
        </a>
    </div>
@endsection
