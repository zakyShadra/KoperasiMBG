@props(['paginator'])

@if ($paginator->total() > 0)
    <div class="mt-4 flex flex-col items-center justify-between gap-3 border-t border-slate-200 pt-4 text-sm text-slate-600 sm:flex-row">
        <p>
            Menampilkan
            <span class="font-medium text-slate-900">{{ $paginator->firstItem() }}</span>
            &ndash;
            <span class="font-medium text-slate-900">{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-medium text-slate-900">{{ $paginator->total() }}</span>
            data
        </p>

        @if ($paginator->hasPages())
            <div>
                {{ $paginator->withQueryString()->links() }}
            </div>
        @endif
    </div>
@endif
