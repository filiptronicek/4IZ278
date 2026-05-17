@extends('layouts.app')

@section('title', 'Search')

@section('content')
    <section class="panel px-6 py-8 sm:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Search</p>
        <h1 class="mt-3 text-4xl font-semibold text-slate-950">
            @if ($query !== '')
                Results for “{{ $query }}”
            @else
                Search the catalog
            @endif
        </h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">
            Search checks video titles and descriptions, then falls back to channel names when needed.
        </p>
    </section>

    <section class="mt-10">
        <div class="stack-grid">
            @forelse ($videos as $video)
                <x-video-card :video="$video" />
            @empty
                <div class="panel col-span-full px-6 py-10 text-center text-slate-600">
                    No videos matched your search.
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $videos->links() }}
        </div>
    </section>
@endsection
