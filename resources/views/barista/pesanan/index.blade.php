@extends('layouts.app', ['title' => 'Pesanan Barista'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">Pesanan Masuk</h1>
            <p class="mt-1 text-sm text-muted">Pesanan dine-in, walk-in, dan ShopeeFood.</p>
        </div>
        @if(auth()->user()->role?->NAMA_ROLE === 'barista')
            <a href="{{ route('barista.pesanan.create') }}" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Pesanan Manual</a>
        @endif
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('barista.pesanan') }}" class="mt-5 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari nama pelanggan atau nomor pesanan..." class="w-full max-w-sm rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm placeholder:text-dim focus:border-mint/50 focus:outline-none">
        <select name="status" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua status</option>
            @foreach(['baru', 'diproses', 'selesai', 'dibatalkan'] as $status)
                <option value="{{ $status }}" @selected(($filter['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <select name="sumber" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua sumber</option>
            @foreach(['dine-in', 'walk-in', 'ShopeeFood'] as $sumber)
                <option value="{{ $sumber }}" @selected(($filter['sumber'] ?? '') === $sumber)>{{ $sumber }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Cari</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Nomor / Pelanggan</th>
                    <th class="px-5 py-3">Sumber</th>
                    <th class="px-5 py-3">Meja</th>
                    <th class="px-5 py-3">Total</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesanan as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3">
                            <p class="font-semibold">{{ $item->NOMOR_PESANAN }}</p>
                            <p class="text-xs text-dim">{{ $item->NAMA_PELANGGAN ?? '-' }}</p>
                        </td>
                        <td class="px-5 py-3 text-muted">{{ $item->SUMBER_PESANAN }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->table ? 'Meja '.$item->table->NOMOR_MEJA : '-' }}</td>
                        <td class="px-5 py-3">Rp {{ number_format($item->TOTAL_HARGA, 0, ',', '.') }}</td>
                        <td class="px-5 py-3 capitalize">{{ $item->STATUS }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->TANGGAL_PESANAN?->format('d/m/Y H:i') }}</td>
                        <td class="px-5 py-3 text-right">
                            <a href="{{ route('barista.pesanan.show', $item) }}" class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium hover:bg-white/10">Lihat</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-muted">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $pesanan->links() }}</div>
@endsection
