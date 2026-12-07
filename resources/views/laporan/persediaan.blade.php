@extends('layouts.app', ['title' => 'Laporan Persediaan'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Laporan Persediaan Barang</h1>
    <p class="mt-1 text-sm text-muted">Stok koperasi dan warkop saat ini, terpisah sesuai bagiannya.</p>

    <form method="GET" action="{{ route('laporan.persediaan') }}" class="mt-5 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Cari nama atau kode..." class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
        <select name="kategori" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua kategori</option>
            @foreach($kategori as $item)
                <option value="{{ $item->ID_KATEGORI }}" @selected((string) ($filter['kategori'] ?? '') === (string) $item->ID_KATEGORI)>{{ $item->NAMA_KATEGORI }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua status</option>
            <option value="menipis" @selected(($filter['status'] ?? '') === 'menipis')>Menipis</option>
            <option value="aman" @selected(($filter['status'] ?? '') === 'aman')>Aman</option>
        </select>
        <button type="submit" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Filter</button>
    </form>

    <div class="mt-3 flex gap-2">
        <a href="{{ route('laporan.persediaan.ekspor', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Unduh PDF</a>
        <a href="{{ route('laporan.persediaan.ekspor', array_merge(request()->query(), ['format' => 'csv'])) }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-semibold hover:bg-white/10">Unduh CSV (Excel)</a>
    </div>

    <h2 class="mt-6 text-base font-bold">Koperasi</h2>
    <p class="mt-1 text-sm text-muted">{{ $totalKoperasi['barang'] }} barang, total stok {{ $totalKoperasi['stok'] }}.</p>

    <div class="mt-3 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Kode</th>
                    <th class="px-5 py-3">Barang</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Satuan</th>
                    <th class="px-5 py-3">Harga Jual</th>
                    <th class="px-5 py-3">Stok</th>
                    <th class="px-5 py-3">Minimum</th>
                    <th class="px-5 py-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($koperasi as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->KODE_BARANG }}</td>
                        <td class="px-5 py-3 font-semibold">{{ $item->NAMA_BARANG }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->kategori?->NAMA_KATEGORI ?? '-' }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->satuan?->NAMA_SATUAN ?? '-' }}</td>
                        <td class="px-5 py-3">Rp {{ number_format($item->HARGA_JUAL, 0, ',', '.') }}</td>
                        <td class="px-5 py-3">{{ $item->STOK_SAAT_INI ?? 0 }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->STOK_MINIMUM ?? 0 }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ ($item->STOK_SAAT_INI ?? 0) <= ($item->STOK_MINIMUM ?? 0) ? 'bg-amber2/10 text-amber2' : 'bg-mint/10 text-mint' }}">{{ ($item->STOK_SAAT_INI ?? 0) <= ($item->STOK_MINIMUM ?? 0) ? 'Menipis' : 'Aman' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-6 text-center text-muted">Belum ada barang pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $koperasi->links() }}</div>

    <h2 class="mt-8 text-base font-bold">Warkop</h2>
    <p class="mt-1 text-sm text-muted">{{ $totalWarkop['barang'] }} barang, total stok {{ $totalWarkop['stok'] }}.</p>

    <div class="mt-3 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Kode</th>
                    <th class="px-5 py-3">Menu</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Satuan</th>
                    <th class="px-5 py-3">Harga Jual</th>
                    <th class="px-5 py-3">Stok</th>
                    <th class="px-5 py-3">Minimum</th>
                    <th class="px-5 py-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($warkop as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->KODE_BARANG }}</td>
                        <td class="px-5 py-3 font-semibold">{{ $item->NAMA_MENU }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->kategori?->NAMA_KATEGORI ?? '-' }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->satuan?->NAMA_SATUAN ?? '-' }}</td>
                        <td class="px-5 py-3">Rp {{ number_format($item->HARGA_JUAL, 0, ',', '.') }}</td>
                        <td class="px-5 py-3">{{ $item->STOK_SAAT_INI ?? 0 }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->STOK_MINIMUM ?? 0 }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ ($item->STOK_SAAT_INI ?? 0) <= ($item->STOK_MINIMUM ?? 0) ? 'bg-amber2/10 text-amber2' : 'bg-mint/10 text-mint' }}">{{ ($item->STOK_SAAT_INI ?? 0) <= ($item->STOK_MINIMUM ?? 0) ? 'Menipis' : 'Aman' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-6 text-center text-muted">Belum ada barang pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $warkop->links() }}</div>
@endsection
