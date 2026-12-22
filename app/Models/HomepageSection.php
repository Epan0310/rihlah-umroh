<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class HomepageSection extends Model
{
    protected $fillable = [
        'key',
        'is_visible',
        'sort_order',
        'eyebrow',
        'title',
        'subtitle',
        'cta_label',
        'cta_url',
        'media_path',
        'meta',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'eyebrow' => 'array',
            'title' => 'array',
            'subtitle' => 'array',
            'cta_label' => 'array',
            'meta' => 'array',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function localized(string $field, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();
        $map = $this->{$field};

        if (!is_array($map)) {
            return null;
        }

        return $map[$locale] ?? $map['id'] ?? $map['en'] ?? null;
    }

    public function mediaUrl(): ?string
    {
        if (!$this->media_path) {
            return null;
        }

        if (str_starts_with($this->media_path, 'http://') || str_starts_with($this->media_path, 'https://')) {
            return $this->media_path;
        }

        return str_starts_with($this->media_path, 'images/')
            ? asset($this->media_path)
            : Storage::disk('public')->url($this->media_path);
    }
}