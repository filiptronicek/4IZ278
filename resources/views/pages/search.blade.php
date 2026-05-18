@extends('layouts.app')

@section('title', 'Search')

@section('content')
    <section class="mb-6">
        <h1 class="text-3xl font-semibold text-slate-950">
            @if ($query !== '')
                Results for “{{ $query }}”
            @else
                Search
            @endif
        </h1>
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
