<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingPilgrim extends Model
{
    protected $fillable = [
        'booking_id',
        'full_name',
        'gender',
        'birth_date',
        'nationality',
        'phone',
        'nik',
        'passport_number',
        'passport_expiry_date',
        'relationship',
    ];

    protected $hidden = [
        'nik',
        'passport_number',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'passport_expiry_date' => 'date',
            'nik' => 'encrypted',
            'passport_number' => 'encrypted',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(BookingDocument::class);
    }
}