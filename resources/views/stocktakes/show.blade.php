@extends('layouts.koperasi')

@section('title', 'Detail Stock Opname ' . $stocktake->code)

@section('content')
    @php
        $badgeClass = match ($stocktake->status) {
            \App\Models\Stocktake::STATUS_DRAFT => 'bg-slate-100 text-slate-700',
            \App\Models\Stocktake::STATUS_SUBMITTED => 'bg-amber-50 text-amber-700',
            \App\Models\Stocktake::STATUS_VERIFIED => 'bg-emerald-50 text-emerald-700',
            \App\Models\Stocktake::STATUS_RETURNED => 'bg-red-50 text-red-700',
            default => 'bg-slate-100 text-slate-700',
        };
    @endphp

    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('stocktakes.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">
                &larr; Kembali ke Daftar Stock Opname
            </a>
            <div class="mt-1 flex items-center gap-3">
                <h1 class="text-2xl font-bold text-slate-900">{{ $stocktake->code }}</h1>
                <span class="inline-flex rounded-full px-3 py-0.5 text-xs font-semibold {{ $badgeClass }}">
                    {{ $stocktake->statusLabel() }}
                </span>
            </div>
            <p class="text-sm text-slate-600">Tanggal Opname: {{ $stocktake->opname_date->format('d/m/Y') }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($canEdit)
                <a href="{{ route('stocktakes.edit', $stocktake) }}"
                   class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Edit Draft
                </a>
            @endif

            @if ($canSubmit)
                <form method="POST" action="{{ route('stocktakes.submit', $stocktake) }}"
                      onsubmit="return confirm('Serahkan laporan ini ke Finance? Setelah diserahkan, laporan akan terkunci dan tidak dapat diedit.')">
                    @csrf
                    <button type="submit"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
                        Serahkan &amp; Kunci Laporan
                    </button>
                </form>
            @endif

            @if ($canRevise)
                <form method="POST" action="{{ route('stocktakes.revise', $stocktake) }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-amber-700">
                        Buat Laporan Ulang (Revisi)
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="mb-6 grid gap-4 rounded-xl border border-slate-200 bg-white p-5 text-sm shadow-xs sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <p class="text-xs text-slate-500">Dibuat oleh (Gudang)</p>
            <p class="font-medium text-slate-900">{{ $stocktake->creator?->name ?? '-' }}</p>
        </div>
        <div>
            <p class="text-xs text-slate-500">Waktu Diserahkan</p>
            <p class="font-medium text-slate-900">{{ $stocktake->submitted_at?->format('d/m/Y H:i') ?? '-' }}</p>
        </div>
        <div>
            <p class="text-xs text-slate-500">Verifikator (Finance)</p>
            <p class="font-medium text-slate-900">{{ $stocktake->verifier?->name ?? '-' }}</p>
        </div>
        <div>
            <p class="text-xs text-slate-500">Waktu Verifikasi</p>
            <p class="font-medium text-slate-900">{{ $stocktake->verified_at?->format('d/m/Y H:i') ?? '-' }}</p>
        </div>

        @if ($stocktake->notes)
            <div class="sm:col-span-2">
                <p class="text-xs text-slate-500">Catatan Gudang</p>
                <p class="text-slate-700">{{ $stocktake->notes }}</p>
            </div>
        @endif

        @if ($stocktake->verification_note)
            <div class="sm:col-span-2">
                <p class="text-xs text-slate-500">Catatan Finance</p>
                <p class="font-medium {{ $stocktake->isReturned() ? 'text-red-700' : 'text-emerald-700' }}">
                    {{ $stocktake->verification_note }}
                </p>
            </div>
        @endif

        @if ($stocktake->resubmittedFrom)
            <div class="sm:col-span-2">
                <p class="text-xs text-slate-500">Revisi dari Laporan</p>
                <a href="{{ route('stocktakes.show', $stocktake->resubmittedFrom) }}" class="font-mono text-xs font-semibold text-emerald-700 hover:underline">
                    {{ $stocktake->resubmittedFrom->code }}
                </a>
            </div>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-base font-semibold text-slate-900">Rincian Perhitungan Stok</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Produk</th>
                        <th class="px-4 py-3 text-right">Stok Sistem</th>
                        <th class="px-4 py-3 text-right">Stok Fisik</th>
                        <th class="px-4 py-3 text-right">Selisih</th>
                        <th class="px-4 py-3">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($stocktake->items as $item)
                        @php $unitSymbol = $item->product?->baseUnit?->symbol ?? ''; @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $item->product?->name }}</div>
                                <div class="font-mono text-xs text-slate-500">{{ $item->product?->sku }}</div>
                            </td>
                            <td class="px-4 py-3 text-right text-slate-700">
                                {{ number_format($item->system_stock, 0, ',', '.') }} {{ $unitSymbol }}
                            </td>
                            <td class="px-4 py-3 text-right font-medium text-slate-900">
                                {{ number_format($item->physical_stock, 0, ',', '.') }} {{ $unitSymbol }}
                            </td>
                            <td class="px-4 py-3 text-right font-semibold {{ $item->difference > 0 ? 'text-emerald-600' : ($item->difference < 0 ? 'text-red-600' : 'text-slate-500') }}">
                                {{ $item->difference > 0 ? '+' . $item->difference : $item->difference }} {{ $unitSymbol }}
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $item->note ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($canVerify || $canReturn)
        <div class="mt-6 grid gap-6 md:grid-cols-2">
            @if ($canVerify)
                <form method="POST" action="{{ route('stocktakes.verify', $stocktake) }}"
                      class="space-y-3 rounded-xl border border-emerald-200 bg-emerald-50/40 p-5"
                      onsubmit="return confirm('Setujui stock opname ini? Selisih stok akan langsung disesuaikan ke stok sistem.')">
                    @csrf
                    <h3 class="text-base font-semibold text-emerald-900">Setujui &amp; Verifikasi (Finance)</h3>
                    <p class="text-xs text-emerald-800">Stok sistem akan otomatis disesuaikan dengan stok fisik melalui StockService jika terdapat selisih.</p>
                    <div>
                        <label for="verify_note" class="mb-1 block text-xs font-medium text-slate-700">Catatan Verifikasi (Opsional)</label>
                        <textarea id="verify_note" name="verification_note" rows="2"
                                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700">
                        Setujui &amp; Sesuaikan Stok
                    </button>
                </form>
            @endif

            @if ($canReturn)
                <form method="POST" action="{{ route('stocktakes.return', $stocktake) }}"
                      class="space-y-3 rounded-xl border border-red-200 bg-red-50/40 p-5">
                    @csrf
                    <h3 class="text-base font-semibold text-red-900">Kembalikan ke Gudang (Finance)</h3>
                    <p class="text-xs text-red-800">Finance tidak dapat mengubah isi laporan. Berikan catatan agar Gudang membuat laporan ulang.</p>
                    <div>
                        <label for="return_note" class="mb-1 block text-xs font-medium text-slate-700">
                            Catatan Pengembalian <span class="text-red-500">*</span>
                        </label>
                        <textarea id="return_note" name="verification_note" rows="2" required
                                  placeholder="Jelaskan ketidaksesuaian yang ditemukan..."
                                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">{{ old('verification_note') }}</textarea>
                        @error('verification_note')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-700">
                        Kembalikan dengan Catatan
                    </button>
                </form>
            @endif
        </div>
    @endif
@endsection
