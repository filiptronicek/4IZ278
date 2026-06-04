<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Video;
use App\Support\Youtube;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    public function show(Video $video): View
    {
        $user = auth()->user();
        $canEdit = $user?->canEditVideo($video) ?? false;

        if (!$video->isPublished()) {
            abort_unless($user && ($user->isAdmin() || $user->id === $video->user_id || $user->canUploadTo($video->channel)), 404);
        }

        return view('pages.video.show', [
            'video' => $video->load(['channel', 'uploader']),
            'canEdit' => $canEdit,
        ]);
    }

    public function create(Channel $channel): View
    {
        $this->ensureCanUpload($channel);

        return view('pages.channel.upload', [
            'channel' => $channel,
        ]);
    }

    public function store(Request $request, Channel $channel): RedirectResponse
    {
        $this->ensureCanUpload($channel);

        $video = new Video([
            'channel_id' => $channel->id,
            'user_id' => $request->user()->id,
        ]);

        $this->fillVideoFromRequest($video, $request);
        $video->save();

        return redirect()
            ->route('video.show', $video)
            ->with('status', $video->isPublished() ? 'Video published.' : 'Draft saved.');
    }

    public function edit(Video $video): View
    {
        $this->ensureCanEdit($video);

        return view('pages.video.edit', [
            'video' => $video->load(['channel', 'uploader']),
        ]);
    }

    public function update(Request $request, Video $video): RedirectResponse
    {
        $this->ensureCanEdit($video);

        $this->fillVideoFromRequest($video, $request);
        $video->save();

        return redirect()
            ->route('video.show', $video)
            ->with('status', $video->isPublished() ? 'Video updated.' : 'Draft updated.');
    }

    public function destroy(Video $video): RedirectResponse
    {
        $this->ensureCanEdit($video);

        $channel = $video->channel;
        $title = $video->title;

        $video->delete();

        return redirect()
            ->route('channel.show', $channel)
            ->with('status', "Video {$title} deleted.");
    }

    private function ensureCanUpload(Channel $channel): void
    {
        abort_unless(auth()->check() && auth()->user()->canUploadTo($channel) && auth()->user()->isUserSetUp(), 403);
    }

    private function ensureCanEdit(Video $video): void
    {
        abort_unless(auth()->check() && auth()->user()->canEditVideo($video) && auth()->user()->isUserSetUp(), 403);
    }

    private function fillVideoFromRequest(Video $video, Request $request): void
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'youtube_url' => [
                'required',
                'url',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (!Youtube::isValidUrl((string) $value)) {
                        $fail('Enter a valid YouTube watch, short, or share URL.');
                    }
                },
            ],
            'thumbnail_url' => ['nullable', 'url', 'max:2048'],
            'publish_now' => ['nullable', 'boolean'],
        ]);

        $youtubeId = Youtube::extractVideoId($validated['youtube_url']);
        $shouldPublish = $request->boolean('publish_now');

        $video->fill([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'youtube_url' => $validated['youtube_url'],
            'thumbnail_url' => $validated['thumbnail_url'] ?? null ?: ($youtubeId ? Youtube::thumbnailUrl($youtubeId) : null),
            'published_at' => $shouldPublish ? $video->published_at ?? now() : null,
        ]);
    }
}
