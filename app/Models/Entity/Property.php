<?php

namespace App\Models\Entity;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Database\Factories\PropertyFactory;

class Property extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_RENTED = 'rented';
    public const STATUS_UNAVAILABLE = 'unavailable';

    //reusable property images
    public const DEFAULT_IMAGES = [
        'images/properties/property-1.jpg',
        'images/properties/property-2.jpg',
        'images/properties/property-3.jpg',
        'images/properties/property-4.jpg',
        'images/properties/property-5.jpg',
        'images/properties/property-6.jpg',
    ];

    use HasFactory;
    protected $fillable = [
        'owner_id',
        'branch_id',
        'title',
        'description',
        'image_path',
        'address',
        'location',
        'monthly_rent',
        'bedrooms',
        'bathrooms',
        'property_type',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'monthly_rent' => 'decimal:2',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
        ];
    }

    protected static function newFactory()
    {
    return PropertyFactory::new();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Owner::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(PropertyRegistration::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    //resolves image url and local files stored file stored in image_path (fallback to default images)
    public function getImageUrlAttribute(): string
    {
        $path = trim((string) $this->image_path);

        if ($path !== '') {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }
            if (file_exists(public_path($path))) {
                return asset($path);
            }
        }

        $fallback = self::DEFAULT_IMAGES[($this->id ?? 0) % count(self::DEFAULT_IMAGES)];

        return asset($fallback);
    }
}