<?php

namespace App\Jobs;

use App\Models\PromotionPost;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DispatchDuePromotionPostsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct()
    {
        $this->onQueue((string) config('promotion.queues.publish', 'promotion-publish'));
    }

    public function handle(): void
    {
        PromotionPost::query()
            ->where('status', PromotionPost::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_for')
            ->where('scheduled_for', '<=', now())
            ->orderBy('scheduled_for')
            ->limit(200)
            ->get(['id'])
            ->each(fn (PromotionPost $post) => PublishPromotionPostJob::dispatch($post->id));
    }
}
