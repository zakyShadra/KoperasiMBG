@extends('layouts.koperasi')

@section('title', $product->name)

@section('content')
    @php
        $currentStock = $product->inventory?->current_stock ?? 0;
        $baseSymbol = $product->baseUnit?->symbol ?? '';
        $isLow = $product->isLowStock();
    @endphp

    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('products.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">
                &larr; Kembali ke Daftar Produk
            </a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">{{ $product->name }}</h1>
            <p class="text-sm text-slate-600">SKU: <span class="font-mono font-medium">{{ $product->sku }}</span></p>
        </div>
        @if ($canManage)
            <a href="{{ route('products.edit', $product) }}"
               class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
                Edit Produk
            </a>
        @endif
    </div>

    <div class="grid gap-6 md:grid-cols-3">
        <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs md:col-span-2">
            <h2 class="text-base font-semibold text-slate-900">Informasi Produk</h2>
            <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs text-slate-500">Kategori</dt>
                    <dd class="font-medium text-slate-800">{{ $product->category?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Satuan Dasar</dt>
                    <dd class="font-medium text-slate-800">{{ $product->baseUnit?->name }} ({{ $baseSymbol }})</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Barcode</dt>
                    <dd class="font-mono font-medium text-slate-800">{{ $product->barcode ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Status</dt>
                    <dd>
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs text-slate-500">Deskripsi</dt>
                    <dd class="text-slate-700">{{ $product->description ?: '-' }}</dd>
                </div>
            </dl>
        </div>

        <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Ringkasan Stok</h2>
            <div>
                <p class="text-xs text-slate-500">Stok Saat Ini (Satuan Terkecil)</p>
                <p class="mt-1 text-2xl font-bold {{ $isLow ? 'text-red-600' : 'text-emerald-700' }}">
                    {{ number_format($currentStock, 0, ',', '.') }} {{ $baseSymbol }}
                </p>
                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $isLow ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                    {{ $isLow ? 'Stok Menipis' : 'Stok Aman' }}
                </span>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <p class="text-xs font-medium text-slate-600">Batas Minimum Stok (BR-10)</p>
                @if ($canUpdateMinStock)
                    <form method="POST" action="{{ route('products.min-stock.update', $product) }}" class="mt-2 flex items-start gap-2">
                        @csrf
                        @method('PATCH')
                        <div class="flex-1">
                            <input
                                type="number"
                                name="min_stock"
                                min="0"
                                value="{{ old('min_stock', $product->min_stock) }}"
                                required
                                class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                            >
                            @error('min_stock')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit"
                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-medium text-white transition hover:bg-emerald-700">
                            Simpan
                        </button>
                    </form>
                @else
                    <p class="mt-1 text-lg font-semibold text-slate-800">
                        {{ number_format($product->min_stock, 0, ',', '.') }} {{ $baseSymbol }}
                    </p>
                    <p class="mt-1 text-xs text-slate-500">Hanya Gudang dan Manager yang dapat mengubah batas minimum.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">Satuan Konversi &amp; Harga per Satuan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="px-5 py-3">Satuan</th>
                        <th class="px-5 py-3">Konversi ke Satuan Dasar</th>
                        <th class="px-5 py-3 text-right">Harga Beli</th>
                        <th class="px-5 py-3 text-right">Harga Jual</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($product->productUnits->sortByDesc('is_base') as $pu)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                {{ $pu->unit?->name }} ({{ $pu->unit?->symbol }})
                                @if ($pu->is_base)
                                    <span class="ml-1 rounded bg-emerald-50 px-2 py-0.5 text-xs text-emerald-700">Dasar</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-700">
                                1 {{ $pu->unit?->symbol }} = {{ $pu->conversion_factor }} {{ $baseSymbol }}
                            </td>
                            <td class="px-5 py-3 text-right text-slate-700">
                                {{ $pu->purchase_price !== null ? 'Rp' . number_format((float) $pu->purchase_price, 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-5 py-3 text-right text-slate-700">
                                {{ $pu->selling_price !== null ? 'Rp' . number_format((float) $pu->selling_price, 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
