@extends('layouts.app', ['title' => 'Laporan Stock Opname'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Laporan Stock Opname</h1>
    <p class="mt-1 text-sm text-muted">Hasil opname, selisih stok sistem dan fisik, serta status verifikasi.</p>

    <div class="mt-5 grid gap-3 sm:grid-cols-2">
        <div class="rounded-[14px] border border-white/[0.07] bg-surface p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Total Item Selisih</p>
            <p class="mt-1 text-xl font-bold">{{ $totalItemSelisih }} item</p>
        </div>
        <div class="rounded-[14px] border border-white/[0.07] bg-surface p-4">
            <p class="text-xs font-semibold uppercase tracking-wider text-muted">Total Nilai Selisih</p>
            <p class="mt-1 text-xl font-bold">Rp {{ number_format($totalNilaiSelisih, 0, ',', '.') }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('laporan.opname') }}" class="mt-5 flex flex-wrap gap-2">
        <input type="date" name="dari" value="{{ $filter['dari'] ?? '' }}" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
        <span class="self-center text-sm text-muted">s.d.</span>
        <input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
        <select name="status" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua status</option>
            <option value="draft" @selected(($filter['status'] ?? '') === 'draft')>Draft</option>
            <option value="diserahkan" @selected(($filter['status'] ?? '') === 'diserahkan')>Diserahkan</option>
            <option value="diverifikasi" @selected(($filter['status'] ?? '') === 'diverifikasi')>Diverifikasi</option>
            <option value="dikembalikan" @selected(($filter['status'] ?? '') === 'dikembalikan')>Dikembalikan</option>
        </select>
        <select name="produk" class="rounded-full border border-white/[0.07] bg-surface px-4 py-2 text-sm focus:border-mint/50 focus:outline-none">
            <option value="">Semua barang</option>
            @foreach($produk as $item)
                <option value="{{ $item->ID_PRODUK_KOPERASI }}" @selected((string) ($filter['produk'] ?? '') === (string) $item->ID_PRODUK_KOPERASI)>{{ $item->NAMA_BARANG }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Filter</button>
    </form>

    <div class="mt-3 flex gap-2">
        <a href="{{ route('laporan.opname.ekspor', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Unduh PDF</a>
        <a href="{{ route('laporan.opname.ekspor', array_merge(request()->query(), ['format' => 'csv'])) }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-semibold hover:bg-white/10">Unduh CSV (Excel)</a>
    </div>

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">No. Opname</th>
                    <th class="px-5 py-3">Barang</th>
                    <th class="px-5 py-3">Stok Sistem</th>
                    <th class="px-5 py-3">Stok Fisik</th>
                    <th class="px-5 py-3">Selisih</th>
                    <th class="px-5 py-3">Status Verifikasi</th>
                    <th class="px-5 py-3">Verifikator</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 text-muted">{{ \Carbon\Carbon::parse($item->TANGGAL_OPNAME)->format('d M Y') }}</td>
                        <td class="px-5 py-3 font-semibold">{{ $item->NOMOR_OPNAME }}</td>
                        <td class="px-5 py-3 font-semibold">{{ $item->product?->NAMA_BARANG ?? '-' }}</td>
                        <td class="px-5 py-3">{{ $item->STOK_SISTEM }}</td>
                        <td class="px-5 py-3">{{ $item->STOK_FISIK }}</td>
                        <td class="px-5 py-3 {{ $item->SELISIH !== 0 ? 'font-semibold text-amber2' : 'text-muted' }}">{{ $item->SELISIH }}</td>
                        <td class="px-5 py-3">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $item->STATUS === 'diverifikasi' ? 'bg-mint/10 text-mint' : ($item->STATUS === 'dikembalikan' ? 'bg-amber2/10 text-amber2' : 'bg-white/5 text-muted') }}">{{ $item->STATUS }}</span>
                        </td>
                        <td class="px-5 py-3 text-muted">{{ $item->stocktake?->finance?->NAMA ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-5 py-6 text-center text-muted">Belum ada hasil opname pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $items->links() }}</div>
@endsection
