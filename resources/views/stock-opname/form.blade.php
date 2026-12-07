@extends('layouts.app', ['title' => $opname ? 'Ubah Opname' : 'Buat Stock Opname'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">{{ $opname ? 'Ubah Opname '.$opname->NOMOR_OPNAME : 'Buat Stock Opname' }}</h1>
    <p class="mt-1 text-sm text-muted">Stok sistem diambil dari stok koperasi saat ini, selisih dihitung otomatis dari stok fisik yang dihitung.</p>

    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">
            <ul class="list-disc pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $opname ? route('stock-opname.update', $opname) : route('stock-opname.store') }}" class="mt-6 max-w-2xl rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @csrf
        @if($opname)
            @method('PUT')
        @endif

        <div>
            <label class="block text-sm font-medium">Tanggal Opname</label>
            <input type="date" name="tanggal" value="{{ old('tanggal', $opname?->TANGGAL_OPNAME?->toDateString() ?? now()->toDateString()) }}" required class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
            @error('tanggal')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
        </div>

        <h2 class="mt-6 text-sm font-bold">Item Opname</h2>
        <div id="items" class="mt-2 space-y-2">
            @php
                $baris = old('items');
                if (! $baris && $opname) {
                    $baris = $opname->items->map(fn ($item) => ['id_produk' => $item->ID_PRODUK_KOPERASI, 'stok_fisik' => $item->STOK_FISIK])->all();
                }
                $baris = $baris ?: [['id_produk' => '', 'stok_fisik' => 0]];
            @endphp
            @foreach($baris as $i => $row)
                <div class="item-row grid grid-cols-[1fr_120px_32px] gap-2">
                    <select name="items[{{ $i }}][id_produk]" required class="rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                        <option value="">Pilih produk...</option>
                        @foreach($produk as $item)
                            <option value="{{ $item->ID_PRODUK_KOPERASI }}" @selected((string) ($row['id_produk'] ?? '') === (string) $item->ID_PRODUK_KOPERASI)>{{ $item->NAMA_BARANG }} (sistem: {{ $item->inventory?->STOK_SAAT_INI ?? 0 }})</option>
                        @endforeach
                    </select>
                    <input type="number" name="items[{{ $i }}][stok_fisik]" value="{{ $row['stok_fisik'] ?? 0 }}" required min="0" placeholder="Stok fisik" class="rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    <button type="button" class="hapus-row rounded-full bg-white/5 px-2 py-2 text-xs hover:bg-white/10" title="Hapus baris">&times;</button>
                </div>
            @endforeach
        </div>
        <button type="button" id="tambah-item" class="mt-3 rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">+ Tambah Item</button>

        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">{{ $opname ? 'Simpan Perubahan' : 'Simpan Opname' }}</button>
            <a href="{{ $opname ? route('stock-opname.show', $opname) : route('stock-opname.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Batal</a>
        </div>
    </form>

    <script>
        var itemIndex = {{ count($baris) }};

        document.getElementById('items').addEventListener('click', function (e) {
            if (e.target.classList.contains('hapus-row')) {
                var rows = document.querySelectorAll('.item-row');
                if (rows.length > 1) e.target.closest('.item-row').remove();
            }
        });
        document.getElementById('tambah-item').addEventListener('click', function () {
            var template = document.querySelector('.item-row').cloneNode(true);
            template.querySelectorAll('select, input').forEach(function (el) {
                el.name = el.name.replace(/items\[\d+\]/, 'items[' + itemIndex + ']');
                if (el.tagName === 'SELECT') el.selectedIndex = 0;
                if (el.name.indexOf('[stok_fisik]') !== -1) el.value = 0;
            });
            document.getElementById('items').appendChild(template);
            itemIndex++;
        });
    </script>
@endsection
