@props([
    'action',
    'resetUrl' => null,
    'searchName' => 'search',
    'searchPlaceholder' => 'Cari data...',
    'perPageOptions' => [10, 25, 50],
])

@php
    $resetUrl = $resetUrl ?? $action;
    $currentSearch = request($searchName, '');
    $currentPerPage = (int) request('per_page', $perPageOptions[0] ?? 10);
    $hasActiveFilter = collect(request()->except(['page', 'per_page']))
        ->filter(fn ($value) => $value !== null && $value !== '')
        ->isNotEmpty();
@endphp

<form method="GET" action="{{ $action }}" class="mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
    <div class="flex flex-col gap-3 md:flex-row md:items-end">
        <div class="flex-1">
            <label for="{{ $searchName }}" class="mb-1 block text-xs font-medium text-slate-600">
                Pencarian
            </label>
            <input
                id="{{ $searchName }}"
                type="text"
                name="{{ $searchName }}"
                value="{{ $currentSearch }}"
                placeholder="{{ $searchPlaceholder }}"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
            >
        </div>

        @if (isset($filters))
            {{ $filters }}
        @endif

        <div class="w-full md:w-32">
            <label for="per_page" class="mb-1 block text-xs font-medium text-slate-600">
                Tampilkan
            </label>
            <select
                id="per_page"
                name="per_page"
                onchange="this.form.submit()"
                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
            >
                @foreach ($perPageOptions as $option)
                    <option value="{{ $option }}" @selected($currentPerPage === (int) $option)>
                        {{ $option }} baris
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="submit"
                class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-700"
            >
                Terapkan
            </button>

            @if ($hasActiveFilter)
                <a
                    href="{{ $resetUrl }}"
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    Reset
                </a>
            @endif
        </div>
    </div>
</form>
