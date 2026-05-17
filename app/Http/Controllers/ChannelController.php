<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Video;
use App\Support\Youtube;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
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

    public function upload(Channel $channel): View
    {
        $this->ensureCanUpload($channel);

        return view('pages.channel.upload', [
            'channel' => $channel,
        ]);
    }

    public function store(Request $request, Channel $channel): RedirectResponse
    {
        $this->ensureCanUpload($channel);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'youtube_url' => [
                'required',
                'url',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! Youtube::isValidUrl((string) $value)) {
                        $fail('Enter a valid YouTube watch, short, or share URL.');
                    }
                },
            ],
            'thumbnail_url' => ['nullable', 'url', 'max:2048'],
            'publish_now' => ['nullable', 'boolean'],
        ]);

        $youtubeId = Youtube::extractVideoId($validated['youtube_url']);

        $video = Video::query()->create([
            'channel_id' => $channel->id,
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'youtube_url' => $validated['youtube_url'],
            'thumbnail_url' => ($validated['thumbnail_url'] ?? null) ?: ($youtubeId ? Youtube::thumbnailUrl($youtubeId) : null),
            'published_at' => $request->boolean('publish_now') ? now() : null,
        ]);

        return redirect()
            ->route('video.show', $video)
            ->with('status', $video->isPublished() ? 'Video published.' : 'Draft saved.');
    }

    private function ensureCanUpload(Channel $channel): void
    {
        abort_unless(auth()->check() && auth()->user()->canUploadTo($channel), 403);
    }
}
