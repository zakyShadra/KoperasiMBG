@php
    $isEdit = isset($product);
    $existingConversions = old('conversions');
    if ($existingConversions === null) {
        $existingConversions = $isEdit
            ? $conversionUnits->map(fn ($u) => [
                'unit_id' => $u->unit_id,
                'conversion_factor' => $u->conversion_factor,
                'purchase_price' => $u->purchase_price,
                'selling_price' => $u->selling_price,
            ])->all()
            : [];
    }
@endphp

<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="sku" class="mb-1 block text-sm font-medium text-slate-700">
                Kode Barang (SKU) <span class="text-red-500">*</span>
            </label>
            <input
                id="sku"
                type="text"
                name="sku"
                value="{{ old('sku', $product->sku ?? '') }}"
                placeholder="Contoh: KOP-009"
                required
                maxlength="50"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
            >
            @error('sku')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="barcode" class="mb-1 block text-sm font-medium text-slate-700">
                Barcode
            </label>
            <input
                id="barcode"
                type="text"
                name="barcode"
                value="{{ old('barcode', $product->barcode ?? '') }}"
                placeholder="Opsional, contoh: 8991001000097"
                maxlength="64"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
            >
            @error('barcode')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="name" class="mb-1 block text-sm font-medium text-slate-700">
                Nama Produk <span class="text-red-500">*</span>
            </label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name', $product->name ?? '') }}"
                required
                maxlength="150"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
            >
            @error('name')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="category_id" class="mb-1 block text-sm font-medium text-slate-700">
                Kategori <span class="text-red-500">*</span>
            </label>
            <select
                id="category_id"
                name="category_id"
                required
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
            >
                <option value="">Pilih Kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id ?? '') === (string) $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
            @error('category_id')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="min_stock" class="mb-1 block text-sm font-medium text-slate-700">
                Batas Minimum Stok (Satuan Dasar) <span class="text-red-500">*</span>
            </label>
            @if ($canUpdateMinStock || ! $isEdit)
                <input
                    id="min_stock"
                    type="number"
                    name="min_stock"
                    min="0"
                    value="{{ old('min_stock', $product->min_stock ?? 0) }}"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
            @else
                <input
                    id="min_stock"
                    type="number"
                    value="{{ $product->min_stock }}"
                    disabled
                    class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-sm text-slate-500"
                >
                <p class="mt-1 text-xs text-slate-500">Hanya Gudang dan Manager yang dapat mengubah batas minimum.</p>
            @endif
            @error('min_stock')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="description" class="mb-1 block text-sm font-medium text-slate-700">
                Deskripsi
            </label>
            <textarea
                id="description"
                name="description"
                rows="2"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
            >{{ old('description', $product->description ?? '') }}</textarea>
            @error('description')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                <input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    @checked((bool) old('is_active', $product->is_active ?? true))
                    class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                >
                Produk aktif
            </label>
        </div>
    </div>

    <div class="border-t border-slate-200 pt-5">
        <h2 class="mb-3 text-base font-semibold text-slate-900">Satuan Dasar (Terkecil)</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="base_unit_id" class="mb-1 block text-xs font-medium text-slate-600">
                    Satuan Dasar <span class="text-red-500">*</span>
                </label>
                <select
                    id="base_unit_id"
                    name="base_unit_id"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                    <option value="">Pilih Satuan</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->id }}" @selected((string) old('base_unit_id', $product->base_unit_id ?? '') === (string) $unit->id)>
                            {{ $unit->name }} ({{ $unit->symbol }})
                        </option>
                    @endforeach
                </select>
                @error('base_unit_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="base_purchase_price" class="mb-1 block text-xs font-medium text-slate-600">
                    Harga Beli / Satuan Dasar (Rp)
                </label>
                <input
                    id="base_purchase_price"
                    type="number"
                    name="base_purchase_price"
                    min="0"
                    step="0.01"
                    value="{{ old('base_purchase_price', $baseProductUnit->purchase_price ?? '') }}"
                    placeholder="Opsional"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
            </div>

            <div>
                <label for="base_selling_price" class="mb-1 block text-xs font-medium text-slate-600">
                    Harga Jual / Satuan Dasar (Rp)
                </label>
                <input
                    id="base_selling_price"
                    type="number"
                    name="base_selling_price"
                    min="0"
                    step="0.01"
                    value="{{ old('base_selling_price', $baseProductUnit->selling_price ?? '') }}"
                    placeholder="Opsional"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
            </div>
        </div>
    </div>

    <div class="border-t border-slate-200 pt-5">
        <div class="mb-3 flex items-center justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Satuan Konversi Tambahan</h2>
                <p class="text-xs text-slate-500">Contoh: 1 Dus = 12 Pcs, atau 1 Karung = 25 Kg.</p>
            </div>
            <button
                type="button"
                id="add-conversion-btn"
                class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-700 transition hover:bg-emerald-100"
            >
                + Tambah Satuan Konversi
            </button>
        </div>

        @if ($errors->has('conversions.*'))
            <div class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                Periksa kembali satuan konversi: satuan tidak boleh duplikat atau sama dengan satuan dasar, dan faktor konversi minimal 2.
            </div>
        @endif

        <div id="conversions-container" class="space-y-3">
            @foreach ($existingConversions as $index => $conv)
                <div class="conversion-row grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:grid-cols-12">
                    <div class="sm:col-span-3">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Satuan</label>
                        <select name="conversions[{{ $index }}][unit_id]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                            <option value="">Pilih Satuan</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" @selected((string) ($conv['unit_id'] ?? '') === (string) $unit->id)>
                                    {{ $unit->name }} ({{ $unit->symbol }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Isi (Konversi)</label>
                        <input type="number" min="2" name="conversions[{{ $index }}][conversion_factor]"
                               value="{{ $conv['conversion_factor'] ?? '' }}" placeholder="12"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Harga Beli (Rp)</label>
                        <input type="number" min="0" step="0.01" name="conversions[{{ $index }}][purchase_price]"
                               value="{{ $conv['purchase_price'] ?? '' }}" placeholder="Opsional"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Harga Jual (Rp)</label>
                        <input type="number" min="0" step="0.01" name="conversions[{{ $index }}][selling_price]"
                               value="{{ $conv['selling_price'] ?? '' }}" placeholder="Opsional"
                               class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                    </div>
                    <div class="flex items-end sm:col-span-1">
                        <button type="button" onclick="this.closest('.conversion-row').remove()"
                                class="w-full rounded-lg border border-red-200 bg-white px-2 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">
                            Hapus
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<template id="conversion-row-template">
    <div class="conversion-row grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3 sm:grid-cols-12">
        <div class="sm:col-span-3">
            <label class="mb-1 block text-xs font-medium text-slate-600">Satuan</label>
            <select name="conversions[__INDEX__][unit_id]" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
                <option value="">Pilih Satuan</option>
                @foreach ($units as $unit)
                    <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->symbol }})</option>
                @endforeach
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="mb-1 block text-xs font-medium text-slate-600">Isi (Konversi)</label>
            <input type="number" min="2" name="conversions[__INDEX__][conversion_factor]" placeholder="12"
                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
        </div>
        <div class="sm:col-span-3">
            <label class="mb-1 block text-xs font-medium text-slate-600">Harga Beli (Rp)</label>
            <input type="number" min="0" step="0.01" name="conversions[__INDEX__][purchase_price]" placeholder="Opsional"
                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
        </div>
        <div class="sm:col-span-3">
            <label class="mb-1 block text-xs font-medium text-slate-600">Harga Jual (Rp)</label>
            <input type="number" min="0" step="0.01" name="conversions[__INDEX__][selling_price]" placeholder="Opsional"
                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm">
        </div>
        <div class="flex items-end sm:col-span-1">
            <button type="button" onclick="this.closest('.conversion-row').remove()"
                    class="w-full rounded-lg border border-red-200 bg-white px-2 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">
                Hapus
            </button>
        </div>
    </div>
</template>

<script>
    (function () {
        let rowIndex = {{ count($existingConversions) }};
        const btn = document.getElementById('add-conversion-btn');
        const container = document.getElementById('conversions-container');
        const template = document.getElementById('conversion-row-template');

        if (btn && container && template) {
            btn.addEventListener('click', function () {
                const html = template.innerHTML.replaceAll('__INDEX__', String(rowIndex++));
                container.insertAdjacentHTML('beforeend', html);
            });
        }
    })();
</script>
