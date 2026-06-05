@extends('layouts.app')

@section('title', $channel->name)

@section('content')
    <section class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-slate-950">{{ $channel->name }}</h1>
            <div class="mt-2 flex flex-wrap gap-2">
                <span class="chip">{{ $channel->slug }}</span>
                @if ($canViewDetails)
                    <span class="chip">{{ $channel->members->count() }} members</span>
                @endif
                @if ($canManage)
                    <span class="chip">Owner</span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($canUpload)
                <a href="{{ route('channel.upload', $channel) }}" class="btn-primary">Upload Video</a>
            @endif

            @if ($canManage)
                <a href="{{ route('channel.edit', $channel) }}" class="btn-secondary">Edit Channel</a>
            @endif
        </div>
    </section>

    @if ($canViewDetails)
        <section class="mb-6 panel px-5 py-5">
            <p class="text-sm font-medium text-slate-900">Members</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($channel->members as $member)
                    <span class="chip">{{ $member->username }} · {{ $member->pivot->role }}</span>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-slate-950">Videos</h2>
            @if ($canUpload)
                <span class="text-sm text-slate-500">Drafts included</span>
            @endif
        </div>
        <div class="stack-grid">
            @forelse ($videos as $video)
                <x-video-card :video="$video" />
            @empty
                <div class="panel col-span-full px-6 py-8 text-center text-sm text-slate-600">
                    No videos yet.
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $videos->links() }}
        </div>
    </section>
@endsection
