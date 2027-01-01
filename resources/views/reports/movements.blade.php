@extends('layouts.koperasi')

@section('title', 'RPT-02 Laporan Barang Masuk & Keluar')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('reports.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">&larr; Pusat Laporan</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">RPT-02: Laporan Barang Masuk &amp; Keluar</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.movements.pdf', request()->query()) }}"
               class="rounded-lg bg-red-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-red-700">
                Ekspor PDF
            </a>
            <a href="{{ route('reports.movements.excel', request()->query()) }}"
               class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                Ekspor Excel (.xlsx)
            </a>
        </div>
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs text-slate-500">Total Pergerakan</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($summary['total_transactions'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
            <p class="text-xs text-emerald-700">Total Masuk (Satuan Dasar)</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">+{{ number_format($summary['total_in'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50/40 p-4">
            <p class="text-xs text-red-700">Total Keluar (Satuan Dasar)</p>
            <p class="mt-1 text-xl font-bold text-red-700">-{{ number_format($summary['total_out'], 0, ',', '.') }}</p>
        </div>
    </div>

    <x-table-filter :action="route('reports.movements')" search-placeholder="Cari produk atau keterangan...">
        <x-slot:filters>
            <div class="w-full md:w-36">
                <label for="date_from" class="mb-1 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            </div>
            <div class="w-full md:w-36">
                <label for="date_to" class="mb-1 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            </div>
            <div class="w-full md:w-44">
                <label for="type" class="mb-1 block text-xs font-medium text-slate-600">Jenis Transaksi</label>
                <select id="type" name="type" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                    <option value="">Semua Jenis</option>
                    @foreach ($types as $key => $label)
                        <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-full md:w-44">
                <label for="product_id" class="mb-1 block text-xs font-medium text-slate-600">Produk</label>
                <select id="product_id" name="product_id" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                    <option value="">Semua Produk</option>
                    @foreach ($products as $product)
                        <option value="{{ $product->id }}" @selected((string) request('product_id') === (string) $product->id)>{{ $product->name }}</option>
                    @endforeach
                </select>
            </div>
        </x-slot:filters>
    </x-table-filter>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3 text-right">Perubahan</th>
                        <th class="px-4 py-3 text-right">Stok Akhir</th>
                        <th class="px-4 py-3">Pencatat</th>
                        <th class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($movements as $m)
                        @php $symbol = $m->product?->baseUnit?->symbol ?? ''; @endphp
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $m->moved_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $m->product?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $m->typeLabel() }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $m->base_quantity >= 0 ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $m->base_quantity > 0 ? '+' . $m->base_quantity : $m->base_quantity }} {{ $symbol }}
                            </td>
                            <td class="px-4 py-3 text-right text-slate-700">{{ $m->stock_after }} {{ $symbol }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $m->creator?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $m->reason ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada riwayat pergerakan stok sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-4">
            <x-table-pagination :paginator="$movements" />
        </div>
    </div>
@endsection
