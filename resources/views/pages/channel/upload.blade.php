@extends('layouts.app')

@section('title', 'Upload Video')

@section('content')
    <section class="mx-auto max-w-3xl">
        <div class="panel px-6 py-6">
            <h1 class="text-3xl font-semibold text-slate-950">New video</h1>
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

            <form action="{{ route('channel.store-video', $channel) }}" method="POST" class="mt-8 space-y-6">
                @csrf

                <div class="grid gap-6 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="title" class="mb-2 block text-sm font-semibold text-slate-900">Title</label>
                        <input id="title" name="title" type="text" value="{{ old('title') }}" class="field" required>
                    </div>

                    <div class="md:col-span-2">
                        <label for="description" class="mb-2 block text-sm font-semibold text-slate-900">Description</label>
                        <textarea id="description" name="description" class="textarea">{{ old('description') }}</textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label for="youtube_url" class="mb-2 block text-sm font-semibold text-slate-900">YouTube URL</label>
                        <input id="youtube_url" name="youtube_url" type="url" value="{{ old('youtube_url') }}" class="field" required>
                    </div>

                        <div class="md:col-span-2">
                            <label for="thumbnail_url" class="mb-2 block text-sm font-semibold text-slate-900">Thumbnail URL</label>
                            <input id="thumbnail_url" name="thumbnail_url" type="url" value="{{ old('thumbnail_url') }}" class="field">
                        </div>
                    </div>

                    <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                        <input type="checkbox" name="publish_now" value="1" @checked(old('publish_now')) class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>
                            <span class="block text-sm font-semibold text-slate-900">Publish now</span>
                            <span class="mt-1 block text-sm text-slate-500">Leave unchecked for a draft.</span>
                        </span>
                    </label>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn-primary">Save Video</button>
                    <a href="{{ route('channel.show', $channel) }}" class="btn-secondary">Back to Channel</a>
                </div>
            </form>
        </div>
    </section>
@endsection
