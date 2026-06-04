<?php

namespace App\Livewire;

use App\Models\Video;
use Livewire\Attributes\On;
use Livewire\Component;

class ViewCounter extends Component
{
    public Video $video;

    public int $viewCount = 0;

    public function mount(Video $video): void
    {
        $this->video = $video;
        $this->refreshCount();
    }

    public function refreshCount(): void
    {
        $this->viewCount = $this->video->views()->distinct('session_id')->count('session_id');
    }

    #[On('video-view-count-updated')]
    public function refreshFromBroadcast(string $videoId, ?int $viewCount = null): void
    {
        if ($videoId !== $this->video->id) {
            return;
        }

        if ($viewCount !== null) {
            $this->viewCount = $viewCount;

            return;
        }

        $this->refreshCount();
    }

    public function render()
    {
        return view('livewire.view-counter');
    }
}
