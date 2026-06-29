<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\PostContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PostContextController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $context = PostContext::forUser($user);

        return Inertia::render('settings/PostContext', [
            'context' => [
                'brand_name' => $context->brand_name,
                'category' => $context->category,
                'audience' => $context->audience,
                'description' => $context->description,
                'bullet_points' => $context->bullet_points ?? [],
                'keywords' => $context->keywords ?? [],
                'cta_label' => $context->cta_label,
                'cta_url' => $context->cta_url,
                'extra_context' => $context->extra_context,
            ],
            'categories' => [
                'marketing',
                'coaching',
                'ecommerce',
                'health',
                'finance',
                'education',
                'consulting',
                'real-estate',
                'crypto',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'brand_name' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:64'],
            'audience' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:10000'],
            'bullet_points' => ['nullable', 'array', 'max:30'],
            'bullet_points.*' => ['string', 'max:500'],
            'keywords' => ['nullable', 'array', 'max:30'],
            'keywords.*' => ['string', 'max:80'],
            'cta_label' => ['nullable', 'string', 'max:120'],
            'cta_url' => ['nullable', 'url', 'max:2048'],
            'extra_context' => ['nullable', 'string', 'max:5000'],
        ]);

        $context = PostContext::forUser($request->user());
        $context->fill($validated)->save();

        return back()->with('success', 'Post context saved. AI will use this when generating content.');
    }
}
