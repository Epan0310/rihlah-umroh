<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $fillable = [
        'reference_code',
        'full_name',
        'email',
        'phone',
        'preferred_locale',
        'package_id',
        'preferred_month',
        'pax_count',
        'room_preference',
        'preferences',
        'notes',
        'source',
        'status',
        'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'preferences' => 'array',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}