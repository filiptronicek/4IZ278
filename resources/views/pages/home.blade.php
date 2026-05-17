@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <section class="grid gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(20rem,0.8fr)]">
        <div class="panel px-6 py-8 sm:px-8">
            <p class="text-xs font-semibold uppercase tracking-[0.4em] text-amber-700">Laravel + Livewire</p>
            <h1 class="mt-4 max-w-3xl text-5xl font-semibold tracking-tight text-slate-950 sm:text-6xl">
                Ranked YouTube uploads with passkey auth, deduplicated views, and half-star reviews.
            </h1>
            <p class="mt-6 max-w-2xl text-base leading-8 text-slate-600">
                The homepage uses the IMDB-style weighted rating formula from the spec so new uploads with a handful of votes do not jump ahead of consistently rated videos.
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-1">
            <div class="panel px-5 py-5">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Published Videos</p>
                <p class="mt-3 text-4xl font-semibold text-slate-950">{{ $publishedVideoCount }}</p>
            </div>
            <div class="panel px-5 py-5">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Ratings</p>
                <p class="mt-3 text-4xl font-semibold text-slate-950">{{ $ratingCount }}</p>
            </div>
            <div class="panel px-5 py-5">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Global Mean / Min Votes</p>
                <p class="mt-3 text-4xl font-semibold text-slate-950">{{ number_format($globalAverage, 1) }}</p>
                <p class="mt-2 text-sm text-slate-500">Threshold: {{ $minimumVotes }} ratings</p>
            </div>
        </div>
    </section>

    <section class="mt-10">
        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Homepage Ranking</p>
                <h2 class="mt-2 text-3xl font-semibold text-slate-950">Published videos sorted by weighted score</h2>
            </div>
            <p class="max-w-xl text-sm leading-6 text-slate-600">
                Each card shows the weighted rating, vote count, and deduplicated views from heartbeat sessions.
            </p>
        </div>

        <div class="stack-grid">
            @forelse ($videos as $video)
                <x-video-card :video="$video" :show-weighted="true" />
            @empty
                <div class="panel col-span-full px-6 py-10 text-center text-slate-600">
                    No published videos yet.
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $videos->links() }}
        </div>
    </section>
@endsection
