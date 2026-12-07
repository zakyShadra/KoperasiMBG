@extends('layouts.app', ['title' => 'Notifikasi'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Notifikasi</h1>
    <p class="mt-1 text-sm text-muted">Semua notifikasi untuk Anda, terbaru di atas.</p>

    <div class="mt-6 rounded-[14px] border border-white/[0.07] bg-surface p-5">
        @forelse($notifikasi as $item)
            <div class="flex items-start justify-between gap-4 border-t border-white/[0.07] pt-4 first:mt-0 first:border-t-0 first:pt-0 mt-4">
                <div class="min-w-0">
                    <p class="text-sm font-semibold">{{ $item->JUDUL }}</p>
                    @if($item->PESAN)
                        <p class="mt-0.5 text-sm text-muted">{{ $item->PESAN }}</p>
                    @endif
                    <p class="mt-1 text-xs text-dim">{{ $item->TANGGAL->format('d M Y H:i') }} &middot; {{ $item->JENIS_NOTIFIKASI }}</p>
                </div>
                @if(! $item->STATUS_BACA)
                    <form method="POST" action="{{ route('notifikasi.baca', $item) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-ink">Tandai dibaca</button>
                    </form>
                @else
                    <span class="shrink-0 rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium text-muted">Sudah dibaca</span>
                @endif
            </div>
        @empty
            <p class="text-sm text-muted">Belum ada notifikasi.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifikasi->links() }}</div>
@endsection
