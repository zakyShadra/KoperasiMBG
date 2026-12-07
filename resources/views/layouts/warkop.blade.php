<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Warkop' }} - Koperasi MBG</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ink font-sans text-paper antialiased">
<header class="border-b border-white/[0.07] bg-surface/80">
    <div class="mx-auto flex max-w-4xl items-center gap-3 px-4 py-4">
        <div class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-mint text-sm font-bold text-ink">KM</div>
        <div>
            <p class="text-sm font-bold leading-tight">Warkop Koperasi MBG</p>
            <p class="text-[11px] text-muted">Ngopi santai, pesan dari meja</p>
        </div>
        <a href="{{ route('login') }}" class="ml-auto rounded-full bg-white/5 px-4 py-2 text-sm font-medium hover:bg-white/10">Masuk Staf</a>
    </div>
</header>
<main class="mx-auto max-w-4xl px-4 py-8">
    @if(session('sukses'))
        <div class="mb-4 rounded-[10px] border border-mint/30 bg-mint/10 px-4 py-3 text-sm text-mint">{{ session('sukses') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
