<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Article extends Model
{
    protected $fillable = [
        'slug',
        'category',
        'cover_image',
        'author_name',
        'reading_minutes',
        'title',
        'excerpt',
        'content',
        'status',
        'is_featured',
        'sort_order',
        'views_count',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'excerpt' => 'array',
            'content' => 'array',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public const CATEGORIES = [
        'panduan' => ['id' => 'Panduan', 'en' => 'Guide', 'ar' => 'أدلة'],
        'regulasi' => ['id' => 'Regulasi 2026', 'en' => 'Regulations', 'ar' => 'أنظمة'],
        'musim-cuaca' => ['id' => 'Musim & Cuaca', 'en' => 'Weather', 'ar' => 'الطقس'],
        'kesehatan' => ['id' => 'Kesehatan', 'en' => 'Health', 'ar' => 'الصحة'],
        'tips-ibadah' => ['id' => 'Tips Ibadah', 'en' => 'Worship Tips', 'ar' => 'آداب العبادة'],
        'catatan' => ['id' => 'Catatan Perjalanan', 'en' => 'Travel Notes', 'ar' => 'يوميات الرحلة'],
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(fn($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderBy('sort_order');
    }

    public function localized(string $field, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $data = $this->{$field} ?? [];

        return $data[$locale] ?? $data['id'] ?? $data['en'] ?? '';
    }

    public function categoryLabel(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return self::CATEGORIES[$this->category][$locale]
            ?? self::CATEGORIES[$this->category]['id']
            ?? Str::headline($this->category);
    }

    public function getCoverUrlAttribute(): ?string
    {
        if (!$this->cover_image) {
            return null;
        }

        return Str::startsWith($this->cover_image, ['http://', 'https://'])
            ? $this->cover_image
            : Storage::url($this->cover_image);
    }

    public static function estimateReadingMinutes(string $html): int
    {
        $words = str_word_count(strip_tags($html));

        return max(2, (int) ceil($words / 180));
    }
}