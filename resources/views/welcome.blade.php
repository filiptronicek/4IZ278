@extends('layouts.app')

@section('title', 'Welcome')

@section('content')
    <section class="mx-auto max-w-3xl">
        <div class="panel px-6 py-6">
            <h1 class="text-3xl font-semibold text-slate-950">Video Platform</h1>
            <p class="mt-2 text-sm text-slate-600">Channels and videos.</p>

            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('home') }}" class="btn-primary">Open app</a>
                @guest
                    <a href="{{ route('login') }}" class="btn-secondary">Login</a>
                    <a href="{{ route('register') }}" class="btn-secondary">Register</a>
                @endguest
            </div>
        </div>
    </section>
@endsection
