<?php

namespace App\Services\Promotion;

use App\Models\PostContext;
use Illuminate\Support\Str;

final class PromotionContextBuilder
{
    /**
     * @return array{
     *   product_name: string,
     *   category: string|null,
     *   conversion_style: string|null,
     *   optin_intro: string|null,
     *   webinar_description: string|null,
     *   bullet_points: list<string>,
     *   template_keywords: list<string>,
     *   traffic_keywords: list<string>,
     *   audience: string|null,
     *   cta_label: string|null,
     * }
     */
    public function build(PostContext $context): array
    {
        $bullets = $this->normalizeBulletList($context->bullet_points ?? []);
        $keywords = array_values(array_filter(
            is_array($context->keywords) ? $context->keywords : [],
            fn ($keyword): bool => is_string($keyword) && trim($keyword) !== ''
        ));

        $description = $this->cleanText($context->description);
        $optinIntro = $this->firstNonEmptyString([
            $this->extractIntroFromDescription($context->description),
            $description,
        ]);

        if ($bullets === [] && is_string($context->description) && trim($context->description) !== '') {
            $bullets = $this->extractBulletsFromDescription($context->description);
        }

        $productName = $this->cleanText($context->brand_name) ?: 'your brand';

        return [
            'product_name' => $productName,
            'category' => $this->cleanText($context->category),
            'conversion_style' => null,
            'optin_intro' => $optinIntro,
            'webinar_description' => $description,
            'bullet_points' => $bullets,
            'template_keywords' => $keywords,
            'traffic_keywords' => $keywords,
            'audience' => $this->cleanText($context->audience) ?: $this->inferAudience($context->category, $optinIntro),
            'cta_label' => $this->cleanText($context->cta_label),
        ];
    }

    public function isGenericWebinarTitle(?string $title): bool
    {
        $normalized = mb_strtolower(trim((string) $title));

        return $normalized === '' || str_contains($normalized, 'watch this training completely');
    }

    /**
     * @param  list<mixed>  $values
     */
    private function firstNonEmptyString(array $values): ?string
    {
        foreach ($values as $value) {
            $text = $this->cleanText(is_string($value) ? $value : null);
            if ($text !== null) {
                return $text;
            }
        }

        return null;
    }

    private function cleanText(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $text = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return $text !== '' ? $text : null;
    }

    /**
     * @return list<string>
     */
    private function normalizeBulletList(mixed $bullets): array
    {
        if (! is_array($bullets)) {
            return [];
        }

        $normalized = [];
        foreach ($bullets as $bullet) {
            $text = $this->cleanText(is_string($bullet) ? $bullet : null);
            if ($text !== null) {
                $normalized[] = $text;
            }
        }

        return $normalized;
    }

    /**
     * @return list<string>
     */
    private function extractBulletsFromDescription(string $description): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $description) ?: [];
        $bullets = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if (str_starts_with($line, '- ')) {
                $bullets[] = trim(substr($line, 2));
            }
        }

        return $bullets;
    }

    private function extractIntroFromDescription(?string $description): ?string
    {
        if (! is_string($description) || trim($description) === '') {
            return null;
        }

        $parts = preg_split("/\n\s*\n/", trim($description), 3) ?: [];

        return $this->cleanText($parts[1] ?? $parts[0] ?? null);
    }

    private function inferAudience(?string $category, ?string $optinIntro): ?string
    {
        if (is_string($category) && $category !== '') {
            return match ($category) {
                'marketing' => 'marketers, affiliates, and online business owners',
                'coaching' => 'coaches and consultants',
                'real-estate' => 'real estate professionals and investors',
                'crypto' => 'crypto and Web3 enthusiasts',
                'ecommerce' => 'ecommerce sellers and brand owners',
                'health' => 'health and wellness audiences',
                'finance' => 'people interested in money, investing, and financial freedom',
                'education' => 'students, creators, and educators',
                'consulting' => 'consultants and service providers',
                default => 'beginners building an online business',
            };
        }

        if (is_string($optinIntro) && str_contains(strtolower($optinIntro), 'beginner')) {
            return 'beginners and side-hustlers';
        }

        return null;
    }
}
