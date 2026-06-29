<?php

namespace App\Jobs;

use App\Models\PostContext;
use App\Models\PromotionAsset;
use App\Models\PromotionPost;
use App\Services\Promotion\PromotionGenerationCoordinator;
use App\Services\Promotion\PromotionImageGenerationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class GeneratePromotionImageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public int $postId)
    {
        $this->onQueue((string) config('promotion.queues.generate', 'promotion-generate'));
    }

    public function handle(PromotionImageGenerationService $service, PromotionGenerationCoordinator $coordinator): void
    {
        $post = PromotionPost::query()->with('user')->find($this->postId);

        if (! $post || ! $post->user) {
            return;
        }

        $context = PostContext::forUser($post->user);

        $asset = $post->assets()->firstOrCreate(
            ['asset_type' => PromotionAsset::TYPE_IMAGE],
            ['status' => PromotionAsset::STATUS_PENDING, 'provider' => 'openai_image']
        );

        $asset->update(['status' => PromotionAsset::STATUS_PROCESSING]);

        try {
            $result = $service->generate($context, $post);

            if (! ($result['success'] ?? false)) {
                $errorMsg = (string) ($result['error'] ?? 'Image generation failed');

                $asset->update([
                    'status' => PromotionAsset::STATUS_FAILED,
                    'source_prompt' => $result['prompt'] ?? null,
                    'meta' => ['error' => $errorMsg],
                ]);
                $post->update([
                    'status' => PromotionPost::STATUS_FAILED,
                    'last_error' => $errorMsg,
                ]);

                return;
            }

            $asset->update([
                'status' => PromotionAsset::STATUS_READY,
                'source_prompt' => $result['prompt'] ?? null,
                'url' => $result['url'] ?? null,
                'thumbnail_url' => $result['url'] ?? null,
                'meta' => ['provider' => 'openai_image'],
            ]);

            $post->update([
                'primary_asset_id' => $asset->id,
                'last_error' => null,
            ]);

            $coordinator->maybeFinalize($post->fresh(['primaryAsset']));
        } catch (\Throwable $e) {
            $asset->update(['status' => PromotionAsset::STATUS_FAILED]);
            $post->update([
                'status' => PromotionPost::STATUS_FAILED,
                'last_error' => 'Image job exception: '.$e->getMessage(),
            ]);

            throw $e;
        }
    }
}
