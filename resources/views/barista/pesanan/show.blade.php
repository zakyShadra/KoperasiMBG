@extends('layouts.app', ['title' => 'Pesanan '.$pesanan->NOMOR_PESANAN])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold sm:text-2xl">Pesanan {{ $pesanan->NOMOR_PESANAN }}</h1>
            <p class="mt-1 text-sm text-muted">{{ $pesanan->NAMA_PELANGGAN ?? 'Tanpa nama' }} &middot; {{ $pesanan->SUMBER_PESANAN }} &middot; {{ $pesanan->TANGGAL_PESANAN?->format('d/m/Y H:i') }}</p>
        </div>
        <a href="{{ route('barista.pesanan') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Kembali ke Daftar</a>
    </div>

    @if(session('sukses'))
        <div class="mt-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    <div class="mt-6 rounded-[14px] border border-white/[0.07] bg-surface p-5">
        <dl class="grid gap-3 text-sm sm:grid-cols-2">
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
                <dd class="font-semibold">{{ $pesanan->payment ? $pesanan->payment->METODE_PEMBAYARAN.' ('.$pesanan->payment->STATUS.')' : 'Belum ada (ShopeeFood)' }}</dd>
            </div>
            <div>
                <dt class="text-muted">Dicatat Barista</dt>
                <dd class="font-semibold">{{ $pesanan->barista?->NAMA ?? '-' }}</dd>
            </div>
        </dl>

        <table class="mt-5 w-full text-sm">
            <thead>
                <tr class="border-b border-white/[0.07] text-left text-xs uppercase tracking-wider text-muted">
                    <th class="py-2">Menu</th>
                    <th class="py-2 text-right">Jumlah</th>
                    <th class="py-2 text-right">Harga Satuan</th>
                    <th class="py-2 text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($pesanan->items as $item)
                    <tr class="border-b border-white/[0.05] last:border-b-0">
                        <td class="py-2">{{ $item->product?->NAMA_MENU }}</td>
                        <td class="py-2 text-right">{{ $item->JUMLAH }}</td>
                        <td class="py-2 text-right">Rp {{ number_format($item->HARGA_SATUAN, 0, ',', '.') }}</td>
                        <td class="py-2 text-right">Rp {{ number_format($item->SUBTOTAL, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="mt-4 text-right text-lg font-bold">Total: Rp {{ number_format($pesanan->TOTAL_HARGA, 0, ',', '.') }}</p>
    </div>

    @if(auth()->user()->role?->NAMA_ROLE === 'barista' && in_array($pesanan->STATUS, ['baru', 'diproses'], true))
        <div class="mt-4 flex flex-wrap gap-2">
            @if($pesanan->STATUS === 'baru')
                <form method="POST" action="{{ route('barista.pesanan.status', $pesanan) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="diproses">
                    <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Mulai Diproses</button>
                </form>
            @elseif($pesanan->STATUS === 'diproses')
                <form method="POST" action="{{ route('barista.pesanan.status', $pesanan) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="selesai">
                    <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Tandai Selesai</button>
                </form>
            @endif
            <form method="POST" action="{{ route('barista.pesanan.batal', $pesanan) }}" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.')">
                @csrf
                <button type="submit" class="rounded-full bg-red-400/10 px-4 py-2 text-sm font-medium text-red-300 hover:bg-red-400/20">Batalkan Pesanan</button>
            </form>
        </div>
    @endif
@endsection
