<?php

namespace App\Livewire;

use App\Models\Video;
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

    public function render()
    {
        return view('livewire.view-counter');
    }
}
