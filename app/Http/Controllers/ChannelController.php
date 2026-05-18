<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ChannelController extends Controller
{
    public function create(): View
    {
        return view('pages.channel.create');
    }

    public function store(Request $request): RedirectResponse
    {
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

    private function ensureCanManage(Channel $channel): void
    {
        abort_unless(auth()->check() && auth()->user()->canManageChannel($channel), 403);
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
