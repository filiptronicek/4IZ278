<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Contracts\View\View;

class VideoController extends Controller
{
    public function show(Video $video): View
    {
        if (! $video->isPublished()) {
            $user = auth()->user();

            abort_unless(
                $user && ($user->isAdmin() || $user->id === $video->user_id || $user->canUploadTo($video->channel)),
                404
            );
        }

        return view('pages.video.show', [
            'video' => $video->load(['channel', 'uploader']),
        ]);
    }
}
