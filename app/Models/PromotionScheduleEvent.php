<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionScheduleEvent extends Model
{
    use HasFactory, HasPublicUuid;

    public const ACTION_SCHEDULED = 'scheduled';

    public const ACTION_RESCHEDULED = 'rescheduled';

    public const ACTION_PUBLISHED = 'published';

    protected $fillable = [
        'uuid',
        'post_id',
        'actor_id',
        'from_time',
        'to_time',
        'action',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'uuid' => 'string',
            'from_time' => 'datetime',
            'to_time' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(PromotionPost::class, 'post_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
