<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChannelUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_channel_member_can_upload_a_video(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('username', 'miles')->firstOrFail();
        $this->markUserSetUp($user);
        $channel = Channel::query()->where('slug', 'open-cinema-club')->firstOrFail();

        $response = $this->actingAs($user)->post(route('channel.store-video', $channel), [
            'title' => 'Testing an Upload Flow',
            'description' => 'Uploaded during a feature test.',
            'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'publish_now' => '1',
        ]);

        $video = Video::query()->where('title', 'Testing an Upload Flow')->first();

        $response->assertRedirect(route('video.show', $video));

        $this->assertDatabaseHas('videos', [
            'channel_id' => $channel->id,
            'user_id' => $user->id,
            'title' => 'Testing an Upload Flow',
        ]);
    }

    public function test_non_member_cannot_access_upload_page(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::query()->where('username', 'tara')->firstOrFail();
        $channel = Channel::query()->where('slug', 'open-cinema-club')->firstOrFail();

        $this->actingAs($user)
            ->get(route('channel.upload', $channel))
            ->assertForbidden();
    }
}
