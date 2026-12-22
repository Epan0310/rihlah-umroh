<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpiritualContentTranslation extends Model
{
    protected $fillable = [
        'spiritual_content_id',
        'locale',
        'title',
        'summary',
        'body',
        'meaning',
    ];

    public function content(): BelongsTo
    {
        return $this->belongsTo(SpiritualContent::class, 'spiritual_content_id');
    }
}