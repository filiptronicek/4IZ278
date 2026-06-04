<?php

namespace Tests\Feature;

use App\Events\ViewCountUpdated;
use App\Models\Video;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class ViewHeartbeatTest extends TestCase
{
    use RefreshDatabase;

    public function test_unique_view_session_broadcasts_view_count_update(): void
    {
        $this->seed(DatabaseSeeder::class);

        $video = Video::query()->published()->firstOrFail();
        $sessionId = (string) Str::uuid7();

        Event::fake([ViewCountUpdated::class]);

        $this->postJson(route('api.views.heartbeat'), [
            'video_id' => $video->id,
            'session_id' => $sessionId,
            'timestamp_from' => 0,
            'timestamp_to' => 10,
        ])
            ->assertOk()
            ->assertJson([
                'unique_session' => true,
            ]);

        Event::assertDispatched(
            ViewCountUpdated::class,
            fn (ViewCountUpdated $event): bool => $event->videoId === $video->id && $event->viewCount > 0,
        );
    }

    public function test_repeat_view_session_does_not_broadcast_view_count_update(): void
    {
        $this->seed(DatabaseSeeder::class);

        $video = Video::query()->published()->firstOrFail();
        $sessionId = (string) Str::uuid7();

        Event::fake([ViewCountUpdated::class]);

        $this->postJson(route('api.views.heartbeat'), [
            'video_id' => $video->id,
            'session_id' => $sessionId,
            'timestamp_from' => 0,
            'timestamp_to' => 10,
        ])->assertOk();

        Event::fake([ViewCountUpdated::class]);

        $this->postJson(route('api.views.heartbeat'), [
            'video_id' => $video->id,
            'session_id' => $sessionId,
            'timestamp_from' => 10,
            'timestamp_to' => 20,
        ])
            ->assertOk()
            ->assertJson([
                'unique_session' => false,
            ]);

        Event::assertNotDispatched(ViewCountUpdated::class);
    }
}
