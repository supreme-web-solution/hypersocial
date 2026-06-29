<?php

namespace App\Http\Controllers;

use App\Http\Requests\PromotionGenerateAssetsRequest;
use App\Http\Requests\PromotionScheduleRequest;
use App\Http\Requests\PromotionScriptGenerateRequest;
use App\Http\Requests\PromotionStoreRequest;
use App\Http\Requests\PromotionUpdateRequest;
use App\Jobs\GeneratePromotionImageJob;
use App\Jobs\GeneratePromotionTextJob;
use App\Jobs\GeneratePromotionVideoJob;
use App\Jobs\PublishPromotionPostJob;
use App\Models\PostContext;
use App\Models\PromotionPost;
use App\Models\PromotionScheduleEvent;
use App\Models\PromotionTopicSuggestion;
use App\Services\DID\DIDClient;
use App\Services\Promotion\PromotionCtaResolverService;
use App\Services\Promotion\PromotionGenerationCoordinator;
use App\Services\Promotion\PromotionPlatformCatalog;
use App\Services\Promotion\PromotionPublishGuard;
use App\Services\Promotion\PromotionTextGenerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    public function index(Request $request, DIDClient $did, PromotionPlatformCatalog $platformCatalog): Response
    {
        $user = $request->user();
        $context = PostContext::forUser($user);

        $status = trim((string) $request->query('status', ''));
        $type = trim((string) $request->query('type', ''));
        $platform = trim((string) $request->query('platform', ''));
        $search = trim((string) $request->query('search', ''));

        $query = PromotionPost::query()
            ->where('user_id', $user->id)
            ->with(['primaryAsset:id,promotion_post_id,asset_type,url,thumbnail_url,status'])
            ->latest('id');

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($type !== '') {
            $query->where('content_type', $type);
        }
        if ($platform !== '') {
            $query->whereJsonContains('platforms', $platform);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('topic', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('text_body', 'like', "%{$search}%");
            });
        }

        $posts = $query->paginate(15)->withQueryString();

        $statsBase = PromotionPost::query()->where('user_id', $user->id);
        $suggestedTopics = PromotionTopicSuggestion::query()
            ->where('user_id', $user->id)
            ->where('status', PromotionTopicSuggestion::STATUS_SUGGESTED)
            ->orderByDesc('score')
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'topic', 'angle', 'score']);

        $connectedPlatforms = $platformCatalog->connectedForUser((int) $user->id);
        $postPlatformKeys = PromotionPost::query()
            ->where('user_id', $user->id)
            ->where('content_type', '!=', PromotionPost::TYPE_EMAIL)
            ->pluck('platforms')
            ->flatten()
            ->filter(fn ($p) => is_string($p) && $p !== '')
            ->unique()
            ->values()
            ->all();

        return Inertia::render('promotion/Posts', [
            'workspace' => [
                'name' => $context->brand_name ?: $user->name,
                'hasContext' => filled($context->description) || filled($context->extra_context),
            ],
            'defaultCta' => app(PromotionCtaResolverService::class)->resolve($user),
            'posts' => $posts,
            'stats' => [
                'total' => (clone $statsBase)->count(),
                'draft' => (clone $statsBase)->where('status', PromotionPost::STATUS_DRAFT)->count(),
                'scheduled' => (clone $statsBase)->where('status', PromotionPost::STATUS_SCHEDULED)->count(),
                'published' => (clone $statsBase)->where('status', PromotionPost::STATUS_PUBLISHED)->count(),
                'failed' => (clone $statsBase)->where('status', PromotionPost::STATUS_FAILED)->count(),
            ],
            'suggestedTopics' => $suggestedTopics,
            'filters' => [
                'status' => $status,
                'type' => $type,
                'platform' => $platform,
                'search' => $search,
            ],
            'connectedPlatforms' => $connectedPlatforms,
            'availablePlatforms' => $platformCatalog->platformKeysForSelection(
                (int) $user->id,
                is_array($postPlatformKeys) ? $postPlatformKeys : []
            ),
            'videoEnabled' => $did->isEnabled(),
            'availableAvatars' => $did->isEnabled() ? $this->buildAvatarList($did->getPresenters()) : [],
            'availableVoices' => DIDClient::VOICES,
            'socialTrafficUrl' => route('settings.social-traffic.edit'),
            'postContextUrl' => route('settings.post-context.edit'),
            'routes' => [
                'index' => route('promotion.posts.index'),
                'store' => route('promotion.posts.store'),
                'bulk' => route('promotion.posts.bulk'),
                'calendar' => route('promotion.calendar.index'),
                'topicsGenerate' => route('promotion.topics.generate'),
                'scriptGenerate' => route('promotion.scripts.generate'),
            ],
        ]);
    }

    public function generateScript(
        PromotionScriptGenerateRequest $request,
        PromotionTextGenerationService $textService,
        PromotionCtaResolverService $ctaResolver,
    ): JsonResponse {
        $user = $request->user();
        $context = PostContext::forUser($user);
        $validated = $request->validated();
        $cta = $ctaResolver->resolve($user);

        $script = $textService->generateVideoScript(
            $context,
            $validated['topic'],
            (array) ($validated['generation_context'] ?? []),
            $validated['cta_url'] ?? $cta['url'],
            $validated['cta_label'] ?? $cta['label'],
        );

        return response()->json(['script' => $script]);
    }

    public function show(Request $request, PromotionPost $post): JsonResponse
    {
        $this->authorizePost($request, $post);
        $post->load(['assets', 'primaryAsset']);

        return response()->json(['post' => $post]);
    }

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
            'action' => ['required', 'in:publish,delete,duplicate,schedule'],
            'scheduled_for' => ['nullable', 'date', 'after:now'],
            'timezone' => ['nullable', 'string', 'max:64'],
        ]);

        $posts = PromotionPost::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('id', $validated['ids'])
            ->get();

        $action = $validated['action'];

        if ($action === 'publish') {
            foreach ($posts as $post) {
                PublishPromotionPostJob::dispatch($post->id);
            }

            return back()->with('success', 'Bulk publish queued for selected posts.');
        }

        if ($action === 'delete') {
            foreach ($posts as $post) {
                $post->delete();
            }

            return back()->with('success', 'Selected posts deleted.');
        }

        if ($action === 'duplicate') {
            foreach ($posts as $post) {
                $this->duplicatePost($post);
            }

            return back()->with('success', 'Selected posts duplicated.');
        }

        if ($action === 'schedule') {
            $scheduledFor = $validated['scheduled_for'] ?? null;
            if (! $scheduledFor) {
                return back()->withErrors(['scheduled_for' => 'A schedule datetime is required for bulk schedule.']);
            }

            foreach ($posts as $post) {
                $previous = $post->scheduled_for;
                $post->update([
                    'scheduled_for' => $scheduledFor,
                    'timezone' => $validated['timezone'] ?? (string) config('promotion.default_timezone', 'UTC'),
                    'status' => PromotionPost::STATUS_SCHEDULED,
                    'last_error' => null,
                ]);

                PromotionScheduleEvent::query()->create([
                    'post_id' => $post->id,
                    'actor_id' => $request->user()->id,
                    'from_time' => $previous,
                    'to_time' => $post->scheduled_for,
                    'action' => $previous
                        ? PromotionScheduleEvent::ACTION_RESCHEDULED
                        : PromotionScheduleEvent::ACTION_SCHEDULED,
                    'meta' => ['source' => 'bulk_action'],
                ]);
            }

            return back()->with('success', 'Selected posts scheduled.');
        }

        return back();
    }

    public function store(
        PromotionStoreRequest $request,
        PromotionCtaResolverService $ctaResolver,
    ): RedirectResponse {
        $user = $request->user();
        $validated = $request->validated();
        $cta = $ctaResolver->resolve($user);

        $post = PromotionPost::query()->create([
            'user_id' => $user->id,
            'title' => $validated['title'] ?? null,
            'topic' => $validated['topic'],
            'content_type' => $validated['content_type'],
            'platforms' => $validated['platforms'],
            'publish_mode' => $validated['publish_mode'],
            'status' => PromotionPost::STATUS_DRAFT,
            'cta_url' => $validated['cta_url'] ?? $cta['url'],
            'cta_label' => $validated['cta_label'] ?? $cta['label'],
            'text_body' => $validated['text_body'] ?? null,
            'email_subject' => $validated['email_subject'] ?? null,
            'email_body' => $validated['email_body'] ?? null,
            'hashtags' => $validated['hashtags'] ?? null,
            'timezone' => (string) config('promotion.default_timezone', 'UTC'),
            'generation_context' => $validated['generation_context'] ?? null,
            'metadata' => ['created_from' => 'promotion_ui'],
        ]);

        if (($validated['auto_generate'] ?? false) === true) {
            $types = [$post->content_type];

            if ($post->content_type === PromotionPost::TYPE_IMAGE) {
                $ctx = (array) ($post->generation_context ?? []);
                if (($ctx['include_text'] ?? true) !== false) {
                    $types[] = PromotionPost::TYPE_TEXT;
                }
            }

            $post->update(['status' => PromotionPost::STATUS_GENERATING]);
            $this->dispatchGeneration($post, $types, false);
        }

        return back()->with('success', 'Post created.');
    }

    public function update(PromotionUpdateRequest $request, PromotionPost $post): RedirectResponse
    {
        $this->authorizePost($request, $post);
        $post->fill($request->validated())->save();

        return back()->with('success', 'Post updated.');
    }

    public function destroy(Request $request, PromotionPost $post): RedirectResponse
    {
        $this->authorizePost($request, $post);
        $post->delete();

        return back()->with('success', 'Post deleted.');
    }

    public function generateAssets(
        PromotionGenerateAssetsRequest $request,
        PromotionPost $post,
    ): RedirectResponse {
        $this->authorizePost($request, $post);
        $validated = $request->validated();

        $post->update([
            'status' => PromotionPost::STATUS_GENERATING,
            'last_error' => null,
        ]);

        $this->dispatchGeneration($post, $validated['types'], (bool) ($validated['wait_for_video'] ?? false));

        return back()->with('success', 'Generation started.');
    }

    public function schedule(PromotionScheduleRequest $request, PromotionPost $post): RedirectResponse
    {
        $this->authorizePost($request, $post);
        $validated = $request->validated();
        $from = $post->scheduled_for;

        $post->update([
            'scheduled_for' => $validated['scheduled_for'],
            'timezone' => $validated['timezone'] ?? (string) config('promotion.default_timezone', 'UTC'),
            'status' => PromotionPost::STATUS_SCHEDULED,
            'last_error' => null,
        ]);

        PromotionScheduleEvent::query()->create([
            'post_id' => $post->id,
            'actor_id' => $request->user()->id,
            'from_time' => $from,
            'to_time' => $post->scheduled_for,
            'action' => $from ? PromotionScheduleEvent::ACTION_RESCHEDULED : PromotionScheduleEvent::ACTION_SCHEDULED,
            'meta' => ['timezone' => $post->timezone],
        ]);

        return back()->with('success', 'Post scheduled.');
    }

    public function duplicate(Request $request, PromotionPost $post): RedirectResponse
    {
        $this->authorizePost($request, $post);
        $this->duplicatePost($post->load(['assets', 'primaryAsset']));

        return back()->with('success', 'Post copied.');
    }

    public function publish(Request $request, PromotionPost $post, PromotionPublishGuard $publishGuard): RedirectResponse
    {
        $this->authorizePost($request, $post);
        $post->loadMissing('primaryAsset');

        $errors = $publishGuard->blockingErrors($post);
        if ($errors !== []) {
            return back()->withErrors(['publish' => implode(' ', $errors)]);
        }

        $sync = filter_var($request->input('sync', true), FILTER_VALIDATE_BOOLEAN);
        if ($sync) {
            PublishPromotionPostJob::dispatchSync($post->id);
        } else {
            PublishPromotionPostJob::dispatch($post->id);
        }

        return back()->with('success', 'Publish triggered.');
    }

    /**
     * @param  array<int, string>  $types
     */
    private function dispatchGeneration(PromotionPost $post, array $types, bool $waitForVideo): void
    {
        $types = array_values(array_unique($types));

        if (in_array(PromotionPost::TYPE_TEXT, $types, true) || in_array(PromotionPost::TYPE_EMAIL, $types, true)) {
            GeneratePromotionTextJob::dispatch($post->id);
        }
        if (in_array(PromotionPost::TYPE_IMAGE, $types, true)) {
            GeneratePromotionImageJob::dispatch($post->id);
        }
        if (in_array(PromotionPost::TYPE_VIDEO, $types, true)) {
            if ($waitForVideo) {
                GeneratePromotionVideoJob::dispatchSync($post->id);
            } else {
                GeneratePromotionVideoJob::dispatch($post->id);
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $presenters
     * @return array<int, array<string, mixed>>
     */
    private function buildAvatarList(array $presenters): array
    {
        return array_values(array_map(function (array $p): array {
            return [
                'id' => (string) ($p['presenter_id'] ?? ''),
                'name' => (string) ($p['name'] ?? 'Presenter'),
                'thumbnail_url' => (string) ($p['thumbnail_url'] ?? $p['image_url'] ?? ''),
                'talking_preview_url' => (string) ($p['talking_preview_url'] ?? $p['preview_url'] ?? ''),
                'image_url' => (string) ($p['image_url'] ?? $p['thumbnail_url'] ?? ''),
            ];
        }, array_filter($presenters, fn ($p) => is_array($p) && ! empty($p['presenter_id']))));
    }

    private function authorizePost(Request $request, PromotionPost $post): void
    {
        abort_unless((int) $request->user()->id === (int) $post->user_id, 403);
    }

    private function duplicatePost(PromotionPost $post): PromotionPost
    {
        $copy = $post->replicate([
            'status',
            'scheduled_for',
            'published_at',
            'last_error',
            'metadata',
            'primary_asset_id',
            'uuid',
        ]);
        $copy->status = PromotionPost::STATUS_DRAFT;
        $copy->scheduled_for = null;
        $copy->published_at = null;
        $copy->last_error = null;
        $copy->metadata = [
            'duplicated_from' => $post->id,
            'created_from' => 'duplicate',
        ];
        $copy->save();

        $newPrimaryId = null;
        foreach ($post->assets as $asset) {
            $assetCopy = $asset->replicate(['uuid', 'promotion_post_id']);
            $assetCopy->promotion_post_id = $copy->id;
            $assetCopy->save();

            if ((int) $post->primary_asset_id === (int) $asset->id) {
                $newPrimaryId = (int) $assetCopy->id;
            }
        }

        if ($newPrimaryId !== null) {
            $copy->update(['primary_asset_id' => $newPrimaryId]);
        }

        $this->varyDuplicatedContentForRepublish($copy);
        $copy->load('primaryAsset');

        if (app(PromotionGenerationCoordinator::class)->isGenerationComplete($copy)) {
            $copy->update(['status' => PromotionPost::STATUS_READY]);
        }

        return $copy->fresh(['primaryAsset']);
    }

    private function varyDuplicatedContentForRepublish(PromotionPost $copy): void
    {
        $body = trim((string) $copy->text_body);
        $emailBody = trim((string) $copy->email_body);
        $stamp = now()->format('M j, Y g:i A');

        if ($body !== '') {
            $copy->text_body = $body."\n\n— ".$stamp;
        }

        if ($emailBody !== '') {
            $copy->email_body = $emailBody."\n\n— ".$stamp;
        }

        if (is_string($copy->topic) && $copy->topic !== '' && ! str_ends_with($copy->topic, ' (copy)')) {
            $copy->topic = $copy->topic.' (copy)';
        }

        $copy->save();
    }
}
