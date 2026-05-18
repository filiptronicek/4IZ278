@extends('layouts.app')

@section('title', 'Edit Channel')

@section('content')
    <section class="mx-auto max-w-4xl">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
            <div class="panel px-6 py-6">
                <h1 class="text-3xl font-semibold text-slate-950">Edit channel</h1>
                <p class="mt-2 text-sm text-slate-600">{{ $channel->name }}</p>

                @if ($errors->any())
                    <div class="mt-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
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
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="btn-primary">Save Channel</button>
                        <a href="{{ route('channel.show', $channel) }}" class="btn-secondary">Back to Channel</a>
                    </div>
                </form>
            </div>

            <div class="space-y-4">
                <div class="panel px-5 py-5">
                    <p class="text-sm font-medium text-slate-900">Members</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($channel->members as $member)
                            <span class="chip">{{ $member->username }} · {{ $member->pivot->role }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="panel px-5 py-5">
                    <p class="text-sm font-medium text-slate-900">Delete</p>
                    <p class="mt-2 text-sm text-slate-600">This also deletes its videos.</p>

                    <form action="{{ route('channel.destroy', $channel) }}" method="POST" class="mt-4" onsubmit="return confirm('Delete this channel and all of its videos?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger">Delete channel</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
