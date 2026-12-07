@extends('layouts.app', ['title' => 'Pesanan Manual'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Pesanan Manual</h1>
    <p class="mt-1 text-sm text-muted">Catat pesanan walk-in atau ShopeeFood. Stok berkurang otomatis.</p>

    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">
            <ul class="list-disc pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('barista.pesanan.store') }}" class="mt-6 max-w-2xl rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @csrf

        <div class="grid grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium">Sumber Pesanan</label>
                <select name="sumber" id="sumber" required class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    <option value="walk-in" @selected(old('sumber', 'walk-in') === 'walk-in')>Walk-in</option>
                    <option value="ShopeeFood" @selected(old('sumber') === 'ShopeeFood')>ShopeeFood</option>
                </select>
                @error('sumber')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Nama Pelanggan</label>
                <input type="text" name="nama_pelanggan" value="{{ old('nama_pelanggan') }}" maxlength="100" placeholder="Boleh kosong untuk ShopeeFood" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('nama_pelanggan')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
            <div id="metode-wrap">
                <label class="block text-sm font-medium">Metode Pembayaran</label>
                <select name="metode_pembayaran" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    <option value="QRIS" @selected(old('metode_pembayaran') === 'QRIS')>QRIS</option>
                    <option value="tunai" @selected(old('metode_pembayaran') === 'tunai')>Tunai</option>
                </select>
                <p class="mt-1 text-xs text-muted">ShopeeFood dibayar lewat platform, tanpa pembayaran di sini.</p>
                @error('metode_pembayaran')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
        </div>

        <h2 class="mt-6 text-sm font-bold">Item Pesanan</h2>
        <div id="items" class="mt-2 space-y-2">
            <div class="item-row grid grid-cols-[1fr_90px_32px] gap-2">
                <select name="items[0][id_produk]" required class="rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    <option value="">Pilih menu...</option>
                    @foreach($produk as $item)
                        <option value="{{ $item->ID_PRODUK_WARKOP }}" @disabled(($item->inventory?->STOK_SAAT_INI ?? 0) <= 0)>{{ $item->NAMA_MENU }} - Rp {{ number_format($item->HARGA_JUAL, 0, ',', '.') }}{{ ($item->inventory?->STOK_SAAT_INI ?? 0) <= 0 ? ' (habis)' : ' (stok '.$item->inventory->STOK_SAAT_INI.')' }}</option>
                    @endforeach
                </select>
                <input type="number" name="items[0][jumlah]" value="1" required min="1" placeholder="Jumlah" class="rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <button type="button" class="hapus-row rounded-full bg-white/5 px-2 py-2 text-xs hover:bg-white/10" title="Hapus baris">&times;</button>
            </div>
        </div>
        <button type="button" id="tambah-item" class="mt-3 rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">+ Tambah Menu</button>

        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Simpan Pesanan</button>
            <a href="{{ route('barista.pesanan') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Kembali ke Daftar</a>
        </div>
    </form>

    <script>
        var itemIndex = 1;

        function aturMetode() {
            document.getElementById('metode-wrap').style.display = document.getElementById('sumber').value === 'ShopeeFood' ? 'none' : '';
        }

        document.getElementById('sumber').addEventListener('change', aturMetode);
        aturMetode();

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
                if (el.name.indexOf('[jumlah]') !== -1) el.value = 1;
            });
            document.getElementById('items').appendChild(template);
            itemIndex++;
        });
    </script>
@endsection
