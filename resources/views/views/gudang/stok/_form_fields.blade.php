{{-- Kolom barang, satuan, dan jumlah yang dipakai form barang masuk dan keluar. --}}
<div>
    <label for="koperasi_product_id" class="block text-sm font-medium">Barang</label>
    <select id="koperasi_product_id" name="koperasi_product_id" required
            class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm">
        <option value="">Pilih barang</option>
        @foreach ($products as $product)
            <option value="{{ $product['id'] }}" @selected((string) old('koperasi_product_id') === (string) $product['id'])>
                {{ $product['label'] }} (stok {{ $product['stock'] }} {{ $product['base_unit'] }})
            </option>
        @endforeach
    </select>
    @error('koperasi_product_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="unit_id" class="block text-sm font-medium">Satuan</label>
        <select id="unit_id" name="unit_id" class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm"></select>
        @error('unit_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="quantity" class="block text-sm font-medium">Jumlah</label>
        <input id="quantity" name="quantity" type="number" min="1" step="1" required
               value="{{ old('quantity') }}"
               class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm">
        @error('quantity') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        <p id="base-preview" class="mt-1 text-sm text-gray-600"></p>
    </div>
</div>

<script>
    (function () {
        const products = @json($products->keyBy('id'));
        const oldUnit = @json(old('unit_id'));
        const productSelect = document.getElementById('koperasi_product_id');
        const unitSelect = document.getElementById('unit_id');
        const quantity = document.getElementById('quantity');
        const preview = document.getElementById('base-preview');

        function currentUnit() {
            const product = products[productSelect.value];
            if (!product) return null;
            return product.units.find(u => String(u.id) === unitSelect.value) || null;
        }

        function updatePreview() {
            const product = products[productSelect.value];
            const unit = currentUnit();
            const qty = parseInt(quantity.value, 10);
            preview.textContent = (product && unit && qty > 0)
                ? '= ' + (qty * unit.factor) + ' ' + product.base_unit + ' (satuan dasar)'
                : '';
        }

        function renderUnits(selected) {
            const product = products[productSelect.value];
            unitSelect.innerHTML = '';
            (product ? product.units : []).forEach(function (unit) {
                const option = document.createElement('option');
                option.value = unit.id;
                option.textContent = unit.name + (unit.factor > 1 ? ' (1 = ' + unit.factor + ' ' + product.base_unit + ')' : '');
                if (String(unit.id) === String(selected)) option.selected = true;
                unitSelect.appendChild(option);
            });
            updatePreview();
        }

        productSelect.addEventListener('change', function () { renderUnits(null); });
        unitSelect.addEventListener('change', updatePreview);
        quantity.addEventListener('input', updatePreview);
        renderUnits(oldUnit);
    })();
</script>
