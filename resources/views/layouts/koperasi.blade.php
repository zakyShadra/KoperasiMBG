<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Master Data') — Koperasi MBG</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3 sm:px-6">
            <div class="flex items-center gap-6">
                <a href="{{ route('categories.index') }}" class="text-lg font-bold tracking-tight text-emerald-700">
                    Koperasi MBG
                </a>
                <nav class="flex items-center gap-1 text-sm font-medium">
                    <a href="{{ route('products.index') }}"
                       class="rounded-lg px-3 py-2 transition {{ request()->routeIs('products.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Produk
                    </a>
                    <a href="{{ route('categories.index') }}"
                       class="rounded-lg px-3 py-2 transition {{ request()->routeIs('categories.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Kategori
                    </a>
                    <a href="{{ route('units.index') }}"
                       class="rounded-lg px-3 py-2 transition {{ request()->routeIs('units.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Satuan
                    </a>
                    <a href="{{ route('stocktakes.index') }}"
                       class="rounded-lg px-3 py-2 transition {{ request()->routeIs('stocktakes.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Stock Opname
                    </a>
                    <a href="{{ route('reports.index') }}"
                       class="rounded-lg px-3 py-2 transition {{ request()->routeIs('reports.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Laporan
                    </a>
                </nav>
            </div>
            <span class="text-xs font-medium text-slate-500">Modul Master Data</span>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
        @if (session('success'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
