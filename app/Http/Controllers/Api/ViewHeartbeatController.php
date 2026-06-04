<?php

namespace App\Http\Controllers\Api;

use App\Events\ViewCountUpdated;
use App\Http\Controllers\Controller;
use App\Models\Video;
use App\Models\View as VideoView;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ViewHeartbeatController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'video_id' => ['required', 'uuid', 'exists:videos,id'],
            'session_id' => ['required', 'uuid'],
            'timestamp_from' => ['required', 'numeric', 'min:0'],
            'timestamp_to' => [
                'required',
                'numeric',
                'min:0',
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    if ((float) $value <= (float) $request->input('timestamp_from', 0)) {
                        $fail('The heartbeat end must be greater than the start.');
                    }
                },
            ],
        ]);

        $video = Video::query()->findOrFail($validated['video_id']);

        $isUniqueSession = ! $video->views()
            ->where('session_id', $validated['session_id'])
            ->exists();

        VideoView::query()->create([
            'video_id' => $video->id,
            'user_id' => $request->user()?->id,
            'session_id' => $validated['session_id'],
            'timestamp_from' => $validated['timestamp_from'],
            'timestamp_to' => $validated['timestamp_to'],
        ]);

        $viewCount = $video->views()->distinct('session_id')->count('session_id');

        if ($isUniqueSession) {
            ViewCountUpdated::dispatch($video->id, $viewCount);
        }

        return response()->json([
            'view_count' => $viewCount,
            'unique_session' => $isUniqueSession,
        ]);
    }
}
