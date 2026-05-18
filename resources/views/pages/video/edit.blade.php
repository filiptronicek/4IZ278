@extends('layouts.app')

@section('title', 'Edit Video')

@section('content')
    <section class="mx-auto max-w-4xl">
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
            <div class="panel px-6 py-6">
                <h1 class="text-3xl font-semibold text-slate-950">Edit video</h1>
                <p class="mt-2 text-sm text-slate-600">{{ $video->title }}</p>

                @if ($errors->any())
                    <div class="mt-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                        <ul class="space-y-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('video.update', $video) }}" method="POST" class="mt-8 space-y-6">
                    @csrf
                    @method('PUT')

                    <div class="grid gap-6 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="title" class="mb-2 block text-sm font-semibold text-slate-900">Title</label>
                            <input id="title" name="title" type="text" value="{{ old('title', $video->title) }}" class="field" required>
                        </div>

                        <div class="md:col-span-2">
                            <label for="description" class="mb-2 block text-sm font-semibold text-slate-900">Description</label>
                            <textarea id="description" name="description" class="textarea">{{ old('description', $video->description) }}</textarea>
                        </div>

                        <div class="md:col-span-2">
                            <label for="youtube_url" class="mb-2 block text-sm font-semibold text-slate-900">YouTube URL</label>
                            <input id="youtube_url" name="youtube_url" type="url" value="{{ old('youtube_url', $video->youtube_url) }}" class="field" required>
                        </div>

                        <div class="md:col-span-2">
                            <label for="thumbnail_url" class="mb-2 block text-sm font-semibold text-slate-900">Thumbnail URL</label>
                            <input id="thumbnail_url" name="thumbnail_url" type="url" value="{{ old('thumbnail_url', $video->thumbnail_url) }}" class="field">
                        </div>
                    </div>

                    <label class="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                        <input type="checkbox" name="publish_now" value="1" @checked(old('publish_now', $video->isPublished())) class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        <span>
                            <span class="block text-sm font-semibold text-slate-900">Publish now</span>
                            <span class="mt-1 block text-sm text-slate-500">Leave unchecked for a draft.</span>
                        </span>
                    </label>

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="btn-primary">Save Video</button>
                        <a href="{{ route('video.show', $video) }}" class="btn-secondary">Back to Video</a>
                    </div>
                </form>
            </div>

            <div class="space-y-4">
                <div class="panel px-5 py-5">
                    <p class="text-sm font-medium text-slate-900">Channel</p>
                    <p class="mt-2 text-base text-slate-700">{{ $video->channel->name }}</p>
                    <a href="{{ route('channel.show', $video->channel) }}" class="mt-3 inline-flex text-sm font-medium text-slate-700 underline">Open channel</a>
                </div>

                <div class="panel px-5 py-5">
                    <p class="text-sm font-medium text-slate-900">Delete</p>
                    <p class="mt-2 text-sm text-slate-600">This removes its ratings and views.</p>

                    <form action="{{ route('video.destroy', $video) }}" method="POST" class="mt-4" onsubmit="return confirm('Delete this video?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger">Delete video</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
