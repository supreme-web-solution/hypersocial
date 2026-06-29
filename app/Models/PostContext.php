<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostContext extends Model
{
    protected $fillable = [
        'user_id',
        'brand_name',
        'category',
        'audience',
        'description',
        'bullet_points',
        'keywords',
        'cta_label',
        'cta_url',
        'extra_context',
        'social_account_map',
    ];

    protected function casts(): array
    {
        return [
            'bullet_points' => 'array',
            'keywords' => 'array',
            'social_account_map' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function forUser(User $user): self
    {
        return static::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['brand_name' => $user->name]
        );
    }
}
