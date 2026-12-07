<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Masuk' }} - Koperasi MBG</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ink font-sans text-paper antialiased">
<main class="flex min-h-screen items-center justify-center px-4 py-8">
    <div class="w-full max-w-sm">
        <div class="mb-6 flex items-center justify-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-[10px] bg-mint text-sm font-bold text-ink">KM</div>
            <p class="text-lg font-bold">Koperasi MBG</p>
        </div>
        @yield('content')
    </div>
</main>
</body>
</html>
