@extends('layouts.app', ['title' => $satuan->exists ? 'Ubah Satuan' : 'Tambah Satuan'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">{{ $satuan->exists ? 'Ubah Satuan' : 'Tambah Satuan' }}</h1>
    <p class="mt-1 text-sm text-muted">Isi nama dan singkatan satuan.</p>

    <form method="POST" action="{{ $satuan->exists ? route('satuan.update', $satuan) : route('satuan.store') }}" class="mt-6 max-w-lg rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @csrf
        @if($satuan->exists)
            @method('PUT')
        @endif

        <label class="block text-sm font-medium">Nama Satuan</label>
        <input type="text" name="NAMA_SATUAN" value="{{ old('NAMA_SATUAN', $satuan->NAMA_SATUAN) }}" required maxlength="50" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
        @error('NAMA_SATUAN')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror

        <label class="mt-4 block text-sm font-medium">Singkatan</label>
        <input type="text" name="SINGKATAN" value="{{ old('SINGKATAN', $satuan->SINGKATAN) }}" maxlength="10" class="mt-1 w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
        @error('SINGKATAN')<p class="mt-1 text-xs text-red-300">{{ $message }}</p>@enderror

        <div class="mt-5 flex gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Simpan</button>
            <a href="{{ route('satuan.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Batal</a>
        </div>
    </form>
@endsection
