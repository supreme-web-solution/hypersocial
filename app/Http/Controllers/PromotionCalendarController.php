<?php

namespace App\Http\Controllers;

use App\Http\Requests\PromotionScheduleRequest;
use App\Models\PromotionPost;
use App\Models\PromotionScheduleEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PromotionCalendarController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $month = max(1, min(12, (int) $request->query('month', now()->month)));
        $year = max(2020, min(2035, (int) $request->query('year', now()->year)));

        $start = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfDay();
        $end = $start->copy()->endOfMonth()->endOfDay();

        $events = PromotionPost::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                PromotionPost::STATUS_SCHEDULED,
                PromotionPost::STATUS_PUBLISHED,
                PromotionPost::STATUS_READY,
                PromotionPost::STATUS_DRAFT,
            ])
            ->where(function ($q) use ($start, $end): void {
                $q->whereBetween('scheduled_for', [$start, $end])
                    ->orWhereNull('scheduled_for');
            })
            ->orderBy('scheduled_for')
            ->get([
                'id',
                'title',
                'topic',
                'content_type',
                'platforms',
                'status',
                'scheduled_for',
                'published_at',
                'cta_url',
                'cta_label',
                'text_body',
                'email_subject',
                'last_error',
            ]);

        return Inertia::render('promotion/Calendar', [
            'events' => $events,
            'currentMonth' => $month,
            'currentYear' => $year,
            'routes' => [
                'posts' => route('promotion.posts.index'),
                'move' => route('promotion.calendar.move', ['post' => '__POST__']),
            ],
        ]);
    }

    public function move(PromotionScheduleRequest $request, PromotionPost $post): RedirectResponse
    {
        abort_unless((int) $request->user()->id === (int) $post->user_id, 403);

        $validated = $request->validated();
        $from = $post->scheduled_for;

        $post->update([
            'scheduled_for' => $validated['scheduled_for'],
            'timezone' => $validated['timezone'] ?? (string) config('promotion.default_timezone', 'UTC'),
            'status' => PromotionPost::STATUS_SCHEDULED,
        ]);

        PromotionScheduleEvent::query()->create([
            'post_id' => $post->id,
            'actor_id' => $request->user()->id,
            'from_time' => $from,
            'to_time' => $post->scheduled_for,
            'action' => PromotionScheduleEvent::ACTION_RESCHEDULED,
            'meta' => ['source' => 'calendar_drag_drop'],
        ]);

        return back()->with('success', 'Post rescheduled.');
    }
}
