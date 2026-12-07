@extends('layouts.app', ['title' => $kategori->exists ? 'Ubah Kategori' : 'Tambah Kategori'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">{{ $kategori->exists ? 'Ubah Kategori' : 'Tambah Kategori' }}</h1>
    <p class="mt-1 text-sm text-muted">Isi nama dan deskripsi kategori.</p>

    <form method="POST" action="{{ $kategori->exists ? route('kategori.update', $kategori) : route('kategori.store') }}" class="mt-6 max-w-lg rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @csrf
        @if($kategori->exists)
            @method('PUT')
        @endif

        <label class="block text-sm font-medium">Nama Kategori</label>
        <input type="text" name="NAMA_KATEGORI" value="{{ old('NAMA_KATEGORI', $kategori->NAMA_KATEGORI) }}" required maxlength="100" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
        @error('NAMA_KATEGORI')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror

        <label class="mt-4 block text-sm font-medium">Deskripsi</label>
        <textarea name="DESKRIPSI" rows="3" maxlength="255" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">{{ old('DESKRIPSI', $kategori->DESKRIPSI) }}</textarea>
        @error('DESKRIPSI')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror

        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Simpan</button>
            <a href="{{ route('kategori.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Batal</a>
        </div>
    </form>
@endsection
