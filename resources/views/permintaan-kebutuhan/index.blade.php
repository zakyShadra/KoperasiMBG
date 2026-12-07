@extends('layouts.app', ['title' => 'Permintaan Kebutuhan'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">Permintaan Kebutuhan</h1>
            <p class="mt-1 text-sm text-muted">Permintaan barang dari Gudang untuk diproses Finance.</p>
        </div>
        @if(auth()->user()->role?->NAMA_ROLE === 'gudang')
            <a href="{{ route('permintaan-kebutuhan.create') }}" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Buat Permintaan</a>
        @endif
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('permintaan-kebutuhan.index') }}" class="mt-5 flex flex-wrap gap-2">
        <select name="status" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua status</option>
            @foreach(['draft', 'diajukan', 'diproses', 'selesai'] as $pilihan)
                <option value="{{ $pilihan }}" @selected($status === $pilihan)>{{ ucfirst($pilihan) }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Filter</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Nomor</th>
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">Dibuat Oleh</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($permintaan as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->NOMOR_PERMINTAAN }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->TANGGAL_PERMINTAAN->format('d M Y') }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->gudang?->NAMA }}</td>
                        <td class="px-5 py-3"><span class="rounded-full bg-white/5 px-3 py-1 text-xs font-medium capitalize">{{ $item->STATUS }}</span></td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('permintaan-kebutuhan.show', $item) }}" class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium hover:bg-white/10">Lihat</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-muted">Belum ada permintaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $permintaan->links() }}</div>
@endsection
