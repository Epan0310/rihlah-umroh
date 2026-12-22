<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SiteSetting extends Model
{
    protected $fillable = [
        'group',
        'key',
        'label',
        'type',
        'is_translatable',
        'value',
        'translations',
        'sort_order',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_translatable' => 'boolean',
            'translations' => 'array',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function localizedValue(?string $locale = null): ?string
    {
        if (!$this->is_translatable) {
            return $this->value;
        }

        $locale ??= app()->getLocale();
        $map = $this->translations ?? [];

        return $map[$locale] ?? $map['id'] ?? $map['en'] ?? $this->value;
    }

    public function imageUrl(): ?string
    {
        if (!$this->value) {
            return null;
        }

        if (str_starts_with($this->value, 'http://') || str_starts_with($this->value, 'https://')) {
            return $this->value;
        }

        return str_starts_with($this->value, 'images/')
            ? asset($this->value)
            : Storage::disk('public')->url($this->value);
    }

    public static function valueOf(string $key, ?string $locale = null, ?string $default = null): ?string
    {
        $setting = static::query()->where('key', $key)->first();

        return $setting ? ($setting->localizedValue($locale) ?? $default) : $default;
    }
}