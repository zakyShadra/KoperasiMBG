@extends('layouts.app', ['title' => 'Detail Pengajuan'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">{{ $pengajuan->NOMOR_PENGAJUAN }}</h1>
            <p class="mt-1 text-sm text-muted">Dibuat oleh {{ $pengajuan->finance?->NAMA }} pada {{ $pengajuan->TANGGAL_PENGAJUAN->format('d M Y') }}
                @if($pengajuan->request)
                    &middot; dari permintaan <a href="{{ route('permintaan-kebutuhan.show', $pengajuan->request) }}" class="text-mint hover:underline">{{ $pengajuan->request->NOMOR_PERMINTAAN }}</a>
                @endif
            </p>
        </div>
        <span class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium capitalize">Status: {{ $pengajuan->STATUS }}</span>
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    @if($pengajuan->manager)
        <p class="mt-4 text-sm text-muted">Diputuskan oleh {{ $pengajuan->manager->NAMA }} pada {{ $pengajuan->TANGGAL_KEPUTUSAN?->format('d M Y') }}@if($pengajuan->CATATAN_KEPUTUSAN): {{ $pengajuan->CATATAN_KEPUTUSAN }}@endif</p>
    @endif

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Produk</th>
                    <th class="px-5 py-3">Dipesan</th>
                    <th class="px-5 py-3">Diterima</th>
                    <th class="px-5 py-3">Sisa</th>
                    <th class="px-5 py-3">Harga Satuan</th>
                    <th class="px-5 py-3">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pengajuan->items as $item)
                    @php($diterima = $pengajuan->jumlahDiterima($item->ID_PRODUK_KOPERASI))
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->product?->NAMA_BARANG }} <span class="text-xs font-normal text-dim">{{ $item->product?->satuan?->SINGKATAN }}</span></td>
                        <td class="px-5 py-3">{{ $item->JUMLAH_DIPESAN }}</td>
                        <td class="px-5 py-3">{{ $diterima }}</td>
                        <td class="px-5 py-3">{{ $item->JUMLAH_DIPESAN - $diterima }}</td>
                        <td class="px-5 py-3">Rp {{ number_format($item->HARGA_SATUAN, 0, ',', '.') }}</td>
                        <td class="px-5 py-3">Rp {{ number_format($item->SUBTOTAL, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t border-white/[0.07] font-bold">
                    <td colspan="5" class="px-5 py-3 text-right">Total</td>
                    <td class="px-5 py-3">Rp {{ number_format($pengajuan->items->sum('SUBTOTAL'), 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>
    </div>

    @if($pengajuan->goodsReceipts->isNotEmpty())
        <h2 class="mt-6 text-sm font-bold">Penerimaan Barang</h2>
        <div class="mt-2 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                        <th class="px-5 py-3">Nomor</th>
                        <th class="px-5 py-3">Tanggal</th>
                        <th class="px-5 py-3">Diterima Oleh</th>
                        <th class="px-5 py-3">Item</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pengajuan->goodsReceipts as $receipt)
                        <tr class="border-b border-white/[0.05] last:border-b-0">
                            <td class="px-5 py-3 font-semibold">{{ $receipt->NOMOR_PENERIMAAN }}</td>
                            <td class="px-5 py-3 text-muted">{{ $receipt->TANGGAL_TERIMA->format('d M Y') }}</td>
                            <td class="px-5 py-3 text-muted">{{ $receipt->gudang?->NAMA }}</td>
                            <td class="px-5 py-3 text-muted">{{ $receipt->items->map(fn ($i) => ($i->product?->NAMA_BARANG ?? '?').' x'.$i->JUMLAH_DITERIMA)->join(', ') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="mt-5 flex flex-wrap gap-2">
        @if($pengajuan->STATUS === 'draft' && auth()->user()->role?->NAMA_ROLE === 'finance')
            <form method="POST" action="{{ route('pengajuan-pembelian.submit', $pengajuan) }}">
                @csrf
                <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Submit ke Manager</button>
            </form>
        @endif
        @if($pengajuan->STATUS === 'menunggu persetujuan' && auth()->user()->role?->NAMA_ROLE === 'manager')
            <form method="POST" action="{{ route('pengajuan-pembelian.decide', $pengajuan) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="text" name="catatan" maxlength="255" placeholder="Catatan keputusan (opsional)" class="w-64 rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <button type="submit" name="keputusan" value="setuju" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Setujui</button>
                <button type="submit" name="keputusan" value="tolak" class="rounded-full bg-red-400/10 px-4 py-2 text-sm font-medium text-red-300 hover:bg-red-400/20">Tolak</button>
            </form>
        @endif
        @if(in_array($pengajuan->STATUS, ['disetujui', 'dalam pemenuhan', 'selesai'], true) && auth()->user()->role?->NAMA_ROLE === 'finance')
            <a href="{{ route('keuangan.create', ['jenis' => 'keluar', 'id_pengajuan' => $pengajuan->ID_PENGAJUAN]) }}" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Catat Uang Keluar</a>
        @endif
        @if(in_array($pengajuan->STATUS, ['disetujui', 'dalam pemenuhan'], true) && auth()->user()->role?->NAMA_ROLE === 'gudang')
            <a href="{{ route('penerimaan-barang.create', $pengajuan) }}" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Terima Barang</a>
        @endif
        <a href="{{ route('pengajuan-pembelian.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Kembali</a>
    </div>
@endsection
