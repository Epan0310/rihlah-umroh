<?php

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Invoice;
use App\Models\PackageDeparture;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'all';

    public ?int $selectedBookingId = null;

    public bool $confirmApprove = false;
    public bool $showRejectForm = false;
    public string $rejectReason = '';
    public bool $confirmCancel = false;

    public ?string $flashSuccess = null;
    public ?string $flashError = null;

    private function ensureAuthorized(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->hasRole(['admin', 'sales']), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setStatusFilter(string $status): void
    {
        $allowed = ['all', 'pending_verification', 'pending_payment', 'partially_paid', 'paid', 'cancelled'];
        if (! in_array($status, $allowed, true)) {
            return;
        }

        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function openBooking(int $bookingId): void
    {
        $this->ensureAuthorized();

        $this->selectedBookingId = $bookingId;
        $this->confirmApprove = false;
        $this->showRejectForm = false;
        $this->rejectReason = '';
        $this->confirmCancel = false;
        $this->flashSuccess = null;
        $this->flashError = null;
        $this->resetValidation();
    }

    public function closeBooking(): void
    {
        $this->selectedBookingId = null;
        $this->confirmApprove = false;
        $this->showRejectForm = false;
        $this->rejectReason = '';
        $this->confirmCancel = false;
        $this->resetValidation();
    }

    public function toggleApproveConfirm(): void
    {
        $this->confirmApprove = ! $this->confirmApprove;
        $this->showRejectForm = false;
        $this->confirmCancel = false;
    }

    public function toggleRejectForm(): void
    {
        $this->showRejectForm = ! $this->showRejectForm;
        $this->confirmApprove = false;
        $this->confirmCancel = false;
        $this->resetValidation('rejectReason');
    }

    public function toggleCancelConfirm(): void
    {
        $this->confirmCancel = ! $this->confirmCancel;
        $this->confirmApprove = false;
        $this->showRejectForm = false;
    }

    private function parseGatewayRef(?string $ref): array
    {
        if (! $ref) {
            return ['doc_id' => null, 'bank' => '—', 'sender' => '—', 'date' => '—'];
        }

        $parts = explode('|', $ref);
        if (count($parts) >= 4 && str_starts_with($parts[0], 'DOC:')) {
            $rawId = trim(substr($parts[0], 4));

            return [
                'doc_id' => ctype_digit($rawId) ? (int) $rawId : null,
                'bank' => trim($parts[1]) ?: '—',
                'sender' => trim($parts[2]) ?: '—',
                'date' => trim($parts[3]) ?: '—',
            ];
        }

        return ['doc_id' => null, 'bank' => $ref, 'sender' => '—', 'date' => '—'];
    }

    private function findLinkedProof(Booking $booking, ?Invoice $invoice): ?BookingDocument
    {
        if (! $invoice) {
            return null;
        }

        $meta = $this->parseGatewayRef($invoice->gateway_reference);
        if ($meta['doc_id']) {
            $exact = $booking->documents
                ->where('document_type', 'payment_proof')
                ->firstWhere('id', $meta['doc_id']);
            if ($exact) {
                return $exact;
            }
        }

        return $booking->documents
            ->where('document_type', 'payment_proof')
            ->sortByDesc('id')
            ->first();
    }

    public function approvePendingInvoice(): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        if (! $this->selectedBookingId) {
            return;
        }

        $txError = null;
        $txSummary = null;

        DB::transaction(function () use (&$txError, &$txSummary) {
            $booking = Booking::with('lead')
                ->where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            $invoice = Invoice::where('booking_id', $booking->id)
                ->where('status', 'pending')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $invoice) {
                $txError = 'Tidak ada tagihan berstatus menunggu verifikasi pada booking ini.';

                return;
            }

            $meta = $this->parseGatewayRef($invoice->gateway_reference);
            $proof = null;
            if ($meta['doc_id']) {
                $proof = BookingDocument::where('booking_id', $booking->id)
                    ->where('id', $meta['doc_id'])
                    ->where('document_type', 'payment_proof')
                    ->lockForUpdate()
                    ->first();
            }
            if (! $proof) {
                $proof = BookingDocument::where('booking_id', $booking->id)
                    ->where('document_type', 'payment_proof')
                    ->where('status', 'pending')
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();
            }

            if ($proof) {
                $proof->status = 'verified';
                $proof->rejection_reason = null;
                $proof->verified_by = auth()->id();
                $proof->verified_at = now();
                $proof->save();
            }

            $invoice->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            $wasUnpaid = (int) $booking->paid_amount === 0;
            $newPaidAmount = (int) $booking->paid_amount + (int) $invoice->amount;
            $isFullyPaid = $newPaidAmount >= (int) $booking->total_amount;

            // Pindahkan kursi dari quota_reserved -> quota_sold hanya sekali saat pembayaran terverifikasi pertama
            if ($wasUnpaid && $booking->package_departure_id) {
                $lockedDeparture = PackageDeparture::where('id', $booking->package_departure_id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedDeparture) {
                    $move = min((int) $lockedDeparture->quota_reserved, (int) $booking->pax_count);
                    if ($move > 0) {
                        $lockedDeparture->decrement('quota_reserved', $move);
                    }
                    $lockedDeparture->increment('quota_sold', (int) $booking->pax_count);
                }
            }

            $booking->update([
                'paid_amount' => $newPaidAmount,
                'status' => $isFullyPaid ? 'paid' : 'partially_paid',
                'confirmed_at' => $booking->confirmed_at ?? now(),
                'expires_at' => null,
            ]);

            if ($booking->lead && in_array($booking->lead->status, ['new', 'contacted', 'qualified', 'proposal_sent'], true)) {
                $booking->lead->update(['status' => 'converted']);
            }

            $statusLabel = $isFullyPaid ? 'Lunas' : 'DP Terbayar';
            $txSummary = "Pembayaran {$invoice->invoice_number} (Rp " . number_format((int) $invoice->amount, 0, ',', '.') . ") disetujui. Status booking {$booking->booking_code} naik ke {$statusLabel}.";
        });

        $this->confirmApprove = false;

        if ($txError) {
            $this->flashError = $txError;

            return;
        }

        $this->flashSuccess = $txSummary;
    }

    public function rejectPendingInvoice(): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        if (! $this->selectedBookingId) {
            return;
        }

        $validated = $this->validate([
            'rejectReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejectReason.required' => 'Alasan penolakan wajib diisi agar jamaah tahu apa yang perlu diperbaiki.',
            'rejectReason.min' => 'Tuliskan alasan minimal 5 karakter.',
            'rejectReason.max' => 'Alasan maksimal 500 karakter.',
        ]);

        $reason = trim($validated['rejectReason']);
        $txError = null;
        $txSummary = null;

        DB::transaction(function () use ($reason, &$txError, &$txSummary) {
            $booking = Booking::where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            $invoice = Invoice::where('booking_id', $booking->id)
                ->where('status', 'pending')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $invoice) {
                $txError = 'Tidak ada tagihan berstatus menunggu verifikasi untuk ditolak.';

                return;
            }

            $meta = $this->parseGatewayRef($invoice->gateway_reference);
            $proof = null;
            if ($meta['doc_id']) {
                $proof = BookingDocument::where('booking_id', $booking->id)
                    ->where('id', $meta['doc_id'])
                    ->where('document_type', 'payment_proof')
                    ->lockForUpdate()
                    ->first();
            }
            if (! $proof) {
                $proof = BookingDocument::where('booking_id', $booking->id)
                    ->where('document_type', 'payment_proof')
                    ->where('status', 'pending')
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();
            }

            if ($proof) {
                $proof->status = 'rejected';
                $proof->rejection_reason = $reason;
                $proof->verified_by = auth()->id();
                $proof->verified_at = now();
                $proof->save();
            }

            // Simpan invoice lama sebagai void agar jejak audit tetap tersimpan
            $invoice->update(['status' => 'void']);

            $hasPaidBefore = (int) $booking->paid_amount > 0;
            $newExpiresAt = $hasPaidBefore
                ? null
                : ((! $booking->expires_at || $booking->expires_at->lt(now()->addHours(12)))
                    ? now()->addHours(24)
                    : $booking->expires_at);

            $booking->update([
                'status' => $hasPaidBefore ? 'partially_paid' : 'pending_payment',
                'expires_at' => $newExpiresAt,
            ]);

            $txSummary = "Bukti transfer untuk {$invoice->invoice_number} ditolak. Jamaah dapat mengunggah ulang bukti baru dari halaman pembayaran.";
        });

        $this->showRejectForm = false;
        $this->rejectReason = '';

        if ($txError) {
            $this->flashError = $txError;

            return;
        }

        $this->flashSuccess = $txSummary;
    }

    public function cancelUnpaidBooking(): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        if (! $this->selectedBookingId) {
            return;
        }

        $txError = null;
        $txSummary = null;

        DB::transaction(function () use (&$txError, &$txSummary) {
            $booking = Booking::where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $booking->paid_amount > 0) {
                $txError = 'Booking yang sudah memiliki pembayaran terverifikasi tidak dapat dibatalkan lewat aksi ini.';

                return;
            }

            if (in_array($booking->status, ['cancelled'], true)) {
                $txError = 'Booking ini sudah dibatalkan sebelumnya.';

                return;
            }

            if ($booking->invoices()->where('status', 'pending')->exists()) {
                $txError = 'Tolak terlebih dahulu bukti transfer yang sedang menunggu verifikasi sebelum membatalkan booking.';

                return;
            }

            if ($booking->package_departure_id) {
                $lockedDeparture = PackageDeparture::where('id', $booking->package_departure_id)
                    ->lockForUpdate()
                    ->first();

                if ($lockedDeparture) {
                    $release = min((int) $lockedDeparture->quota_reserved, (int) $booking->pax_count);
                    if ($release > 0) {
                        $lockedDeparture->decrement('quota_reserved', $release);
                    }
                }
            }

            $booking->invoices()
                ->where('status', 'unpaid')
                ->update(['status' => 'void']);

            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            $txSummary = "Booking {$booking->booking_code} dibatalkan dan {$booking->pax_count} kursi sementara dikembalikan ke kuota tersedia.";
        });

        $this->confirmCancel = false;

        if ($txError) {
            $this->flashError = $txError;

            return;
        }

        $this->flashSuccess = $txSummary;
    }

    private function statusBadgeVariant(string $status): string
    {
        return match ($status) {
            'paid', 'confirmed' => 'ink',
            'pending_verification', 'partially_paid' => 'warm',
            default => 'muted',
        };
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'pending_payment' => 'Menunggu Pembayaran',
            'pending_verification' => 'Menunggu Verifikasi',
            'partially_paid' => 'DP Terbayar',
            'confirmed' => 'Terkonfirmasi',
            'paid' => 'Lunas',
            'cancelled' => 'Dibatalkan',
            'expired' => 'Kedaluwarsa',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function invoiceStatusLabel(string $status): string
    {
        return match ($status) {
            'unpaid' => 'Belum Bayar',
            'pending' => 'Menunggu Verifikasi',
            'paid' => 'Lunas',
            'expired' => 'Kedaluwarsa',
            'void' => 'Ditolak / Batal',
            'refunded' => 'Refund',
            default => ucfirst($status),
        };
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            'dp' => 'DP',
            'settlement' => 'Pelunasan',
            'installment' => 'Cicilan',
            default => ucfirst($type),
        };
    }

    public function render()
    {
        $this->ensureAuthorized();

        $locale = app()->getLocale();
        $brandWordmark = SiteSetting::where('key', 'brand_wordmark')->first()?->localizedValue($locale) ?: __('ui.brand_wordmark');

        $counts = [
            'all' => Booking::count(),
            'pending_verification' => Booking::where('status', 'pending_verification')->count(),
            'pending_payment' => Booking::where('status', 'pending_payment')->count(),
            'partially_paid' => Booking::where('status', 'partially_paid')->count(),
            'paid' => Booking::where('status', 'paid')->count(),
            'cancelled' => Booking::whereIn('status', ['cancelled', 'expired'])->count(),
        ];

        $totalCollected = (int) Booking::sum('paid_amount');

        $bookingsQuery = Booking::with(['package.translations', 'departure', 'lead', 'invoices'])
            ->latest('id');

        if ($this->statusFilter === 'cancelled') {
            $bookingsQuery->whereIn('status', ['cancelled', 'expired']);
        } elseif ($this->statusFilter !== 'all') {
            $bookingsQuery->where('status', $this->statusFilter);
        }

        $term = trim($this->search);
        if ($term !== '') {
            $bookingsQuery->where(function ($q) use ($term) {
                $q->where('booking_code', 'like', "%{$term}%")
                    ->orWhereHas('lead', function ($lq) use ($term) {
                        $lq->where('full_name', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%")
                            ->orWhere('email', 'like', "%{$term}%");
                    })
                    ->orWhereHas('invoices', function ($iq) use ($term) {
                        $iq->where('invoice_number', 'like', "%{$term}%");
                    });
            });
        }

        $bookings = $bookingsQuery->paginate(15);

        $selectedBooking = null;
        $pendingInvoice = null;
        $pendingMeta = null;
        $pendingProof = null;

        if ($this->selectedBookingId) {
            $selectedBooking = Booking::with([
                'package.translations',
                'departure',
                'lead',
                'invoices' => fn ($q) => $q->latest('id'),
                'documents' => fn ($q) => $q->where('document_type', 'payment_proof')->latest('id'),
            ])->find($this->selectedBookingId);

            if ($selectedBooking) {
                $pendingInvoice = $selectedBooking->invoices->firstWhere('status', 'pending');
                if ($pendingInvoice) {
                    $pendingMeta = $this->parseGatewayRef($pendingInvoice->gateway_reference);
                    $pendingProof = $this->findLinkedProof($selectedBooking, $pendingInvoice);
                }
            }
        }

        return $this->view([
            'locale' => $locale,
            'counts' => $counts,
            'totalCollected' => $totalCollected,
            'bookings' => $bookings,
            'selectedBooking' => $selectedBooking,
            'pendingInvoice' => $pendingInvoice,
            'pendingMeta' => $pendingMeta,
            'pendingProof' => $pendingProof,
        ])->layout('layouts.admin')->title('Booking & Verifikasi Pembayaran — ' . $brandWordmark);
    }
};
?>

<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 border-b border-hairline pb-5 sm:flex-row sm:items-end">
        <div class="space-y-1 text-start">
            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm">Transaksi &amp; Keuangan</p>
            <h1 class="font-display text-3xl font-normal tracking-[-0.02em] text-ink sm:text-4xl">
                Booking &amp; Verifikasi Pembayaran
            </h1>
            <p class="text-sm text-ink-muted">
                Periksa mutasi transfer manual dari penyimpanan privat, setujui DP/Pelunasan, atau tolak bukti yang belum sesuai.
            </p>
        </div>

        <div class="w-full sm:w-72">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari kode booking, nama, HP, invoice..."
                class="w-full rounded-lg border border-hairline-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
            >
        </div>
    </div>

    @if ($flashSuccess && ! $selectedBooking)
        <div class="rounded-xl border border-warm/40 bg-surface px-4 py-3 text-sm font-medium text-ink">
            {{ $flashSuccess }}
        </div>
    @endif

    @if ($flashError && ! $selectedBooking)
        <div class="rounded-xl border border-red-700/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
            {{ $flashError }}
        </div>
    @endif

    {{-- KPI Summary --}}
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.card class="p-4">
            <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-ink-soft">Total Booking</p>
            <p class="mt-2 font-mono text-2xl font-medium text-ink">{{ number_format($counts['all']) }}</p>
        </x-ui.card>

        <x-ui.card class="p-4 {{ $counts['pending_verification'] > 0 ? 'border-warm/50' : '' }}">
            <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-warm">Perlu Verifikasi</p>
            <p class="mt-2 font-mono text-2xl font-medium text-warm">{{ number_format($counts['pending_verification']) }}</p>
        </x-ui.card>

        <x-ui.card class="p-4">
            <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-ink-soft">DP Terbayar</p>
            <p class="mt-2 font-mono text-2xl font-medium text-ink">{{ number_format($counts['partially_paid']) }}</p>
        </x-ui.card>

        <x-ui.card class="p-4">
            <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-ink-soft">Lunas</p>
            <p class="mt-2 font-mono text-2xl font-medium text-ink">{{ number_format($counts['paid']) }}</p>
        </x-ui.card>

        <x-ui.card class="p-4 sm:col-span-2 xl:col-span-1">
            <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-ink-soft">Dana Terverifikasi</p>
            <p class="mt-2 font-mono text-lg font-medium text-ink" dir="ltr">
                Rp {{ number_format($totalCollected, 0, ',', '.') }}
            </p>
        </x-ui.card>
    </div>

    {{-- Filter Tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        @php
            $tabs = [
                'all' => 'Semua',
                'pending_verification' => 'Menunggu Verifikasi',
                'pending_payment' => 'Menunggu Bayar',
                'partially_paid' => 'DP Terbayar',
                'paid' => 'Lunas',
                'cancelled' => 'Batal / Kedaluwarsa',
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                wire:click="setStatusFilter('{{ $key }}')"
                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors {{ $statusFilter === $key ? 'border-primary bg-primary text-primary-ink' : 'border-hairline bg-surface text-ink-muted hover:border-hairline-strong hover:text-ink' }}"
            >
                <span>{{ $label }}</span>
                <span class="font-mono text-[10px] {{ $statusFilter === $key ? 'text-primary-ink/80' : 'text-ink-soft' }}">
                    {{ $counts[$key] ?? 0 }}
                </span>
            </button>
        @endforeach
    </div>

    {{-- Bookings Table --}}
    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead class="border-b border-hairline bg-surface-alt/50 text-[10px] uppercase tracking-[0.14em] text-ink-soft">
                    <tr>
                        <th class="px-5 py-3.5 text-start font-medium">Kode Booking</th>
                        <th class="px-5 py-3.5 text-start font-medium">Pemesan</th>
                        <th class="px-5 py-3.5 text-start font-medium">Program &amp; Jadwal</th>
                        <th class="px-5 py-3.5 text-start font-medium">Pembayaran</th>
                        <th class="px-5 py-3.5 text-start font-medium">Status</th>
                        <th class="px-5 py-3.5 text-end font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline">
                    @forelse ($bookings as $row)
                        @php
                            $rowPkgName = $row->package?->translation($locale)?->name ?? $row->package?->slug ?? '—';
                            $rowPendingInv = $row->invoices->firstWhere('status', 'pending');
                            $rowRemaining = max(0, (int) $row->total_amount - (int) $row->paid_amount);
                        @endphp
                        <tr wire:key="bk-row-{{ $row->id }}" class="transition-colors hover:bg-surface-alt/30">
                            <td class="px-5 py-4 align-top">
                                <p class="font-mono font-medium text-ink" dir="ltr">{{ $row->booking_code }}</p>
                                <p class="mt-0.5 text-[11px] text-ink-soft" dir="ltr">
                                    {{ $row->created_at?->format('d M Y, H:i') }}
                                </p>
                            </td>

                            <td class="px-5 py-4 align-top">
                                <p class="font-medium text-ink">{{ $row->lead?->full_name ?? '—' }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-ink-muted" dir="ltr">{{ $row->lead?->phone ?? '—' }}</p>
                            </td>

                            <td class="px-5 py-4 align-top">
                                <p class="font-medium text-ink">{{ $rowPkgName }}</p>
                                <p class="mt-0.5 text-[11px] text-ink-muted" dir="ltr">
                                    {{ $row->departure?->departure_date?->format('d M Y') ?? '—' }} · {{ ucfirst($row->room_type) }} · {{ $row->pax_count }} pax
                                </p>
                            </td>

                            <td class="px-5 py-4 align-top">
                                <p class="font-mono text-ink" dir="ltr">
                                    Rp {{ number_format((int) $row->paid_amount, 0, ',', '.') }}
                                    <span class="text-ink-soft">/ {{ number_format((int) $row->total_amount, 0, ',', '.') }}</span>
                                </p>
                                @if ($rowPendingInv)
                                    <p class="mt-0.5 text-[11px] font-medium text-warm" dir="ltr">
                                        Cek {{ $this->typeLabel($rowPendingInv->type) }}: Rp {{ number_format((int) $rowPendingInv->amount, 0, ',', '.') }}
                                    </p>
                                @elseif ($rowRemaining > 0 && ! in_array($row->status, ['cancelled', 'expired'], true))
                                    <p class="mt-0.5 text-[11px] text-ink-soft" dir="ltr">
                                        Sisa: Rp {{ number_format($rowRemaining, 0, ',', '.') }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4 align-top">
                                <x-ui.badge variant="{{ $this->statusBadgeVariant($row->status) }}">
                                    {{ $this->statusLabel($row->status) }}
                                </x-ui.badge>
                            </td>

                            <td class="px-5 py-4 text-end align-top">
                                <x-ui.button
                                    type="button"
                                    variant="{{ $rowPendingInv ? 'primary' : 'outline' }}"
                                    size="sm"
                                    wire:click="openBooking({{ $row->id }})"
                                >
                                    {{ $rowPendingInv ? 'Verifikasi' : 'Detail' }}
                                </x-ui.button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-ink-muted">
                                Belum ada data booking yang sesuai filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($bookings->hasPages())
            <div class="border-t border-hairline px-5 py-3.5">
                {{ $bookings->links() }}
            </div>
        @endif
    </x-ui.card>

    {{-- Detail & Verification Modal --}}
    @if ($selectedBooking)
        @php
            $selPkgName = $selectedBooking->package?->translation($locale)?->name ?? $selectedBooking->package?->slug ?? '—';
            $selRemaining = max(0, (int) $selectedBooking->total_amount - (int) $selectedBooking->paid_amount);
            $selDep = $selectedBooking->departure;
            $selIsFirstPayment = (int) $selectedBooking->paid_amount === 0;
            $selWillFullyPay = $pendingInvoice && ((int) $selectedBooking->paid_amount + (int) $pendingInvoice->amount) >= (int) $selectedBooking->total_amount;
            $canCancel = (int) $selectedBooking->paid_amount === 0
                && ! $pendingInvoice
                && ! in_array($selectedBooking->status, ['cancelled'], true);
            $isPreviewableImage = $pendingProof && in_array($pendingProof->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true);
            $isPreviewablePdf = $pendingProof && $pendingProof->mime_type === 'application/pdf';
        @endphp

        <div
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-black/60 p-4 backdrop-blur-xs sm:p-8"
            wire:key="modal-bk-{{ $selectedBooking->id }}"
            x-data
            @keydown.escape.window="$wire.closeBooking()"
        >
            <div
                class="relative my-auto w-full max-w-4xl rounded-2xl border border-hairline bg-canvas shadow-2xl"
                @click.stop
            >
                {{-- Modal Header --}}
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-hairline bg-surface px-6 py-5 rounded-t-2xl">
                    <div class="space-y-1 text-start">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-mono text-sm font-medium text-ink" dir="ltr">{{ $selectedBooking->booking_code }}</span>
                            <x-ui.badge variant="{{ $this->statusBadgeVariant($selectedBooking->status) }}">
                                {{ $this->statusLabel($selectedBooking->status) }}
                            </x-ui.badge>
                        </div>
                        <p class="text-xs text-ink-muted">
                            {{ $selPkgName }} · {{ $selDep?->departure_date?->format('d M Y') ?? '—' }} · {{ ucfirst($selectedBooking->room_type) }} · {{ $selectedBooking->pax_count }} jamaah
                        </p>
                    </div>

                    <button
                        type="button"
                        wire:click="closeBooking"
                        class="inline-flex size-8 items-center justify-center rounded-lg border border-hairline text-ink-muted transition-colors hover:border-hairline-strong hover:text-ink"
                        aria-label="Tutup"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="space-y-6 p-6 text-start">
                    @if ($flashSuccess)
                        <div class="rounded-xl border border-warm/40 bg-surface px-4 py-3 text-sm font-medium text-ink">
                            {{ $flashSuccess }}
                        </div>
                    @endif

                    @if ($flashError)
                        <div class="rounded-xl border border-red-700/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                            {{ $flashError }}
                        </div>
                    @endif

                    {{-- Info Grid --}}
                    <div class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-2 rounded-xl border border-hairline bg-surface p-4 text-xs">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Data Pemesan</p>
                            <p class="text-sm font-medium text-ink">{{ $selectedBooking->lead?->full_name ?? '—' }}</p>
                            <p class="font-mono text-ink-muted" dir="ltr">{{ $selectedBooking->lead?->phone ?? '—' }}</p>
                            @if ($selectedBooking->lead?->email)
                                <p class="text-ink-muted" dir="ltr">{{ $selectedBooking->lead->email }}</p>
                            @endif
                            @if ($selectedBooking->special_requests)
                                <div class="border-t border-hairline pt-2 text-ink-muted">
                                    <span class="font-medium text-ink">Catatan:</span> {{ $selectedBooking->special_requests }}
                                </div>
                            @endif
                        </div>

                        <div class="space-y-2 rounded-xl border border-hairline bg-surface p-4 text-xs">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Ringkasan Biaya &amp; Kuota</p>
                            <div class="flex justify-between gap-2">
                                <span class="text-ink-soft">Total Tagihan</span>
                                <span class="font-mono font-medium text-ink" dir="ltr">Rp {{ number_format((int) $selectedBooking->total_amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-ink-soft">Sudah Terverifikasi</span>
                                <span class="font-mono text-ink" dir="ltr">Rp {{ number_format((int) $selectedBooking->paid_amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-ink-soft">Sisa Tagihan</span>
                                <span class="font-mono font-medium text-warm" dir="ltr">Rp {{ number_format($selRemaining, 0, ',', '.') }}</span>
                            </div>
                            @if ($selDep)
                                <div class="flex justify-between gap-2 border-t border-hairline pt-2 text-[11px] text-ink-muted">
                                    <span>Kuota Jadwal ({{ $selDep->departure_code }})</span>
                                    <span class="font-mono" dir="ltr">
                                        Terjual {{ $selDep->quota_sold }} · Hold {{ $selDep->quota_reserved }} / {{ $selDep->quota_total }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Pending Payment Verification Box --}}
                    @if ($pendingInvoice)
                        <div class="space-y-4 rounded-2xl border border-warm/45 bg-surface p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-warm">Menunggu Verifikasi Admin</p>
                                    <h3 class="mt-1 text-base font-semibold text-ink">
                                        {{ $this->typeLabel($pendingInvoice->type) }} —
                                        <span class="font-mono" dir="ltr">Rp {{ number_format((int) $pendingInvoice->amount, 0, ',', '.') }}</span>
                                    </h3>
                                    <p class="mt-0.5 font-mono text-[11px] text-ink-soft" dir="ltr">
                                        {{ $pendingInvoice->invoice_number }}
                                    </p>
                                </div>
                                <x-ui.badge variant="warm">Menunggu Verifikasi</x-ui.badge>
                            </div>

                            <div class="grid gap-3 rounded-xl border border-hairline bg-canvas p-4 text-xs sm:grid-cols-3">
                                <div>
                                    <p class="text-[10px] uppercase tracking-wider text-ink-soft">Bank Pengirim</p>
                                    <p class="mt-0.5 font-medium text-ink">{{ $pendingMeta['bank'] ?? '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] uppercase tracking-wider text-ink-soft">Nama Rekening Pengirim</p>
                                    <p class="mt-0.5 font-medium text-ink">{{ $pendingMeta['sender'] ?? '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] uppercase tracking-wider text-ink-soft">Tanggal Transfer</p>
                                    <p class="mt-0.5 font-mono text-ink" dir="ltr">{{ $pendingMeta['date'] ?? '—' }}</p>
                                </div>
                            </div>

                            {{-- Private Storage Proof Viewer --}}
                            @if ($pendingProof)
                                @php
                                    $proofViewUrl = route('admin.bookings.proof', ['locale' => $locale, 'document' => $pendingProof->id]);
                                    $proofDownloadUrl = route('admin.bookings.proof', ['locale' => $locale, 'document' => $pendingProof->id, 'download' => 1]);
                                @endphp
                                <div class="space-y-3 rounded-xl border border-hairline bg-canvas p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="min-w-0">
                                            <p class="truncate font-mono text-[11px] text-ink" dir="ltr">{{ $pendingProof->original_name }}</p>
                                            <p class="text-[10px] text-ink-soft" dir="ltr">
                                                {{ number_format($pendingProof->file_size / 1024, 1) }} KB · SHA-256: {{ substr((string) $pendingProof->checksum_sha256, 0, 12) }}…
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <a
                                                href="{{ $proofViewUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 text-[11px] font-medium text-ink hover:bg-surface-alt"
                                            >
                                                Buka Tab Baru
                                            </a>
                                            <a
                                                href="{{ $proofDownloadUrl }}"
                                                class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 text-[11px] font-medium text-ink hover:bg-surface-alt"
                                            >
                                                Unduh
                                            </a>
                                        </div>
                                    </div>

                                    @if ($isPreviewableImage)
                                        <div class="overflow-hidden rounded-lg border border-hairline bg-surface">
                                            <img
                                                src="{{ $proofViewUrl }}"
                                                alt="Bukti transfer {{ $pendingInvoice->invoice_number }}"
                                                class="mx-auto max-h-96 w-auto object-contain"
                                            >
                                        </div>
                                    @elseif ($isPreviewablePdf)
                                        <div class="rounded-lg border border-hairline bg-surface p-3 text-xs text-ink-muted">
                                            File berupa dokumen PDF. Klik <strong>Buka Tab Baru</strong> atau <strong>Unduh</strong> untuk memeriksa detail mutasi.
                                        </div>
                                    @endif
                                </div>
                            @else
                                <p class="rounded-lg border border-red-700/30 bg-red-500/10 px-3.5 py-2.5 text-xs text-red-700 dark:text-red-400">
                                    Metadata bukti transfer tidak ditemukan pada booking ini.
                                </p>
                            @endif

                            {{-- Approve / Reject Action Bar --}}
                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                <x-ui.button type="button" size="sm" wire:click="toggleApproveConfirm">
                                    Setujui Pembayaran
                                </x-ui.button>
                                <x-ui.button type="button" variant="outline" size="sm" wire:click="toggleRejectForm">
                                    Tolak Bukti
                                </x-ui.button>
                            </div>

                            @if ($confirmApprove)
                                <div class="space-y-3 rounded-xl border border-warm/40 bg-canvas p-4 text-xs">
                                    <p class="leading-relaxed text-ink">
                                        Pastikan dana sebesar <strong class="font-mono">Rp {{ number_format((int) $pendingInvoice->amount, 0, ',', '.') }}</strong> sudah benar-benar masuk ke rekening perusahaan.
                                        Status booking akan naik menjadi <strong>{{ $selWillFullyPay ? 'Lunas' : 'DP Terbayar' }}</strong>@if ($selIsFirstPayment) dan <strong>{{ $selectedBooking->pax_count }} kursi</strong> akan dipindahkan dari Hold ke Terjual @endif.
                                    </p>
                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.button type="button" size="sm" wire:click="approvePendingInvoice" wire:loading.attr="disabled">
                                            <span wire:loading.remove wire:target="approvePendingInvoice">Ya, Konfirmasi &amp; Setujui</span>
                                            <span wire:loading wire:target="approvePendingInvoice">Memproses...</span>
                                        </x-ui.button>
                                        <x-ui.button type="button" variant="outline" size="sm" wire:click="toggleApproveConfirm">
                                            Batal
                                        </x-ui.button>
                                    </div>
                                </div>
                            @endif

                            @if ($showRejectForm)
                                <form wire:submit="rejectPendingInvoice" class="space-y-3 rounded-xl border border-red-700/30 bg-red-500/5 p-4 text-xs">
                                    <div>
                                        <label class="mb-1.5 block font-medium text-ink">Alasan Penolakan (ditampilkan ke jamaah) *</label>
                                        <textarea
                                            rows="2"
                                            wire:model="rejectReason"
                                            placeholder="Mis. Nominal transfer kurang Rp 50.000 / foto bukti terpotong / dana belum masuk mutasi."
                                            class="w-full rounded-lg border border-hairline-strong bg-surface px-3 py-2 text-xs text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                        ></textarea>
                                        @error('rejectReason') <p class="mt-1 text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <button
                                            type="submit"
                                            wire:loading.attr="disabled"
                                            class="inline-flex items-center justify-center rounded-lg bg-red-700 px-3.5 py-2 text-xs font-medium text-white transition-opacity hover:opacity-90 disabled:opacity-60"
                                        >
                                            <span wire:loading.remove wire:target="rejectPendingInvoice">Konfirmasi Tolak Bukti</span>
                                            <span wire:loading wire:target="rejectPendingInvoice">Menyimpan...</span>
                                        </button>
                                        <x-ui.button type="button" variant="outline" size="sm" wire:click="toggleRejectForm">
                                            Batal
                                        </x-ui.button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endif

                    {{-- Invoice History --}}
                    <div class="overflow-hidden rounded-xl border border-hairline bg-surface">
                        <div class="border-b border-hairline px-4 py-3">
                            <h4 class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink">Riwayat Invoice</h4>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-start text-xs">
                                <thead class="bg-surface-alt/50 text-[10px] uppercase tracking-wider text-ink-soft">
                                    <tr>
                                        <th class="px-4 py-2.5 text-start font-medium">Invoice</th>
                                        <th class="px-4 py-2.5 text-start font-medium">Skema</th>
                                        <th class="px-4 py-2.5 text-start font-medium">Nominal</th>
                                        <th class="px-4 py-2.5 text-start font-medium">Status</th>
                                        <th class="px-4 py-2.5 text-end font-medium">Bukti</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-hairline">
                                    @forelse ($selectedBooking->invoices as $inv)
                                        @php
                                            $linkedDoc = $this->findLinkedProof($selectedBooking, $inv);
                                        @endphp
                                        <tr wire:key="sel-inv-{{ $inv->id }}">
                                            <td class="px-4 py-3 font-mono text-[11px] text-ink" dir="ltr">{{ $inv->invoice_number }}</td>
                                            <td class="px-4 py-3 text-ink-muted">{{ $this->typeLabel($inv->type) }}</td>
                                            <td class="px-4 py-3 font-mono text-ink" dir="ltr">Rp {{ number_format((int) $inv->amount, 0, ',', '.') }}</td>
                                            <td class="px-4 py-3">
                                                <x-ui.badge variant="{{ $inv->status === 'paid' ? 'ink' : ($inv->status === 'pending' ? 'warm' : 'muted') }}">
                                                    {{ $this->invoiceStatusLabel($inv->status) }}
                                                </x-ui.badge>
                                                @if ($linkedDoc?->status === 'rejected' && $linkedDoc->rejection_reason)
                                                    <p class="mt-1 text-[10px] text-red-700 dark:text-red-400">Alasan: {{ $linkedDoc->rejection_reason }}</p>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-end">
                                                @if ($linkedDoc)
                                                    <a
                                                        href="{{ route('admin.bookings.proof', ['locale' => $locale, 'document' => $linkedDoc->id]) }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        class="text-[11px] font-medium text-warm underline-offset-2 hover:underline"
                                                    >
                                                        Lihat
                                                    </a>
                                                @else
                                                    <span class="text-ink-soft">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-5 text-center text-ink-soft">Belum ada invoice.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Cancel Unpaid Action --}}
                    @if ($canCancel)
                        <div class="border-t border-hairline pt-4">
                            @if (! $confirmCancel)
                                <button
                                    type="button"
                                    wire:click="toggleCancelConfirm"
                                    class="text-xs font-medium text-red-700 underline-offset-2 hover:underline dark:text-red-400"
                                >
                                    Batalkan booking belum dibayar &amp; kembalikan kuota kursi
                                </button>
                            @else
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-700/30 bg-red-500/5 p-3.5 text-xs">
                                    <p class="text-ink">
                                        Yakin batalkan <strong>{{ $selectedBooking->booking_code }}</strong> dan lepaskan hold <strong>{{ $selectedBooking->pax_count }} kursi</strong>?
                                    </p>
                                    <div class="flex gap-2">
                                        <button
                                            type="button"
                                            wire:click="cancelUnpaidBooking"
                                            class="rounded-lg bg-red-700 px-3 py-1.5 font-medium text-white hover:opacity-90"
                                        >
                                            Ya, Batalkan
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="toggleCancelConfirm"
                                            class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 font-medium text-ink"
                                        >
                                            Kembali
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Modal Footer --}}
                <div class="flex items-center justify-between border-t border-hairline bg-surface px-6 py-3.5 rounded-b-2xl text-xs">
                    <a
                        href="{{ route('payment.show', ['locale' => $locale, 'code' => $selectedBooking->booking_code]) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-ink-muted underline-offset-2 hover:text-ink hover:underline"
                    >
                        Buka halaman pembayaran jamaah ↗
                    </a>
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="closeBooking">
                        Tutup
                    </x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>