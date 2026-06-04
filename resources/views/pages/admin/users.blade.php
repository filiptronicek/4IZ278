@extends('layouts.app')

@section('title', 'Managing Users')

@section('content')
    <section class="mb-6 flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
        <div>
            <h1 class="text-3xl font-semibold text-slate-950">Manage Users</h1>
            <p class="mt-2 text-sm text-slate-600">Search users and update account roles.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.channels') }}" class="btn-secondary">Channels</a>
            <a href="{{ route('admin.users') }}" class="btn-primary">Users</a>
        </div>
    </section>

    <section class="panel px-5 py-5">
        <form action="{{ route('admin.users') }}" method="GET" class="flex flex-col gap-3 sm:flex-row">
            <label for="user-search" class="sr-only">Search users</label>
            <input
                id="user-search"
                name="q"
                type="search"
                value="{{ $query }}"
                placeholder="Search by username or email"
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
                        <th scope="col" class="px-4 py-3">User</th>
                        <th scope="col" class="px-4 py-3">Role</th>
                        <th scope="col" class="px-4 py-3">Channels</th>
                        <th scope="col" class="px-4 py-3">Videos</th>
                        <th scope="col" class="px-4 py-3">Ratings</th>
                        <th scope="col" class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($users as $user)
                        @php($isCurrentUser = auth()->id() === $user->id)

                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-950">{{ $user->username }}</p>
                                <p class="text-xs text-slate-500">{{ $user->email }}</p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="{{ $user->isAdmin() ? 'metric' : 'chip' }}">{{ $user->role }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->channels_count }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->videos_count }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->ratings_count }}</td>
                            <td class="px-4 py-3">
                                <form action="{{ route('admin.users.update', $user) }}" method="POST" class="flex gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="q" value="{{ $query }}">

                                    <label for="user-role-{{ $user->id }}" class="sr-only">Role for {{ $user->username }}</label>
                                    <select id="user-role-{{ $user->id }}" name="role" class="field min-w-32" @disabled($isCurrentUser)>
                                        <option value="user" @selected($user->role === 'user')>User</option>
                                        <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                    </select>
                                    <button type="submit" class="btn-secondary shrink-0" @disabled($isCurrentUser)>Save</button>
                                </form>

                                @if ($isCurrentUser)
                                    <p class="mt-2 text-xs text-slate-500">You cannot demote your own account.</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-600">No users matched your search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-6">
        {{ $users->links() }}
    </div>
@endsection
