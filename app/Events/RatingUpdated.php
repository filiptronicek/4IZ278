<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RatingUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public string $videoId) {}

    public function broadcastOn(): Channel
    {
        return new Channel("videos.{$this->videoId}");
    }

    public function broadcastAs(): string
    {
        return 'ratings.updated';
    }
}
