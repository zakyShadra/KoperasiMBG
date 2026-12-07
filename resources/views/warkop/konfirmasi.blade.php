@extends('layouts.warkop', ['title' => 'Pesanan '.$pesanan->NOMOR_PESANAN])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Pesanan {{ $pesanan->NOMOR_PESANAN }}</h1>
    <p class="mt-1 text-sm text-muted">Pesananmu sudah diterima barista. Tunggu di meja, pesanan akan diantar.</p>

    <div class="mt-6 rounded-[14px] border border-white/[0.07] bg-surface p-5">
        <dl class="grid gap-3 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-muted">Nama Pelanggan</dt>
                <dd class="font-semibold">{{ $pesanan->NAMA_PELANGGAN }}</dd>
            </div>
            <div>
                <dt class="text-muted">Meja</dt>
                <dd class="font-semibold">{{ $pesanan->table ? 'Meja '.$pesanan->table->NOMOR_MEJA : '-' }}</dd>
            </div>
            <div>
                <dt class="text-muted">Status Pesanan</dt>
                <dd class="font-semibold capitalize">{{ $pesanan->STATUS }}</dd>
            </div>
            <div>
                <dt class="text-muted">Pembayaran</dt>
                <dd class="font-semibold">{{ $pesanan->payment ? $pesanan->payment->METODE_PEMBAYARAN.' ('.$pesanan->payment->STATUS.')' : '-' }}</dd>
            </div>
        </dl>

        <table class="mt-5 w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="py-2">Menu</th>
                    <th class="py-2 text-right">Jumlah</th>
                    <th class="py-2 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pesanan->items as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="py-2">{{ $item->product?->NAMA_MENU }}</td>
                        <td class="py-2 text-right">{{ $item->JUMLAH }}</td>
                        <td class="py-2 text-right">Rp {{ number_format($item->SUBTOTAL, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="mt-4 text-right text-lg font-bold">Total: Rp {{ number_format($pesanan->TOTAL_HARGA, 0, ',', '.') }}</p>
    </div>

    <a href="{{ route('warkop.katalog') }}" class="mt-5 inline-block rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Kembali ke Katalog</a>
@endsection
