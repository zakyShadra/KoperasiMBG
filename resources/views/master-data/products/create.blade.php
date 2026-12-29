@extends('layouts.koperasi')

@section('title', 'Tambah Produk Koperasi')

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Tambah Produk Koperasi</h1>
            <p class="text-sm text-slate-600">Tambahkan produk baru beserta satuan konversi, harga, barcode, dan batas minimum stok.</p>
        </div>

        <form method="POST" action="{{ route('products.store') }}"
              class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            @csrf

            @include('master-data.products._form')

            <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
                <a href="{{ route('products.index') }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
                    Simpan Produk
                </button>
            </div>
        </form>
    </div>
@endsection
