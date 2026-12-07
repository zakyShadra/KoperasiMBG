@extends('layouts.app', ['title' => 'Terima Barang'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Terima Barang - {{ $pengajuan->NOMOR_PENGAJUAN }}</h1>
    <p class="mt-1 text-sm text-muted">Catat barang yang diterima. Boleh terima sebagian; jumlah tidak boleh melebihi sisa yang belum diterima.</p>

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Produk</th>
                    <th class="px-5 py-3">Dipesan</th>
                    <th class="px-5 py-3">Sudah Diterima</th>
                    <th class="px-5 py-3">Sisa</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pengajuan->items as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->product?->NAMA_BARANG }}</td>
                        <td class="px-5 py-3">{{ $item->JUMLAH_DIPESAN }}</td>
                        <td class="px-5 py-3">{{ $pengajuan->jumlahDiterima($item->ID_PRODUK_KOPERASI) }}</td>
                        <td class="px-5 py-3 font-semibold">{{ $item->JUMLAH_DIPESAN - $pengajuan->jumlahDiterima($item->ID_PRODUK_KOPERASI) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">
            <ul class="list-disc pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('penerimaan-barang.store', $pengajuan) }}" class="mt-6 max-w-2xl rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @csrf

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Tanggal Terima</label>
                <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('tanggal')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Catatan</label>
                <input type="text" name="catatan" value="{{ old('catatan') }}" maxlength="255" placeholder="Catatan penerimaan..." class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
            </div>
        </div>

        <h2 class="mt-6 text-sm font-bold">Item yang Diterima</h2>
        <div id="items" class="mt-2 space-y-2">
            <div class="item-row grid grid-cols-[130px_1fr_90px_32px] gap-2">
                <input type="text" name="items[0][barcode]" placeholder="Barcode (opsional)" maxlength="50" class="barcode-input rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <select name="items[0][id_produk]" class="produk-select rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    <option value="">Pilih produk...</option>
                    @foreach($pengajuan->items as $item)
                        @php($sisa = $item->JUMLAH_DIPESAN - $pengajuan->jumlahDiterima($item->ID_PRODUK_KOPERASI))
                        @if($sisa > 0)
                            <option value="{{ $item->ID_PRODUK_KOPERASI }}" data-barcode="{{ $item->product?->BARCODE }}" data-sisa="{{ $sisa }}">{{ $item->product?->NAMA_BARANG }} (sisa {{ $sisa }})</option>
                        @endif
                    @endforeach
                </select>
                <input type="number" name="items[0][jumlah]" value="1" required min="1" placeholder="Jumlah" class="rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <button type="button" class="hapus-row rounded-full bg-white/5 px-2 py-2 text-xs hover:bg-white/10" title="Hapus baris">&times;</button>
            </div>
        </div>
        <button type="button" id="tambah-item" class="mt-3 rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">+ Tambah Item</button>

        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Simpan Penerimaan</button>
            <a href="{{ route('pengajuan-pembelian.show', $pengajuan) }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Batal</a>
        </div>
    </form>

    <script>
        var itemIndex = 1;

        document.getElementById('items').addEventListener('input', function (e) {
            if (!e.target.classList.contains('barcode-input')) return;
            var row = e.target.closest('.item-row');
            var select = row.querySelector('.produk-select');
            var kode = e.target.value.trim();
            if (!kode) return;
            for (var i = 0; i < select.options.length; i++) {
                if (select.options[i].dataset.barcode === kode) {
                    select.selectedIndex = i;
                    return;
                }
            }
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
                if (el.classList.contains('barcode-input')) el.value = '';
                if (el.name.indexOf('[jumlah]') !== -1) el.value = 1;
            });
            document.getElementById('items').appendChild(template);
            itemIndex++;
        });
    </script>
@endsection
