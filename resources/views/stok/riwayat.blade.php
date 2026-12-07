@extends('layouts.app', ['title' => 'Riwayat Pergerakan Stok'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Riwayat Pergerakan Stok</h1>
    <p class="mt-1 text-sm text-muted">Pergerakan barang masuk dan keluar koperasi serta warkop.</p>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif

    <div class="mt-5 flex gap-2">
        <a href="{{ route('stok.riwayat', ['tipe' => 'koperasi']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tipe === 'koperasi' ? 'bg-white text-ink' : 'bg-white/5 hover:bg-white/10' }}">Koperasi</a>
        <a href="{{ route('stok.riwayat', ['tipe' => 'warkop']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tipe === 'warkop' ? 'bg-white text-ink' : 'bg-white/5 hover:bg-white/10' }}">Warkop</a>
    </div>

    <form method="GET" action="{{ route('stok.riwayat') }}" class="mt-4 flex flex-wrap gap-2">
        <input type="hidden" name="tipe" value="{{ $tipe }}">
        <select name="produk" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua produk</option>
            @foreach($produk as $item)
                <option value="{{ $tipe === 'warkop' ? $item->ID_PRODUK_WARKOP : $item->ID_PRODUK_KOPERASI }}" @selected((string) ($filter['produk'] ?? '') === (string) ($tipe === 'warkop' ? $item->ID_PRODUK_WARKOP : $item->ID_PRODUK_KOPERASI))>{{ $tipe === 'warkop' ? $item->NAMA_MENU : $item->NAMA_BARANG }}</option>
            @endforeach
        </select>
        <select name="jenis" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua jenis</option>
            <option value="masuk" @selected(($filter['jenis'] ?? '') === 'masuk')>Masuk</option>
            <option value="keluar" @selected(($filter['jenis'] ?? '') === 'keluar')>Keluar</option>
        </select>
        <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
        <span class="self-center text-sm text-muted">s.d.</span>
        <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
        <button type="submit" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Filter</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">Produk</th>
                    <th class="px-5 py-3">Jenis</th>
                    <th class="px-5 py-3">Jumlah</th>
                    <th class="px-5 py-3">Stok Sebelum</th>
                    <th class="px-5 py-3">Stok Sesudah</th>
                    <th class="px-5 py-3">Sumber</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3">{{ $item->TANGGAL->format('d M Y H:i') }}</td>
                        <td class="px-5 py-3 font-semibold">{{ $tipe === 'warkop' ? $item->product?->NAMA_MENU : $item->product?->NAMA_BARANG }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item->JENIS_PERGERAKAN === 'masuk' ? 'bg-mint/10 text-mint' : 'bg-amber2/10 text-amber2' }}">{{ $item->JENIS_PERGERAKAN }}</span>
                        </td>
                        <td class="px-5 py-3">{{ $item->JUMLAH }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->STOK_SEBELUM ?? '-' }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->STOK_SESUDAH ?? '-' }}</td>
                        <td class="px-5 py-3 text-muted">
                            @if($tipe === 'koperasi' && $item->SUMBER === 'penjualan' && $item->REFERENSI_ID)
                                <a href="{{ route('stok.penjualan.show', $item->REFERENSI_ID) }}" class="text-mint hover:underline">penjualan</a>
                            @else
                                {{ $item->SUMBER ?? '-' }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-5 py-6 text-center text-muted">Belum ada pergerakan stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $movements->links() }}</div>
@endsection
