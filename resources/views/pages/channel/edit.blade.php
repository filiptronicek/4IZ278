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
                    @php($ownerCount = $channel->members->where('pivot.role', 'owner')->count())

                    <p class="text-sm font-medium text-slate-900">Members</p>
                    <form action="{{ route('channel.members.store', $channel) }}" method="POST" class="mt-4 space-y-3">
                        @csrf

                        <div>
                            <label for="member-email" class="mb-2 block text-xs font-semibold text-slate-700">User email</label>
                            <input id="member-email" name="email" type="email" value="{{ old('email') }}" class="field" placeholder="member@example.com" required>
                        </div>

                        <div>
                            <label for="member-role" class="mb-2 block text-xs font-semibold text-slate-700">Role</label>
                            <select id="member-role" name="role" class="field" required>
                                <option value="member" @selected(old('role', 'member') === 'member')>Member</option>
                                <option value="owner" @selected(old('role') === 'owner')>Owner</option>
                            </select>
                        </div>

                        <button type="submit" class="btn-primary w-full">Add member</button>
                    </form>

                    <div class="mt-5 space-y-4">
                        @foreach ($channel->members as $member)
                            @php($isLastOwner = $member->pivot->role === 'owner' && $ownerCount === 1)

                            <div class="rounded-md border border-slate-200 px-3 py-3">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $member->username }}</p>
                                    <p class="truncate text-xs text-slate-500">{{ $member->email }}</p>
                                </div>

                                <form action="{{ route('channel.members.update', [$channel, $member]) }}" method="POST" class="mt-3 flex gap-2">
                                    @csrf
                                    @method('PUT')

                                    <label for="member-role-{{ $member->id }}" class="sr-only">Role for {{ $member->username }}</label>
                                    <select id="member-role-{{ $member->id }}" name="role" class="field min-w-0" @disabled($isLastOwner)>
                                        <option value="member" @selected($member->pivot->role === 'member')>Member</option>
                                        <option value="owner" @selected($member->pivot->role === 'owner')>Owner</option>
                                    </select>
                                    <button type="submit" class="btn-secondary shrink-0" @disabled($isLastOwner)>Update</button>
                                </form>

                                <form action="{{ route('channel.members.destroy', [$channel, $member]) }}" method="POST" class="mt-2" onsubmit="return confirm('Remove this member from the channel?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger w-full" @disabled($isLastOwner)>Remove</button>
                                </form>

                                @if ($isLastOwner)
                                    <p class="mt-2 text-xs text-slate-500">This channel needs at least one owner.</p>
                                @endif
                            </div>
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
