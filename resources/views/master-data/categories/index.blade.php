@extends('layouts.koperasi')

@section('title', 'Kategori Produk')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Kategori Produk</h1>
            <p class="text-sm text-slate-600">Kelola kategori barang Koperasi MBG.</p>
        </div>
        <a href="{{ route('categories.create') }}"
           class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
            + Tambah Kategori
        </a>
    </div>

    <x-table-filter
        :action="route('categories.index')"
        search-placeholder="Cari nama atau deskripsi kategori..."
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
                        <th class="px-4 py-3">Nama Kategori</th>
                        <th class="px-4 py-3">Deskripsi</th>
                        <th class="px-4 py-3 text-center">Jumlah Produk</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $category->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $category->description ?: '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $category->products_count > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $category->products_count }} produk
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('categories.edit', $category) }}"
                                       class="rounded-md border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-100">
                                        Edit
                                    </a>

                                    @if ($category->products_count > 0)
                                        <button type="button"
                                                disabled
                                                title="Tidak dapat dihapus karena masih dipakai produk"
                                                class="cursor-not-allowed rounded-md border border-slate-200 bg-slate-100 px-3 py-1 text-xs font-medium text-slate-400">
                                            Hapus
                                        </button>
                                    @else
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}"
                                              onsubmit="return confirm('Yakin ingin menghapus kategori {{ addslashes($category->name) }}?')">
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
                                Tidak ada data kategori yang ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 pb-4">
            <x-table-pagination :paginator="$categories" />
        </div>
    </div>
@endsection
