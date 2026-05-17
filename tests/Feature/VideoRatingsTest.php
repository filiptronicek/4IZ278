<?php

namespace Tests\Feature;

use App\Livewire\VideoRatings;
use App\Models\User;
use App\Models\Video;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class VideoRatingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_rate_and_remove_a_video(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::factory()->create([
            'username' => 'rating_tester',
            'email' => 'rating-tester@example.test',
        ]);

        $video = Video::query()->published()->firstOrFail();

        $this->actingAs($user);

        Livewire::test(VideoRatings::class, ['video' => $video])
            ->set('stars', 4.5)
            ->set('comment', 'Helpful breakdown and clear thumbnail choice.')
            ->call('save')
            ->assertSet('feedback', 'Your rating was saved.');

        $this->assertDatabaseHas('ratings', [
            'video_id' => $video->id,
            'user_id' => $user->id,
            'comment' => 'Helpful breakdown and clear thumbnail choice.',
        ]);

        Livewire::test(VideoRatings::class, ['video' => $video])
            ->call('delete')
            ->assertSet('feedback', 'Your rating was removed.');

        $this->assertDatabaseMissing('ratings', [
            'video_id' => $video->id,
            'user_id' => $user->id,
        ]);
    }
}
