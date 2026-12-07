@extends('layouts.app', ['title' => 'Detail Opname'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">{{ $opname->NOMOR_OPNAME }}</h1>
            <p class="mt-1 text-sm text-muted">Dibuat oleh {{ $opname->gudang?->NAMA }} pada {{ $opname->TANGGAL_OPNAME->format('d M Y') }}</p>
        </div>
        <span class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium capitalize">Status: {{ $opname->STATUS }}</span>
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    @if($opname->STATUS === 'dikembalikan' && $opname->CATATAN_FINANCE)
        <div class="mt-4 rounded-[10px] border border-amber-400/30 bg-amber-400/10 px-4 py-3 text-sm text-amber-200">Dikembalikan Finance: {{ $opname->CATATAN_FINANCE }} Buat opname baru untuk mengirim ulang.</div>
    @endif
    @if($opname->finance)
        <p class="mt-4 text-sm text-muted">Diverifikasi/dikembalikan oleh {{ $opname->finance?->NAMA }} pada {{ $opname->TANGGAL_VERIFIKASI?->format('d M Y') }}</p>
    @endif

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Produk</th>
                    <th class="px-5 py-3">Stok Sistem</th>
                    <th class="px-5 py-3">Stok Fisik</th>
                    <th class="px-5 py-3">Selisih</th>
                </tr>
            </thead>
            <tbody>
                @foreach($opname->items as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->product?->NAMA_BARANG }} <span class="text-xs font-normal text-dim">{{ $item->product?->satuan?->SINGKATAN }}</span></td>
                        <td class="px-5 py-3">{{ $item->STOK_SISTEM }}</td>
                        <td class="px-5 py-3">{{ $item->STOK_FISIK }}</td>
                        <td class="px-5 py-3 font-semibold {{ $item->SELISIH !== 0 ? 'text-amber-200' : '' }}">{{ $item->SELISIH > 0 ? '+' : '' }}{{ $item->SELISIH }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-5 flex flex-wrap gap-2">
        @if($opname->STATUS === 'draft' && auth()->user()->role?->NAMA_ROLE === 'gudang')
            <a href="{{ route('stock-opname.edit', $opname) }}" class="rounded-full bg-white px-4 py-2 text-sm font-semibold text-ink">Ubah Opname</a>
            <form method="POST" action="{{ route('stock-opname.submit', $opname) }}">
                @csrf
                <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Serahkan ke Finance</button>
            </form>
            <form method="POST" action="{{ route('stock-opname.destroy', $opname) }}" onsubmit="return confirm('Hapus opname ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium text-red-300 hover:bg-white/10">Hapus</button>
            </form>
        @endif
        @if($opname->STATUS === 'diserahkan' && auth()->user()->role?->NAMA_ROLE === 'finance')
            <form method="POST" action="{{ route('stock-opname.decide', $opname) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <input type="text" name="catatan" maxlength="255" placeholder="Catatan Finance (wajib bila dikembalikan)" class="w-80 rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <button type="submit" name="keputusan" value="verifikasi" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Verifikasi</button>
                <button type="submit" name="keputusan" value="kembalikan" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Kembalikan</button>
            </form>
        @endif
        <a href="{{ route('stock-opname.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Kembali</a>
    </div>
@endsection
