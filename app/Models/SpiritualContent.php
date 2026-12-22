<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpiritualContent extends Model
{
    protected $fillable = [
        'slug',
        'category',
        'step_order',
        'arabic_text',
        'transliteration',
        'source_reference',
        'audio_path',
        'status',
        'created_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(SpiritualContentTranslation::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function translation(?string $locale = null): ?SpiritualContentTranslation
    {
        $locale ??= app()->getLocale();
        $this->loadMissing('translations');

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', 'id')
            ?? $this->translations->first();
    }
}