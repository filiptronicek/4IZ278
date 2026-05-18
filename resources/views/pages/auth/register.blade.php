@extends('layouts.app')

@section('title', 'Register')

@section('content')
    <section class="mx-auto max-w-md">
        <form action="{{ route('register.store') }}" method="POST" class="panel px-6 py-6">
            @csrf

            <h1 class="text-3xl font-semibold text-slate-950">Create account</h1>
            <p class="mt-2 text-sm text-slate-600">You will add a passkey after this step.</p>

            <div class="mt-6">
                <label for="username" class="mb-2 block text-sm font-semibold text-slate-950">Username</label>
                <input
                    id="username"
                    name="username"
                    type="text"
                    value="{{ old('username') }}"
                    maxlength="50"
                    autocomplete="username"
                    class="field"
                    required
                >
                @error('username')
                    <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-5">
                <label for="email" class="mb-2 block text-sm font-semibold text-slate-950">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    maxlength="255"
                    autocomplete="email"
                    class="field"
                    required
                >
                @error('email')
                    <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6 flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Create account</button>
                <a href="{{ route('login') }}" class="btn-secondary">Sign in</a>
            </div>
        </form>
    </section>
@endsection
