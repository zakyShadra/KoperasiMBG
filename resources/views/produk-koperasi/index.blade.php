@extends('layouts.app', ['title' => 'Produk Koperasi'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">Produk Koperasi</h1>
            <p class="mt-1 text-sm text-muted">Master data barang koperasi beserta stoknya.</p>
        </div>
        @if(auth()->user()->role?->NAMA_ROLE === 'gudang')
            <a href="{{ route('produk-koperasi.create') }}" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Tambah Produk</a>
        @endif
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('produk-koperasi.index') }}" class="mt-5 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau kode barang..." class="w-full max-w-sm rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm placeholder:text-dim focus:border-mint/50 focus:outline-none">
        <select name="kategori" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua kategori</option>
            @foreach($kategori as $kat)
                <option value="{{ $kat->ID_KATEGORI }}" @selected((string) $kategoriTerpilih === (string) $kat->ID_KATEGORI)>{{ $kat->NAMA_KATEGORI }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Cari</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Kode / Nama</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Harga Beli</th>
                    <th class="px-5 py-3">Harga Jual</th>
                    <th class="px-5 py-3">Stok</th>
                    <th class="px-5 py-3">Stok Minimum</th>
                    @if(in_array(auth()->user()->role?->NAMA_ROLE, ['gudang', 'manager'], true))
                        <th class="px-5 py-3 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($produk as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3">
                            <p class="font-semibold">{{ $item->NAMA_BARANG }}</p>
                            <p class="text-xs text-dim">{{ $item->KODE_BARANG }}@if($item->BARCODE) &middot; {{ $item->BARCODE }}@endif &middot; {{ $item->satuan?->SINGKATAN ?? $item->satuan?->NAMA_SATUAN }}</p>
                        </td>
                        <td class="px-5 py-3 text-muted">{{ $item->kategori?->NAMA_KATEGORI }}</td>
                        <td class="px-5 py-3">Rp {{ number_format($item->HARGA_BELI ?? 0, 0, ',', '.') }}</td>
                        <td class="px-5 py-3">Rp {{ number_format($item->HARGA_JUAL, 0, ',', '.') }}</td>
                        <td class="px-5 py-3">
                            <span class="font-semibold {{ ($item->inventory?->STOK_SAAT_INI ?? 0) <= ($item->inventory?->STOK_MINIMUM ?? 0) ? 'text-amber2' : '' }}">{{ $item->inventory?->STOK_SAAT_INI ?? 0 }}</span>
                        </td>
                        <td class="px-5 py-3">
                            @if(in_array(auth()->user()->role?->NAMA_ROLE, ['gudang', 'manager'], true))
                                <form method="POST" action="{{ route('produk-koperasi.minimum', $item) }}" class="flex items-center gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" name="stok_minimum" value="{{ $item->inventory?->STOK_MINIMUM ?? 0 }}" min="0" required class="w-16 rounded-lg border border-white/10 bg-surface2 px-2 py-1 text-sm focus:border-mint/50 focus:outline-none">
                                    <button type="submit" class="rounded-full bg-white/5 px-2.5 py-1 text-xs font-medium hover:bg-white/10">Simpan</button>
                                </form>
                            @else
                                {{ $item->inventory?->STOK_MINIMUM ?? 0 }}
                            @endif
                        </td>
                        @if(in_array(auth()->user()->role?->NAMA_ROLE, ['gudang', 'manager'], true))
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    @if(auth()->user()->role?->NAMA_ROLE === 'gudang')
                                        <a href="{{ route('produk-koperasi.edit', $item) }}" class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium hover:bg-white/10">Ubah</a>
                                        <form method="POST" action="{{ route('produk-koperasi.destroy', $item) }}" onsubmit="return confirm('Hapus produk ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-full bg-red-400/10 px-3 py-1.5 text-xs font-medium text-red-300 hover:bg-red-400/20">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-muted">Belum ada produk koperasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $produk->links() }}</div>
@endsection
