@extends('layouts.app')

@section('title', $video->title)

@php($sessionId = \Illuminate\Support\Str::uuid7()->toString())

@section('content')
    <section class="grid gap-6 xl:grid-cols-[minmax(0,1.55fr)_minmax(18rem,0.7fr)]">
        <div class="space-y-6">
            <div class="panel px-6 py-6">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('channel.show', $video->channel) }}" class="chip">{{ $video->channel->name }}</a>
                    @if (! $video->isPublished())
                        <span class="chip">Draft</span>
                    @endif
                </div>

                <div class="mt-4 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div>
                        <h1 class="text-3xl font-semibold text-slate-950">{{ $video->title }}</h1>
                        <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                            <div class="flex items-center gap-3">
                                <img src="{{ $video->uploader->gravatar_url }}" alt="" class="h-9 w-9 rounded-full border border-slate-200">
                                <p class="font-medium text-slate-950">{{ $video->uploader->username }}</p>
                            </div>

                            @if ($video->published_at)
                                <span>{{ $video->published_at->format('M j, Y') }}</span>
                            @endif
                        </div>
                    </div>

                    @if ($canEdit)
                        <div class="flex flex-wrap gap-3">
                            <a href="{{ route('video.edit', $video) }}" class="btn-secondary">Edit Video</a>
                        </div>
                    @endif
                </div>

                @if ($video->youtube_video_id)
                    <div class="mt-4">
                        <a href="{{ $video->youtube_url }}" target="_blank" rel="noreferrer" class="btn-secondary">Open on YouTube</a>
                    </div>
                @endif
            </div>

            <div class="panel overflow-hidden p-3 sm:p-4">
                @if ($video->youtube_video_id)
                    <div class="aspect-video overflow-hidden rounded-lg bg-slate-950">
                        <div id="youtube-player" class="h-full w-full"></div>
                    </div>
                @else
                    <div class="rounded-lg bg-rose-50 px-6 py-8 text-sm text-rose-900">
                        This upload does not contain a valid YouTube video ID.
                    </div>
                @endif
            </div>

            <div class="grid gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">
                <div class="space-y-6">
                    <livewire:view-counter :video="$video" />
                    <div class="panel px-5 py-5">
                        <p class="text-sm font-medium text-slate-900">Description</p>
                        <p class="mt-3 text-sm leading-6 text-slate-700">
                            {{ $video->description ?: 'No description.' }}
                        </p>
                    </div>
                </div>

                <div>
                    <livewire:video-ratings :video="$video" />
                </div>
            </div>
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
                const sessionId = @js($sessionId);
                let player = null;
                let heartbeatTimer = null;
                let lastTimestamp = 0;
                let subscribedToRealtime = false;

                function dispatchRatingUpdate(event) {
                    window.Livewire?.dispatch('video-rating-updated', {
                        videoId: event.videoId,
                    });
                }

                function dispatchViewUpdate(event) {
                    window.Livewire?.dispatch('video-view-count-updated', {
                        videoId: event.videoId,
                        viewCount: event.viewCount,
                    });
                }

                function subscribeToRealtimeUpdates() {
                    if (subscribedToRealtime || !window.Echo || !window.Livewire) {
                        return;
                    }

                    subscribedToRealtime = true;

                    window.Echo
                        .channel(`videos.${videoId}`)
                        .listen('.ratings.updated', dispatchRatingUpdate)
                        .listen('.views.updated', dispatchViewUpdate);
                }

                subscribeToRealtimeUpdates();
                window.addEventListener('echo:ready', subscribeToRealtimeUpdates, { once: true });
                window.setTimeout(subscribeToRealtimeUpdates, 250);
                window.setTimeout(subscribeToRealtimeUpdates, 1000);

                async function sendHeartbeat() {
                    if (!player || typeof player.getCurrentTime !== 'function') {
                        return;
                    }

                    const currentTime = Number(player.getCurrentTime() ?? 0);
                    const from = Number(lastTimestamp ?? 0);
                    const to = Number(currentTime ?? 0);

                    lastTimestamp = currentTime;

                    if (to <= from) {
                        return;
                    }

                    const response = await fetch(heartbeatUrl, {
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

                    if (!response?.ok) {
                        return;
                    }

                    const data = await response.json().catch(() => null);

                    if (data?.unique_session) {
                        dispatchViewUpdate({
                            videoId,
                            viewCount: data.view_count,
                        });
                    }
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
