<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionTopicSuggestion extends Model
{
    use HasFactory, HasPublicUuid;

    public const STATUS_SUGGESTED = 'suggested';

    public const STATUS_USED = 'used';

    public const STATUS_DISMISSED = 'dismissed';

    protected $fillable = [
        'uuid',
        'user_id',
        'topic',
        'angle',
        'status',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'score' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
