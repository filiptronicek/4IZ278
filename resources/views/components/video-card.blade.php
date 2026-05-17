@props([
    'video',
    'showWeighted' => false,
])

<article class="panel group overflow-hidden">
    <a href="{{ route('video.show', $video) }}" class="block overflow-hidden rounded-[1.75rem]">
        <img
            src="{{ $video->resolved_thumbnail_url }}"
            alt=""
            class="h-56 w-full object-cover transition duration-300 group-hover:scale-[1.03]"
        >
    </a>

    <div class="space-y-4 p-5">
        <div class="flex flex-wrap items-center gap-2 text-xs uppercase tracking-[0.25em] text-slate-500">
            <a href="{{ route('channel.show', $video->channel) }}" class="font-semibold text-slate-700 transition hover:text-slate-950">
                {{ $video->channel->name }}
            </a>

            @if ($video->published_at)
                <span>{{ $video->published_at->format('M j, Y') }}</span>
            @else
                <span>Draft</span>
            @endif
        </div>

        <div class="space-y-2">
            <h3 class="text-2xl font-semibold text-slate-950">
                <a href="{{ route('video.show', $video) }}" class="transition hover:text-amber-700">
                    {{ $video->title }}
                </a>
            </h3>

            @if ($video->description)
                <p class="text-sm leading-6 text-slate-600">
                    {{ \Illuminate\Support\Str::limit($video->description, 150) }}
                </p>
            @endif
        </div>

        <div class="flex flex-wrap gap-2">
            @isset($video->avg_rating)
                <span class="metric">Avg {{ number_format((float) $video->avg_rating, 1) }}</span>
            @endisset

            @isset($video->vote_count)
                <span class="metric">{{ $video->vote_count }} ratings</span>
            @endisset

            @isset($video->view_count)
                <span class="metric">{{ $video->view_count }} views</span>
            @endisset

            @if ($showWeighted && isset($video->weighted_rating))
                <span class="metric">WR {{ number_format((float) $video->weighted_rating, 2) }}</span>
            @endif
        </div>

        <div class="flex items-center gap-3 border-t border-slate-100 pt-4">
            <img
                src="{{ $video->uploader->gravatar_url }}"
                alt=""
                class="h-10 w-10 rounded-full border border-slate-200 object-cover"
            >
            <div>
                <p class="text-sm font-semibold text-slate-950">{{ $video->uploader->username }}</p>
                <p class="text-xs uppercase tracking-[0.2em] text-slate-500">{{ $video->uploader->role }}</p>
            </div>
        </div>
    </div>
</article>
