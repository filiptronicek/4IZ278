<div class="panel px-6 py-8 sm:px-8">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Ratings</p>
            <h2 class="mt-2 text-3xl font-semibold text-slate-950">Community response</h2>
        </div>

        <div class="rounded-[1.75rem] border border-slate-200 bg-slate-50 px-5 py-4" aria-live="polite">
            <p class="text-xs uppercase tracking-[0.25em] text-slate-500">Average</p>
            <p class="mt-2 text-3xl font-semibold text-slate-950">{{ number_format($this->averageRating, 1) }}</p>
            <p class="text-sm text-slate-500">{{ $this->voteCount }} ratings</p>
        </div>
    </div>

    @if ($feedback)
        <div class="mt-6 rounded-3xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
            {{ $feedback }}
        </div>
    @endif

    <div class="mt-8 rounded-[1.75rem] border border-slate-200 bg-slate-50 px-5 py-5">
        @auth
            <form wire:submit="save" class="space-y-5">
                <fieldset>
                    <legend class="text-sm font-semibold text-slate-950">Your rating</legend>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ([5, 4.5, 4, 3.5, 3, 2.5, 2, 1.5, 1] as $value)
                            <label class="cursor-pointer">
                                <input type="radio" wire:model.live="stars" value="{{ $value }}" class="sr-only">
                                <span class="{{ (float) $stars === (float) $value ? 'bg-slate-950 text-white border-slate-950' : 'bg-white text-slate-700 border-slate-200' }} inline-flex rounded-full border px-4 py-2 text-sm font-semibold transition hover:border-slate-950 hover:text-slate-950">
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
                    <textarea id="comment" wire:model="comment" class="textarea" placeholder="Share what worked well or what should improve."></textarea>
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
                <p class="text-sm leading-7 text-slate-600">
                    Ratings are tied to a user account so each user only rates a video once.
                </p>
                <a href="{{ route('login') }}" class="btn-primary">Login to Rate</a>
            </div>
        @endauth
    </div>

    <div class="mt-8 space-y-4">
        @forelse ($this->ratings as $rating)
            <article class="rounded-[1.75rem] border border-slate-200 bg-white px-5 py-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <img src="{{ $rating->user->gravatar_url }}" alt="" class="h-11 w-11 rounded-full border border-slate-200">
                        <div>
                            <p class="font-semibold text-slate-950">{{ $rating->user->username }}</p>
                            <p class="text-xs uppercase tracking-[0.2em] text-slate-500">{{ $rating->created_at?->diffForHumans() }}</p>
                        </div>
                    </div>

                    <span class="metric">{{ number_format((float) $rating->stars, 1) }} / 5</span>
                </div>

                @if ($rating->comment)
                    <p class="mt-4 text-sm leading-7 text-slate-700">{{ $rating->comment }}</p>
                @else
                    <p class="mt-4 text-sm italic text-slate-500">No comment left with this rating.</p>
                @endif
            </article>
        @empty
            <div class="rounded-[1.75rem] border border-dashed border-slate-300 bg-white px-5 py-10 text-center text-sm text-slate-500">
                No ratings yet.
            </div>
        @endforelse
    </div>
</div>
