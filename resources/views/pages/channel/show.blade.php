@extends('layouts.app')

@section('title', $channel->name)

@section('content')
    <section class="grid gap-6 lg:grid-cols-[minmax(0,1.3fr)_minmax(18rem,0.7fr)]">
        <div class="panel px-6 py-8 sm:px-8">
            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Channel</p>
            <h1 class="mt-3 text-5xl font-semibold text-slate-950">{{ $channel->name }}</h1>
            <p class="mt-5 max-w-2xl text-base leading-8 text-slate-600">
                {{ $channel->members->count() }} members contribute to this channel. Owners manage members and settings, while members can upload videos.
            </p>
        </div>

        <div class="space-y-4">
            <div class="panel px-5 py-5">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Slug</p>
                <p class="mt-3 text-2xl font-semibold text-slate-950">{{ $channel->slug }}</p>
            </div>

            <div class="panel px-5 py-5">
                <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Members</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($channel->members as $member)
                        <span class="chip">{{ $member->username }} · {{ $member->pivot->role }}</span>
                    @endforeach
                </div>
            </div>

            @if ($canUpload)
                <div class="panel px-5 py-5">
                    <p class="text-sm leading-6 text-slate-600">
                        {{ $canManage
                            ? 'You can manage this channel and moderate its uploads.'
                            : 'You can upload to this channel and manage your own videos.' }}
                    </p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('channel.upload', $channel) }}" class="btn-primary">Upload Video</a>
                        @if ($canManage)
                            <a href="{{ route('channel.edit', $channel) }}" class="btn-secondary">Edit Channel</a>
                            <span class="chip">Owner access</span>
                        @endif
                    </div>
                </div>
            @elseif ($canManage)
                <div class="panel px-5 py-5">
                    <p class="text-sm leading-6 text-slate-600">You can manage this channel.</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('channel.edit', $channel) }}" class="btn-secondary">Edit Channel</a>
                        <span class="chip">Owner access</span>
                    </div>
                </div>
            @endif
        </div>
    </section>

    <section class="mt-10">
        <div class="mb-5 flex items-end justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Uploads</p>
                <h2 class="mt-2 text-3xl font-semibold text-slate-950">
                    {{ $canUpload ? 'Channel videos and drafts' : 'Published videos' }}
                </h2>
            </div>
        </div>

        <div class="stack-grid">
            @forelse ($videos as $video)
                <x-video-card :video="$video" />
            @empty
                <div class="panel col-span-full px-6 py-10 text-center text-slate-600">
                    This channel does not have any visible videos yet.
                </div>
            @endforelse
        </div>

        <div class="mt-8">
            {{ $videos->links() }}
        </div>
    </section>
@endsection
