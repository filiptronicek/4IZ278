<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChannelController extends Controller
{
    public function create(): View
    {
        return view('pages.channel.create');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->isUserSetUp()) {
            abort(412);
        }

        $channel = Channel::query()->create(
            $this->validateChannelPayload($request)
        );

        $channel->members()->attach($request->user()->id, [
            'id' => (string) Str::uuid7(),
            'role' => 'owner',
            'created_at' => now(),
        ]);

        return redirect()
            ->route('channel.show', $channel)
            ->with('status', 'Channel created. You are now the owner.');
    }

    public function show(Channel $channel): View
    {
        $canUpload = auth()->check() && auth()->user()->canUploadTo($channel);
        $canManage = auth()->check() && auth()->user()->canManageChannel($channel);
        $isMember = auth()->check() && $channel->members()->where('users.id', auth()->id())->exists();

        $videos = $channel->videos()
            ->with('uploader')
            ->when(! $canUpload, fn ($query) => $query->published())
            ->latest('published_at')
            ->latest('created_at')
            ->paginate(12);

        return view('pages.channel.show', [
            'channel' => $channel->load('members'),
            'videos' => $videos,
            'canUpload' => $canUpload,
            'canManage' => $canManage,
            'canViewDetails' => $isMember || (auth()->check() && auth()->user()->isAdmin()),
        ]);
    }

    public function edit(Channel $channel): View
    {
        $this->ensureCanManage($channel);

        return view('pages.channel.edit', [
            'channel' => $channel->load('members'),
        ]);
    }

    public function update(Request $request, Channel $channel): RedirectResponse
    {
        $this->ensureCanManage($channel);

        $channel->update(
            $this->validateChannelPayload($request, $channel)
        );

        return redirect()
            ->route('channel.show', $channel)
            ->with('status', 'Channel updated.');
    }

    public function destroy(Channel $channel): RedirectResponse
    {
        $this->ensureCanManage($channel);

        $name = $channel->name;

        $channel->delete();

        return redirect()
            ->route('home')
            ->with('status', "Channel {$name} deleted.");
    }

    public function addMember(Request $request, Channel $channel): RedirectResponse
    {
        $this->ensureCanManage($channel);

        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'role' => ['required', Rule::in(['owner', 'member'])],
        ]);

        $user = User::query()
            ->where('email', $validated['email'])
            ->firstOrFail();

        if ($channel->members()->where('users.id', $user->getKey())->exists()) {
            throw ValidationException::withMessages([
                'email' => 'That user is already a member of this channel.',
            ]);
        }

        $channel->members()->attach($user->id, [
            'id' => (string) Str::uuid7(),
            'role' => $validated['role'],
            'created_at' => now(),
        ]);

        return redirect()
            ->route('channel.edit', $channel)
            ->with('status', "{$user->username} added to the channel.");
    }

    public function updateMember(Request $request, Channel $channel, User $user): RedirectResponse
    {
        $this->ensureCanManage($channel);
        $this->ensureMemberBelongsToChannel($channel, $user);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['owner', 'member'])],
        ]);

        if ($validated['role'] === 'member' && $this->isLastOwner($channel, $user)) {
            throw ValidationException::withMessages([
                'role' => 'A channel must have at least one owner.',
            ]);
        }

        $channel->members()->updateExistingPivot($user->id, [
            'role' => $validated['role'],
        ]);

        return redirect()
            ->route('channel.edit', $channel)
            ->with('status', "{$user->username}'s channel role updated.");
    }

    public function removeMember(Channel $channel, User $user): RedirectResponse
    {
        $this->ensureCanManage($channel);
        $this->ensureMemberBelongsToChannel($channel, $user);

        if ($this->isLastOwner($channel, $user)) {
            throw ValidationException::withMessages([
                'member' => 'A channel must have at least one owner.',
            ]);
        }

        $channel->members()->detach($user->id);

        return redirect()
            ->route('channel.edit', $channel)
            ->with('status', "{$user->username} removed from the channel.");
    }

    private function ensureCanManage(Channel $channel): void
    {
        abort_unless(auth()->check() && auth()->user()->canManageChannel($channel), 403);
    }

    private function ensureMemberBelongsToChannel(Channel $channel, User $user): void
    {
        abort_unless($channel->members()->where('users.id', $user->getKey())->exists(), 404);
    }

    private function isLastOwner(Channel $channel, User $user): bool
    {
        $membership = $channel->members()
            ->where('users.id', $user->getKey())
            ->sole();

        if ($membership->pivot->role !== 'owner') {
            return false;
        }

        return $channel->members()
            ->where('channel_user.role', 'owner')
            ->count() === 1;
    }

    private function validateChannelPayload(Request $request, ?Channel $channel = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100'],
        ]);

        $name = trim($validated['name']);
        $slug = Str::slug(trim((string) ($validated['slug'] ?? '')) ?: $name);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'slug' => 'Enter a channel slug that can be converted into a URL-safe value.',
            ]);
        }

        $slugTaken = Channel::query()
            ->where('slug', $slug)
            ->when($channel, fn ($query) => $query->where('id', '!=', $channel->getKey()))
            ->exists();

        if ($slugTaken) {
            throw ValidationException::withMessages([
                'slug' => 'This channel slug is already taken.',
            ]);
        }

        return [
            'name' => $name,
            'slug' => $slug,
        ];
    }
}
