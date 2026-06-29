<?php

namespace App\Services\Promotion;

use App\Models\PostContext;
use App\Models\PromotionPost;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PromotionTextGenerationService
{
    /**
     * @return array{text_body: string, email_subject: string|null, email_body: string|null, hashtags: array<int, string>, source: string}
     */
    public function generate(PostContext $context, PromotionPost $post): array
    {
        $apiKey = (string) config('services.openai.api_key', '');
        $model = (string) config('promotion.openai.text_model', 'gpt-4o-mini');

        if ($apiKey === '') {
            return $this->fallback($context, $post);
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout((int) config('promotion.openai.timeout', 90))
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.8,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $this->systemPrompt()],
                        ['role' => 'user', 'content' => $this->userPrompt($context, $post)],
                    ],
                ]);

            if (! $response->successful()) {
                return $this->fallback($context, $post);
            }

            $content = (string) ($response->json('choices.0.message.content') ?? '');
            $decoded = json_decode($content, true);

            $textBody = trim((string) ($decoded['text_body'] ?? ''));
            $emailSubject = trim((string) ($decoded['email_subject'] ?? ''));
            $emailBody = trim((string) ($decoded['email_body'] ?? ''));
            $hashtags = collect($decoded['hashtags'] ?? [])
                ->filter(fn ($tag) => is_string($tag) && trim($tag) !== '')
                ->map(fn (string $tag) => Str::startsWith($tag, '#') ? $tag : '#'.preg_replace('/\s+/', '', $tag))
                ->take(10)
                ->values()
                ->all();

            if ($textBody === '') {
                return $this->fallback($context, $post);
            }

            return [
                'text_body' => Str::limit($textBody, 20000, ''),
                'email_subject' => $emailSubject !== '' ? Str::limit($emailSubject, 255, '') : null,
                'email_body' => $emailBody !== '' ? Str::limit($emailBody, 20000, '') : null,
                'hashtags' => $hashtags,
                'source' => 'openai',
            ];
        } catch (\Throwable $e) {
            Log::error('[Promotion] PromotionTextGenerationService: exception', [
                'post_id' => $post->id,
                'error' => $e->getMessage(),
            ]);

            return $this->fallback($context, $post);
        }
    }

    public function generateVideoScript(
        PostContext $context,
        string $topic,
        array $generationContext = [],
        ?string $ctaUrl = null,
        ?string $ctaLabel = null,
    ): string {
        $apiKey = (string) config('services.openai.api_key', '');
        $model = (string) config('promotion.openai.text_model', 'gpt-4o-mini');
        $ctaUrl = $ctaUrl ?: '#';
        $ctaLabel = $ctaLabel ?: 'Learn more';

        if ($apiKey === '') {
            return $this->fallbackVideoScript($context, $topic, $ctaUrl, $ctaLabel);
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout((int) config('promotion.openai.timeout', 90))
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $model,
                    'temperature' => 0.75,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You write spoken-word video scripts for AI avatar presenters. Return JSON only with key "script". The script must sound natural when read aloud, avoid markdown, and stay under 800 characters.',
                        ],
                        [
                            'role' => 'user',
                            'content' => json_encode([
                                'brand_name' => $context->brand_name,
                                'topic' => $topic,
                                'cta_url' => $ctaUrl,
                                'cta_label' => $ctaLabel,
                                'description' => $context->description,
                                'extra_context' => $generationContext['context'] ?? $context->extra_context,
                                'requirements' => [
                                    '45-60 seconds when spoken (~120-180 words)',
                                    'hook in the first sentence',
                                    'one clear takeaway',
                                    'end with a spoken CTA',
                                    'no bullet points or hashtags',
                                ],
                            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        ],
                    ],
                ]);

            if (! $response->successful()) {
                return $this->fallbackVideoScript($context, $topic, $ctaUrl, $ctaLabel);
            }

            $content = (string) ($response->json('choices.0.message.content') ?? '');
            $decoded = json_decode($content, true);
            $script = trim((string) ($decoded['script'] ?? ''));

            return $script !== '' ? mb_substr($script, 0, 800) : $this->fallbackVideoScript($context, $topic, $ctaUrl, $ctaLabel);
        } catch (\Throwable $e) {
            return $this->fallbackVideoScript($context, $topic, $ctaUrl, $ctaLabel);
        }
    }

    private function fallbackVideoScript(PostContext $context, string $topic, string $ctaUrl, string $ctaLabel): string
    {
        return mb_substr(implode(' ', [
            "If you are struggling with {$topic}, this is for you.",
            'In the next minute, I will show you one clear strategy you can apply immediately.',
            "When you are ready, click {$ctaLabel}".($ctaUrl !== '#' ? " at {$ctaUrl}" : '.'),
        ]), 0, 800);
    }

    private function systemPrompt(): string
    {
        return 'You are a senior social media marketer. Create rich, conversion-focused content. Return JSON only with keys text_body, email_subject, email_body, hashtags. Write practical, specific copy with clear structure and CTA.';
    }

    private function userPrompt(PostContext $context, PromotionPost $post): string
    {
        $emailType = (string) ($post->generation_context['email_type'] ?? 'promotional');
        $builder = app(PromotionContextBuilder::class);
        $built = $builder->build($context);

        return json_encode([
            'brand_name' => $built['product_name'],
            'topic' => $post->topic,
            'content_type' => $post->content_type,
            'email_type' => $post->content_type === PromotionPost::TYPE_EMAIL ? $emailType : null,
            'publish_platforms' => $post->platforms ?? [],
            'cta_url' => $post->cta_url,
            'cta_label' => $post->cta_label,
            'audience' => $built['audience'],
            'description' => $built['webinar_description'],
            'benefits' => $built['bullet_points'],
            'keywords' => array_merge($built['template_keywords'], $built['traffic_keywords']),
            'extra_context' => $post->generation_context['context'] ?? $context->extra_context,
            'output_style' => 'rich',
            'requirements' => [
                'text_body: 180-400 words with hook, value, objection handling, CTA',
                'email_subject: concise and curiosity-driven',
                'email_body: optional unless email content type, then 250-500 words tailored to the email_type',
                'hashtags: 5-10 relevant tags',
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * @return array{text_body: string, email_subject: string|null, email_body: string|null, hashtags: array<int, string>, source: string}
     */
    private function fallback(PostContext $context, PromotionPost $post): array
    {
        $topic = $post->topic ?: ($context->brand_name ?: 'your offer');
        $ctaUrl = $post->cta_url ?: '#';
        $ctaLabel = $post->cta_label ?: 'Learn more';
        $brand = $context->brand_name ?: 'HyperSocial';

        $textBody = implode("\n\n", [
            "Most people struggle to get consistent results around {$topic}.",
            "Here is the shift: focus on one concrete pain point, then show proof with a clear before/after.",
            "Lead with a bold hook, teach one practical move your audience can apply today, and end with a direct next step.",
            "Click {$ctaLabel}: {$ctaUrl}",
        ]);

        $emailSubject = "Quick win for {$topic} this week";
        $emailBody = implode("\n\n", [
            'Hi there,',
            'If your audience sees your posts but does not take action, messaging clarity and CTA strength are usually the issue.',
            "Use this now: {$ctaUrl}",
            'Talk soon,',
            $brand,
        ]);

        return [
            'text_body' => $textBody,
            'email_subject' => $post->content_type === PromotionPost::TYPE_EMAIL ? $emailSubject : null,
            'email_body' => $post->content_type === PromotionPost::TYPE_EMAIL ? $emailBody : null,
            'hashtags' => ['#marketing', '#growth', '#socialmedia', '#contentmarketing', '#digitalmarketing'],
            'source' => 'fallback',
        ];
    }
}
