@extends('layouts.app', ['title' => $produk->exists ? 'Ubah Produk Koperasi' : 'Tambah Produk Koperasi'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">{{ $produk->exists ? 'Ubah Produk Koperasi' : 'Tambah Produk Koperasi' }}</h1>
    <p class="mt-1 text-sm text-muted">Stok awal produk baru otomatis 0.</p>

    <form method="POST" action="{{ $produk->exists ? route('produk-koperasi.update', $produk) : route('produk-koperasi.store') }}" class="mt-6 max-w-lg rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @csrf
        @if($produk->exists)
            @method('PUT')
        @endif

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Kode Barang</label>
                <input type="text" name="KODE_BARANG" value="{{ old('KODE_BARANG', $produk->KODE_BARANG) }}" required maxlength="50" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('KODE_BARANG')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Barcode</label>
                <input type="text" name="BARCODE" value="{{ old('BARCODE', $produk->BARCODE) }}" maxlength="50" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('BARCODE')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
        </div>

        <label class="mt-4 block text-sm font-medium">Nama Barang</label>
        <input type="text" name="NAMA_BARANG" value="{{ old('NAMA_BARANG', $produk->NAMA_BARANG) }}" required maxlength="150" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
        @error('NAMA_BARANG')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror

        <div class="mt-4 grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Kategori</label>
                <select name="ID_KATEGORI" required class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    @foreach($kategori as $kat)
                        <option value="{{ $kat->ID_KATEGORI }}" @selected((string) old('ID_KATEGORI', $produk->ID_KATEGORI) === (string) $kat->ID_KATEGORI)>{{ $kat->NAMA_KATEGORI }}</option>
                    @endforeach
                </select>
                @error('ID_KATEGORI')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Satuan</label>
                <select name="ID_SATUAN" required class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                    @foreach($satuan as $sat)
                        <option value="{{ $sat->ID_SATUAN }}" @selected((string) old('ID_SATUAN', $produk->ID_SATUAN) === (string) $sat->ID_SATUAN)>{{ $sat->NAMA_SATUAN }}</option>
                    @endforeach
                </select>
                @error('ID_SATUAN')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Harga Beli (Rp)</label>
                <input type="number" name="HARGA_BELI" value="{{ old('HARGA_BELI', $produk->HARGA_BELI) }}" min="0" step="0.01" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('HARGA_BELI')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium">Harga Jual (Rp)</label>
                <input type="number" name="HARGA_JUAL" value="{{ old('HARGA_JUAL', $produk->HARGA_JUAL) }}" required min="0" step="0.01" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                @error('HARGA_JUAL')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
            </div>
        </div>

        @if(! $produk->exists)
            <label class="mt-4 block text-sm font-medium">Stok Minimum</label>
            <input type="number" name="stok_minimum" value="{{ old('stok_minimum', 0) }}" min="0" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
            @error('stok_minimum')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror
        @endif

        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Simpan</button>
            <a href="{{ route('produk-koperasi.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Batal</a>
        </div>
    </form>
@endsection
