@extends('layouts.koperasi')

@section('title', 'RPT-03 Laporan Keuangan')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <a href="{{ route('reports.index') }}" class="text-xs font-medium text-emerald-700 hover:underline">&larr; Pusat Laporan</a>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">RPT-03: Laporan Keuangan</h1>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('reports.financial.pdf', request()->query()) }}"
               class="rounded-lg bg-red-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-red-700">
                Ekspor PDF
            </a>
            <a href="{{ route('reports.financial.excel', request()->query()) }}"
               class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                Ekspor Excel (.xlsx)
            </a>
        </div>
    </div>

    @if (! $tableReady)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Tabel transaksi keuangan (<code>financial_transactions</code>) belum dimigrasi. Laporan akan otomatis menampilkan data begitu modul keuangan di-merge.
        </div>
    @endif

    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4">
            <p class="text-xs text-emerald-700">Total Uang Masuk</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">Rp{{ number_format($summary['total_in'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50/40 p-4">
            <p class="text-xs text-red-700">Total Uang Keluar</p>
            <p class="mt-1 text-xl font-bold text-red-700">Rp{{ number_format($summary['total_out'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs text-slate-500">Selisih Bersih</p>
            <p class="mt-1 text-xl font-bold text-slate-900">Rp{{ number_format($summary['net_balance'], 0, ',', '.') }}</p>
        </div>
    </div>

    <x-table-filter :action="route('reports.financial')" search-placeholder="Cari keterangan transaksi...">
        <x-slot:filters>
            <div class="w-full md:w-40">
                <label for="date_from" class="mb-1 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            </div>
            <div class="w-full md:w-40">
                <label for="date_to" class="mb-1 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            </div>
            <div class="w-full md:w-40">
                <label for="type" class="mb-1 block text-xs font-medium text-slate-600">Jenis</label>
                <select id="type" name="type" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm">
                    <option value="">Semua</option>
                    <option value="in" @selected(request('type') === 'in')>Uang Masuk</option>
                    <option value="out" @selected(request('type') === 'out')>Uang Keluar</option>
                </select>
            </div>
        </x-slot:filters>
    </x-table-filter>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Jenis</th>
                        <th class="px-4 py-3 text-right">Nominal</th>
                        <th class="px-4 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($transactions as $row)
                        @php $isIncome = in_array(strtolower((string) ($row->type ?? '')), ['in', 'income', 'masuk'], true); @endphp
                        <tr>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $row->transaction_date ?? $row->created_at ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $isIncome ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                                    {{ $isIncome ? 'Masuk' : 'Keluar' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold {{ $isIncome ? 'text-emerald-700' : 'text-red-700' }}">
                                Rp{{ number_format((float) ($row->amount ?? 0), 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $row->description ?? $row->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-500">Tidak ada transaksi keuangan sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 pb-4">
            <x-table-pagination :paginator="$transactions" />
        </div>
    </div>
@endsection
