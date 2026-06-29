<?php

namespace App\Http\Controllers;

use App\Models\PostContext;
use App\Models\PromotionPost;
use App\Services\Promotion\PromotionPlatformCatalog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, PromotionPlatformCatalog $platformCatalog): Response
    {
        $user = $request->user();
        $context = PostContext::forUser($user);

        $statsBase = PromotionPost::query()->where('user_id', $user->id);

        $stats = [
            'total' => (clone $statsBase)->count(),
            'draft' => (clone $statsBase)->where('status', PromotionPost::STATUS_DRAFT)->count(),
            'scheduled' => (clone $statsBase)->where('status', PromotionPost::STATUS_SCHEDULED)->count(),
            'published' => (clone $statsBase)->where('status', PromotionPost::STATUS_PUBLISHED)->count(),
            'failed' => (clone $statsBase)->where('status', PromotionPost::STATUS_FAILED)->count(),
            'ready' => (clone $statsBase)->where('status', PromotionPost::STATUS_READY)->count(),
        ];

        $activity = collect(range(6, 0))->map(function (int $daysAgo) use ($user): array {
            $date = now()->subDays($daysAgo)->startOfDay();
            $end = $date->copy()->endOfDay();

            return [
                'label' => $date->format('D'),
                'date' => $date->toDateString(),
                'created' => PromotionPost::query()
                    ->where('user_id', $user->id)
                    ->whereBetween('created_at', [$date, $end])
                    ->count(),
                'published' => PromotionPost::query()
                    ->where('user_id', $user->id)
                    ->where('status', PromotionPost::STATUS_PUBLISHED)
                    ->whereBetween('published_at', [$date, $end])
                    ->count(),
            ];
        })->values();

        $recentPosts = PromotionPost::query()
            ->where('user_id', $user->id)
            ->latest('updated_at')
            ->limit(3)
            ->get(['id', 'topic', 'title', 'status', 'content_type', 'scheduled_for', 'updated_at']);

        $connectedPlatforms = $platformCatalog->connectedForUser((int) $user->id);

        return Inertia::render('Dashboard', [
            'workspace' => [
                'name' => $context->brand_name ?: $user->name,
                'hasContext' => filled($context->description) || filled($context->extra_context),
            ],
            'stats' => $stats,
            'activity' => $activity,
            'recentPosts' => $recentPosts,
            'connectedAccountsCount' => count($connectedPlatforms),
        ]);
    }
}
