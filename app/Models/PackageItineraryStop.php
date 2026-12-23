<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PackageItineraryStop extends Model
{
    protected $fillable = [
        'package_itinerary_id',
        'sort_order',
        'stop_type',
        'transport_mode',
        'airport_code',
        'city',
        'country',
        'latitude',
        'longitude',
        'time_label',
        'duration_label',
        'image_path',
        'translations',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'translations' => 'array',
        ];
    }

    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(PackageItinerary::class, 'package_itinerary_id');
    }

    public function translation(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $data = is_array($this->translations) ? $this->translations : [];
        $first = reset($data);
        $picked = $data[$locale] ?? $data['id'] ?? (is_array($first) ? $first : []);

        return is_array($picked) ? $picked : [];
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function imageUrl(): ?string
    {
        if (!$this->image_path) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return str_starts_with($this->image_path, 'images/')
            ? asset($this->image_path)
            : Storage::disk('public')->url($this->image_path);
    }
}