@extends('layouts.koperasi')

@section('title', 'Buat Stock Opname')

@section('content')
    <div class="mb-6">
        <a href="{{ route('stocktakes.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">
            &larr; Kembali ke Daftar Stock Opname
        </a>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Buat Draft Stock Opname</h1>
        <p class="text-sm text-slate-600">Masukkan jumlah stok fisik hasil penghitungan nyata dalam satuan dasar. Selisih dihitung otomatis.</p>
    </div>

    <form method="POST" action="{{ route('stocktakes.store') }}" class="space-y-6">
        @csrf

        <div class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-xs sm:grid-cols-2">
            <div>
                <label for="opname_date" class="mb-1 block text-sm font-medium text-slate-700">
                    Tanggal Opname <span class="text-red-500">*</span>
                </label>
                <input
                    id="opname_date"
                    type="date"
                    name="opname_date"
                    value="{{ old('opname_date', now()->toDateString()) }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('opname_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="notes" class="mb-1 block text-sm font-medium text-slate-700">Catatan Umum</label>
                <input
                    id="notes"
                    type="text"
                    name="notes"
                    value="{{ old('notes') }}"
                    placeholder="Contoh: Stock opname mingguan Jumat"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
            </div>
        </div>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3 text-right">Stok Sistem</th>
                            <th class="px-4 py-3 text-right">Stok Fisik</th>
                            <th class="px-4 py-3 text-right">Selisih</th>
                            <th class="px-4 py-3">Catatan Item</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($products as $index => $product)
                            @php
                                $sysStock = (int) ($product->inventory?->current_stock ?? 0);
                                $physVal = (int) old("items.{$index}.physical_stock", $sysStock);
                                $diff = $physVal - $sysStock;
                                $unitSymbol = $product->baseUnit?->symbol ?? '';
                            @endphp
                            <tr class="opname-row" data-system-stock="{{ $sysStock }}">
                                <td class="px-4 py-3">
                                    <input type="hidden" name="items[{{ $index }}][koperasi_product_id]" value="{{ $product->id }}">
                                    <div class="font-medium text-slate-900">{{ $product->name }}</div>
                                    <div class="font-mono text-xs text-slate-500">{{ $product->sku }} &middot; {{ $product->category?->name }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-slate-700">
                                    {{ number_format($sysStock, 0, ',', '.') }} {{ $unitSymbol }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <input
                                        type="number"
                                        min="0"
                                        name="items[{{ $index }}][physical_stock]"
                                        value="{{ $physVal }}"
                                        required
                                        class="physical-input w-28 rounded-lg border border-slate-300 px-2.5 py-1.5 text-right text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                                    >
                                    <span class="ml-1 text-xs text-slate-500">{{ $unitSymbol }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    <span class="diff-display {{ $diff > 0 ? 'text-emerald-600' : ($diff < 0 ? 'text-red-600' : 'text-slate-500') }}">
                                        {{ $diff > 0 ? '+' . $diff : $diff }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        type="text"
                                        name="items[{{ $index }}][note]"
                                        value="{{ old("items.{$index}.note") }}"
                                        placeholder="Opsional"
                                        maxlength="255"
                                        class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm"
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2">
            <a href="{{ route('stocktakes.index') }}"
               class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                Batal
            </a>
            <button type="submit"
                    class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
                Simpan sebagai Draft
            </button>
        </div>
    </form>

    <script>
        document.querySelectorAll('.opname-row').forEach(function (row) {
            const sysStock = parseInt(row.dataset.systemStock || '0', 10);
            const input = row.querySelector('.physical-input');
            const display = row.querySelector('.diff-display');
            if (!input || !display) return;

            input.addEventListener('input', function () {
                const phys = parseInt(input.value || '0', 10);
                const diff = phys - sysStock;
                display.textContent = diff > 0 ? '+' + diff : String(diff);
                display.className = 'diff-display ' + (diff > 0 ? 'text-emerald-600' : (diff < 0 ? 'text-red-600' : 'text-slate-500'));
            });
        });
    </script>
@endsection
