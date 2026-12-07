@extends('layouts.guest', ['title' => 'Masuk'])

@section('content')
    <div class="rounded-[14px] border border-white/[0.07] bg-surface p-6">
        <h1 class="text-xl font-bold">Masuk</h1>
        <p class="mt-1 text-sm text-muted">Masuk ke dashboard Koperasi MBG.</p>

        @if($errors->any())
            <div class="mt-4 rounded-[10px] border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="email" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-muted">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    class="w-full rounded-[10px] border border-white/[0.07] bg-surface2 px-4 py-2.5 text-sm text-paper placeholder:text-dim focus:border-mint/50 focus:outline-none">
            </div>
            <div>
                <label for="password" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wider text-muted">Kata Sandi</label>
                <input id="password" type="password" name="password" required
                    class="w-full rounded-[10px] border border-white/[0.07] bg-surface2 px-4 py-2.5 text-sm text-paper placeholder:text-dim focus:border-mint/50 focus:outline-none">
            </div>
            <button type="submit" class="w-full rounded-full bg-mint py-2.5 text-sm font-bold text-ink hover:brightness-110">Masuk</button>
        </form>
    </div>
@endsection
