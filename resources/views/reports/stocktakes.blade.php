@extends('layouts.koperasi')

@section('title', 'RPT-04 Laporan Stock Opname')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('reports.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">&larr; Pusat Laporan</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">RPT-04: Laporan Stock Opname</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.stocktakes.pdf', request()->query()) }}"
               class="rounded-lg bg-red-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-red-700">
                Ekspor PDF
            </a>
            <a href="{{ route('reports.stocktakes.excel', request()->query()) }}"
               class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                Ekspor Excel (.xlsx)
            </a>
        </div>
    </div>

    <div class="mb-5 grid gap-4 sm:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs text-slate-500">Total Baris Opname</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($summary['total_items'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-4">
            <p class="text-xs text-amber-700">Item Berselisih</p>
            <p class="mt-1 text-xl font-bold text-amber-700">{{ number_format($summary['discrepancy_count'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
            <p class="text-xs text-emerald-700">Total Surplus</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">+{{ number_format($summary['total_surplus'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50/40 p-4">
            <p class="text-xs text-red-700">Total Kekurangan</p>
            <p class="mt-1 text-xl font-bold text-red-700">-{{ number_format($summary['total_shortage'], 0, ',', '.') }}</p>
        </div>
    </div>

    <x-table-filter :action="route('reports.stocktakes')" search-placeholder="Cari kode opname atau produk...">
        <x-slot:filters>
            <div class="w-full md:w-36">
                <label for="date_from" class="mb-1 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            </div>
            <div class="w-full md:w-36">
                <label for="date_to" class="mb-1 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            </div>
            <div class="w-full md:w-40">
                <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                <select id="status" name="status" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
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
                        <th class="px-4 py-3">Kode / Tanggal</th>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3 text-right">Stok Sistem</th>
                        <th class="px-4 py-3 text-right">Stok Fisik</th>
                        <th class="px-4 py-3 text-right">Selisih</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Verifikator</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($items as $item)
                        @php $symbol = $item->product?->baseUnit?->symbol ?? ''; @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs font-semibold text-slate-900">{{ $item->stocktake?->code }}</div>
                                <div class="text-xs text-slate-500">{{ $item->stocktake?->opname_date?->format('d/m/Y') }}</div>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $item->product?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-right text-slate-700">{{ $item->system_stock }} {{ $symbol }}</td>
                            <td class="px-4 py-3 text-right font-medium text-slate-900">{{ $item->physical_stock }} {{ $symbol }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $item->difference > 0 ? 'text-emerald-600' : ($item->difference < 0 ? 'text-red-600' : 'text-slate-500') }}">
                                {{ $item->difference > 0 ? '+' . $item->difference : $item->difference }} {{ $symbol }}
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $item->stocktake?->statusLabel() }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $item->stocktake?->verifier?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">Tidak ada data stock opname sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-4">
            <x-table-pagination :paginator="$items" />
        </div>
    </div>
@endsection
