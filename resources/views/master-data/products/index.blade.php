@extends('layouts.koperasi')

@section('title', 'Produk Koperasi')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Produk Koperasi</h1>
            <p class="text-sm text-slate-600">Daftar master produk Koperasi MBG beserta satuan konversi, barcode, dan batas minimum stok.</p>
        </div>
        @if ($canManage)
            <a href="{{ route('products.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
                + Tambah Produk
            </a>
        @endif
    </div>

    <x-table-filter
        :action="route('products.index')"
        search-placeholder="Cari nama produk, SKU, atau barcode..."
    >
        <x-slot:filters>
            <div class="w-full md:w-44">
                <label for="category_id" class="mb-1 block text-xs font-medium text-slate-600">Kategori</label>
                <select
                    id="category_id"
                    name="category_id"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:w-40">
                <label for="stock_status" class="mb-1 block text-xs font-medium text-slate-600">Kondisi Stok</label>
                <select
                    id="stock_status"
                    name="stock_status"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                    <option value="">Semua Stok</option>
                    <option value="low" @selected(request('stock_status') === 'low')>Stok Menipis</option>
                    <option value="safe" @selected(request('stock_status') === 'safe')>Stok Aman</option>
                </select>
            </div>

            <div class="w-full md:w-36">
                <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                <select
                    id="status"
                    name="status"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                    <option value="">Semua</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>
        </x-slot:filters>
    </x-table-filter>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="px-4 py-3">SKU / Barcode</th>
                        <th class="px-4 py-3">Nama Produk</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Satuan &amp; Konversi</th>
                        <th class="px-4 py-3 text-right">Stok</th>
                        <th class="px-4 py-3 text-right">Batas Min</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($products as $product)
                        @php
                            $currentStock = $product->inventory?->current_stock ?? 0;
                            $isLow = $product->isLowStock();
                            $baseSymbol = $product->baseUnit?->symbol ?? '';
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold text-slate-900">{{ $product->sku }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $product->barcode ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('products.show', $product) }}" class="font-medium text-emerald-700 hover:underline">
                                    {{ $product->name }}
                                </a>
                                @if (! $product->is_active)
                                    <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[11px] text-slate-500">Nonaktif</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $product->category?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @foreach ($product->productUnits->sortByDesc('is_base') as $pu)
                                    <div>
                                        @if ($pu->is_base)
                                            <span class="font-semibold text-slate-800">1 {{ $pu->unit?->symbol }}</span> (dasar)
                                        @else
                                            1 {{ $pu->unit?->symbol }} = {{ $pu->conversion_factor }} {{ $baseSymbol }}
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                            <td class="px-4 py-3 text-right">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $isLow ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ number_format($currentStock, 0, ',', '.') }} {{ $baseSymbol }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right text-slate-700">
                                {{ number_format($product->min_stock, 0, ',', '.') }} {{ $baseSymbol }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('products.show', $product) }}"
                                       class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100">
                                        Detail
                                    </a>
                                    @if ($canManage)
                                        <a href="{{ route('products.edit', $product) }}"
                                           class="rounded-md border border-slate-300 px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100">
                                            Edit
                                        </a>
                                        @if ($currentStock > 0)
                                            <button type="button"
                                                    disabled
                                                    title="Tidak dapat dihapus karena masih memiliki stok"
                                                    class="cursor-not-allowed rounded-md border border-slate-200 bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-400">
                                                Hapus
                                            </button>
                                        @else
                                            <form method="POST" action="{{ route('products.destroy', $product) }}"
                                                  onsubmit="return confirm('Yakin ingin menghapus produk {{ addslashes($product->name) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="rounded-md border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-medium text-red-700 transition hover:bg-red-100">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada data produk yang ditemukan.
                            </td>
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
