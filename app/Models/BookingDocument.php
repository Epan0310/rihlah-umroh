<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingDocument extends Model
{
    protected $fillable = [
        'booking_id',
        'booking_pilgrim_id',
        'uploaded_by',
        'verified_by',
        'document_type',
        'original_name',
        'disk',
        'storage_path',
        'mime_type',
        'file_size',
        'checksum_sha256',
        'status',
        'rejection_reason',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function pilgrim(): BelongsTo
    {
        return $this->belongsTo(BookingPilgrim::class, 'booking_pilgrim_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}