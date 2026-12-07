@extends('layouts.app', ['title' => 'Verifikasi Opname'])

@section('content')
    <div>
        <h1 class="text-xl font-bold sm:text-2xl">Verifikasi Opname</h1>
        <p class="mt-1 text-sm text-muted">Opname yang diserahkan Gudang dan menunggu keputusan Finance. Finance hanya memverifikasi atau mengembalikan, tidak mengubah isi laporan.</p>
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    <div class="mt-4 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Nomor</th>
                    <th class="px-5 py-3">Tanggal</th>
                    <th class="px-5 py-3">Dibuat Oleh</th>
                    <th class="px-5 py-3">Jumlah Item</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($opname as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">{{ $item->NOMOR_OPNAME }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->TANGGAL_OPNAME->format('d M Y') }}</td>
                        <td class="px-5 py-3 text-muted">{{ $item->gudang?->NAMA }}</td>
                        <td class="px-5 py-3">{{ $item->items->count() }}</td>
                        <td class="px-5 py-3 text-right"><a href="{{ route('stock-opname.show', $item) }}" class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium hover:bg-white/10">Periksa</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-6 text-center text-muted">Tidak ada opname yang menunggu verifikasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $opname->links() }}</div>
@endsection
