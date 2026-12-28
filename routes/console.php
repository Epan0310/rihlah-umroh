<?php

use App\Models\Booking;
use App\Models\PackageDeparture;
use App\Services\AuditLogService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('rihlah:expire-bookings', function (AuditLogService $audit) {
    $expiredCount = 0;
    $releasedSeats = 0;

    $candidateIds = Booking::where('status', 'pending_payment')
        ->where('paid_amount', 0)
        ->whereNotNull('expires_at')
        ->where('expires_at', '<=', now())
        ->whereDoesntHave('invoices', fn($q) => $q->where('status', 'pending'))
        ->orderBy('id')
        ->pluck('id');

    foreach ($candidateIds as $bookingId) {
        $didExpire = false;
        $seatsFreed = 0;

        DB::transaction(function () use ($audit, $bookingId, &$didExpire, &$seatsFreed) {
            $booking = Booking::where('id', $bookingId)
                ->lockForUpdate()
                ->first();

            if (!$booking) {
                return;
            }

            if ($booking->status !== 'pending_payment' || (int) $booking->paid_amount > 0) {
                return;
            }

            if (!$booking->expires_at || !$booking->expires_at->isPast()) {
                return;
            }

            if ($booking->invoices()->where('status', 'pending')->exists()) {
                return;
            }

            if ($booking->package_departure_id) {
                $departure = PackageDeparture::where('id', $booking->package_departure_id)
                    ->lockForUpdate()
                    ->first();

                if ($departure) {
                    $release = min((int) $departure->quota_reserved, (int) $booking->pax_count);
                    if ($release > 0) {
                        $departure->decrement('quota_reserved', $release);
                        $seatsFreed = $release;
                    }
                }
            }

            $booking->invoices()
                ->where('status', 'unpaid')
                ->update(['status' => 'expired']);

            $booking->update(['status' => 'expired']);

            $audit->log(
                'booking.expired',
                $booking,
                ['status' => 'pending_payment'],
                [
                    'status' => 'expired',
                    'released_pax' => $seatsFreed,
                ],
                null
            );

            $didExpire = true;
        });

        if ($didExpire) {
            $expiredCount++;
            $releasedSeats += $seatsFreed;
        }
    }

    $this->info("Selesai: {$expiredCount} booking kedaluwarsa, {$releasedSeats} kursi hold dilepas.");
})->purpose('Tandai booking pending_payment yang lewat expires_at menjadi expired dan lepas quota_reserved');

Schedule::command('rihlah:expire-bookings')
    ->everyFiveMinutes()
    ->withoutOverlapping();