<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PackageItinerary extends Model
{
    protected $fillable = [
        'package_id',
        'day_number',
        'city',
        'translations',
        'guidance',
    ];

    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
            'translations' => 'array',
            'guidance' => 'array',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function stops(): HasMany
    {
        return $this->hasMany(PackageItineraryStop::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function translation(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $data = is_array($this->translations) ? $this->translations : [];
        $first = reset($data);
        $picked = $data[$locale] ?? $data['id'] ?? (is_array($first) ? $first : []);

        return is_array($picked) ? $picked : [];
    }

    public function localizedGuidance(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $items = is_array($this->guidance) ? $this->guidance : [];
        $valid = array_filter($items, 'is_array');

        return array_values(array_map(function (array $item) use ($locale): array {
            $trMap = is_array($item['translations'] ?? null) ? $item['translations'] : [];
            $first = reset($trMap);
            $tr = $trMap[$locale] ?? $trMap['id'] ?? (is_array($first) ? $first : []);
            $tr = is_array($tr) ? $tr : [];

            return [
                'key' => $item['key'] ?? null,
                'status' => $item['status'] ?? 'draft_review',
                'title' => $tr['title'] ?? '',
                'before_label' => $tr['before_label'] ?? null,
                'summary' => $tr['summary'] ?? '',
                'steps' => is_array($tr['steps'] ?? null) ? $tr['steps'] : [],
                'doa' => $tr['doa'] ?? null,
            ];
        }, $valid));
    }
}