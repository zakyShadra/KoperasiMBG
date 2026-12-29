@extends('layouts.koperasi')

@section('title', 'Stock Opname')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Stock Opname</h1>
            <p class="text-sm text-slate-600">Pencocokan stok fisik gudang dengan stok sistem beserta verifikasi Finance.</p>
        </div>
        @if ($canCreate)
            <a href="{{ route('stocktakes.create') }}"
               class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
                + Buat Stock Opname
            </a>
        @endif
    </div>

    <x-table-filter
        :action="route('stocktakes.index')"
        search-placeholder="Cari kode opname atau catatan..."
    >
        <x-slot:filters>
            <div class="w-full md:w-48">
                <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                <select
                    id="status"
                    name="status"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\Stocktake::STATUS_LABELS as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>
                            {{ $label }}
                        </option>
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
                        <th class="px-4 py-3">Kode Opname</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3 text-center">Jumlah Item</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Petugas / Verifikator</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($stocktakes as $stocktake)
                        @php
                            $badgeClass = match ($stocktake->status) {
                                \App\Models\Stocktake::STATUS_DRAFT => 'bg-slate-100 text-slate-700',
                                \App\Models\Stocktake::STATUS_SUBMITTED => 'bg-amber-50 text-amber-700',
                                \App\Models\Stocktake::STATUS_VERIFIED => 'bg-emerald-50 text-emerald-700',
                                \App\Models\Stocktake::STATUS_RETURNED => 'bg-red-50 text-red-700',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-slate-900">
                                <a href="{{ route('stocktakes.show', $stocktake) }}" class="text-emerald-700 hover:underline">
                                    {{ $stocktake->code }}
                                </a>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $stocktake->opname_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 text-center text-slate-700">{{ $stocktake->items_count }} produk</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                    {{ $stocktake->statusLabel() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                <div>Dibuat: {{ $stocktake->creator?->name ?? '-' }}</div>
                                @if ($stocktake->verifier)
                                    <div>Verifikasi: {{ $stocktake->verifier->name }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('stocktakes.show', $stocktake) }}"
                                   class="rounded-md border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">
                                Belum ada data stock opname.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 pb-4">
            <x-table-pagination :paginator="$stocktakes" />
        </div>
    </div>
@endsection
