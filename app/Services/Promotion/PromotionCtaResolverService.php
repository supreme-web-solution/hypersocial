<?php

namespace App\Services\Promotion;

use App\Models\PostContext;
use App\Models\User;

class PromotionCtaResolverService
{
    /**
     * @return array{url: string|null, label: string|null}
     */
    public function resolve(User $user): array
    {
        $context = PostContext::forUser($user);

        $url = $this->clean($context->cta_url);
        $label = $this->clean($context->cta_label);

        if ($label === null && $url !== null) {
            $label = 'Learn more';
        }

        return [
            'url' => $url,
            'label' => $label,
        ];
    }

    private function clean(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $text = trim($value);

        return $text !== '' ? $text : null;
    }
}
