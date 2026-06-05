<?php

namespace App\Livewire;

use App\Events\RatingUpdated;
use App\Models\Rating;
use App\Models\Video;
use Livewire\Attributes\On;
use Livewire\Component;

class VideoRatings extends Component
{
    public Video $video;

    public ?float $stars = null;

    public string $comment = '';

    public ?string $feedback = null;

    public function mount(Video $video): void
    {
        $this->video = $video;
        $this->loadExistingRating();
    }

    public function save(): void
    {
        if (! auth()->check()) {
            $this->redirectRoute('login', navigate: false);

            return;
        }

        $validated = $this->validate([
            'stars' => [
                'required',
                'numeric',
                'min:0.5',
                'max:5',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $scaled = round((float) $value * 2, 5);

                    if (abs($scaled - round($scaled)) > 0.00001) {
                        $fail('Ratings must use half-star steps.');
                    }
                },
            ],
            'comment' => ['nullable', 'string', 'max:2048'],
        ]);

        Rating::query()->updateOrCreate(
            [
                'video_id' => $this->video->id,
                'user_id' => auth()->id(),
            ],
            [
                'stars' => $validated['stars'],
                'comment' => trim($validated['comment']) ?: null,
            ],
        );

        $this->loadExistingRating();
        $this->feedback = 'Your rating was saved.';

        RatingUpdated::dispatch($this->video->id);
    }

    public function delete(): void
    {
        if (! auth()->check()) {
            return;
        }

        $rating = Rating::query()
            ->where('video_id', $this->video->id)
            ->where('user_id', auth()->id())
            ->first();

        if (! $rating) {
            return;
        }

        $this->deleteRating($rating->id);
    }

    public function deleteRating(string $ratingId): void
    {
        $user = auth()->user();

        abort_unless($user, 403);

        $rating = Rating::query()
            ->where('video_id', $this->video->id)
            ->findOrFail($ratingId);

        abort_unless($rating->user_id === $user->id || $user->isAdmin(), 403);

        $deletedOwnRating = $rating->user_id === $user->id;
        $rating->delete();

        if ($deletedOwnRating) {
            $this->stars = null;
            $this->comment = '';
            $this->feedback = 'Your rating was removed.';
        } else {
            $this->feedback = 'Rating was removed.';
        }

        RatingUpdated::dispatch($this->video->id);
    }

    public function canDeleteRating(Rating $rating): bool
    {
        $user = auth()->user();

        return $user !== null && ($rating->user_id === $user->id || $user->isAdmin());
    }

    #[On('video-rating-updated')]
    public function refreshRatings(string $videoId): void
    {
        if ($videoId !== $this->video->id) {
            return;
        }

        $this->video->refresh();
    }

    public function getAverageRatingProperty(): float
    {
        return round((float) ($this->video->ratings()->avg('stars') ?? 0), 1);
    }

    public function getVoteCountProperty(): int
    {
        return $this->video->ratings()->count();
    }

    public function getRatingsProperty()
    {
        return $this->video->ratings()->with('user')->latest()->get();
    }

    public function render()
    {
        return view('livewire.video-ratings');
    }

    private function loadExistingRating(): void
    {
        if (! auth()->check()) {
            $this->stars = null;
            $this->comment = '';

            return;
        }

        $rating = Rating::query()
            ->where('video_id', $this->video->id)
            ->where('user_id', auth()->id())
            ->first();

        $this->stars = $rating?->stars !== null ? (float) $rating->stars : null;
        $this->comment = $rating?->comment ?? '';
    }
}
