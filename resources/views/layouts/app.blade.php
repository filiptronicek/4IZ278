<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Video Sharing Platform'))</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen text-slate-900 antialiased">
        <div class="relative min-h-screen">
            <div class="mx-auto flex min-h-screen max-w-7xl flex-col px-4 py-6 sm:px-6 lg:px-8">
                <header class="panel sticky top-4 z-20 mb-8 flex flex-col gap-4 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-4">
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-950 text-sm font-bold uppercase tracking-[0.25em] text-white">VS</span>
                            <div>
                                <p class="text-xs uppercase tracking-[0.35em] text-slate-500">Course Build</p>
                                <p class="text-lg font-semibold text-slate-950">Video Sharing Platform</p>
                            </div>
                        </a>
                    </div>

                    <div class="flex flex-1 flex-col gap-4 lg:flex-row lg:items-center lg:justify-end">
                        <form action="{{ route('search') }}" method="GET" class="flex w-full max-w-xl items-center gap-2 rounded-full border border-slate-200 bg-white/90 p-2">
                            <input
                                type="search"
                                name="q"
                                value="{{ request('q') }}"
                                placeholder="Search titles, descriptions, and channels"
                                class="w-full border-0 bg-transparent px-3 py-2 text-sm text-slate-900 outline-hidden placeholder:text-slate-400"
                            >
                            <button type="submit" class="btn-primary px-4 py-2">Search</button>
                        </form>

                        <nav class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('home') }}" class="btn-secondary px-4 py-2">Home</a>

                            @auth
                                <span class="chip">{{ auth()->user()->username }}</span>
                                <a href="{{ route('channel.create') }}" class="btn-secondary px-4 py-2">New Channel</a>
                                <a
                                    href="{{ route('passkeys.manage') }}"
                                    class="{{ auth()->user()->hasPasskeysEnabled() ? 'btn-secondary' : 'btn-primary' }} px-4 py-2"
                                >
                                    {{ auth()->user()->hasPasskeysEnabled() ? 'Passkeys' : 'Finish Setup' }}
                                </a>

                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-secondary px-4 py-2">Logout</button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" class="btn-secondary px-4 py-2">Login</a>
                                <a href="{{ route('register') }}" class="btn-primary px-4 py-2">Register</a>
                            @endauth
                        </nav>
                    </div>
                </header>

                @if (session('status'))
                    <div class="mb-6 rounded-3xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                @auth
                    @if (! auth()->user()->hasPasskeysEnabled())
                        <div class="mb-6 rounded-3xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-950">
                            Finish adding your first passkey before ending this session, or you will not be able to sign back in.
                            <a href="{{ route('passkeys.manage') }}" class="ml-2 font-semibold underline">Open passkey setup</a>
                        </div>
                    @endif
                @endauth

                <main class="flex-1">
                    @yield('content')
                </main>
            </div>
        </div>

        @livewireScripts
        @stack('scripts')
    </body>
</html>
