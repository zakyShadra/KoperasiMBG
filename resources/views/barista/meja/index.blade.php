@extends('layouts.app', ['title' => 'Daftar Meja'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Daftar Meja</h1>
    <p class="mt-1 text-sm text-muted">Tautan tiap meja bisa dibuka atau dibagikan ke pelanggan, sama seperti memindai kode QR meja.</p>

    <div class="mt-6 overflow-x-auto rounded-[14px] border border-white/[0.07] bg-surface">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="px-5 py-3">Meja</th>
                    <th class="px-5 py-3">Kode QR</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Tautan Pesan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($meja as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="px-5 py-3 font-semibold">Meja {{ $item->NOMOR_MEJA }}</td>
                        <td class="px-5 py-3">{{ $item->KODE_QR }}</td>
                        <td class="px-5 py-3 capitalize">{{ $item->STATUS }}</td>
                        <td class="px-5 py-3">
                            <a href="{{ route('warkop.meja', $item->KODE_QR) }}" target="_blank" class="text-mint hover:underline">{{ url('/warkop/meja/'.$item->KODE_QR) }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-6 text-center text-muted">Belum ada meja.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
