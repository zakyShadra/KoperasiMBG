@extends('layouts.app', ['title' => 'Buat Pengajuan Pembelian'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Buat Pengajuan Pembelian</h1>
    <p class="mt-1 text-sm text-muted">Pengajuan dicatat atas nama Finance yang sedang login, status awal draft.</p>

    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">
            <ul class="list-disc pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="GET" action="{{ route('pengajuan-pembelian.create') }}" class="mt-6 max-w-2xl rounded-[14px] border border-white/[0.07] bg-surface p-5">
        <label class="block text-sm font-medium">Dari Permintaan Gudang (opsional)</label>
        <div class="mt-1 flex gap-2">
            <select name="permintaan" class="w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <option value="">Pengajuan mandiri, tanpa permintaan...</option>
                @foreach($daftarPermintaan as $pr)
                    <option value="{{ $pr->ID_PERMINTAAN }}" @selected($permintaan?->ID_PERMINTAAN === $pr->ID_PERMINTAAN)>{{ $pr->NOMOR_PERMINTAAN }} - {{ $pr->TANGGAL_PERMINTAAN->format('d M Y') }} ({{ $pr->gudang?->NAMA }})</option>
                @endforeach
            </select>
            <button type="submit" class="shrink-0 rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Muat Item</button>
        </div>
        @if($permintaan)
            <p class="mt-2 text-xs text-dim">Item di bawah disalin dari {{ $permintaan->NOMOR_PERMINTAAN }}. Jumlah dan harga masih bisa diubah.</p>
        @endif
    </form>

    <form method="POST" action="{{ route('pengajuan-pembelian.store') }}" class="mt-4 max-w-2xl rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @csrf
        @if($permintaan)
            <input type="hidden" name="id_permintaan" value="{{ $permintaan->ID_PERMINTAAN }}">
        @endif

        <div>
            <label class="block text-sm font-medium">Tanggal</label>
            <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
            @error('tanggal')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
        </div>

        <h2 class="mt-6 text-sm font-bold">Item yang Dipesan</h2>
        <div id="items" class="mt-2 space-y-2">
            @if($permintaan)
                @foreach($permintaan->items as $i => $prItem)
                    <div class="item-row grid grid-cols-[1fr_80px_130px_120px_32px] gap-2">
                        <select name="items[{{ $i }}][id_produk]" required class="produk-select rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                            <option value="">Pilih produk...</option>
                            @foreach($produk as $item)
                                <option value="{{ $item->ID_PRODUK_KOPERASI }}" data-harga="{{ $item->HARGA_BELI }}" @selected($prItem->ID_PRODUK_KOPERASI === $item->ID_PRODUK_KOPERASI)>{{ $item->NAMA_BARANG }} ({{ $item->KODE_BARANG }})</option>
                            @endforeach
                        </select>
                        <input type="number" name="items[{{ $i }}][jumlah]" value="{{ $prItem->JUMLAH_DIMINTA }}" required min="1" placeholder="Jumlah" class="jumlah-input rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                        <input type="number" name="items[{{ $i }}][harga]" value="{{ $prItem->product?->HARGA_BELI }}" required min="0" step="0.01" placeholder="Harga satuan" class="harga-input rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                        <input type="text" readonly tabindex="-1" value="Rp {{ number_format($prItem->JUMLAH_DIMINTA * ($prItem->product?->HARGA_BELI ?? 0), 0, ',', '.') }}" class="subtotal-output rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm text-muted">
                        <button type="button" class="hapus-row rounded-full bg-white/5 px-2 py-2 text-xs hover:bg-white/10" title="Hapus baris">&times;</button>
                    </div>
                @endforeach
            @else
                <div class="item-row grid grid-cols-[1fr_80px_130px_120px_32px] gap-2">
                    <select name="items[0][id_produk]" required class="produk-select rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                        <option value="">Pilih produk...</option>
                        @foreach($produk as $item)
                            <option value="{{ $item->ID_PRODUK_KOPERASI }}" data-harga="{{ $item->HARGA_BELI }}">{{ $item->NAMA_BARANG }} ({{ $item->KODE_BARANG }})</option>
                        @endforeach
                    </select>
                    <input type="number" name="items[0][jumlah]" value="1" required min="1" placeholder="Jumlah" class="jumlah-input rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    <input type="number" name="items[0][harga]" value="" required min="0" step="0.01" placeholder="Harga satuan" class="harga-input rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    <input type="text" readonly tabindex="-1" value="Rp 0" class="subtotal-output rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm text-muted">
                    <button type="button" class="hapus-row rounded-full bg-white/5 px-2 py-2 text-xs hover:bg-white/10" title="Hapus baris">&times;</button>
                </div>
            @endif
        </div>
        <button type="button" id="tambah-item" class="mt-3 rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">+ Tambah Item</button>

        <p class="mt-4 text-sm">Total: <span id="total-harga" class="font-bold">Rp {{ number_format($permintaan ? $permintaan->items->sum(fn ($prItem) => $prItem->JUMLAH_DIMINTA * ($prItem->product?->HARGA_BELI ?? 0)) : 0, 0, ',', '.') }}</span></p>

        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Simpan Pengajuan</button>
            <a href="{{ route('pengajuan-pembelian.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Batal</a>
        </div>
    </form>

    <script>
        var itemIndex = {{ $permintaan ? $permintaan->items->count() : 1 }};

        function formatRupiah(n) {
            return 'Rp ' + n.toLocaleString('id-ID');
        }

        function hitungRow(row) {
            var jumlah = parseFloat(row.querySelector('.jumlah-input').value) || 0;
            var harga = parseFloat(row.querySelector('.harga-input').value) || 0;
            row.querySelector('.subtotal-output').value = formatRupiah(jumlah * harga);
        }

        function hitungTotal() {
            var total = 0;
            document.querySelectorAll('.item-row').forEach(function (row) {
                var jumlah = parseFloat(row.querySelector('.jumlah-input').value) || 0;
                var harga = parseFloat(row.querySelector('.harga-input').value) || 0;
                total += jumlah * harga;
            });
            document.getElementById('total-harga').textContent = formatRupiah(total);
        }

        function hitungSemua() {
            document.querySelectorAll('.item-row').forEach(hitungRow);
            hitungTotal();
        }

        document.getElementById('items').addEventListener('change', function (e) {
            if (e.target.classList.contains('produk-select')) {
                var row = e.target.closest('.item-row');
                var opt = e.target.options[e.target.selectedIndex];
                if (opt && opt.dataset.harga) row.querySelector('.harga-input').value = opt.dataset.harga;
                hitungSemua();
            }
        });
        document.getElementById('items').addEventListener('input', function (e) {
            if (e.target.classList.contains('jumlah-input') || e.target.classList.contains('harga-input')) hitungSemua();
        });
        document.getElementById('items').addEventListener('click', function (e) {
            if (e.target.classList.contains('hapus-row')) {
                var rows = document.querySelectorAll('.item-row');
                if (rows.length > 1) {
                    e.target.closest('.item-row').remove();
                    hitungTotal();
                }
            }
        });
        document.getElementById('tambah-item').addEventListener('click', function () {
            var template = document.querySelector('.item-row').cloneNode(true);
            template.querySelectorAll('select, input').forEach(function (el) {
                el.name = el.name.replace(/items\[\d+\]/, 'items[' + itemIndex + ']');
                if (el.tagName === 'SELECT') el.selectedIndex = 0;
                if (el.classList.contains('harga-input')) el.value = '';
                if (el.classList.contains('subtotal-output')) el.value = 'Rp 0';
                if (el.classList.contains('jumlah-input')) el.value = 1;
            });
            document.getElementById('items').appendChild(template);
            itemIndex++;
        });
    </script>
@endsection
