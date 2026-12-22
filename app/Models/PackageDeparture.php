<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PackageDeparture extends Model
{
    protected $fillable = [
        'package_id',
        'departure_code',
        'departure_date',
        'return_date',
        'quota_total',
        'quota_reserved',
        'quota_sold',
        'price_quad',
        'price_triple',
        'price_double',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'departure_date' => 'date',
            'return_date' => 'date',
            'price_quad' => 'integer',
            'price_triple' => 'integer',
            'price_double' => 'integer',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function remainingSeats(): int
    {
        return max(0, $this->quota_total - $this->quota_reserved - $this->quota_sold);
    }
}