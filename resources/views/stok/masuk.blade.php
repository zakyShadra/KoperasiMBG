@extends('layouts.app', ['title' => 'Barang Masuk'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Barang Masuk Koperasi</h1>
    <p class="mt-1 text-sm text-muted">Catat barang masuk secara manual. Isi barcode atau pilih produk dari daftar.</p>

    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">
            <ul class="list-disc pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('stok.masuk.store') }}" class="mt-6 max-w-lg rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @csrf

        <label class="block text-sm font-medium">Barcode</label>
        <input type="text" id="barcode" name="barcode" value="{{ old('barcode') }}" maxlength="50" placeholder="Ketik atau tempel kode barcode..." class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
        <p class="mt-1 text-xs text-dim">Kalau barcode cocok, produk di bawah akan terpilih otomatis.</p>
        @error('barcode')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror

        <label class="mt-4 block text-sm font-medium">Produk</label>
        <select id="produk" name="id_produk" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Pilih produk...</option>
            @foreach($produk as $item)
                <option value="{{ $item->ID_PRODUK_KOPERASI }}" data-barcode="{{ $item->BARCODE }}" @selected((string) old('id_produk') === (string) $item->ID_PRODUK_KOPERASI)>{{ $item->NAMA_BARANG }} ({{ $item->KODE_BARANG }})</option>
            @endforeach
        </select>
        @error('id_produk')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror

        <div class="mt-4 grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Kuantitas Diterima</label>
                <input type="number" name="jumlah" value="{{ old('jumlah', 1) }}" required min="1" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('jumlah')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Tanggal</label>
                <input type="date" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" required class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('tanggal')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
        </div>

        <label class="mt-4 block text-sm font-medium">Catatan</label>
        <textarea name="catatan" rows="2" maxlength="255" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">{{ old('catatan') }}</textarea>

        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Simpan Barang Masuk</button>
            <a href="{{ route('stok.riwayat') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Lihat Riwayat</a>
        </div>
    </form>

    <script>
        document.getElementById('barcode').addEventListener('input', function () {
            var select = document.getElementById('produk');
            var kode = this.value.trim();
            if (!kode) return;
            for (var i = 0; i < select.options.length; i++) {
                if (select.options[i].dataset.barcode === kode) {
                    select.selectedIndex = i;
                    return;
                }
            }
        });
    </script>
@endsection
