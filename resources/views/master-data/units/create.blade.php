@extends('layouts.koperasi')

@section('title', 'Tambah Satuan')

@section('content')
    <div class="mx-auto max-w-xl">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Tambah Satuan</h1>
            <p class="text-sm text-slate-600">Buat satuan baru untuk produk Koperasi.</p>
        </div>

        <form method="POST" action="{{ route('units.store') }}"
              class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            @csrf

            <div>
                <label for="name" class="mb-1 block text-sm font-medium text-slate-700">
                    Nama Satuan <span class="text-red-500">*</span>
                </label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Contoh: Kilogram, Dus, Pcs"
                    required
                    maxlength="50"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="symbol" class="mb-1 block text-sm font-medium text-slate-700">
                    Simbol <span class="text-red-500">*</span>
                </label>
                <input
                    id="symbol"
                    type="text"
                    name="symbol"
                    value="{{ old('symbol') }}"
                    placeholder="Contoh: kg, dus, pcs"
                    required
                    maxlength="15"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('symbol')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <a href="{{ route('units.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
@endsection
