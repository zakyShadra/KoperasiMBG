@extends('layouts.guest', ['title' => 'Halaman Tidak Ditemukan'])

@section('content')
    <div class="rounded-[14px] border border-white/[0.07] bg-surface p-6 text-center">
        <p class="text-4xl font-bold">404</p>
        <p class="mt-2 text-sm text-muted">Maaf, halaman yang kamu cari tidak ada atau sudah dipindah.</p>
        <a href="{{ route('warkop.katalog') }}" class="mt-5 inline-block rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Kembali ke Katalog Warkop</a>
    </div>
@endsection
