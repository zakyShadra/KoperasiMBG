@extends('layouts.app')

@section('title', 'Dashboard - Koperasi MBG')

@section('content')
    <h1 class="text-2xl font-semibold">Dashboard</h1>
    <p class="mt-2 text-neutral-600">Selamat datang, {{ auth()->user()->name }}. Role kamu {{ auth()->user()->role->label }}.</p>
@endsection
