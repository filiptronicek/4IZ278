<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use App\Models\Video;
use App\Models\View as VideoView;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $minimumVotes = (int) config('app.imdb_min_votes', 5);
        $globalAverage = (float) (Rating::query()->avg('stars') ?? 0.0);

        $ratingAggregate = Rating::query()
            ->selectRaw('video_id, COUNT(*) AS vote_count, AVG(stars) AS avg_rating')
            ->groupBy('video_id');

        $viewAggregate = VideoView::query()
            ->selectRaw('video_id, COUNT(DISTINCT session_id) AS view_count')
            ->groupBy('video_id');

        $videos = Video::query()
            ->with(['channel', 'uploader'])
            ->published()
            ->leftJoinSub($ratingAggregate, 'rating_agg', fn ($join) => $join->on('rating_agg.video_id', '=', 'videos.id'))
            ->leftJoinSub($viewAggregate, 'view_agg', fn ($join) => $join->on('view_agg.video_id', '=', 'videos.id'))
            ->select('videos.*')
            ->selectRaw('COALESCE(rating_agg.vote_count, 0) AS vote_count')
            ->selectRaw('ROUND(COALESCE(rating_agg.avg_rating, 0), 1) AS avg_rating')
            ->selectRaw('COALESCE(view_agg.view_count, 0) AS view_count')
            ->selectRaw(
                'CASE
                    WHEN COALESCE(rating_agg.vote_count, 0) = 0 THEN 0
                    ELSE ((COALESCE(rating_agg.vote_count, 0) * COALESCE(rating_agg.avg_rating, 0)) + (? * ?)) / (COALESCE(rating_agg.vote_count, 0) + ?)
                END AS weighted_rating',
                [$minimumVotes, $globalAverage, $minimumVotes]
            )
            ->orderByDesc('vote_count')
            ->orderByDesc('weighted_rating')
            ->orderByDesc('videos.published_at')
            ->paginate(12);

        return view('pages.home', [
            'videos' => $videos,
            'globalAverage' => round($globalAverage, 1),
            'minimumVotes' => $minimumVotes,
            'publishedVideoCount' => Video::query()->published()->count(),
            'ratingCount' => Rating::query()->count(),
        ]);
    }
}
