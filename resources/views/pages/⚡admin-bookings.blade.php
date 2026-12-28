<?php

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Invoice;
use App\Models\PackageDeparture;
use App\Models\Role;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'all';

    #[Locked]
    public ?int $selectedBookingId = null;

    public bool $confirmApprove = false;
    public bool $showRejectForm = false;
    public string $rejectReason = '';
    public bool $confirmCancel = false;

    // Verifikasi Dokumen Keberangkatan
    #[Locked]
    public ?int $rejectDocId = null;
    public string $rejectDocReason = '';

    // Undangan Portal Jamaah
    public string $inviteName = '';
    public string $inviteEmail = '';
    public ?string $generatedInviteUrl = null;
    #[Locked]
    public ?int $generatedInviteBookingId = null;
    public string $generatedInviteMessage = '';
    public string $generatedInvitePhone = '';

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
        $allowed = ['all', 'pending_verification', 'pending_docs', 'pending_payment', 'partially_paid', 'paid', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            return;
        }

        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function openBooking(int $bookingId): void
    {
        $this->ensureAuthorized();

        $booking = Booking::with('lead')->findOrFail($bookingId);

        $this->selectedBookingId = $booking->id;
        $this->confirmApprove = false;
        $this->showRejectForm = false;
        $this->rejectReason = '';
        $this->confirmCancel = false;

        $this->rejectDocId = null;
        $this->rejectDocReason = '';

        $this->inviteName = $booking->lead?->full_name ?? '';
        $this->inviteEmail = $booking->lead?->email ?? '';
        $this->generatedInviteUrl = null;
        $this->generatedInviteBookingId = null;
        $this->generatedInviteMessage = '';
        $this->generatedInvitePhone = '';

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

        $this->rejectDocId = null;
        $this->rejectDocReason = '';

        $this->inviteName = '';
        $this->inviteEmail = '';
        $this->generatedInviteUrl = null;
        $this->generatedInviteBookingId = null;
        $this->generatedInviteMessage = '';
        $this->generatedInvitePhone = '';

        $this->resetValidation();
    }

    public function toggleApproveConfirm(): void
    {
        $this->confirmApprove = !$this->confirmApprove;
        $this->showRejectForm = false;
        $this->confirmCancel = false;
    }

    public function toggleRejectForm(): void
    {
        $this->showRejectForm = !$this->showRejectForm;
        $this->confirmApprove = false;
        $this->confirmCancel = false;
        $this->resetValidation('rejectReason');
    }

    public function toggleCancelConfirm(): void
    {
        $this->confirmCancel = !$this->confirmCancel;
        $this->confirmApprove = false;
        $this->showRejectForm = false;
    }

    private function normalizeWaPhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        return $digits;
    }

    private function parseGatewayRef(?string $ref): array
    {
        if (!$ref) {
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
        if (!$invoice) {
            return null;
        }

        $meta = $this->parseGatewayRef($invoice->gateway_reference);
        if ($meta['doc_id']) {
            return $booking->documents
                ->where('document_type', 'payment_proof')
                ->firstWhere('id', $meta['doc_id']);
        }

        if ($invoice->status === 'pending') {
            return $booking->documents
                ->where('document_type', 'payment_proof')
                ->where('status', 'pending')
                ->sortByDesc('id')
                ->first();
        }

        return null;
    }

    public function approvePendingInvoice(AuditLogService $audit): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        if (!$this->selectedBookingId) {
            return;
        }

        $txError = null;
        $txSummary = null;

        DB::transaction(function () use ($audit, &$txError, &$txSummary) {
            $booking = Booking::with('lead')
                ->where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($booking->status, ['cancelled', 'expired'], true)) {
                $txError = 'Booking berstatus dibatalkan atau kedaluwarsa tidak dapat disetujui pembayarannya.';

                return;
            }

            if ($booking->status === 'paid' || (int) $booking->paid_amount >= (int) $booking->total_amount) {
                $txError = 'Booking ini sudah berstatus lunas.';

                return;
            }

            $invoice = Invoice::where('booking_id', $booking->id)
                ->where('status', 'pending')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$invoice) {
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
            if (!$proof && !$meta['doc_id']) {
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

            $oldPaidAmount = (int) $booking->paid_amount;
            $oldStatus = $booking->status;
            $wasUnpaid = $oldPaidAmount === 0;
            $newPaidAmount = $oldPaidAmount + (int) $invoice->amount;
            $isFullyPaid = $newPaidAmount >= (int) $booking->total_amount;
            $newStatus = $isFullyPaid ? 'paid' : 'partially_paid';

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
                'status' => $newStatus,
                'confirmed_at' => $booking->confirmed_at ?? now(),
                'expires_at' => null,
            ]);

            if ($booking->lead && in_array($booking->lead->status, ['new', 'contacted', 'qualified', 'proposal_sent'], true)) {
                $booking->lead->update(['status' => 'converted']);
            }

            $audit->log(
                'booking.payment_approved',
                $booking,
                ['paid_amount' => $oldPaidAmount, 'status' => $oldStatus],
                [
                    'invoice_number' => $invoice->invoice_number,
                    'amount' => (int) $invoice->amount,
                    'paid_amount' => $newPaidAmount,
                    'status' => $newStatus,
                ],
                auth()->user()
            );

            if ($this->inviteName === '' && $booking->lead?->full_name) {
                $this->inviteName = $booking->lead->full_name;
            }
            if ($this->inviteEmail === '' && $booking->lead?->email) {
                $this->inviteEmail = $booking->lead->email;
            }

            $statusLabel = $isFullyPaid ? 'Lunas' : 'DP Terbayar';
            $txSummary = "Pembayaran {$invoice->invoice_number} (Rp " . number_format((int) $invoice->amount, 0, ',', '.') . ") disetujui. Status booking {$booking->booking_code} naik ke {$statusLabel}. Undangan Portal Jamaah siap dibuat di bawah.";
        });

        $this->confirmApprove = false;

        if ($txError) {
            $this->flashError = $txError;

            return;
        }

        $this->flashSuccess = $txSummary;
    }

    public function rejectPendingInvoice(AuditLogService $audit): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        if (!$this->selectedBookingId) {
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

        DB::transaction(function () use ($audit, $reason, &$txError, &$txSummary) {
            $booking = Booking::where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($booking->status, ['cancelled', 'expired'], true)) {
                $txError = 'Booking berstatus dibatalkan atau kedaluwarsa tidak dapat diproses penolakan bukti.';

                return;
            }

            $invoice = Invoice::where('booking_id', $booking->id)
                ->where('status', 'pending')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$invoice) {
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
            if (!$proof && !$meta['doc_id']) {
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

            $oldStatus = $booking->status;
            $invoice->update(['status' => 'void']);

            $hasPaidBefore = (int) $booking->paid_amount > 0;
            $newExpiresAt = $hasPaidBefore
                ? null
                : ((!$booking->expires_at || $booking->expires_at->lt(now()->addHours(12)))
                    ? now()->addHours(24)
                    : $booking->expires_at);
            $newStatus = $hasPaidBefore ? 'partially_paid' : 'pending_payment';

            $booking->update([
                'status' => $newStatus,
                'expires_at' => $newExpiresAt,
            ]);

            $audit->log(
                'booking.payment_rejected',
                $booking,
                ['status' => $oldStatus],
                [
                    'invoice_number' => $invoice->invoice_number,
                    'reason' => $reason,
                    'status' => $newStatus,
                ],
                auth()->user()
            );

            $txSummary = "Bukti transfer untuk {$invoice->invoice_number} ditolak. Alasan akan tampil di halaman pembayaran jamaah agar bisa diunggah ulang.";
        });

        $this->showRejectForm = false;
        $this->rejectReason = '';

        if ($txError) {
            $this->flashError = $txError;

            return;
        }

        $this->flashSuccess = $txSummary;
    }

    public function approveTravelDocument(int $documentId, AuditLogService $audit): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        if (!$this->selectedBookingId) {
            return;
        }

        $txError = null;
        $txSummary = null;

        DB::transaction(function () use ($audit, $documentId, &$txError, &$txSummary) {
            $booking = Booking::where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            $doc = BookingDocument::where('id', $documentId)
                ->where('booking_id', $booking->id)
                ->where('document_type', '!=', 'payment_proof')
                ->lockForUpdate()
                ->first();

            if (!$doc) {
                $txError = 'Dokumen keberangkatan tidak ditemukan pada booking ini.';

                return;
            }

            if ($doc->status === 'verified') {
                $txError = 'Dokumen ini sudah berstatus terverifikasi.';

                return;
            }

            $oldStatus = $doc->status;
            $doc->update([
                'status' => 'verified',
                'rejection_reason' => null,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            $audit->log(
                'booking.document_verified',
                $booking,
                ['document_id' => $doc->id, 'status' => $oldStatus],
                [
                    'document_id' => $doc->id,
                    'document_type' => $doc->document_type,
                    'original_name' => $doc->original_name,
                    'status' => 'verified',
                ],
                auth()->user()
            );

            $label = $this->documentTypeLabel($doc->document_type);
            $txSummary = "Dokumen {$label} ({$doc->original_name}) berhasil diverifikasi.";
        });

        if ($this->rejectDocId === $documentId) {
            $this->rejectDocId = null;
            $this->rejectDocReason = '';
            $this->resetValidation('rejectDocReason');
        }

        if ($txError) {
            $this->flashError = $txError;

            return;
        }

        $this->flashSuccess = $txSummary;
    }

    public function openRejectDocumentForm(int $documentId): void
    {
        $this->ensureAuthorized();

        if (!$this->selectedBookingId) {
            return;
        }

        $exists = BookingDocument::where('id', $documentId)
            ->where('booking_id', $this->selectedBookingId)
            ->where('document_type', '!=', 'payment_proof')
            ->exists();

        if (!$exists) {
            return;
        }

        if ($this->rejectDocId === $documentId) {
            $this->rejectDocId = null;
            $this->rejectDocReason = '';
        } else {
            $this->rejectDocId = $documentId;
            $this->rejectDocReason = '';
        }

        $this->resetValidation('rejectDocReason');
    }

    public function cancelRejectDocumentForm(): void
    {
        $this->rejectDocId = null;
        $this->rejectDocReason = '';
        $this->resetValidation('rejectDocReason');
    }

    public function rejectTravelDocument(AuditLogService $audit): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        if (!$this->selectedBookingId || !$this->rejectDocId) {
            return;
        }

        $validated = $this->validate([
            'rejectDocReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'rejectDocReason.required' => 'Alasan penolakan dokumen wajib diisi agar jamaah tahu apa yang harus diperbaiki.',
            'rejectDocReason.min' => 'Tuliskan alasan minimal 5 karakter.',
            'rejectDocReason.max' => 'Alasan maksimal 500 karakter.',
        ]);

        $reason = trim($validated['rejectDocReason']);
        $docId = $this->rejectDocId;
        $txError = null;
        $txSummary = null;

        DB::transaction(function () use ($audit, $docId, $reason, &$txError, &$txSummary) {
            $booking = Booking::where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            $doc = BookingDocument::where('id', $docId)
                ->where('booking_id', $booking->id)
                ->where('document_type', '!=', 'payment_proof')
                ->lockForUpdate()
                ->first();

            if (!$doc) {
                $txError = 'Dokumen keberangkatan tidak ditemukan pada booking ini.';

                return;
            }

            $oldStatus = $doc->status;
            $doc->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            $audit->log(
                'booking.document_rejected',
                $booking,
                ['document_id' => $doc->id, 'status' => $oldStatus],
                [
                    'document_id' => $doc->id,
                    'document_type' => $doc->document_type,
                    'original_name' => $doc->original_name,
                    'reason' => $reason,
                    'status' => 'rejected',
                ],
                auth()->user()
            );

            $label = $this->documentTypeLabel($doc->document_type);
            $txSummary = "Dokumen {$label} ditolak. Alasan akan ditampilkan di Portal Jamaah.";
        });

        $this->rejectDocId = null;
        $this->rejectDocReason = '';
        $this->resetValidation('rejectDocReason');

        if ($txError) {
            $this->flashError = $txError;

            return;
        }

        $this->flashSuccess = $txSummary;
    }

    public function generatePortalInvitation(AuditLogService $audit): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;
        $this->generatedInviteUrl = null;
        $this->generatedInviteBookingId = null;
        $this->generatedInviteMessage = '';
        $this->generatedInvitePhone = '';

        if (!$this->selectedBookingId) {
            return;
        }

        $validated = $this->validate([
            'inviteName' => ['required', 'string', 'max:140'],
            'inviteEmail' => ['required', 'email', 'max:150'],
        ], [
            'inviteName.required' => 'Nama lengkap jamaah wajib diisi.',
            'inviteEmail.required' => 'Email jamaah wajib diisi untuk membuat undangan Portal.',
            'inviteEmail.email' => 'Format email jamaah belum valid.',
        ]);

        $name = trim($validated['inviteName']);
        $email = Str::lower(trim($validated['inviteEmail']));
        $txError = null;
        $created = null;

        DB::transaction(function () use ($audit, $name, $email, &$txError, &$created) {
            $booking = Booking::with('lead')
                ->where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->user_id !== null) {
                $txError = 'Booking ini sudah terhubung dengan akun Portal Jamaah.';

                return;
            }

            if (!in_array($booking->status, ['partially_paid', 'paid', 'confirmed'], true)) {
                $txError = 'Undangan Portal Jamaah hanya bisa dibuat setelah pembayaran DP atau Pelunasan terverifikasi.';

                return;
            }

            $jamaahRole = Role::where('slug', 'jamaah')->where('is_active', true)->first();
            if (!$jamaahRole) {
                $txError = 'Role jamaah tidak ditemukan atau sedang nonaktif di sistem.';

                return;
            }

            $existingUser = User::with('role')->whereRaw('LOWER(email) = ?', [$email])->first();
            if ($existingUser) {
                if ($existingUser->role?->slug === 'jamaah') {
                    $txError = 'Email ini sudah terdaftar sebagai akun jamaah. Klik tombol "Hubungkan ke Akun Jamaah" di bawah.';
                } else {
                    $roleName = $existingUser->role?->name ?? $existingUser->role?->slug ?? 'staf';
                    $txError = "Email ini sudah dipakai akun {$roleName}. Gunakan email jamaah lain untuk Portal Jamaah.";
                }

                return;
            }

            // Sinkronkan email lead agar invite-accept otomatis menghubungkan booking ini
            if ($booking->lead && Str::lower((string) $booking->lead->email) !== $email) {
                $booking->lead->update(['email' => $email]);
            }

            // Cabut undangan lama yang masih pending agar hanya 1 link terakhir yang aktif
            UserInvitation::whereRaw('LOWER(email) = ?', [$email])
                ->where('role_id', $jamaahRole->id)
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $pair = UserInvitation::generateTokenPair();
            $expiresAt = now()->addDays(7);

            $invitation = UserInvitation::create([
                'email' => $email,
                'name' => $name,
                'role_id' => $jamaahRole->id,
                'invited_by' => auth()->id(),
                'token_hash' => $pair['hash'],
                'expires_at' => $expiresAt,
            ]);

            $inviteLocale = in_array($booking->lead?->preferred_locale, ['id', 'en', 'ar'], true)
                ? $booking->lead->preferred_locale
                : app()->getLocale();

            $url = route('invite.accept', [
                'locale' => $inviteLocale,
                'token' => $pair['plain'],
            ]);

            $audit->log(
                'invitation.created',
                $invitation,
                null,
                [
                    'booking_code' => $booking->booking_code,
                    'email' => $email,
                    'role' => 'jamaah',
                ],
                auth()->user()
            );

            $created = [
                'booking_id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'name' => $name,
                'email' => $email,
                'url' => $url,
                'phone' => $this->normalizeWaPhone($booking->lead?->phone),
                'expires' => $expiresAt->format('d M Y, H:i'),
            ];
        });

        if ($txError || !$created) {
            $this->flashError = $txError ?? 'Gagal membuat undangan Portal Jamaah.';

            return;
        }

        $brand = SiteSetting::where('key', 'brand_wordmark')->first()?->localizedValue(app()->getLocale()) ?: __('ui.brand_wordmark');

        $this->inviteName = $created['name'];
        $this->inviteEmail = $created['email'];
        $this->generatedInviteBookingId = $created['booking_id'];
        $this->generatedInviteUrl = $created['url'];
        $this->generatedInvitePhone = $created['phone'];
        $this->generatedInviteMessage = "Assalamu'alaikum {$created['name']},\n\nPembayaran untuk booking *{$created['booking_code']}* telah terverifikasi. Silakan aktivasi akun Portal Jamaah {$brand} Anda melalui tautan berikut untuk memantau tagihan dan mengunggah dokumen keberangkatan:\n\n{$created['url']}\n\nTautan berlaku hingga {$created['expires']} (hanya dapat dipakai 1 kali).";

        $this->flashSuccess = "Link undangan Portal Jamaah untuk {$created['email']} berhasil dibuat. Salin atau kirim sekarang karena tautan asli hanya ditampilkan sekali.";
    }

    public function revokePortalInvitation(int $invitationId, AuditLogService $audit): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        $revoked = DB::transaction(function () use ($audit, $invitationId) {
            $invitation = UserInvitation::where('id', $invitationId)
                ->whereHas('role', fn($q) => $q->where('slug', 'jamaah'))
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->lockForUpdate()
                ->first();

            if (!$invitation) {
                return null;
            }

            $invitation->forceFill(['revoked_at' => now()])->save();

            $audit->log(
                'invitation.revoked',
                $invitation,
                null,
                ['email' => $invitation->email],
                auth()->user()
            );

            return $invitation;
        });

        if (!$revoked) {
            $this->flashError = 'Undangan tidak ditemukan atau sudah dipakai/dicabut sebelumnya.';

            return;
        }

        if ($this->generatedInviteBookingId === $this->selectedBookingId) {
            $this->generatedInviteUrl = null;
            $this->generatedInviteBookingId = null;
            $this->generatedInviteMessage = '';
        }

        $this->flashSuccess = "Undangan untuk {$revoked->email} berhasil dicabut.";
    }

    public function linkExistingJamaah(AuditLogService $audit): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        if (!$this->selectedBookingId) {
            return;
        }

        $validated = $this->validate([
            'inviteEmail' => ['required', 'email', 'max:150'],
        ], [
            'inviteEmail.required' => 'Email akun jamaah wajib diisi.',
            'inviteEmail.email' => 'Format email belum valid.',
        ]);

        $email = Str::lower(trim($validated['inviteEmail']));
        $txError = null;
        $txSummary = null;

        DB::transaction(function () use ($audit, $email, &$txError, &$txSummary) {
            $booking = Booking::with('lead')
                ->where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->user_id !== null) {
                $txError = 'Booking ini sudah terhubung dengan akun jamaah.';

                return;
            }

            if (!in_array($booking->status, ['partially_paid', 'paid', 'confirmed'], true)) {
                $txError = 'Booking baru bisa dihubungkan ke Portal setelah pembayaran DP atau Pelunasan terverifikasi.';

                return;
            }

            $existingUser = User::with('role')->whereRaw('LOWER(email) = ?', [$email])->first();
            if (!$existingUser || $existingUser->role?->slug !== 'jamaah') {
                $txError = 'Akun jamaah dengan email tersebut tidak ditemukan.';

                return;
            }

            if (!$existingUser->is_active) {
                $txError = 'Akun jamaah dengan email tersebut sedang nonaktif. Aktifkan akun terlebih dahulu sebelum menghubungkan booking.';

                return;
            }

            $booking->update(['user_id' => $existingUser->id]);

            if ($booking->lead && empty($booking->lead->email)) {
                $booking->lead->update(['email' => $email]);
            }

            // Cabut undangan pending jika sebelumnya sempat dibuat untuk email ini
            UserInvitation::whereRaw('LOWER(email) = ?', [$email])
                ->where('role_id', $existingUser->role_id)
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $audit->log(
                'booking.user_linked',
                $booking,
                ['user_id' => null],
                ['user_id' => $existingUser->id, 'email' => $email],
                auth()->user()
            );

            $txSummary = "Booking {$booking->booking_code} berhasil dihubungkan ke akun jamaah {$existingUser->name} ({$email}).";
        });

        if ($txError) {
            $this->flashError = $txError;

            return;
        }

        $this->generatedInviteUrl = null;
        $this->generatedInviteBookingId = null;
        $this->generatedInviteMessage = '';
        $this->flashSuccess = $txSummary;
    }

    public function cancelUnpaidBooking(AuditLogService $audit): void
    {
        $this->ensureAuthorized();
        $this->flashSuccess = null;
        $this->flashError = null;

        if (!$this->selectedBookingId) {
            return;
        }

        $txError = null;
        $txSummary = null;

        DB::transaction(function () use ($audit, &$txError, &$txSummary) {
            $booking = Booking::where('id', $this->selectedBookingId)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $booking->paid_amount > 0) {
                $txError = 'Booking yang sudah memiliki pembayaran terverifikasi tidak dapat dibatalkan lewat aksi ini.';

                return;
            }

            if (in_array($booking->status, ['cancelled', 'expired'], true)) {
                $txError = 'Booking ini sudah dibatalkan atau kedaluwarsa sebelumnya.';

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

            $oldStatus = $booking->status;
            $booking->invoices()
                ->where('status', 'unpaid')
                ->update(['status' => 'void']);

            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            $audit->log(
                'booking.cancelled',
                $booking,
                ['status' => $oldStatus],
                ['status' => 'cancelled'],
                auth()->user()
            );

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
            'paid' => 'Terbayar',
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

    private function documentTypeLabel(string $type): string
    {
        return match ($type) {
            'ktp' => 'KTP',
            'passport' => 'Paspor',
            'kk' => 'Kartu Keluarga (KK)',
            'vaccine_meningitis' => 'Buku Kuning / Vaksin Meningitis',
            'photo' => 'Pas Foto',
            'visa' => 'Visa',
            'flight_ticket' => 'Tiket Pesawat',
            'other' => 'Dokumen Lainnya',
            default => strtoupper(str_replace('_', ' ', $type)),
        };
    }

    private function documentStatusLabel(string $status): string
    {
        return match ($status) {
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default => 'Menunggu Cek',
        };
    }

    private function documentStatusVariant(string $status): string
    {
        return match ($status) {
            'verified' => 'ink',
            'pending' => 'warm',
            default => 'muted',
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
            'pending_docs' => Booking::whereHas('documents', fn($q) => $q
                ->where('document_type', '!=', 'payment_proof')
                ->where('status', 'pending'))->count(),
            'pending_payment' => Booking::where('status', 'pending_payment')->count(),
            'partially_paid' => Booking::where('status', 'partially_paid')->count(),
            'paid' => Booking::where('status', 'paid')->count(),
            'cancelled' => Booking::whereIn('status', ['cancelled', 'expired'])->count(),
        ];

        $totalCollected = (int) Booking::sum('paid_amount');

        $bookingsQuery = Booking::with(['user', 'package.translations', 'departure', 'lead', 'invoices'])
            ->withCount([
                'documents as pending_travel_docs_count' => fn($q) => $q
                    ->where('document_type', '!=', 'payment_proof')
                    ->where('status', 'pending'),
            ])
            ->latest('id');

        if ($this->statusFilter === 'cancelled') {
            $bookingsQuery->whereIn('status', ['cancelled', 'expired']);
        } elseif ($this->statusFilter === 'pending_docs') {
            $bookingsQuery->whereHas('documents', fn($q) => $q
                ->where('document_type', '!=', 'payment_proof')
                ->where('status', 'pending'));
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
        $travelDocuments = collect();
        $latestInvitation = null;
        $existingUserForEmail = null;

        if ($this->selectedBookingId) {
            $selectedBooking = Booking::with([
                'user.role',
                'package.translations',
                'departure',
                'lead',
                'invoices' => fn($q) => $q->latest('id'),
                'documents' => fn($q) => $q->latest('id'),
                'documents.verifier',
            ])->find($this->selectedBookingId);

            if ($selectedBooking) {
                $pendingInvoice = $selectedBooking->invoices->firstWhere('status', 'pending');
                if ($pendingInvoice) {
                    $pendingMeta = $this->parseGatewayRef($pendingInvoice->gateway_reference);
                    $pendingProof = $this->findLinkedProof($selectedBooking, $pendingInvoice);
                }

                $travelDocuments = $selectedBooking->documents
                    ->where('document_type', '!=', 'payment_proof')
                    ->values();

                $lookupEmail = Str::lower(trim($this->inviteEmail ?: ($selectedBooking->lead?->email ?? '')));
                if ($lookupEmail !== '' && filter_var($lookupEmail, FILTER_VALIDATE_EMAIL)) {
                    $existingUserForEmail = User::with('role')
                        ->whereRaw('LOWER(email) = ?', [$lookupEmail])
                        ->first();

                    $jamaahRole = Role::where('slug', 'jamaah')->first();
                    if ($jamaahRole) {
                        $latestInvitation = UserInvitation::with('role')
                            ->whereRaw('LOWER(email) = ?', [$lookupEmail])
                            ->where('role_id', $jamaahRole->id)
                            ->latest('id')
                            ->first();
                    }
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
            'travelDocuments' => $travelDocuments,
            'latestInvitation' => $latestInvitation,
            'existingUserForEmail' => $existingUserForEmail,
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
                Periksa mutasi transfer manual dari penyimpanan privat, setujui DP/Pelunasan, verifikasi dokumen
                keberangkatan, lalu kirim undangan Portal Jamaah.
            </p>
        </div>

        <div class="w-full sm:w-72">
            <input type="search" wire:model.live.debounce.300ms="search"
                placeholder="Cari kode booking, nama, HP, invoice..."
                class="w-full rounded-lg border border-hairline-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none">
        </div>
    </div>

    @if ($flashSuccess && !$selectedBooking)
        <div class="rounded-xl border border-warm/40 bg-surface px-4 py-3 text-sm font-medium text-ink">
            {{ $flashSuccess }}
        </div>
    @endif

    @if ($flashError && !$selectedBooking)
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
            <p class="mt-2 font-mono text-2xl font-medium text-warm">
                {{ number_format($counts['pending_verification']) }}
            </p>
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
                'pending_docs' => 'Dokumen Perlu Cek',
                'pending_payment' => 'Menunggu Bayar',
                'partially_paid' => 'DP Terbayar',
                'paid' => 'Lunas',
                'cancelled' => 'Batal / Kedaluwarsa',
            ];
        @endphp
        @foreach ($tabs as $key => $label)
            <button type="button" wire:click="setStatusFilter('{{ $key }}')"
                class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-xs font-medium transition-colors {{ $statusFilter === $key ? 'border-primary bg-primary text-primary-ink' : 'border-hairline bg-surface text-ink-muted hover:border-hairline-strong hover:text-ink' }}">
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
                <thead
                    class="border-b border-hairline bg-surface-alt/50 text-[10px] uppercase tracking-[0.14em] text-ink-soft">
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
                            $rowPendingDocs = (int) ($row->pending_travel_docs_count ?? 0);
                            $rowRemaining = max(0, (int) $row->total_amount - (int) $row->paid_amount);
                            $actionLabel = $rowPendingInv ? 'Verifikasi' : ($rowPendingDocs > 0 ? 'Cek Dokumen' : 'Detail');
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
                                <p class="mt-0.5 font-mono text-[11px] text-ink-muted" dir="ltr">
                                    {{ $row->lead?->phone ?? '—' }}
                                </p>
                                @if ($row->user_id)
                                    <p class="mt-0.5 text-[10px] font-medium text-warm">Portal aktif</p>
                                @endif
                            </td>

                            <td class="px-5 py-4 align-top">
                                <p class="font-medium text-ink">{{ $rowPkgName }}</p>
                                <p class="mt-0.5 text-[11px] text-ink-muted" dir="ltr">
                                    {{ $row->departure?->departure_date?->format('d M Y') ?? '—' }} ·
                                    {{ ucfirst($row->room_type) }} · {{ $row->pax_count }} pax
                                </p>
                            </td>

                            <td class="px-5 py-4 align-top">
                                <p class="font-mono text-ink" dir="ltr">
                                    Rp {{ number_format((int) $row->paid_amount, 0, ',', '.') }}
                                    <span class="text-ink-soft">/
                                        {{ number_format((int) $row->total_amount, 0, ',', '.') }}</span>
                                </p>
                                @if ($rowPendingInv)
                                    <p class="mt-0.5 text-[11px] font-medium text-warm" dir="ltr">
                                        Cek {{ $this->typeLabel($rowPendingInv->type) }}: Rp
                                        {{ number_format((int) $rowPendingInv->amount, 0, ',', '.') }}
                                    </p>
                                @elseif ($rowRemaining > 0 && !in_array($row->status, ['cancelled', 'expired'], true))
                                    <p class="mt-0.5 text-[11px] text-ink-soft" dir="ltr">
                                        Sisa: Rp {{ number_format($rowRemaining, 0, ',', '.') }}
                                    </p>
                                @endif
                            </td>

                            <td class="px-5 py-4 align-top">
                                <div class="flex flex-col items-start gap-1">
                                    <x-ui.badge variant="{{ $this->statusBadgeVariant($row->status) }}">
                                        {{ $this->statusLabel($row->status) }}
                                    </x-ui.badge>
                                    @if ($rowPendingDocs > 0)
                                        <span class="text-[10px] font-medium text-warm">
                                            {{ $rowPendingDocs }} dok. perlu cek
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="px-5 py-4 text-end align-top">
                                <x-ui.button type="button" variant="{{ $rowPendingInv ? 'primary' : 'outline' }}" size="sm"
                                    wire:click="openBooking({{ $row->id }})">
                                    {{ $actionLabel }}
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
            $canInvite = in_array($selectedBooking->status, ['partially_paid', 'paid', 'confirmed'], true);
            $canCancel = (int) $selectedBooking->paid_amount === 0
                && !$pendingInvoice
                && !in_array($selectedBooking->status, ['cancelled', 'expired'], true);
            $isPreviewableImage = $pendingProof && in_array($pendingProof->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true);
            $isPreviewablePdf = $pendingProof && $pendingProof->mime_type === 'application/pdf';
            $hasFreshInviteLink = $generatedInviteUrl && $generatedInviteBookingId === $selectedBooking->id;
            $pendingTravelDocsCount = $travelDocuments->where('status', 'pending')->count();
            $verifiedTravelDocsCount = $travelDocuments->where('status', 'verified')->count();
        @endphp

        <div x-data="{
                closing: false,
                close() {
                    if (this.closing) return;
                    this.closing = true;
                    setTimeout(() => $wire.closeBooking(), 160);
                }
            }" :class="closing ? 'rihlah-backdrop-out' : 'rihlah-backdrop-in'" @click.self="close()"
            @keydown.escape.window="close()" wire:key="modal-bk-{{ $selectedBooking->id }}"
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto overscroll-contain bg-black/65 p-4 sm:p-8">
            <div :class="closing ? 'rihlah-modal-out' : 'rihlah-modal-in'"
                class="relative my-auto w-full max-w-4xl rounded-2xl border border-hairline bg-canvas shadow-2xl"
                @click.stop>
                {{-- Modal Header --}}
                <div
                    class="flex flex-wrap items-start justify-between gap-4 rounded-t-2xl border-b border-hairline bg-surface px-6 py-5">
                    <div class="space-y-1 text-start">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="font-mono text-sm font-medium text-ink"
                                dir="ltr">{{ $selectedBooking->booking_code }}</span>
                            <x-ui.badge variant="{{ $this->statusBadgeVariant($selectedBooking->status) }}">
                                {{ $this->statusLabel($selectedBooking->status) }}
                            </x-ui.badge>
                            @if ($pendingTravelDocsCount > 0)
                                <x-ui.badge variant="warm">{{ $pendingTravelDocsCount }} Dok. Pending</x-ui.badge>
                            @endif
                        </div>
                        <p class="text-xs text-ink-muted">
                            {{ $selPkgName }} · {{ $selDep?->departure_date?->format('d M Y') ?? '—' }} ·
                            {{ ucfirst($selectedBooking->room_type) }} · {{ $selectedBooking->pax_count }} jamaah
                        </p>
                    </div>

                    <button type="button" wire:click="closeBooking"
                        class="inline-flex size-8 items-center justify-center rounded-lg border border-hairline text-ink-muted transition-colors hover:border-hairline-strong hover:text-ink"
                        aria-label="Tutup">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" />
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
                        <div
                            class="rounded-xl border border-red-700/30 bg-red-500/10 px-4 py-3 text-sm text-red-700 dark:text-red-400">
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
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Ringkasan Biaya
                                &amp; Kuota</p>
                            <div class="flex justify-between gap-2">
                                <span class="text-ink-soft">Rincian</span>
                                <span class="text-end text-ink-muted">
                                    {{ ucfirst($selectedBooking->room_type) }} ·
                                    <span class="font-mono text-ink" dir="ltr">{{ $selectedBooking->pax_count }} × Rp
                                        {{ number_format((int) $selectedBooking->unit_price, 0, ',', '.') }}</span>
                                </span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-ink-soft">Total Tagihan</span>
                                <span class="font-mono font-medium text-ink" dir="ltr">Rp
                                    {{ number_format((int) $selectedBooking->total_amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between gap-2">
                                <span class="text-ink-soft">Sudah Terverifikasi</span>
                                <span class="font-mono text-ink" dir="ltr">
                                    {{ (int) $selectedBooking->paid_amount > 0 ? '− ' : '' }}Rp
                                    {{ number_format((int) $selectedBooking->paid_amount, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex justify-between gap-2 border-t border-hairline pt-2">
                                <span class="font-medium text-ink">Sisa Tagihan</span>
                                <span class="font-mono font-medium {{ $selRemaining > 0 ? 'text-warm' : 'text-ink' }}"
                                    dir="ltr">Rp {{ number_format($selRemaining, 0, ',', '.') }}</span>
                            </div>
                            @if ($selDep)
                                <div
                                    class="flex justify-between gap-2 border-t border-hairline pt-2 text-[11px] text-ink-muted">
                                    <span>Kuota Jadwal ({{ $selDep->departure_code }})</span>
                                    <span class="font-mono" dir="ltr">
                                        Terjual {{ $selDep->quota_sold }} · Hold {{ $selDep->quota_reserved }} /
                                        {{ $selDep->quota_total }}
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
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-warm">Menunggu
                                        Verifikasi Admin</p>
                                    <h3 class="mt-1 text-base font-semibold text-ink">
                                        {{ $this->typeLabel($pendingInvoice->type) }} —
                                        <span class="font-mono" dir="ltr">Rp
                                            {{ number_format((int) $pendingInvoice->amount, 0, ',', '.') }}</span>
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

                            @if ($pendingProof)
                                @php
                                    $proofViewUrl = route('admin.bookings.proof', ['locale' => $locale, 'document' => $pendingProof->id]);
                                    $proofDownloadUrl = route('admin.bookings.proof', ['locale' => $locale, 'document' => $pendingProof->id, 'download' => 1]);
                                @endphp
                                <div class="space-y-3 rounded-xl border border-hairline bg-canvas p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="min-w-0">
                                            <p class="truncate font-mono text-[11px] text-ink" dir="ltr">
                                                {{ $pendingProof->original_name }}
                                            </p>
                                            <p class="text-[10px] text-ink-soft" dir="ltr">
                                                {{ number_format($pendingProof->file_size / 1024, 1) }} KB · SHA-256:
                                                {{ substr((string) $pendingProof->checksum_sha256, 0, 12) }}…
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ $proofViewUrl }}" target="_blank" rel="noopener noreferrer"
                                                class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 text-[11px] font-medium text-ink hover:bg-surface-alt">
                                                Buka Tab Baru
                                            </a>
                                            <a href="{{ $proofDownloadUrl }}"
                                                class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 text-[11px] font-medium text-ink hover:bg-surface-alt">
                                                Unduh
                                            </a>
                                        </div>
                                    </div>

                                    @if ($isPreviewableImage)
                                        <div class="overflow-hidden rounded-lg border border-hairline bg-surface">
                                            <img src="{{ $proofViewUrl }}" alt="Bukti transfer {{ $pendingInvoice->invoice_number }}"
                                                class="mx-auto max-h-96 w-auto object-contain">
                                        </div>
                                    @elseif ($isPreviewablePdf)
                                        <div class="rounded-lg border border-hairline bg-surface p-3 text-xs text-ink-muted">
                                            File berupa dokumen PDF. Klik <strong>Buka Tab Baru</strong> atau <strong>Unduh</strong>
                                            untuk memeriksa detail mutasi.
                                        </div>
                                    @endif
                                </div>
                            @else
                                <p
                                    class="rounded-lg border border-red-700/30 bg-red-500/10 px-3.5 py-2.5 text-xs text-red-700 dark:text-red-400">
                                    Metadata bukti transfer tidak ditemukan pada booking ini.
                                </p>
                            @endif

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
                                        Pastikan dana sebesar <strong class="font-mono">Rp
                                            {{ number_format((int) $pendingInvoice->amount, 0, ',', '.') }}</strong> sudah
                                        benar-benar masuk ke rekening perusahaan.
                                        Status booking akan naik menjadi
                                        <strong>{{ $selWillFullyPay ? 'Lunas' : 'DP Terbayar' }}</strong>@if ($selIsFirstPayment)
                                            dan <strong>{{ $selectedBooking->pax_count }} kursi</strong> akan dipindahkan dari Hold ke
                                        Terjual @endif.
                                    </p>
                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.button type="button" size="sm" wire:click="approvePendingInvoice"
                                            wire:loading.attr="disabled">
                                            <span wire:loading.remove wire:target="approvePendingInvoice">Ya, Konfirmasi &amp;
                                                Setujui</span>
                                            <span wire:loading wire:target="approvePendingInvoice">Memproses...</span>
                                        </x-ui.button>
                                        <x-ui.button type="button" variant="outline" size="sm" wire:click="toggleApproveConfirm">
                                            Batal
                                        </x-ui.button>
                                    </div>
                                </div>
                            @endif

                            @if ($showRejectForm)
                                <form wire:submit="rejectPendingInvoice"
                                    class="space-y-3 rounded-xl border border-red-700/30 bg-red-500/5 p-4 text-xs">
                                    <div>
                                        <label class="mb-1.5 block font-medium text-ink">Alasan Penolakan (ditampilkan ke jamaah)
                                            *</label>
                                        <textarea rows="2" wire:model="rejectReason"
                                            placeholder="Mis. Nominal transfer kurang Rp 50.000 / foto bukti terpotong / dana belum masuk mutasi."
                                            class="w-full rounded-lg border border-hairline-strong bg-surface px-3 py-2 text-xs text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"></textarea>
                                        @error('rejectReason')
                                        <p class="mt-1 text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="submit" wire:loading.attr="disabled"
                                            class="inline-flex items-center justify-center rounded-lg bg-red-700 px-3.5 py-2 text-xs font-medium text-white transition-opacity hover:opacity-90 disabled:opacity-60">
                                            <span wire:loading.remove wire:target="rejectPendingInvoice">Konfirmasi Tolak
                                                Bukti</span>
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

                    {{-- Manifest Data Jamaah --}}
                    @if ($selectedBookingId)
                        <livewire:booking-manifest :booking-id="$selectedBookingId" :is-admin="true" :key="'admin-manifest-' . $selectedBookingId" />
                    @endif

                    {{-- Verifikasi Dokumen Keberangkatan --}}
                    <div
                        class="space-y-4 rounded-2xl border {{ $pendingTravelDocsCount > 0 ? 'border-warm/45' : 'border-hairline' }} bg-surface p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-ink-soft">Berkas Jamaah
                                </p>
                                <h3 class="mt-1 text-base font-semibold text-ink">Dokumen Keberangkatan</h3>
                            </div>

                            @if ($travelDocuments->isEmpty())
                                <x-ui.badge variant="muted">Belum Ada</x-ui.badge>
                            @elseif ($pendingTravelDocsCount > 0)
                                <x-ui.badge variant="warm">{{ $pendingTravelDocsCount }} Perlu Cek</x-ui.badge>
                            @else
                                <x-ui.badge variant="ink">{{ $verifiedTravelDocsCount }}/{{ $travelDocuments->count() }}
                                    Terverifikasi</x-ui.badge>
                            @endif
                        </div>

                        @if ($travelDocuments->isEmpty())
                            <p class="text-xs leading-relaxed text-ink-muted">
                                Jamaah belum mengunggah dokumen keberangkatan (KTP, Paspor, KK, Vaksin Meningitis, atau Pas
                                Foto) melalui Portal Jamaah.
                            </p>
                        @else
                            <div class="space-y-3">
                                @foreach ($travelDocuments as $doc)
                                    @php
                                        $docViewUrl = route('admin.bookings.document', ['locale' => $locale, 'document' => $doc->id]);
                                        $docDownloadUrl = route('admin.bookings.document', ['locale' => $locale, 'document' => $doc->id, 'download' => 1]);
                                        $isDocImage = in_array($doc->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true);
                                        $isRejectOpen = $rejectDocId === $doc->id;
                                    @endphp
                                    <div wire:key="tdoc-{{ $doc->id }}" x-data="{ showPreview: false }"
                                        class="space-y-3 rounded-xl border border-hairline bg-canvas p-4 text-xs">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="min-w-0 space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <p class="font-semibold text-ink">
                                                        {{ $this->documentTypeLabel($doc->document_type) }}
                                                    </p>
                                                    <x-ui.badge variant="{{ $this->documentStatusVariant($doc->status) }}">
                                                        {{ $this->documentStatusLabel($doc->status) }}
                                                    </x-ui.badge>
                                                </div>
                                                <p class="truncate font-mono text-[11px] text-ink-muted" dir="ltr">
                                                    {{ $doc->original_name }}
                                                </p>
                                                <p class="text-[10px] text-ink-soft" dir="ltr">
                                                    {{ number_format($doc->file_size / 1024, 1) }} KB · Unggah
                                                    {{ $doc->created_at?->format('d M Y, H:i') }} · SHA-256:
                                                    {{ substr((string) $doc->checksum_sha256, 0, 12) }}…
                                                </p>
                                                @if ($doc->status === 'verified' && $doc->verified_at)
                                                    <p class="text-[10px] text-ink-muted">
                                                        Diverifikasi {{ $doc->verified_at->format('d M Y, H:i') }}@if ($doc->verifier)
                                                        oleh {{ $doc->verifier->name }}@endif
                                                    </p>
                                                @endif
                                                @if ($doc->status === 'rejected' && $doc->rejection_reason)
                                                    <p class="text-[11px] font-medium text-red-700 dark:text-red-400">
                                                        Alasan penolakan: {{ $doc->rejection_reason }}
                                                    </p>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($isDocImage)
                                                    <button type="button" @click="showPreview = !showPreview"
                                                        class="rounded-lg border border-hairline-strong bg-surface px-2.5 py-1 text-[11px] font-medium text-ink hover:bg-surface-alt">
                                                        <span x-show="!showPreview">Pratinjau</span>
                                                        <span x-show="showPreview" x-cloak>Tutup</span>
                                                    </button>
                                                @endif
                                                <a href="{{ $docViewUrl }}" target="_blank" rel="noopener noreferrer"
                                                    class="rounded-lg border border-hairline-strong bg-surface px-2.5 py-1 text-[11px] font-medium text-ink hover:bg-surface-alt">
                                                    Buka
                                                </a>
                                                <a href="{{ $docDownloadUrl }}"
                                                    class="rounded-lg border border-hairline-strong bg-surface px-2.5 py-1 text-[11px] font-medium text-ink hover:bg-surface-alt">
                                                    Unduh
                                                </a>
                                            </div>
                                        </div>

                                        @if ($isDocImage)
                                            <template x-if="showPreview">
                                                <div class="overflow-hidden rounded-lg border border-hairline bg-surface p-2">
                                                    <img src="{{ $docViewUrl }}"
                                                        alt="{{ $this->documentTypeLabel($doc->document_type) }} — {{ $doc->original_name }}"
                                                        class="mx-auto max-h-80 w-auto rounded object-contain">
                                                </div>
                                            </template>
                                        @endif

                                        <div class="flex flex-wrap items-center gap-2 border-t border-hairline pt-3">
                                            @if ($doc->status !== 'verified')
                                                <x-ui.button type="button" size="sm" wire:click="approveTravelDocument({{ $doc->id }})"
                                                    wire:loading.attr="disabled" wire:target="approveTravelDocument({{ $doc->id }})">
                                                    <span wire:loading.remove
                                                        wire:target="approveTravelDocument({{ $doc->id }})">Verifikasi Dokumen</span>
                                                    <span wire:loading
                                                        wire:target="approveTravelDocument({{ $doc->id }})">Menyimpan...</span>
                                                </x-ui.button>
                                            @endif

                                            <x-ui.button type="button" variant="outline" size="sm"
                                                wire:click="openRejectDocumentForm({{ $doc->id }})">
                                                {{ $isRejectOpen ? 'Tutup Form Tolak' : 'Tolak' }}
                                            </x-ui.button>
                                        </div>

                                        @if ($isRejectOpen)
                                            <form wire:submit="rejectTravelDocument"
                                                class="space-y-3 rounded-xl border border-red-700/30 bg-red-500/5 p-3.5 text-xs">
                                                <div>
                                                    <label class="mb-1.5 block font-medium text-ink">Alasan Penolakan Dokumen (tampil di
                                                        Portal Jamaah) *</label>
                                                    <textarea rows="2" wire:model="rejectDocReason"
                                                        placeholder="Mis. Foto paspor blur / masa berlaku kurang dari 6 bulan / sudut KTP terpotong."
                                                        class="w-full rounded-lg border border-hairline-strong bg-surface px-3 py-2 text-xs text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"></textarea>
                                                    @error('rejectDocReason')
                                                    <p class="mt-1 text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    <button type="submit" wire:loading.attr="disabled"
                                                        wire:target="rejectTravelDocument"
                                                        class="inline-flex items-center justify-center rounded-lg bg-red-700 px-3.5 py-2 text-xs font-medium text-white transition-opacity hover:opacity-90 disabled:opacity-60">
                                                        <span wire:loading.remove wire:target="rejectTravelDocument">Konfirmasi Tolak
                                                            Dokumen</span>
                                                        <span wire:loading wire:target="rejectTravelDocument">Menyimpan...</span>
                                                    </button>
                                                    <x-ui.button type="button" variant="outline" size="sm"
                                                        wire:click="cancelRejectDocumentForm">
                                                        Batal
                                                    </x-ui.button>
                                                </div>
                                            </form>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Undangan Portal Jamaah --}}
                    <div class="space-y-4 rounded-2xl border border-hairline bg-surface p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-ink-soft">Akses Jamaah
                                </p>
                                <h3 class="mt-1 text-base font-semibold text-ink">Undangan Portal Jamaah</h3>
                            </div>
                            @if ($selectedBooking->user)
                                <x-ui.badge variant="ink">Terhubung</x-ui.badge>
                            @elseif ($canInvite)
                                <x-ui.badge variant="warm">Siap Diundang</x-ui.badge>
                            @else
                                <x-ui.badge variant="muted">Belum Aktif</x-ui.badge>
                            @endif
                        </div>

                        @if ($selectedBooking->user)
                            <div class="rounded-xl border border-hairline bg-canvas p-4 text-xs">
                                <p class="font-medium text-ink">{{ $selectedBooking->user->name }}</p>
                                <p class="mt-0.5 font-mono text-ink-muted" dir="ltr">{{ $selectedBooking->user->email }}</p>
                                <p class="mt-2 text-[11px] text-ink-soft">
                                    Booking ini sudah aktif di Portal Jamaah. Jamaah bisa memantau status pembayaran dan
                                    mengunggah dokumen keberangkatan.
                                </p>
                            </div>
                        @elseif (!$canInvite)
                            <p class="text-xs leading-relaxed text-ink-muted">
                                Undangan Portal Jamaah dapat dibuat setelah pembayaran DP atau Pelunasan diverifikasi oleh
                                admin/sales.
                            </p>
                        @else
                            <p class="text-xs leading-relaxed text-ink-muted">
                                Buat tautan aktivasi sekali pakai (berlaku 7 hari) agar jamaah bisa membuat password, melihat
                                tagihan, dan mengunggah dokumen keberangkatan di <span class="font-mono">/portal</span>.
                            </p>

                            {{-- Form Nama & Email Undangan --}}
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-ink">Nama Jamaah *</label>
                                    <input type="text" wire:model="inviteName" placeholder="Nama lengkap pemesan"
                                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                                    @error('inviteName')
                                    <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="mb-1.5 block text-xs font-medium text-ink">Email Undangan *</label>
                                    <input type="email" dir="ltr" wire:model.live.debounce.400ms="inviteEmail"
                                        placeholder="jamaah@email.com"
                                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                                    @error('inviteEmail')
                                    <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            {{-- Deteksi akun existing --}}
                            @if ($existingUserForEmail)
                                @if ($existingUserForEmail->role?->slug === 'jamaah')
                                    @if ($existingUserForEmail->is_active)
                                        <div
                                            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-warm/40 bg-canvas p-3.5 text-xs">
                                            <div>
                                                <p class="font-medium text-ink">Akun jamaah sudah terdaftar</p>
                                                <p class="mt-0.5 text-ink-muted">
                                                    {{ $existingUserForEmail->name }} (<span class="font-mono"
                                                        dir="ltr">{{ $existingUserForEmail->email }}</span>)
                                                </p>
                                            </div>
                                            <x-ui.button type="button" size="sm" wire:click="linkExistingJamaah">
                                                Hubungkan ke Akun Jamaah
                                            </x-ui.button>
                                        </div>
                                    @else
                                        <div
                                            class="rounded-xl border border-red-700/30 bg-red-500/10 px-4 py-3 text-xs text-red-700 dark:text-red-400">
                                            Akun jamaah <strong>{{ $existingUserForEmail->name }}</strong> (<span class="font-mono"
                                                dir="ltr">{{ $existingUserForEmail->email }}</span>) sedang nonaktif. Aktifkan akun terlebih
                                            dahulu sebelum menghubungkan booking ini.
                                        </div>
                                    @endif
                                @else
                                    <div
                                        class="rounded-xl border border-red-700/30 bg-red-500/10 px-4 py-3 text-xs text-red-700 dark:text-red-400">
                                        Email ini sudah terdaftar sebagai akun staf
                                        (<strong>{{ $existingUserForEmail->role?->name ?? $existingUserForEmail->role?->slug }}</strong>).
                                        Gunakan email jamaah lain untuk mengundang ke Portal.
                                    </div>
                                @endif
                            @else
                                {{-- Status undangan sebelumnya (jika ada) --}}
                                @if ($latestInvitation)
                                    @php
                                        $invStatus = $latestInvitation->accepted_at
                                            ? ['Sudah Diterima', 'ink']
                                            : ($latestInvitation->revoked_at
                                                ? ['Dicabut', 'muted']
                                                : ($latestInvitation->expires_at->isPast()
                                                    ? ['Kedaluwarsa', 'muted']
                                                    : ['Menunggu Aktivasi', 'warm']));
                                    @endphp
                                    <div
                                        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-hairline bg-canvas p-3.5 text-xs">
                                        <div class="space-y-0.5">
                                            <div class="flex items-center gap-2">
                                                <x-ui.badge variant="{{ $invStatus[1] }}">{{ $invStatus[0] }}</x-ui.badge>
                                                <span class="font-mono text-ink-muted" dir="ltr">{{ $latestInvitation->email }}</span>
                                            </div>
                                            <p class="text-[11px] text-ink-soft" dir="ltr">
                                                Berlaku s/d: {{ $latestInvitation->expires_at?->format('d M Y, H:i') }}
                                            </p>
                                        </div>
                                        @if (!$latestInvitation->accepted_at && !$latestInvitation->revoked_at)
                                            <button type="button" wire:click="revokePortalInvitation({{ $latestInvitation->id }})"
                                                class="text-[11px] font-medium text-red-700 underline-offset-2 hover:underline dark:text-red-400">
                                                Cabut Undangan
                                            </button>
                                        @endif
                                    </div>
                                @endif

                                <div class="flex flex-wrap items-center gap-2.5">
                                    <x-ui.button type="button" size="sm" wire:click="generatePortalInvitation"
                                        wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="generatePortalInvitation">
                                            {{ $latestInvitation && !$latestInvitation->accepted_at ? 'Buat Ulang Link Undangan' : 'Buat Link Undangan Portal' }}
                                        </span>
                                        <span wire:loading wire:target="generatePortalInvitation">Membuat Link...</span>
                                    </x-ui.button>
                                </div>
                            @endif

                            {{-- Link Undangan Sekali Tampil (aman di HTTP lokal) --}}
                            @if ($hasFreshInviteLink)
                                <div class="space-y-3 rounded-xl border border-warm/45 bg-canvas p-4 text-xs" x-data="{
                                                                                                                            copiedKey: null,
                                                                                                                            copyFailedKey: null,
                                                                                                                            async copyText(val, key) {
                                                                                                                                let ok = false;
                                                                                                                                if (navigator.clipboard && window.isSecureContext) {
                                                                                                                                    try {
                                                                                                                                        await navigator.clipboard.writeText(val);
                                                                                                                                        ok = true;
                                                                                                                                    } catch (e) {
                                                                                                                                        ok = false;
                                                                                                                                    }
                                                                                                                                }
                                                                                                                                if (!ok) {
                                                                                                                                    try {
                                                                                                                                        const ta = document.createElement('textarea');
                                                                                                                                        ta.value = val;
                                                                                                                                        ta.setAttribute('readonly', '');
                                                                                                                                        ta.style.position = 'fixed';
                                                                                                                                        ta.style.left = '-9999px';
                                                                                                                                        ta.style.opacity = '0';
                                                                                                                                        document.body.appendChild(ta);
                                                                                                                                        ta.select();
                                                                                                                                        ta.setSelectionRange(0, val.length);
                                                                                                                                        ok = document.execCommand('copy');
                                                                                                                                        document.body.removeChild(ta);
                                                                                                                                    } catch (e) {
                                                                                                                                        ok = false;
                                                                                                                                    }
                                                                                                                                }
                                                                                                                                const self = this;
                                                                                                                                if (ok) {
                                                                                                                                    self.copiedKey = key;
                                                                                                                                    self.copyFailedKey = null;
                                                                                                                                    setTimeout(function () { if (self.copiedKey === key) self.copiedKey = null; }, 1800);
                                                                                                                                } else {
                                                                                                                                    self.copyFailedKey = key;
                                                                                                                                    setTimeout(function () { if (self.copyFailedKey === key) self.copyFailedKey = null; }, 2200);
                                                                                                                                }
                                                                                                                            }
                                                                                                                        }">
                                    <p class="font-semibold text-warm">
                                        Tautan aktivasi hanya ditampilkan sekali — segera salin atau kirim ke jamaah:
                                    </p>

                                    <input type="text" readonly dir="ltr" value="{{ $generatedInviteUrl }}"
                                        class="w-full rounded-lg border border-hairline-strong bg-surface px-3 py-2 font-mono text-[11px] text-ink">

                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" @click="copyText(@js($generatedInviteUrl), 'url')"
                                            class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 font-medium text-ink transition-colors hover:bg-surface-alt">
                                            <span x-show="copiedKey !== 'url' && copyFailedKey !== 'url'">Salin Link</span>
                                            <span x-show="copiedKey === 'url'" x-cloak class="text-warm">Link Tersalin</span>
                                            <span x-show="copyFailedKey === 'url'" x-cloak
                                                class="text-red-700 dark:text-red-400">Salin Manual</span>
                                        </button>

                                        <button type="button" @click="copyText(@js($generatedInviteMessage), 'wa')"
                                            class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 font-medium text-ink transition-colors hover:bg-surface-alt">
                                            <span x-show="copiedKey !== 'wa' && copyFailedKey !== 'wa'">Salin Pesan WA</span>
                                            <span x-show="copiedKey === 'wa'" x-cloak class="text-warm">Pesan Tersalin</span>
                                            <span x-show="copyFailedKey === 'wa'" x-cloak
                                                class="text-red-700 dark:text-red-400">Salin Manual</span>
                                        </button>

                                        @if ($generatedInvitePhone !== '')
                                            <a href="https://wa.me/{{ $generatedInvitePhone }}?text={{ rawurlencode($generatedInviteMessage) }}"
                                                target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center rounded-lg bg-primary px-3 py-1.5 font-medium text-primary-ink transition-opacity hover:opacity-90">
                                                Kirim via WhatsApp ↗
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        @endif
                    </div>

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
                                            <td class="px-4 py-3 font-mono text-[11px] text-ink" dir="ltr">
                                                {{ $inv->invoice_number }}
                                            </td>
                                            <td class="px-4 py-3 text-ink-muted">{{ $this->typeLabel($inv->type) }}</td>
                                            <td class="px-4 py-3 font-mono text-ink" dir="ltr">Rp
                                                {{ number_format((int) $inv->amount, 0, ',', '.') }}
                                            </td>
                                            <td class="px-4 py-3">
                                                <x-ui.badge
                                                    variant="{{ $inv->status === 'paid' ? 'ink' : ($inv->status === 'pending' ? 'warm' : 'muted') }}">
                                                    {{ $this->invoiceStatusLabel($inv->status) }}
                                                </x-ui.badge>
                                                @if ($linkedDoc?->status === 'rejected' && $linkedDoc->rejection_reason)
                                                    <p class="mt-1 text-[10px] text-red-700 dark:text-red-400">Alasan:
                                                        {{ $linkedDoc->rejection_reason }}
                                                    </p>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3 text-end">
                                                @if ($linkedDoc)
                                                    <div class="inline-flex items-center justify-end gap-3">
                                                        <a href="{{ route('admin.bookings.proof', ['locale' => $locale, 'document' => $linkedDoc->id]) }}"
                                                            target="_blank" rel="noopener noreferrer"
                                                            class="text-[11px] font-medium text-warm underline-offset-2 hover:underline">
                                                            Lihat
                                                        </a>
                                                        <a href="{{ route('admin.bookings.proof', ['locale' => $locale, 'document' => $linkedDoc->id, 'download' => 1]) }}"
                                                            class="text-[11px] font-medium text-ink-muted underline-offset-2 hover:text-ink hover:underline">
                                                            Unduh
                                                        </a>
                                                    </div>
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
                            @if (!$confirmCancel)
                                <button type="button" wire:click="toggleCancelConfirm"
                                    class="text-xs font-medium text-red-700 underline-offset-2 hover:underline dark:text-red-400">
                                    Batalkan booking belum dibayar &amp; kembalikan kuota kursi
                                </button>
                            @else
                                <div
                                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-700/30 bg-red-500/5 p-3.5 text-xs">
                                    <p class="text-ink">
                                        Yakin batalkan <strong>{{ $selectedBooking->booking_code }}</strong> dan lepaskan hold
                                        <strong>{{ $selectedBooking->pax_count }} kursi</strong>?
                                    </p>
                                    <div class="flex gap-2">
                                        <button type="button" wire:click="cancelUnpaidBooking"
                                            class="rounded-lg bg-red-700 px-3 py-1.5 font-medium text-white hover:opacity-90">
                                            Ya, Batalkan
                                        </button>
                                        <button type="button" wire:click="toggleCancelConfirm"
                                            class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 font-medium text-ink">
                                            Kembali
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                {{-- Modal Footer --}}
                <div
                    class="flex items-center justify-between rounded-b-2xl border-t border-hairline bg-surface px-6 py-3.5 text-xs">
                    <a href="{{ route('payment.show', ['locale' => $locale, 'code' => $selectedBooking->booking_code]) }}"
                        target="_blank" rel="noopener noreferrer"
                        class="text-ink-muted underline-offset-2 hover:text-ink hover:underline">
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