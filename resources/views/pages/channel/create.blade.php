@extends('layouts.app')

@section('title', 'Create Channel')

@section('content')
    <section class="mx-auto max-w-3xl">
        <div class="panel px-6 py-6">
            <h1 class="text-3xl font-semibold text-slate-950">Create channel</h1>

            @if ($errors->any())
                <div class="mt-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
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
                    <input id="slug" name="slug" type="text" value="{{ old('slug') }}" class="field" maxlength="100" placeholder="Optional">
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn-primary">Create Channel</button>
                    <a href="{{ route('home') }}" class="btn-secondary">Back Home</a>
                </div>
            </form>
        </div>
    </section>
@endsection
