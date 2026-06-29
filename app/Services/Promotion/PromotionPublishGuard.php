<?php

namespace App\Services\Promotion;

use App\Models\PromotionPost;

final class PromotionPublishGuard
{
    public function __construct(
        private readonly PromotionGenerationCoordinator $generation,
    ) {}

    /**
     * @return list<string>
     */
    public function blockingErrors(PromotionPost $post): array
    {
        if (in_array($post->status, [
            PromotionPost::STATUS_GENERATING,
            PromotionPost::STATUS_PUBLISHING,
        ], true)) {
            return ['Content is still generating. Wait until the post is ready before publishing.'];
        }

        if ($this->generation->canRepublish($post)) {
            return [];
        }

        if ($post->status === PromotionPost::STATUS_PUBLISHED) {
            return ['This post is already published.'];
        }

        if (! in_array($post->status, [
            PromotionPost::STATUS_READY,
            PromotionPost::STATUS_SCHEDULED,
            PromotionPost::STATUS_FAILED,
        ], true)) {
            return ['Post is not ready to publish yet.'];
        }

        return $this->generation->readinessErrors($post);
    }

    public function canPublish(PromotionPost $post): bool
    {
        return $this->blockingErrors($post) === [];
    }
}
