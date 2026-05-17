<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\Rating;
use App\Models\User;
use App\Models\Video;
use App\Models\View;
use App\Support\Youtube;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('views')->delete();
        DB::table('ratings')->delete();
        DB::table('videos')->delete();
        DB::table('channel_user')->delete();
        DB::table('channels')->delete();
        DB::table('passkeys')->delete();
        DB::table('users')->delete();

        $users = $this->seedUsers();
        $channels = $this->seedChannels($users);
        $videos = $this->seedVideos($users, $channels);

        $this->seedRatings($users, $videos);
        $this->seedViews($users, $videos);
    }

    private function seedUsers(): Collection
    {
        $profiles = [
            ['username' => 'alina', 'email' => 'alina@example.test', 'role' => 'admin'],
            ['username' => 'miles', 'email' => 'miles@example.test', 'role' => 'user'],
            ['username' => 'zoe', 'email' => 'zoe@example.test', 'role' => 'user'],
            ['username' => 'noah', 'email' => 'noah@example.test', 'role' => 'user'],
            ['username' => 'maya', 'email' => 'maya@example.test', 'role' => 'user'],
            ['username' => 'iris', 'email' => 'iris@example.test', 'role' => 'user'],
            ['username' => 'jun', 'email' => 'jun@example.test', 'role' => 'user'],
            ['username' => 'lena', 'email' => 'lena@example.test', 'role' => 'user'],
            ['username' => 'omar', 'email' => 'omar@example.test', 'role' => 'user'],
            ['username' => 'tara', 'email' => 'tara@example.test', 'role' => 'user'],
        ];

        return collect($profiles)
            ->map(fn (array $profile): User => User::query()->create($profile))
            ->keyBy('username');
    }

    private function seedChannels(Collection $users): Collection
    {
        $channels = [
            [
                'name' => 'Open Cinema Club',
                'slug' => 'open-cinema-club',
                'owner' => 'alina',
                'members' => ['miles', 'zoe'],
            ],
            [
                'name' => 'Course Project Lab',
                'slug' => 'course-project-lab',
                'owner' => 'miles',
                'members' => ['maya', 'jun'],
            ],
            [
                'name' => 'Planetary Archives',
                'slug' => 'planetary-archives',
                'owner' => 'zoe',
                'members' => ['iris', 'omar'],
            ],
            [
                'name' => 'Studio North',
                'slug' => 'studio-north',
                'owner' => 'noah',
                'members' => ['lena', 'tara'],
            ],
            [
                'name' => 'Signal Review',
                'slug' => 'signal-review',
                'owner' => 'maya',
                'members' => ['alina', 'omar', 'tara'],
            ],
        ];

        return collect($channels)->map(function (array $channelData) use ($users): Channel {
            $channel = Channel::query()->create([
                'name' => $channelData['name'],
                'slug' => $channelData['slug'],
            ]);

            $syncPayload = [
                $users[$channelData['owner']]->id => [
                    'id' => (string) Str::uuid7(),
                    'role' => 'owner',
                    'created_at' => now(),
                ],
            ];

            foreach ($channelData['members'] as $member) {
                $syncPayload[$users[$member]->id] = [
                    'id' => (string) Str::uuid7(),
                    'role' => 'member',
                    'created_at' => now(),
                ];
            }

            $channel->members()->sync($syncPayload);

            return $channel;
        })->keyBy('slug');
    }

    private function seedVideos(Collection $users, Collection $channels): Collection
    {
        $catalog = [
            ['channel' => 'open-cinema-club', 'user' => 'alina', 'title' => 'Big Buck Bunny', 'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'published' => true],
            ['channel' => 'open-cinema-club', 'user' => 'miles', 'title' => 'Sintel Spotlight', 'youtube_url' => 'https://www.youtube.com/watch?v=eRsGyueVLvQ', 'published' => true],
            ['channel' => 'open-cinema-club', 'user' => 'zoe', 'title' => 'Tears of Steel Notes', 'youtube_url' => 'https://www.youtube.com/watch?v=R6MlUcmOul8', 'published' => true],
            ['channel' => 'open-cinema-club', 'user' => 'alina', 'title' => 'Elephants Dream Review', 'youtube_url' => 'https://www.youtube.com/watch?v=YE7VzlLtp-4', 'published' => false],
            ['channel' => 'course-project-lab', 'user' => 'miles', 'title' => 'Query Optimization Walkthrough', 'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'published' => true],
            ['channel' => 'course-project-lab', 'user' => 'jun', 'title' => 'Schema Critique Session', 'youtube_url' => 'https://www.youtube.com/watch?v=eRsGyueVLvQ', 'published' => true],
            ['channel' => 'course-project-lab', 'user' => 'maya', 'title' => 'PHP Patterns in Practice', 'youtube_url' => 'https://www.youtube.com/watch?v=R6MlUcmOul8', 'published' => true],
            ['channel' => 'course-project-lab', 'user' => 'miles', 'title' => 'Dev Log Draft', 'youtube_url' => 'https://www.youtube.com/watch?v=YE7VzlLtp-4', 'published' => false],
            ['channel' => 'planetary-archives', 'user' => 'zoe', 'title' => 'Orbital Dawn', 'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'published' => true],
            ['channel' => 'planetary-archives', 'user' => 'iris', 'title' => 'Mars Mapping Notes', 'youtube_url' => 'https://www.youtube.com/watch?v=eRsGyueVLvQ', 'published' => true],
            ['channel' => 'planetary-archives', 'user' => 'omar', 'title' => 'Telemetry Recap', 'youtube_url' => 'https://www.youtube.com/watch?v=R6MlUcmOul8', 'published' => true],
            ['channel' => 'planetary-archives', 'user' => 'zoe', 'title' => 'Archive Draft', 'youtube_url' => 'https://www.youtube.com/watch?v=YE7VzlLtp-4', 'published' => false],
            ['channel' => 'studio-north', 'user' => 'noah', 'title' => 'Color Script Breakdown', 'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'published' => true],
            ['channel' => 'studio-north', 'user' => 'lena', 'title' => 'Animating Momentum', 'youtube_url' => 'https://www.youtube.com/watch?v=eRsGyueVLvQ', 'published' => true],
            ['channel' => 'studio-north', 'user' => 'tara', 'title' => 'Edit Room Sprint', 'youtube_url' => 'https://www.youtube.com/watch?v=R6MlUcmOul8', 'published' => true],
            ['channel' => 'studio-north', 'user' => 'noah', 'title' => 'North Draft Reel', 'youtube_url' => 'https://www.youtube.com/watch?v=YE7VzlLtp-4', 'published' => false],
            ['channel' => 'signal-review', 'user' => 'maya', 'title' => 'Weekly Upload Roundup', 'youtube_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'published' => true],
            ['channel' => 'signal-review', 'user' => 'alina', 'title' => 'Bayesian Ranking Explained', 'youtube_url' => 'https://www.youtube.com/watch?v=eRsGyueVLvQ', 'published' => true],
            ['channel' => 'signal-review', 'user' => 'omar', 'title' => 'Comments That Help', 'youtube_url' => 'https://www.youtube.com/watch?v=R6MlUcmOul8', 'published' => true],
            ['channel' => 'signal-review', 'user' => 'tara', 'title' => 'Launch Checklist', 'youtube_url' => 'https://www.youtube.com/watch?v=YE7VzlLtp-4', 'published' => true],
        ];

        return collect($catalog)->map(function (array $videoData, int $index) use ($users, $channels): Video {
            $publishedAt = $videoData['published']
                ? Carbon::now()->subDays(28 - $index)->subHours($index)
                : null;

            $youtubeId = Youtube::extractVideoId($videoData['youtube_url']);

            return Video::query()->create([
                'channel_id' => $channels[$videoData['channel']]->id,
                'user_id' => $users[$videoData['user']]->id,
                'title' => $videoData['title'],
                'description' => fake()->paragraphs(2, true),
                'youtube_url' => $videoData['youtube_url'],
                'thumbnail_url' => $youtubeId ? Youtube::thumbnailUrl($youtubeId) : null,
                'published_at' => $publishedAt,
            ]);
        });
    }

    private function seedRatings(Collection $users, Collection $videos): void
    {
        $publishedVideos = $videos->filter(fn (Video $video): bool => $video->isPublished())->values();
        $commentSnippets = [
            'Sharp pacing and a clean upload.',
            'Great pick for the homepage.',
            'The description helped a lot.',
            'Would love timestamps in the notes.',
            'Strong channel fit and a clear thumbnail.',
            'The comments section should be active on this one.',
            'Solid demo video for the course presentation.',
        ];

        foreach ($publishedVideos as $index => $video) {
            $availableRaters = $users
                ->filter(fn (User $user): bool => $user->id !== $video->user_id)
                ->shuffle();

            $ratingCount = 3 + ($index % 5);

            foreach ($availableRaters->take($ratingCount) as $offset => $user) {
                $stars = [5.0, 4.5, 4.0, 3.5, 3.0, 2.5][($index + $offset) % 6];

                Rating::query()->create([
                    'video_id' => $video->id,
                    'user_id' => $user->id,
                    'stars' => $stars,
                    'comment' => (($index + $offset) % 2) === 0
                        ? $commentSnippets[($index + $offset) % count($commentSnippets)]
                        : null,
                    'created_at' => now()->subDays($offset + 1)->subHours($index),
                    'updated_at' => now()->subDays($offset + 1)->subHours($index),
                ]);
            }
        }
    }

    private function seedViews(Collection $users, Collection $videos): void
    {
        $publishedVideos = $videos->filter(fn (Video $video): bool => $video->isPublished())->values();

        foreach ($publishedVideos as $index => $video) {
            $sessionCount = 6 + ($index % 6);

            for ($session = 0; $session < $sessionCount; $session++) {
                $sessionId = (string) Str::uuid7();
                $heartbeatCount = 1 + (($index + $session) % 3);
                $user = $users->values()[($index + $session) % $users->count()];
                $cursor = 0.0;

                for ($heartbeat = 0; $heartbeat < $heartbeatCount; $heartbeat++) {
                    $from = $cursor;
                    $to = $from + 10.0;
                    $cursor = $to;

                    View::query()->create([
                        'video_id' => $video->id,
                        'user_id' => (($heartbeat + $session) % 4) === 0 ? null : $user->id,
                        'session_id' => $sessionId,
                        'timestamp_from' => $from,
                        'timestamp_to' => $to,
                        'created_at' => now()->subDays($session)->subMinutes($heartbeat * 10 + $index),
                    ]);
                }
            }
        }
    }
}
