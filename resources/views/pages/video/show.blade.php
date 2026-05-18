@extends('layouts.app')

@section('title', $video->title)

@section('content')
    <section class="grid gap-8 xl:grid-cols-[minmax(0,1.55fr)_minmax(18rem,0.7fr)]">
        <div class="space-y-6">
            <div class="panel px-6 py-8 sm:px-8">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('channel.show', $video->channel) }}" class="chip">{{ $video->channel->name }}</a>
                    @if (! $video->isPublished())
                        <span class="chip">Draft</span>
                    @endif
                </div>

                <div class="mt-4 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <h1 class="text-5xl font-semibold text-slate-950">{{ $video->title }}</h1>

                    @if ($canEdit)
                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('video.edit', $video) }}" class="btn-secondary">Edit Video</a>
                        </div>
                    @endif
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                    <div class="flex items-center gap-3">
                        <img src="{{ $video->uploader->gravatar_url }}" alt="" class="h-10 w-10 rounded-full border border-slate-200">
                        <div>
                            <p class="font-semibold text-slate-950">{{ $video->uploader->username }}</p>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">{{ $video->uploader->role }}</p>
                        </div>
                    </div>

                    @if ($video->published_at)
                        <span>Published {{ $video->published_at->format('M j, Y') }}</span>
                    @endif
                </div>
            </div>

            <div class="panel overflow-hidden p-3 sm:p-4">
                @if ($video->youtube_video_id)
                    <div class="aspect-video overflow-hidden rounded-[1.75rem] bg-slate-950">
                        <div id="youtube-player" class="h-full w-full"></div>
                    </div>
                @else
                    <div class="rounded-[1.75rem] bg-rose-50 px-6 py-10 text-rose-900">
                        This upload does not contain a valid YouTube video ID.
                    </div>
                @endif
            </div>

            <div class="panel px-6 py-8 sm:px-8">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Engagement</p>
                        <h2 class="mt-2 text-3xl font-semibold text-slate-950">Live summary</h2>
                    </div>

                    @if ($video->youtube_video_id)
                        <a href="{{ $video->youtube_url }}" target="_blank" rel="noreferrer" class="btn-secondary">Open on YouTube</a>
                    @endif
                </div>

                <div class="grid gap-6 lg:grid-cols-[18rem_minmax(0,1fr)]">
                    <livewire:view-counter :video="$video" />
                    <div class="rounded-[1.75rem] border border-slate-200 bg-slate-50 px-5 py-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-slate-500">Description</p>
                        <p class="mt-4 text-sm leading-7 text-slate-700">
                            {{ $video->description ?: 'No description provided yet.' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <livewire:video-ratings :video="$video" />
        </div>
    </section>
@endsection

@push('scripts')
    @if ($video->youtube_video_id)
        <script>
            (() => {
                const videoId = @js($video->id);
                const youtubeId = @js($video->youtube_video_id);
                const heartbeatUrl = @js(route('api.views.heartbeat'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const sessionId = uuidv7();
                let player = null;
                let heartbeatTimer = null;
                let lastTimestamp = 0;

                function uuidv7() {
                    const bytes = new Uint8Array(16);
                    crypto.getRandomValues(bytes);

                    const now = BigInt(Date.now());
                    bytes[0] = Number((now >> 40n) & 0xffn);
                    bytes[1] = Number((now >> 32n) & 0xffn);
                    bytes[2] = Number((now >> 24n) & 0xffn);
                    bytes[3] = Number((now >> 16n) & 0xffn);
                    bytes[4] = Number((now >> 8n) & 0xffn);
                    bytes[5] = Number(now & 0xffn);
                    bytes[6] = (bytes[6] & 0x0f) | 0x70;
                    bytes[8] = (bytes[8] & 0x3f) | 0x80;

                    const hex = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');

                    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
                }

                async function sendHeartbeat() {
                    if (!player || typeof player.getCurrentTime !== 'function') {
                        return;
                    }

                    const currentTime = Number(player.getCurrentTime() || 0);
                    const from = Number(lastTimestamp || 0);
                    const to = Number(currentTime || 0);

                    lastTimestamp = currentTime;

                    if (to <= from) {
                        return;
                    }

                    await fetch(heartbeatUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            video_id: videoId,
                            session_id: sessionId,
                            timestamp_from: Number(from.toFixed(1)),
                            timestamp_to: Number(to.toFixed(1)),
                        }),
                    }).catch(() => {});
                }

                function startHeartbeat() {
                    if (heartbeatTimer) {
                        return;
                    }

                    lastTimestamp = Number(player?.getCurrentTime?.() || 0);
                    heartbeatTimer = window.setInterval(sendHeartbeat, 10000);
                }

                function stopHeartbeat() {
                    if (!heartbeatTimer) {
                        return;
                    }

                    window.clearInterval(heartbeatTimer);
                    heartbeatTimer = null;
                }

                window.onYouTubeIframeAPIReady = () => {
                    player = new YT.Player('youtube-player', {
                        videoId: youtubeId,
                        playerVars: {
                            modestbranding: 1,
                            rel: 0,
                        },
                        events: {
                            onStateChange: (event) => {
                                if (event.data === YT.PlayerState.PLAYING) {
                                    startHeartbeat();
                                } else if (
                                    event.data === YT.PlayerState.PAUSED ||
                                    event.data === YT.PlayerState.ENDED ||
                                    event.data === YT.PlayerState.BUFFERING
                                ) {
                                    sendHeartbeat().finally(stopHeartbeat);
                                }
                            },
                        },
                    });
                };

                const scriptTag = document.createElement('script');
                scriptTag.src = 'https://www.youtube.com/iframe_api';
                document.head.appendChild(scriptTag);
            })();
        </script>
    @endif
@endpush
