@extends('gudang.stok.layout')

@section('title', 'Barang masuk')

@section('content')
    <h1 class="mb-1 text-xl font-semibold">Catat barang masuk</h1>
    <p class="mb-4 text-sm text-gray-600">
        Untuk pencatatan manual (mis. hibah atau koreksi) alasan wajib diisi.
        Penerimaan dari pembelian dicatat melalui menu pembelian.
    </p>

    <form method="POST" action="{{ route('gudang.stok.masuk.store') }}" class="max-w-xl space-y-4 rounded bg-white p-4 shadow">
        @csrf
        @include('gudang.stok._form_fields')

        <div>
            <label for="reason" class="block text-sm font-medium">Alasan</label>
            <textarea id="reason" name="reason" rows="3" required maxlength="500"
                      class="mt-1 w-full rounded border-gray-300 px-3 py-2 shadow-sm">{{ old('reason') }}</textarea>
            @error('reason') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button type="submit" class="rounded bg-blue-700 px-4 py-2 text-white hover:bg-blue-800">Simpan barang masuk</button>
    </form>
@endsection
