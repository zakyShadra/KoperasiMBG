<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Koperasi MBG</title>
    {{-- Layout sementara untuk modul stok. Ganti dengan layout utama (Z1-03) setelah tersedia. --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="bg-gray-50 text-gray-900">
    <header class="border-b bg-white">
        <nav class="mx-auto flex max-w-5xl flex-wrap items-center gap-4 px-4 py-3 text-sm">
            <span class="font-semibold">Koperasi MBG - Stok Gudang</span>
            <a class="text-blue-700 hover:underline" href="{{ route('gudang.stok.masuk.create') }}">Barang masuk</a>
            <a class="text-blue-700 hover:underline" href="{{ route('gudang.stok.keluar.create') }}">Barang keluar</a>
            <a class="text-blue-700 hover:underline" href="{{ route('gudang.stok.riwayat') }}">Riwayat stok</a>
        </nav>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-6">
        @if (session('status'))
            <div role="status" class="mb-4 rounded border border-green-300 bg-green-50 px-4 py-3 text-green-800">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
