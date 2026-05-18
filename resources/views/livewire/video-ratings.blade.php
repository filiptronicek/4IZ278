<div class="panel px-5 py-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold text-slate-950">Ratings</h2>
        </div>

        <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3" aria-live="polite">
            <p class="text-xs text-slate-500">Average</p>
            <p class="mt-1 text-2xl font-semibold text-slate-950">{{ number_format($this->averageRating, 1) }}</p>
            <p class="text-sm text-slate-500">{{ $this->voteCount }} ratings</p>
        </div>
    </div>

    @if ($feedback)
        <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
            {{ $feedback }}
        </div>
    @endif

    <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50 px-4 py-4">
        @auth
            <form wire:submit="save" class="space-y-4">
                <fieldset>
                    <legend class="text-sm font-semibold text-slate-950">Your rating</legend>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ([5, 4.5, 4, 3.5, 3, 2.5, 2, 1.5, 1] as $value)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model.live="stars" value="{{ $value }}" class="sr-only">
                                <span class="{{ (float) $stars === (float) $value ? 'bg-blue-600 text-white border-blue-600' : 'bg-white text-slate-700 border-slate-300' }} inline-flex rounded-full border px-3 py-1.5 text-sm font-medium transition hover:border-slate-900 hover:text-slate-900">
                                    {{ number_format($value, fmod((float) $value, 1.0) === 0.0 ? 0 : 1) }} ★
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('stars')
                        <p class="mt-3 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div>
                    <label for="comment" class="mb-2 block text-sm font-semibold text-slate-950">Comment</label>
                    <textarea id="comment" wire:model="comment" class="textarea" placeholder="Optional"></textarea>
                    @error('comment')
                        <p class="mt-3 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="btn-primary">Save Rating</button>

                    @if ($stars !== null || $comment !== '')
                        <button type="button" wire:click="delete" class="btn-secondary">Delete Rating</button>
                    @endif
                </div>
            </form>
        @else
            <div class="space-y-4">
                <p class="text-sm text-slate-600">Sign in to rate this video.</p>
                <a href="{{ route('login') }}" class="btn-primary">Sign in</a>
            </div>
        @endauth
    </div>

    <div class="mt-5 space-y-3">
        @forelse ($this->ratings as $rating)
            <article class="rounded-lg border border-slate-200 bg-white px-4 py-4">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ $rating->user->gravatar_url }}" alt="" class="h-10 w-10 rounded-full border border-slate-200">
                        <div>
                            <p class="font-medium text-slate-950">{{ $rating->user->username }}</p>
                            <p class="text-xs text-slate-500">{{ $rating->created_at?->diffForHumans() }}</p>
                        </div>
                    </div>

                    <span class="metric">{{ number_format((float) $rating->stars, 1) }} / 5</span>
                </div>

                @if ($rating->comment)
                    <p class="mt-3 text-sm leading-6 text-slate-700">{{ $rating->comment }}</p>
                @endif
            </article>
        @empty
            <div class="rounded-lg border border-dashed border-slate-300 bg-white px-5 py-8 text-center text-sm text-slate-500">
                No ratings yet.
            </div>
        @endforelse
    </div>
</div>
