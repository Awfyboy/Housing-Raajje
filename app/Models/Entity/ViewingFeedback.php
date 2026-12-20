<?php

namespace App\Models\Entity;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ViewingFeedback extends Model
{
    public const REJECTION_REASONS = [
        'too_expensive' => 'Price: a little expensive',
        'too_far_from_work_or_school' => 'Location: too far from work/school',
        'property_condition' => 'Property condition',
        'size_or_layout' => 'Size or layout',
        'missing_amenities' => 'Missing amenities',
        'other' => 'Other',
    ];

    protected $table = 'viewing_feedback';

    protected $fillable = [
        'viewing_id',
        'rating',
        'comments',
        'interested',
        'reason_category',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'interested' => 'boolean',
        ];
    }

    public function viewing(): BelongsTo
    {
        return $this->belongsTo(Viewing::class);
    }
}
