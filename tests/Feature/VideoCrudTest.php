<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VideoCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploader_can_edit_their_own_video(): void
    {
        $member = User::factory()->create([
            'username' => 'video_member',
            'email' => 'video-member@example.test',
        ]);
        $this->markUserSetUp($member);

        $channel = Channel::query()->create([
            'name' => 'Video Lab',
            'slug' => 'video-lab',
        ]);

        $channel->members()->attach($member->id, [
            'id' => (string) Str::uuid7(),
            'role' => 'member',
            'created_at' => now(),
        ]);

        $video = Video::query()->create([
            'channel_id' => $channel->id,
            'user_id' => $member->id,
            'title' => 'Original Title',
            'description' => 'First draft.',
            'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'thumbnail_url' => null,
            'published_at' => null,
        ]);

        $response = $this->actingAs($member)->put(route('video.update', $video), [
            'title' => 'Updated Title',
            'description' => 'Edited draft.',
            'youtube_url' => 'https://www.youtube.com/watch?v=eRsGyueVLvQ',
            'thumbnail_url' => '',
            'publish_now' => '1',
        ]);

        $response->assertRedirect(route('video.show', $video));

        $video->refresh();

        $this->assertSame('Updated Title', $video->title);
        $this->assertSame('Edited draft.', $video->description);
        $this->assertNotNull($video->published_at);
    }

    public function test_channel_owner_can_delete_member_video(): void
    {
        $owner = User::factory()->create([
            'username' => 'video_owner',
            'email' => 'video-owner@example.test',
        ]);
        $this->markUserSetUp($owner);

        $member = User::factory()->create([
            'username' => 'video_member_two',
            'email' => 'video-member-two@example.test',
        ]);

        $channel = Channel::query()->create([
            'name' => 'Launch Notes',
            'slug' => 'launch-notes',
        ]);

        $channel->members()->attach($owner->id, [
            'id' => (string) Str::uuid7(),
            'role' => 'owner',
            'created_at' => now(),
        ]);

        $channel->members()->attach($member->id, [
            'id' => (string) Str::uuid7(),
            'role' => 'member',
            'created_at' => now(),
        ]);

        $video = Video::query()->create([
            'channel_id' => $channel->id,
            'user_id' => $member->id,
            'title' => 'Delete Me',
            'description' => 'Video pending removal.',
            'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'thumbnail_url' => null,
            'published_at' => now(),
        ]);

        $this->actingAs($owner)
            ->delete(route('video.destroy', $video))
            ->assertRedirect(route('channel.show', $channel));

        $this->assertDatabaseMissing('videos', [
            'id' => $video->id,
        ]);
    }

    public function test_unrelated_user_cannot_edit_a_video(): void
    {
        $member = User::factory()->create([
            'username' => 'video_member_three',
            'email' => 'video-member-three@example.test',
        ]);

        $stranger = User::factory()->create([
            'username' => 'video_stranger',
            'email' => 'video-stranger@example.test',
        ]);

        $channel = Channel::query()->create([
            'name' => 'Archive Room',
            'slug' => 'archive-room',
        ]);

        $channel->members()->attach($member->id, [
            'id' => (string) Str::uuid7(),
            'role' => 'member',
            'created_at' => now(),
        ]);

        $video = Video::query()->create([
            'channel_id' => $channel->id,
            'user_id' => $member->id,
            'title' => 'Private Draft',
            'description' => 'Not for strangers.',
            'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'thumbnail_url' => null,
            'published_at' => null,
        ]);

        $this->actingAs($stranger)
            ->get(route('video.edit', $video))
            ->assertForbidden();
    }

    public function test_deleting_uploader_preserves_video_for_audit(): void
    {
        $member = User::factory()->create([
            'username' => 'deleted_uploader',
            'email' => 'deleted-uploader@example.test',
        ]);

        $channel = Channel::query()->create([
            'name' => 'Audit Channel',
            'slug' => 'audit-channel',
        ]);

        $video = Video::query()->create([
            'channel_id' => $channel->id,
            'user_id' => $member->id,
            'title' => 'Preserved Video',
            'description' => 'Uploader may be deleted.',
            'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'thumbnail_url' => null,
            'published_at' => now(),
        ]);

        $member->delete();

        $this->assertDatabaseHas('videos', [
            'id' => $video->id,
            'user_id' => null,
        ]);
    }
}
