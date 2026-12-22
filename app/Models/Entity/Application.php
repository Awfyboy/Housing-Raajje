<?php

namespace App\Models\Entity;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_WITHDRAWN = 'withdrawn';

    protected $fillable = [
        'client_id',
        'property_id',
        'reviewed_by',
        'status',
        'message',
        'submitted_at',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function viewings(): HasMany
    {
        return $this->hasMany(Viewing::class);
    }

    public function lease(): HasOne
    {
        return $this->hasOne(Lease::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function participantIds(): array
    {
        return [
            (int) $this->client->user_id,
            (int) $this->property->owner->user_id,
        ];
    }

    public function hasParticipant(User $user): bool
    {
        return in_array((int) $user->id, $this->participantIds(), true);
    }

    public function otherParticipantId(User $user): ?int
    {
        [$clientUserId, $ownerUserId] = $this->participantIds();

        return match ((int) $user->id) {
            $clientUserId => $ownerUserId,
            $ownerUserId => $clientUserId,
            default => null,
        };
    }

     public function isOverseenBy(User $user): bool
    {
        return $user->branch_id !== null
            && (int) $this->property->branch_id === (int) $user->branch_id;
    }

}