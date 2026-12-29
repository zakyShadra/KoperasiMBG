@extends('layouts.app')

@section('title', 'Masuk - Koperasi MBG')

@section('content')
    <div class="mx-auto max-w-sm rounded-lg border border-neutral-200 p-6">
        <h1 class="text-xl font-semibold">Masuk</h1>
        <p class="mt-1 text-sm text-neutral-500">Masuk ke aplikasi Koperasi MBG.</p>

        <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2">
                @error('email')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password" class="text-sm font-medium">Kata Sandi</label>
                <input id="password" name="password" type="password" required
                    class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2">
                @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button class="w-full rounded-md bg-neutral-900 px-4 py-2 text-white hover:bg-neutral-700">Masuk</button>
        </form>
    </div>
@endsection
