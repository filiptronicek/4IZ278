@props([
    'video',
])

<article class="panel overflow-hidden">
    <a href="{{ route('video.show', $video) }}" class="block overflow-hidden">
        <img
            src="{{ $video->resolved_thumbnail_url }}"
            alt=""
            class="h-48 w-full object-cover"
        >
    </a>

    <div class="space-y-3 p-4">
        <div class="flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('channel.show', $video->channel) }}" class="font-medium text-slate-700 hover:text-slate-950">
                {{ $video->channel->name }}
            </a>

            @if ($video->published_at)
                <span>{{ $video->published_at->format('M j, Y') }}</span>
            @else
                <span>Draft</span>
            @endif
        </div>

        <div class="space-y-2">
            <h3 class="text-lg font-semibold text-slate-950">
                <a href="{{ route('video.show', $video) }}" class="hover:text-blue-700">
                    {{ $video->title }}
                </a>
            </h3>
        </div>

        <div class="flex flex-wrap gap-2">
            @isset($video->avg_rating)
                <span class="metric">⭐ {{ number_format((float) $video->avg_rating, 1) }}</span>
            @endisset

            @isset($video->view_count)
                <span class="metric">{{ $video->view_count }} view{{ $video->view_count === 1 ? '' : 's' }}</span>
            @endisset
        </div>
    </div>
</article>
