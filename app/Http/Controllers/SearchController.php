<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $videos = Video::query()
            ->with(['channel', 'uploader'])
            ->published();

        if ($search !== '') {
            $driver = DB::connection()->getDriverName();

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $videos
                    ->join('channels', 'channels.id', '=', 'videos.channel_id')
                    ->where(function (Builder $query) use ($search) {
                        $query
                            ->whereRaw('MATCH(videos.title, videos.description) AGAINST(? IN BOOLEAN MODE)', [$search])
                            ->orWhere('channels.name', 'like', "%{$search}%");
                    })
                    ->select('videos.*')
                    ->selectRaw('MATCH(videos.title, videos.description) AGAINST(? IN BOOLEAN MODE) AS relevance', [$search])
                    ->orderByDesc('relevance')
                    ->orderByDesc('videos.published_at');
            } else {
                $like = "%{$search}%";

                $videos
                    ->where(function (Builder $query) use ($like) {
                        $query
                            ->where('videos.title', 'like', $like)
                            ->orWhere('videos.description', 'like', $like)
                            ->orWhereHas('channel', fn (Builder $channelQuery) => $channelQuery->where('name', 'like', $like));
                    })
                    ->latest('videos.published_at');
            }
        } else {
            $videos->latest('videos.published_at');
        }

        return view('pages.search', [
            'query' => $search,
            'videos' => $videos->paginate(12)->withQueryString(),
        ]);
    }
}
