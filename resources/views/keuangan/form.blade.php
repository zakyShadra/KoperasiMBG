@extends('layouts.app', ['title' => 'Catat Transaksi Keuangan'])

@section('content')
    <h1 class="text-xl font-bold sm:text-2xl">Catat Transaksi Keuangan</h1>
    <p class="mt-1 text-sm text-muted">Pencatatan ini tidak mengubah stok.</p>

    @if($errors->any())
        <div class="mt-4 rounded-[10px] border border-red-400/30 bg-red-400/10 px-4 py-3 text-sm text-red-300">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('keuangan.store') }}" class="mt-5 max-w-xl space-y-4">
        @csrf
        <div>
            <label for="jenis_transaksi" class="mb-1 block text-sm font-medium">Jenis Transaksi</label>
            <select id="jenis_transaksi" name="jenis_transaksi" required class="w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <option value="masuk" @selected(old('jenis_transaksi', $jenis) === 'masuk')>Uang Masuk</option>
                <option value="keluar" @selected(old('jenis_transaksi', $jenis) === 'keluar')>Uang Keluar</option>
            </select>
        </div>
        <div>
            <label for="tanggal_transaksi" class="mb-1 block text-sm font-medium">Tanggal Transaksi</label>
            <input type="date" id="tanggal_transaksi" name="tanggal_transaksi" value="{{ old('tanggal_transaksi', now()->toDateString()) }}" required class="w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
        </div>
        <div>
            <label for="nominal" class="mb-1 block text-sm font-medium">Nominal (Rp)</label>
            <input type="number" id="nominal" name="nominal" value="{{ old('nominal') }}" min="1" step="0.01" required class="w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
        </div>
        <div>
            <label for="keterangan" class="mb-1 block text-sm font-medium">Keterangan</label>
            <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" class="w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
        </div>
        <div>
            <label for="id_penjualan" class="mb-1 block text-sm font-medium">Penjualan MBG (opsional, untuk uang masuk)</label>
            <select id="id_penjualan" name="id_penjualan" class="w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <option value="">Tanpa referensi penjualan</option>
                @foreach($daftarPenjualan as $item)
                    <option value="{{ $item->ID_PENJUALAN }}" @selected((string) old('id_penjualan', $sale?->ID_PENJUALAN) === (string) $item->ID_PENJUALAN)>{{ $item->NOMOR_PENJUALAN }} &middot; Rp {{ number_format($item->TOTAL_HARGA, 0, ',', '.') }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="id_pengajuan" class="mb-1 block text-sm font-medium">Pengajuan Pembelian (opsional, untuk uang keluar)</label>
            <select id="id_pengajuan" name="id_pengajuan" class="w-full rounded-[10px] border border-white/10 bg-surface2 px-3 py-2 text-sm focus:border-mint/50 focus:outline-none">
                <option value="">Tanpa referensi pengajuan</option>
                @foreach($daftarPengajuan as $item)
                    <option value="{{ $item->ID_PENGAJUAN }}" @selected((string) old('id_pengajuan', $order?->ID_PENGAJUAN) === (string) $item->ID_PENGAJUAN)>{{ $item->NOMOR_PENGAJUAN }} &middot; {{ $item->STATUS }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-muted">Isi salah satu referensi saja, tidak boleh keduanya sekaligus.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="rounded-full bg-mint px-4 py-2 text-sm font-semibold text-ink">Simpan Transaksi</button>
            <a href="{{ route('keuangan.index') }}" class="rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Batal</a>
        </div>
    </form>
@endsection
