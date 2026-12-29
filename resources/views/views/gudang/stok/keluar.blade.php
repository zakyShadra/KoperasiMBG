@extends('gudang.stok.layout')

@section('title', 'Barang keluar')

@section('content')
    <h1 class="mb-1 text-xl font-semibold">Catat barang keluar</h1>
    <p class="mb-4 text-sm text-gray-600">
        Pencatatan ini hanya mengurangi stok. Uang masuk dari penjualan dicatat oleh Finance.
    </p>

    <form method="POST" action="{{ route('gudang.stok.keluar.store') }}" class="max-w-xl space-y-4 rounded bg-white p-4 shadow">
        @csrf
        <div>
            <label for="type" class="block text-sm font-medium">Jenis keluar</label>
            <select id="type" name="type" required class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm">
                @foreach (['sale' => 'Penjualan MBG', 'manual_out' => 'Keluar lainnya (rusak, hilang, dll.)'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', 'sale') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        @include('gudang.stok._form_fields')

        <div>
            <label for="reason" class="block text-sm font-medium">Keterangan</label>
            <textarea id="reason" name="reason" rows="3" maxlength="500"
                      class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm">{{ old('reason') }}</textarea>
            <p class="mt-1 text-sm text-gray-600">Wajib diisi untuk jenis "Keluar lainnya".</p>
            @error('reason') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white hover:bg-blue-800">Simpan barang keluar</button>
    </form>
@endsection
