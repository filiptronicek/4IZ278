@extends('layouts.app')

@section('title', 'Register')

@section('content')
    <section class="mx-auto max-w-5xl">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.05fr)_minmax(20rem,0.95fr)]">
            <div class="panel px-6 py-8 sm:px-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Create Account</p>
                <h1 class="mt-3 text-4xl font-semibold text-slate-950">Start with your profile, then add a passkey.</h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-slate-600">
                    Registration is a two-step flow: create the user record first, then register a device-bound passkey before you leave the authenticated session.
                </p>
            </div>

            <form action="{{ route('register.store') }}" method="POST" class="panel px-6 py-8 sm:px-8">
                @csrf

                <div>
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
                        <p class="mt-3 text-sm text-rose-700">{{ $message }}</p>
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
                        <p class="mt-3 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-8 flex flex-wrap gap-3">
                    <button type="submit" class="btn-primary">Create Account</button>
                    <a href="{{ route('login') }}" class="btn-secondary">Already Registered</a>
                </div>
            </form>
        </div>
    </section>
@endsection
