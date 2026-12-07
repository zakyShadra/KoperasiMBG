@extends('layouts.app', ['title' => 'Penjualan Koperasi'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Penjualan Koperasi ke MBG</h1>
    <p class="mt-1 text-sm text-muted">Catat penjualan barang koperasi. Stok berkurang otomatis dan pergerakan tercatat.</p>

    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">
            <ul class="list-disc pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('stok.jual.store') }}" class="mt-6 max-w-2xl rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @csrf

        <div class="grid grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium">Nama Pembeli</label>
                <input type="text" name="nama_pembeli" value="{{ old('nama_pembeli', 'MBG') }}" required maxlength="100" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('nama_pembeli')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Jenis Pembeli</label>
                <select name="jenis_pembeli" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    <option value="MBG" @selected(old('jenis_pembeli', 'MBG') === 'MBG')>MBG</option>
                    <option value="Umum" @selected(old('jenis_pembeli') === 'Umum')>Umum</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Tanggal</label>
                <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('tanggal')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
        </div>

        <h2 class="mt-6 text-sm font-bold">Item Penjualan</h2>
        <div id="items" class="mt-2 space-y-2">
            <div class="item-row grid grid-cols-[1fr_90px_130px_32px] gap-2">
                <select name="items[0][id_produk]" required class="produk-select rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    <option value="">Pilih produk...</option>
                    @foreach($produk as $item)
                        <option value="{{ $item->ID_PRODUK_KOPERASI }}" data-harga="{{ $item->HARGA_JUAL }}" data-stok="{{ $item->inventory?->STOK_SAAT_INI ?? 0 }}">{{ $item->NAMA_BARANG }} (stok {{ $item->inventory?->STOK_SAAT_INI ?? 0 }})</option>
                    @endforeach
                </select>
                <input type="number" name="items[0][jumlah]" value="1" required min="1" placeholder="Jumlah" class="rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <input type="number" name="items[0][harga]" value="" required min="0" step="0.01" placeholder="Harga satuan" class="harga-input rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <button type="button" class="hapus-row rounded-full bg-white/5 px-2 py-2 text-xs hover:bg-white/10" title="Hapus baris">&times;</button>
            </div>
        </div>
        <button type="button" id="tambah-item" class="mt-3 rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">+ Tambah Item</button>

        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Simpan Penjualan</button>
            <a href="{{ route('stok.riwayat') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Lihat Riwayat</a>
        </div>
    </form>

    <script>
        var itemIndex = 1;

        function isiHarga(row) {
            var select = row.querySelector('.produk-select');
            var harga = row.querySelector('.harga-input');
            var opt = select.options[select.selectedIndex];
            if (opt && opt.dataset.harga) harga.value = opt.dataset.harga;
        }

        document.getElementById('items').addEventListener('change', function (e) {
            if (e.target.classList.contains('produk-select')) isiHarga(e.target.closest('.item-row'));
        });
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
                if (el.classList.contains('harga-input')) el.value = '';
                if (el.name.indexOf('[jumlah]') !== -1) el.value = 1;
            });
            document.getElementById('items').appendChild(template);
            itemIndex++;
        });
    </script>
@endsection
