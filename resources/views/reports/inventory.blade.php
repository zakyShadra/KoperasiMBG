@extends('layouts.koperasi')

@section('title', 'RPT-01 Laporan Persediaan Barang')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('reports.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">&larr; Pusat Laporan</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">RPT-01: Laporan Persediaan Barang</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.inventory.pdf', request()->query()) }}"
               class="rounded-lg bg-red-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-red-700">
                Ekspor PDF
            </a>
            <a href="{{ route('reports.inventory.excel', request()->query()) }}"
               class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                Ekspor Excel (.xlsx)
            </a>
        </div>
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs text-slate-500">Total Produk</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($summary['total_products'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs text-slate-500">Total Unit Stok</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($summary['total_stock'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50/40 p-4">
            <p class="text-xs text-red-700">Stok Menipis</p>
            <p class="mt-1 text-xl font-bold text-red-700">{{ number_format($summary['low_stock_count'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
            <p class="text-xs text-emerald-700">Stok Aman</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">{{ number_format($summary['safe_stock_count'], 0, ',', '.') }}</p>
        </div>
    </div>

    <x-table-filter :action="route('reports.inventory')" search-placeholder="Cari SKU, nama produk, atau barcode...">
        <x-slot:filters>
            <div class="w-full md:w-44">
                <label for="category_id" class="mb-1 block text-xs font-medium text-slate-600">Kategori</label>
                <select id="category_id" name="category_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="w-full md:w-40">
                <label for="stock_status" class="mb-1 block text-xs font-medium text-slate-600">Status Stok</label>
                <select id="stock_status" name="stock_status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    <option value="low" @selected(request('stock_status') === 'low')>Stok Menipis</option>
                    <option value="safe" @selected(request('stock_status') === 'safe')>Stok Aman</option>
                </select>
            </div>
        </x-slot:filters>
    </x-table-filter>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="px-4 py-3">SKU</th>
                        <th class="px-4 py-3">Nama Produk</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3 text-right">Stok Saat Ini</th>
                        <th class="px-4 py-3 text-right">Batas Minimum</th>
                        <th class="px-4 py-3 text-center">Indikator</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($products as $product)
                        @php
                            $stock = (int) ($product->inventory?->current_stock ?? 0);
                            $symbol = $product->baseUnit?->symbol ?? '';
                            $isLow = $product->isLowStock();
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $product->sku }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $product->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $product->category?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-slate-900">{{ number_format($stock, 0, ',', '.') }} {{ $symbol }}</td>
                            <td class="px-4 py-3 text-right text-slate-700">{{ number_format($product->min_stock, 0, ',', '.') }} {{ $symbol }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $isLow ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $isLow ? 'Menipis' : 'Aman' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada data persediaan sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-4">
            <x-table-pagination :paginator="$products" />
        </div>
    </div>
@endsection
