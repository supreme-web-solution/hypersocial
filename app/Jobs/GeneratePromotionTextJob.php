<?php

namespace App\Jobs;

use App\Models\PostContext;
use App\Models\PromotionPost;
use App\Services\Promotion\PromotionGenerationCoordinator;
use App\Services\Promotion\PromotionTextGenerationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GeneratePromotionTextJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public int $postId)
    {
        $this->onQueue((string) config('promotion.queues.generate', 'promotion-generate'));
    }

    public function handle(PromotionTextGenerationService $service, PromotionGenerationCoordinator $coordinator): void
    {
        $post = PromotionPost::query()->with('user')->find($this->postId);

        if (! $post || ! $post->user) {
            return;
        }

        $context = PostContext::forUser($post->user);

        try {
            $result = $service->generate($context, $post);

            $isImagePost = $post->content_type === PromotionPost::TYPE_IMAGE;

            $post->fill([
                'text_body' => $result['text_body'],
                'email_subject' => $result['email_subject'],
                'email_body' => $result['email_body'],
                'hashtags' => $result['hashtags'],
                'last_error' => null,
            ]);

            if (! $isImagePost) {
                $post->status = PromotionPost::STATUS_READY;
            }

            $post->save();

            if ($isImagePost || $post->publish_mode === PromotionPost::MODE_AUTO_PUBLISH) {
                $coordinator->maybeFinalize($post);
            }
        } catch (\Throwable $e) {
            Log::error('[Promotion] GeneratePromotionTextJob: exception', [
                'post_id' => $this->postId,
                'error' => $e->getMessage(),
            ]);

            $post->update([
                'status' => PromotionPost::STATUS_FAILED,
                'last_error' => 'Text generation failed: '.$e->getMessage(),
            ]);

            throw $e;
        }
    }
}
