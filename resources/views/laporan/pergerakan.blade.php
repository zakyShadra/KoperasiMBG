@extends('layouts.app', ['title' => 'Laporan Barang Masuk dan Keluar'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Laporan Barang Masuk dan Keluar</h1>
    <p class="mt-1 text-sm text-muted">Riwayat pergerakan stok koperasi dan warkop, termasuk penjualan.</p>

    <div class="mt-5 flex gap-2">
        <a href="{{ route('laporan.pergerakan', ['tipe' => 'koperasi']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tipe === 'koperasi' ? 'bg-white text-ink' : 'bg-white/5 hover:bg-white/10' }}">Koperasi</a>
        <a href="{{ route('laporan.pergerakan', ['tipe' => 'warkop']) }}" class="rounded-full px-4 py-2 text-sm font-semibold {{ $tipe === 'warkop' ? 'bg-white text-ink' : 'bg-white/5 hover:bg-white/10' }}">Warkop</a>
    </div>

    <form method="GET" action="{{ route('laporan.pergerakan') }}" class="mt-4 flex flex-wrap gap-2">
        <input type="hidden" name="tipe" value="{{ $tipe }}">
        <select name="produk" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua barang</option>
            @foreach($produk as $item)
                <option value="{{ $tipe === 'warkop' ? $item->ID_PRODUK_WARKOP : $item->ID_PRODUK_KOPERASI }}" @selected((string) ($filter['produk'] ?? '') === (string) ($tipe === 'warkop' ? $item->ID_PRODUK_WARKOP : $item->ID_PRODUK_KOPERASI))>{{ $tipe === 'warkop' ? $item->NAMA_MENU : $item->NAMA_BARANG }}</option>
            @endforeach
        </select>
        <select name="jenis" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua jenis</option>
            <option value="masuk" @selected(($filter['jenis'] ?? '') === 'masuk')>Masuk</option>
            <option value="keluar" @selected(($filter['jenis'] ?? '') === 'keluar')>Keluar</option>
            <option value="opname" @selected(($filter['jenis'] ?? '') === 'opname')>Opname</option>
        </select>
        <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
        <span class="self-center text-sm text-muted">s.d.</span>
        <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
        @if($tipe === 'warkop')
            <select name="sumber" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <option value="">Semua sumber pesanan</option>
                <option value="dine-in" @selected(($filter['sumber'] ?? '') === 'dine-in')>Dine-in</option>
                <option value="walk-in" @selected(($filter['sumber'] ?? '') === 'walk-in')>Walk-in</option>
                <option value="ShopeeFood" @selected(($filter['sumber'] ?? '') === 'ShopeeFood')>ShopeeFood</option>
            </select>
        @endif
        <select name="status" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua status</option>
            @if($tipe === 'warkop')
                <option value="baru" @selected(($filter['status'] ?? '') === 'baru')>Baru</option>
                <option value="diproses" @selected(($filter['status'] ?? '') === 'diproses')>Diproses</option>
                <option value="selesai" @selected(($filter['status'] ?? '') === 'selesai')>Selesai</option>
                <option value="dibatalkan" @selected(($filter['status'] ?? '') === 'dibatalkan')>Dibatalkan</option>
            @else
                <option value="selesai" @selected(($filter['status'] ?? '') === 'selesai')>Selesai</option>
            @endif
        </select>
        <button type="submit" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Filter</button>
    </form>

    <div class="mt-3 flex gap-2">
        <a href="{{ route('laporan.pergerakan.ekspor', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Unduh PDF</a>
        <a href="{{ route('laporan.pergerakan.ekspor', array_merge(request()->query(), ['format' => 'csv'])) }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-semibold hover:bg-white/10">Unduh CSV (Excel)</a>
    </div>

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">Barang</th>
                    <th class="px-5 py-3">Jenis</th>
                    <th class="px-5 py-3">Jumlah</th>
                    <th class="px-5 py-3">Pencatat</th>
                    <th class="px-5 py-3">Referensi</th>
                    @if($tipe === 'warkop')
                        <th class="px-5 py-3">Sumber Pesanan</th>
                        <th class="px-5 py-3">Status Pesanan</th>
                    @endif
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
                        <td class="px-5 py-3 text-muted">{{ $item->user?->NAMA ?? '-' }}</td>
                        <td class="px-5 py-3 text-muted">
                            @if($tipe === 'koperasi' && $item->SUMBER === 'penjualan' && $item->NOMOR_PENJUALAN)
                                <a href="{{ route('stok.penjualan.show', $item->REFERENSI_ID) }}" class="text-mint hover:underline">{{ $item->NOMOR_PENJUALAN }}</a>
                            @elseif($tipe === 'koperasi' && $item->SUMBER === 'goods_receipt')
                                penerimaan #{{ $item->REFERENSI_ID }}
                            @elseif($tipe === 'koperasi' && $item->SUMBER === 'stocktake')
                                opname #{{ $item->REFERENSI_ID }}
                            @elseif($tipe === 'warkop' && $item->NOMOR_PESANAN)
                                {{ $item->NOMOR_PESANAN }}
                            @else
                                {{ $item->SUMBER ?? '-' }}
                            @endif
                        </td>
                        @if($tipe === 'warkop')
                            <td class="px-5 py-3 text-muted">{{ $item->SUMBER_PESANAN ?? '-' }}</td>
                            <td class="px-5 py-3 text-muted">{{ $item->STATUS ?? '-' }}</td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $tipe === 'warkop' ? 8 : 6 }}" class="px-5 py-6 text-center text-muted">Belum ada pergerakan stok pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $movements->links() }}</div>
@endsection
