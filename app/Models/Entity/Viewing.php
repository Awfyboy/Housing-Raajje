<?php

namespace App\Models\Entity;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Viewing extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_MISSED = 'missed';

    // every appointment takes a fixed one hour slot
    public const DURATION_MINUTES = 60;

    protected $fillable = [
        'application_id',
        'scheduled_by',
        'staff_id',
        'scheduled_at',
        'completed_at',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function scheduler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class);
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(ViewingFeedback::class);
    }

    // viewings that still take up a time slot don't block anyone
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_CONFIRMED]);
    }

    // viewing whose slot overlaps a new slot starting at $start
    public function scopeOverlapping(Builder $query, Carbon $start): Builder
    {
        return $query
            ->where('scheduled_at', '>', $start->copy()->subMinutes(self::DURATION_MINUTES))
            ->where('scheduled_at', '<', $start->copy()->addMinutes(self::DURATION_MINUTES));
    }
}
