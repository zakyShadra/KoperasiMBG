@extends('gudang.stok.layout')

@section('title', 'Riwayat stok')

@section('content')
    <h1 class="mb-4 text-xl font-semibold">Riwayat pergerakan stok</h1>

    <form method="GET" action="{{ route('gudang.stok.riwayat') }}" class="mb-4 grid gap-3 rounded bg-white p-4 shadow sm:grid-cols-5">
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama atau SKU"
               class="rounded border-gray-300 px-3 py-2 sm:col-span-2" aria-label="Cari nama atau SKU">
        <select name="type" class="rounded border-gray-300 px-3 py-2" aria-label="Jenis">
            <option value="">Semua jenis</option>
            @foreach ($types as $value => $label)
                <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="rounded border-gray-300 px-3 py-2" aria-label="Dari tanggal">
        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="rounded border-gray-300 px-3 py-2" aria-label="Sampai tanggal">
        <div class="sm:col-span-5">
            <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white hover:bg-blue-800">Terapkan</button>
            <a href="{{ route('gudang.stok.riwayat') }}" class="ml-2 text-sm text-gray-600 hover:underline">Reset</a>
        </div>
        @error('to') <p class="text-sm text-red-600 sm:col-span-5">{{ $message }}</p> @enderror
    </form>

    <div class="overflow-x-auto rounded bg-white shadow">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b bg-gray-100">
                <tr>
                    <th class="px-3 py-2">Waktu</th>
                    <th class="px-3 py-2">Barang</th>
                    <th class="px-3 py-2">Jenis</th>
                    <th class="px-3 py-2 text-right">Jumlah</th>
                    <th class="px-3 py-2 text-right">Perubahan (dasar)</th>
                    <th class="px-3 py-2 text-right">Stok sebelum</th>
                    <th class="px-3 py-2 text-right">Stok sesudah</th>
                    <th class="px-3 py-2">Pelaku</th>
                    <th class="px-3 py-2">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr class="border-b last:border-0">
                        <td class="px-3 py-2 whitespace-nowrap">{{ $movement->moved_at->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-2">{{ $movement->product->name }}</td>
                        <td class="px-3 py-2">{{ $movement->typeLabel() }}</td>
                        <td class="px-3 py-2 text-right">{{ $movement->quantity }} {{ $movement->unit?->symbol }}</td>
                        <td class="px-3 py-2 text-right {{ $movement->isIncoming() ? 'text-green-700' : 'text-red-700' }}">
                            {{ $movement->isIncoming() ? '+' : '' }}{{ $movement->base_quantity }}
                        </td>
                        <td class="px-3 py-2 text-right">{{ $movement->stock_before }}</td>
                        <td class="px-3 py-2 text-right">{{ $movement->stock_after }}</td>
                        <td class="px-3 py-2">{{ $movement->creator?->name ?? '-' }}</td>
                        <td class="px-3 py-2">{{ $movement->reason ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-3 py-6 text-center text-gray-500">Belum ada pergerakan stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $movements->links() }}</div>
@endsection
hit