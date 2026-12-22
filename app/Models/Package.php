<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Package extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'tier',
        'duration_days',
        'starting_price',
        'currency',
        'cover_image',
        'gallery_images',
        'hotel_makkah',
        'hotel_madinah',
        'hotel_rating',
        'airline',
        'is_featured',
        'status',
        'sort_order',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'gallery_images' => 'array',
            'is_featured' => 'boolean',
            'starting_price' => 'integer',
            'duration_days' => 'integer',
            'hotel_rating' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(PackageTranslation::class);
    }

    public function departures(): HasMany
    {
        return $this->hasMany(PackageDeparture::class)->orderBy('departure_date');
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(PackageItinerary::class)->orderBy('day_number');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function translation(?string $locale = null): ?PackageTranslation
    {
        $locale ??= app()->getLocale();
        $this->loadMissing('translations');

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', 'id')
            ?? $this->translations->first();
    }

    public function coverImageUrl(): ?string
    {
        if (!$this->cover_image) {
            return null;
        }

        if (str_starts_with($this->cover_image, 'http://') || str_starts_with($this->cover_image, 'https://')) {
            return $this->cover_image;
        }

        return str_starts_with($this->cover_image, 'images/')
            ? asset($this->cover_image)
            : Storage::disk('public')->url($this->cover_image);
    }

    public function formattedPrice(): string
    {
        return 'Rp ' . number_format($this->starting_price, 0, ',', '.');
    }
}