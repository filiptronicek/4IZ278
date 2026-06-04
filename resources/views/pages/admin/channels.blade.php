@extends('layouts.app')

@section('title', 'Managing Channels')

@section('content')
    <section class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-slate-950">Manage channels</h1>
            <p class="mt-2 text-sm text-slate-600">Find channels and open their existing management pages.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.channels') }}" class="btn-primary">Channels</a>
            <a href="{{ route('admin.users') }}" class="btn-secondary">Users</a>
        </div>
    </section>

    <section class="panel px-5 py-5">
        <form action="{{ route('admin.channels') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
            <label for="channel-search" class="sr-only">Search channels</label>
            <input
                id="channel-search"
                name="q"
                type="search"
                value="{{ $query }}"
                placeholder="Search by channel name or slug"
                class="field"
            >
            <button type="submit" class="btn-primary sm:w-32">Search</button>
        </form>
    </section>

    <section class="mt-6 panel overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th scope="col" class="px-4 py-3">Channel</th>
                        <th scope="col" class="px-4 py-3">Slug</th>
                        <th scope="col" class="px-4 py-3">Members</th>
                        <th scope="col" class="px-4 py-3">Videos</th>
                        <th scope="col" class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($channels as $channel)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-950">{{ $channel->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $channel->slug }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $channel->members_count }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $channel->videos_count }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('channel.show', $channel) }}" class="btn-secondary">View</a>
                                    <a href="{{ route('channel.edit', $channel) }}" class="btn-primary">Manage</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-600">No channels matched your search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-6">
        {{ $channels->links() }}
    </div>
@endsection
