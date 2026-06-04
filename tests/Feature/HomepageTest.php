<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\Rating;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_ranked_videos(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get(route('home'));

        $response
            ->assertOk()
            ->assertSee('Comments That Help');
    }

    public function test_unrated_videos_sort_after_rated_videos(): void
    {
        $uploader = User::query()->create([
            'username' => 'uploader',
            'email' => 'uploader@example.test',
        ]);
        $rater = User::query()->create([
            'username' => 'rater',
            'email' => 'rater@example.test',
        ]);
        $channel = Channel::query()->create([
            'name' => 'Test Channel',
            'slug' => 'test-channel',
        ]);

        $olderRatedVideo = Video::query()->create([
            'channel_id' => $channel->id,
            'user_id' => $uploader->id,
            'title' => 'Older Rated Video',
            'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'published_at' => now()->subDays(2),
        ]);
        $newerUnratedVideo = Video::query()->create([
            'channel_id' => $channel->id,
            'user_id' => $uploader->id,
            'title' => 'Newer Unrated Video',
            'youtube_url' => 'https://www.youtube.com/watch?v=eRsGyueVLvQ',
            'published_at' => now()->subDay(),
        ]);

        Rating::query()->create([
            'video_id' => $olderRatedVideo->id,
            'user_id' => $rater->id,
            'stars' => 1.0,
        ]);

        $response = $this->get(route('home'));

        $response
            ->assertOk()
            ->assertSeeInOrder([
                'Older Rated Video',
                'Newer Unrated Video',
            ]);
    }
}
