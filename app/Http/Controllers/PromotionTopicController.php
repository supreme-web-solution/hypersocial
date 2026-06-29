<?php

namespace App\Http\Controllers;

use App\Http\Requests\PromotionTopicGenerateRequest;
use App\Models\PostContext;
use App\Models\PromotionTopicSuggestion;
use App\Services\Promotion\PromotionTopicSuggestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PromotionTopicController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $topics = PromotionTopicSuggestion::query()
            ->where('user_id', $request->user()->id)
            ->where('status', PromotionTopicSuggestion::STATUS_SUGGESTED)
            ->orderByDesc('score')
            ->orderByDesc('id')
            ->limit(25)
            ->get(['id', 'topic', 'angle', 'status', 'score']);

        return response()->json(['topics' => $topics]);
    }

    public function generate(
        PromotionTopicGenerateRequest $request,
        PromotionTopicSuggestionService $service,
    ): RedirectResponse {
        $user = $request->user();
        $context = PostContext::forUser($user);
        $validated = $request->validated();
        $count = (int) ($validated['count'] ?? config('promotion.default_sequence_size', 12));
        $extra = isset($validated['context']) ? (string) $validated['context'] : null;

        $topics = $service->generate($context, $count, $extra);
        $service->persist($user, $topics);

        return back()->with('success', count($topics).' topic suggestions generated.');
    }
}
