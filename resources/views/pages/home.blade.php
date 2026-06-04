@extends('layouts.app')

@section('title', 'Home')

@section('content')
    <section class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-slate-950">Videos</h1>
        </div>
    </section>

    <section>
        <div class="stack-grid">
            @forelse ($videos as $video)
                <x-video-card :video="$video" :show-weighted="true" />
            @empty
                <div class="panel col-span-full px-6 py-10 text-center text-slate-600">
                    No videos yet.
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $videos->links() }}
        </div>
    </section>
@endsection
