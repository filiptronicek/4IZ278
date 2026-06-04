<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    @php($hasViteAssets = file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))

    @hasSection('title')
        <title>@yield('title', 'Indiecent') | Indiecent</title>
    @else
        <title>Indiecent</title>
    @endif

    @if ($hasViteAssets)
        <script>
            window.Indiecent = @js([
    'reverb' => [
        'key' => env('VITE_REVERB_APP_KEY', env('REVERB_APP_KEY')),
        'host' => env('VITE_REVERB_HOST'),
        'port' => env('VITE_REVERB_PORT'),
        'scheme' => env('VITE_REVERB_SCHEME'),
    ],
]);
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @livewireStyles
</head>

<body class="min-h-screen text-slate-900 antialiased">
    <div class="min-h-screen">
        <header class="border-b border-slate-200 bg-white">
            <div
                class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:gap-6">
                    <a href="{{ route('home') }}" class="text-lg font-semibold text-slate-950">
                        Indiecent
                    </a>

                    <form action="{{ route('search') }}" method="GET" class="flex w-full max-w-xl items-center gap-2">
                        <input type="search" name="q" value="{{ request('q') }}"
                            placeholder="Search videos or channels" class="field">
                        <button type="submit" class="btn-primary">Search</button>
                    </form>
                </div>

                <nav class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('home') }}" class="btn-secondary">Home</a>

                    @auth
                        <span class="chip">{{ auth()->user()->username }}</span>
                        @if (auth()->user()->isUserSetUp())
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.channels') }}" class="btn-secondary">Admin</a>
                            @endif
                            <a href="{{ route('channel.create') }}" class="btn-secondary">New Channel</a>
                        @endif
                        <a href="{{ route('passkeys.manage') }}"
                            class="{{ auth()->user()->hasPasskeysEnabled() ? 'btn-secondary' : 'btn-primary' }}">
                            {{ auth()->user()->hasPasskeysEnabled() ? 'Passkeys' : 'Add Passkey' }}
                        </a>

                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-secondary">Log out</button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary">Log in</a>
                        <a href="{{ route('register') }}" class="btn-primary">Register</a>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
            @if (!$hasViteAssets)
                <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    Frontend assets are still building. Refresh in a moment.
                </div>
            @endif

            @if (session('status'))
                <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            @auth
                @if (!auth()->user()->hasPasskeysEnabled())
                    <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                        Add a passkey to continue using the app.
                        <a href="{{ route('passkeys.manage') }}" class="ml-2 font-medium underline">Open passkeys</a>
                    </div>
                    @if (request()->routeIs('passkeys.*'))
                        @yield('content')
                    @endif
                @else
                    @yield('content')
                @endif
            @endauth

            @guest
                @yield('content')
            @endguest
        </main>
    </div>

    @livewireScripts
    @stack('scripts')
</body>

</html>
