<?php

namespace App\Models;

use App\Support\Youtube;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasVersion7Uuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Video extends Model
{
    use HasFactory;
    use HasVersion7Uuids;

    protected $fillable = [
        'channel_id',
        'user_id',
        'title',
        'description',
        'youtube_url',
        'thumbnail_url',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    // User who added the video to the channel; empty when that user is deleted.
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class)->latest();
    }

    public function views(): HasMany
    {
        return $this->hasMany(View::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    protected function youtubeVideoId(): Attribute
    {
        return Attribute::get(fn (): ?string => Youtube::extractVideoId($this->youtube_url));
    }

    protected function embedUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->youtube_video_id) {
                return null;
            }

            return Youtube::embedUrl($this->youtube_video_id);
        });
    }

    protected function resolvedThumbnailUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->thumbnail_url) {
                return $this->thumbnail_url;
            }

            if (! $this->youtube_video_id) {
                return null;
            }

            return Youtube::thumbnailUrl($this->youtube_video_id);
        });
    }
}
