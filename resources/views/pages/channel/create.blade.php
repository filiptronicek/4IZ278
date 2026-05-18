@extends('layouts.app')

@section('title', 'Create Channel')

@section('content')
    <section class="mx-auto max-w-4xl">
        <div class="panel px-6 py-8 sm:px-8">
            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Channel Setup</p>
            <h1 class="mt-3 text-4xl font-semibold text-slate-950">Create a new channel</h1>
            <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">
                Channels group related uploads. You become the owner automatically and can invite members later.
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

            <form action="{{ route('channel.store') }}" method="POST" class="mt-8 space-y-6">
                @csrf

                <div>
                    <label for="name" class="mb-2 block text-sm font-semibold text-slate-900">Channel name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" class="field" maxlength="100" required>
                </div>

                <div>
                    <label for="slug" class="mb-2 block text-sm font-semibold text-slate-900">Channel slug</label>
                    <input id="slug" name="slug" type="text" value="{{ old('slug') }}" class="field" maxlength="100" placeholder="Leave blank to derive from the name">
                    <p class="mt-2 text-sm text-slate-500">Used in the channel URL. Spaces and uppercase letters are normalized automatically.</p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn-primary">Create Channel</button>
                    <a href="{{ route('home') }}" class="btn-secondary">Back Home</a>
                </div>
            </form>
        </div>
    </section>
@endsection
