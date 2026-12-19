@extends('layouts.koperasi')

@section('title', 'Satuan Barang')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Satuan Barang</h1>
            <p class="text-sm text-slate-600">Kelola satuan dasar dan satuan konversi produk Koperasi MBG.</p>
        </div>
        <a href="{{ route('units.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
            + Tambah Satuan
        </a>
    </div>

    <x-table-filter
        :action="route('units.index')"
        search-placeholder="Cari nama atau simbol satuan..."
    >
        <x-slot:filters>
            <div class="w-full md:w-44">
                <label for="usage" class="mb-1 block text-xs font-medium text-slate-600">
                    Status Pemakaian
                </label>
                <select
                    id="usage"
                    name="usage"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                    <option value="">Semua Status</option>
                    <option value="used" @selected(request('usage') === 'used')>Dipakai Produk</option>
                    <option value="unused" @selected(request('usage') === 'unused')>Belum Dipakai</option>
                </select>
            </div>
        </x-slot:filters>
    </x-table-filter>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Nama Satuan</th>
                        <th class="px-4 py-3">Simbol</th>
                        <th class="px-4 py-3 text-center">Dipakai Produk</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($units as $unit)
                        @php
                            $usageCount = $unit->base_products_count + $unit->product_units_count;
                            $isUsed = $usageCount > 0;
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $unit->name }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-700">
                                    {{ $unit->symbol }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $isUsed ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $isUsed ? 'Dipakai' : 'Belum dipakai' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('units.edit', $unit) }}"
                                       class="rounded-md border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100">
                                        Edit
                                    </a>

                                    @if ($isUsed)
                                        <button type="button"
                                                disabled
                                                title="Tidak dapat dihapus karena masih dipakai produk"
                                                class="cursor-not-allowed rounded-md border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-medium text-slate-400">
                                            Hapus
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('units.destroy', $unit) }}"
                                              onsubmit="return confirm('Yakin ingin menghapus satuan {{ addslashes($unit->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-md border border-red-200 bg-red-50 px-3 py-1 text-xs font-medium text-red-700 transition hover:bg-red-100">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">
                                Tidak ada data satuan yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 pb-4">
            <x-table-pagination :paginator="$units" />
        </div>
    </div>
@endsection
