<div wire:poll.15s="refreshCount" class="rounded-[1.75rem] border border-amber-200 bg-amber-50 px-5 py-5" aria-live="polite">
    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-800">Views</p>
    <p class="mt-4 text-5xl font-semibold text-slate-950">{{ number_format($viewCount) }}</p>
    <p class="mt-3 text-sm leading-6 text-slate-600">
        Counted as unique playback sessions, not raw heartbeat rows.
    </p>
</div>
