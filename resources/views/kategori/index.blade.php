@extends('layouts.app', ['title' => 'Kategori'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">Kategori</h1>
            <p class="mt-1 text-sm text-muted">Master data kategori produk koperasi dan warkop.</p>
        </div>
        @if(auth()->user()->role?->NAMA_ROLE === 'gudang')
            <a href="{{ route('kategori.create') }}" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Tambah Kategori</a>
        @endif
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('kategori.index') }}" class="mt-5 flex gap-2">
        <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama kategori..." class="w-full max-w-sm rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm placeholder:text-dim focus:border-mint/50 focus:outline-none">
        <button type="submit" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Cari</button>
    </form>

    <div class="mt-4 overflow-hidden rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Nama Kategori</th>
                    <th class="px-5 py-3">Deskripsi</th>
                    @if(auth()->user()->role?->NAMA_ROLE === 'gudang')
                        <th class="px-5 py-3 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($kategori as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->NAMA_KATEGORI }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->DESKRIPSI ?? '-' }}</td>
                        @if(auth()->user()->role?->NAMA_ROLE === 'gudang')
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('kategori.edit', $item) }}" class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium hover:bg-white/10">Ubah</a>
                                    <form method="POST" action="{{ route('kategori.destroy', $item) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-full bg-red-400/10 px-3 py-1.5 text-xs font-medium text-red-300 hover:bg-red-400/20">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-5 py-6 text-center text-muted">Belum ada kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $kategori->links() }}</div>
@endsection
