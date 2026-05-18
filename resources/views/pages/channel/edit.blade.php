@extends('layouts.app')

@section('title', 'Edit Channel')

@section('content')
    <section class="mx-auto max-w-5xl">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.2fr)_minmax(20rem,0.8fr)]">
            <div class="panel px-6 py-8 sm:px-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Channel Settings</p>
                <h1 class="mt-3 text-4xl font-semibold text-slate-950">Edit {{ $channel->name }}</h1>
                <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">
                    Update the channel identity and URL. Existing uploads stay attached to this channel.
                </p>

                @if ($errors->any())
                    <div class="mt-6 rounded-3xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-900">
                        <ul class="space-y-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('channel.update', $channel) }}" method="POST" class="mt-8 space-y-6">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="mb-2 block text-sm font-semibold text-slate-900">Channel name</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $channel->name) }}" class="field" maxlength="100" required>
                    </div>

                    <div>
                        <label for="slug" class="mb-2 block text-sm font-semibold text-slate-900">Channel slug</label>
                        <input id="slug" name="slug" type="text" value="{{ old('slug', $channel->slug) }}" class="field" maxlength="100" required>
                        <p class="mt-2 text-sm text-slate-500">The channel URL updates when the slug changes.</p>
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="btn-primary">Save Channel</button>
                        <a href="{{ route('channel.show', $channel) }}" class="btn-secondary">Back to Channel</a>
                    </div>
                </form>
            </div>

            <div class="space-y-4">
                <div class="panel px-5 py-5">
                    <p class="text-xs uppercase tracking-[0.3em] text-slate-500">Members</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($channel->members as $member)
                            <span class="chip">{{ $member->username }} · {{ $member->pivot->role }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="panel border-rose-200 bg-rose-50/70 px-5 py-5">
                    <p class="text-xs uppercase tracking-[0.3em] text-rose-700">Danger Zone</p>
                    <p class="mt-3 text-sm leading-7 text-rose-900">
                        Deleting this channel also removes every video, rating, and view attached to it.
                    </p>

                    <form action="{{ route('channel.destroy', $channel) }}" method="POST" class="mt-4" onsubmit="return confirm('Delete this channel and all of its videos?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center justify-center rounded-full border border-rose-300 bg-white px-5 py-3 text-sm font-semibold text-rose-700 transition hover:border-rose-700 hover:text-rose-900">
                            Delete Channel
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
