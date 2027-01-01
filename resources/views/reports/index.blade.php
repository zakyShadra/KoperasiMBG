@extends('layouts.koperasi')

@section('title', 'Pusat Laporan')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Laporan Operasional Koperasi MBG</h1>
        <p class="text-sm text-slate-600">Pilih laporan sesuai kewenangan role. Semua laporan mendukung filter dan ekspor PDF &amp; Excel.</p>
    </div>

    <div class="grid gap-5 md:grid-cols-2">
        @if ($access['inventory'])
            <a href="{{ route('reports.inventory') }}"
               class="group rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-emerald-300 hover:shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="rounded bg-emerald-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-emerald-700">RPT-01</span>
                    <span class="text-xs text-slate-400 group-hover:text-emerald-600">Buka &rarr;</span>
                </div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Laporan Persediaan Barang</h2>
                <p class="mt-1 text-sm text-slate-600">Rekap stok saat ini, batas minimum, dan indikator stok menipis seluruh produk Koperasi.</p>
            </a>
        @endif

        @if ($access['movements'])
            <a href="{{ route('reports.movements') }}"
               class="group rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-emerald-300 hover:shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="rounded bg-sky-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-sky-700">RPT-02</span>
                    <span class="text-xs text-slate-400 group-hover:text-emerald-600">Buka &rarr;</span>
                </div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Laporan Barang Masuk &amp; Keluar</h2>
                <p class="mt-1 text-sm text-slate-600">Riwayat penerimaan pembelian, barang keluar/penjualan MBG, dan penyesuaian stok berdasarkan rentang tanggal.</p>
            </a>
        @endif

        @if ($access['financial'])
            <a href="{{ route('reports.financial') }}"
               class="group rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-emerald-300 hover:shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="rounded bg-amber-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-amber-700">RPT-03</span>
                    <span class="text-xs text-slate-400 group-hover:text-emerald-600">Buka &rarr;</span>
                </div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Laporan Keuangan</h2>
                <p class="mt-1 text-sm text-slate-600">Ringkasan uang masuk penjualan MBG dan uang keluar pembelian barang Koperasi.</p>
            </a>
        @endif

        @if ($access['stocktakes'])
            <a href="{{ route('reports.stocktakes') }}"
               class="group rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-emerald-300 hover:shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="rounded bg-indigo-50 px-2.5 py-0.5 font-mono text-xs font-semibold text-indigo-700">RPT-04</span>
                    <span class="text-xs text-slate-400 group-hover:text-emerald-600">Buka &rarr;</span>
                </div>
                <h2 class="mt-3 text-lg font-semibold text-slate-900">Laporan Stock Opname</h2>
                <p class="mt-1 text-sm text-slate-600">Rekap stok sistem, stok fisik, selisih, dan status verifikasi stock opname per periode.</p>
            </a>
        @endif
    </div>
@endsection
