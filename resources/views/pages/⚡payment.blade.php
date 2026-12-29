<?php

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Invoice;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    #[Locked]
    public string $bookingCode = '';

    public string $scheme = 'dp'; // dp | settlement

    // Form konfirmasi transfer manual
    public string $senderBank = '';
    public string $senderName = '';
    public string $transferDate = '';
    public $proofFile = null;

    public ?string $flashSuccess = null;
    public ?string $flashError = null;

    public function mount(): void
    {
        $this->bookingCode = (string) request()->route('code');
        $this->transferDate = now()->format('Y-m-d');

        $booking = Booking::with('invoices')
            ->where('booking_code', $this->bookingCode)
            ->firstOrFail();

        $remaining = max(0, $booking->total_amount - $booking->paid_amount);
        $latestUnpaid = $booking->invoices
            ->where('status', 'unpaid')
            ->sortByDesc('id')
            ->first();

        if ($booking->paid_amount > 0 || $remaining <= 0) {
            $this->scheme = 'settlement';
        } elseif ($latestUnpaid && $latestUnpaid->type === 'settlement') {
            $this->scheme = 'settlement';
        } else {
            $this->scheme = 'dp';
        }
    }

    private function getSettingsMap(): array
    {
        $locale = app()->getLocale();
        $siteSettings = SiteSetting::all()->keyBy('key');

        $get = function (string $key, string $default) use ($siteSettings, $locale): string {
            $value = $siteSettings->get($key)?->localizedValue($locale);

            return filled($value) ? (string) $value : $default;
        };

        $dpPercent = (int) $get('dp_percentage', '30');
        $dpPercent = max(10, min(90, $dpPercent));

        return [
            'brand_wordmark' => $get('brand_wordmark', __('ui.brand_wordmark')),
            'dp_percentage' => $dpPercent,
            'bank_name' => $get('bank_name', 'Bank Syariah Indonesia (BSI)'),
            'bank_account_number' => $get('bank_account_number', '7000 0000 0000'),
            'bank_account_holder' => $get('bank_account_holder', 'PT Rihlah Amanah Concierge (Contoh)'),
            'contact_phone' => $get('contact_phone', '+62 800-0000-0000'),
            'contact_email' => $get('contact_email', 'concierge@rihlah-travel.example'),
        ];
    }

    private function computeDpAmount(Booking $booking, int $dpPercent): int
    {
        $remaining = max(0, $booking->total_amount - $booking->paid_amount);
        $calculated = (int) round(($booking->total_amount * $dpPercent) / 100);

        return min($remaining, max(1, $calculated));
    }

    private function makeInvoiceNumber(): string
    {
        $number = 'RHL-INV-' . now()->format('ym') . '-' . strtoupper(Str::random(6));
        while (Invoice::where('invoice_number', $number)->exists()) {
            $number = 'RHL-INV-' . now()->format('ym') . '-' . strtoupper(Str::random(6));
        }

        return $number;
    }

    private function canViewFullContact(Booking $booking): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        return $user->id === $booking->user_id || $user->hasRole(['admin', 'sales']);
    }

    private function maskName(?string $name): string
    {
        if (!$name) {
            return '—';
        }

        $words = preg_split('/\s+/', trim($name)) ?: [];
        $masked = [];

        foreach ($words as $word) {
            $len = mb_strlen($word, 'UTF-8');
            if ($len <= 1) {
                $masked[] = '*';
            } elseif ($len === 2) {
                $masked[] = mb_substr($word, 0, 1, 'UTF-8') . '*';
            } else {
                $keep = $len >= 5 ? 2 : 1;
                $masked[] = mb_substr($word, 0, $keep, 'UTF-8') . str_repeat('*', min(4, $len - $keep));
            }
        }

        return implode(' ', $masked);
    }

    private function maskPhone(?string $phone): string
    {
        if (!$phone) {
            return '—';
        }

        $clean = trim($phone);
        $len = mb_strlen($clean, 'UTF-8');
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return mb_substr($clean, 0, 5, 'UTF-8')
            . str_repeat('*', max(3, $len - 8))
            . mb_substr($clean, -3, null, 'UTF-8');
    }

    private function maskEmail(?string $email): string
    {
        if (!$email || !str_contains($email, '@')) {
            return '—';
        }

        [$local, $domain] = explode('@', $email, 2);
        $prefix = mb_substr($local, 0, min(2, mb_strlen($local, 'UTF-8')), 'UTF-8');

        return $prefix . '***@' . $domain;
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

    public function selectScheme(string $scheme): void
    {
        $this->flashError = null;
        $locale = app()->getLocale();

        if (!in_array($scheme, ['dp', 'settlement'], true)) {
            return;
        }

        $throttleKey = 'payment-scheme:' . request()->ip() . ':' . $this->bookingCode;
        if (RateLimiter::tooManyAttempts($throttleKey, 15)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->flashError = match ($locale) {
                'en' => "Too many changes. Please wait {$seconds} seconds.",
                'ar' => "عدد كبير من التغييرات. يُرجى الانتظار {$seconds} ثانية.",
                default => "Terlalu banyak perubahan skema. Mohon tunggu {$seconds} detik.",
            };

            return;
        }
        RateLimiter::hit($throttleKey, 60);

        $settings = $this->getSettingsMap();
        $dpPercent = $settings['dp_percentage'];

        DB::transaction(function () use ($scheme, $dpPercent) {
            $booking = Booking::where('booking_code', $this->bookingCode)
                ->lockForUpdate()
                ->firstOrFail();

            $remaining = max(0, $booking->total_amount - $booking->paid_amount);
            if ($remaining <= 0) {
                return;
            }

            if (in_array($booking->status, ['cancelled', 'expired', 'pending_verification'], true)) {
                return;
            }

            if ($booking->paid_amount === 0 && $booking->expires_at && $booking->expires_at->isPast()) {
                return;
            }

            $hasPending = $booking->invoices()->where('status', 'pending')->exists();
            if ($hasPending) {
                return;
            }

            $resolvedScheme = $booking->paid_amount > 0 ? 'settlement' : $scheme;
            $amount = $resolvedScheme === 'dp'
                ? $this->computeDpAmount($booking, $dpPercent)
                : $remaining;

            $unpaid = $booking->invoices()
                ->where('status', 'unpaid')
                ->latest('id')
                ->first();

            if ($unpaid) {
                $unpaid->update([
                    'type' => $resolvedScheme,
                    'amount' => $amount,
                ]);
            } else {
                Invoice::create([
                    'invoice_number' => $this->makeInvoiceNumber(),
                    'booking_id' => $booking->id,
                    'type' => $resolvedScheme,
                    'amount' => $amount,
                    'currency' => $booking->currency ?: 'IDR',
                    'status' => 'unpaid',
                    'payment_method' => 'bank_transfer',
                    'payment_gateway' => 'manual_transfer',
                    'due_at' => $booking->expires_at ?? now()->addHours(24),
                ]);
            }

            $this->scheme = $resolvedScheme;
        });
    }

    public function submitProof(): void
    {
        $this->flashSuccess = null;
        $this->flashError = null;
        $locale = app()->getLocale();

        $throttleKey = 'payment-proof:' . request()->ip() . ':' . $this->bookingCode;
        if (RateLimiter::tooManyAttempts($throttleKey, 6)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->flashError = match ($locale) {
                'en' => "Too many attempts. Please wait {$seconds} seconds before trying again.",
                'ar' => "عدد كبير من المحاولات. يُرجى الانتظار {$seconds} ثانية قبل المحاولة مجدداً.",
                default => "Terlalu banyak percobaan. Mohon tunggu {$seconds} detik sebelum mencoba kembali.",
            };

            return;
        }

        $validated = $this->validate([
            'senderBank' => ['required', 'string', 'max:40'],
            'senderName' => ['required', 'string', 'max:65'],
            'transferDate' => ['required', 'date', 'before_or_equal:today'],
            'proofFile' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'senderBank.required' => $locale === 'en' ? 'Sender bank name is required.' : ($locale === 'ar' ? 'اسم البنك المُحوِّل مطلوب.' : 'Nama bank pengirim wajib diisi.'),
            'senderBank.max' => $locale === 'en' ? 'Sender bank name max 40 characters.' : ($locale === 'ar' ? 'اسم البنك بحد أقصى 40 حرفاً.' : 'Nama bank pengirim maksimal 40 karakter.'),
            'senderName.required' => $locale === 'en' ? 'Account holder name is required.' : ($locale === 'ar' ? 'اسم صاحب الحساب مطلوب.' : 'Nama pemilik rekening pengirim wajib diisi.'),
            'senderName.max' => $locale === 'en' ? 'Account holder name max 65 characters.' : ($locale === 'ar' ? 'اسم صاحب الحساب بحد أقصى 65 حرفاً.' : 'Nama pemilik rekening maksimal 65 karakter.'),
            'transferDate.required' => $locale === 'en' ? 'Transfer date is required.' : ($locale === 'ar' ? 'تاريخ التحويل مطلوب.' : 'Tanggal transfer wajib diisi.'),
            'transferDate.before_or_equal' => $locale === 'en' ? 'Transfer date cannot be in the future.' : ($locale === 'ar' ? 'لا يمكن أن يكون تاريخ التحويل في المستقبل.' : 'Tanggal transfer tidak boleh melebihi hari ini.'),
            'proofFile.required' => $locale === 'en' ? 'Please upload your transfer receipt.' : ($locale === 'ar' ? 'يُرجى إرفاق إيصال التحويل.' : 'Bukti transfer wajib diunggah.'),
            'proofFile.mimes' => $locale === 'en' ? 'Receipt must be JPG, PNG, WebP, or PDF.' : ($locale === 'ar' ? 'يجب أن يكون الإيصال بصيغة JPG أو PNG أو WebP أو PDF.' : 'Format file harus JPG, PNG, WebP, atau PDF.'),
            'proofFile.max' => $locale === 'en' ? 'Maximum file size is 4 MB.' : ($locale === 'ar' ? 'الحد الأقصى لحجم الملف 4 ميجابايت.' : 'Ukuran file maksimal 4 MB.'),
        ]);

        RateLimiter::hit($throttleKey, 60);

        $settings = $this->getSettingsMap();
        $dpPercent = $settings['dp_percentage'];

        $storedPath = null;
        $txError = null;

        try {
            DB::transaction(function () use ($validated, $dpPercent, $locale, &$storedPath, &$txError) {
                $booking = Booking::where('booking_code', $this->bookingCode)
                    ->lockForUpdate()
                    ->firstOrFail();

                $remaining = max(0, $booking->total_amount - $booking->paid_amount);
                if ($remaining <= 0) {
                    $txError = match ($locale) {
                        'en' => 'This booking is already paid in full.',
                        'ar' => 'تم سداد هذا الحجز بالكامل.',
                        default => 'Booking ini sudah lunas.',
                    };

                    return;
                }

                if ($booking->status === 'cancelled') {
                    $txError = match ($locale) {
                        'en' => 'This booking has been cancelled. Please create a new booking if needed.',
                        'ar' => 'تم إلغاء هذا الحجز. يُرجى إنشاء حجز جديد عند الحاجة.',
                        default => 'Booking ini telah dibatalkan. Silakan buat pemesanan baru bila diperlukan.',
                    };

                    return;
                }

                if (
                    $booking->status === 'expired'
                    || ($booking->paid_amount === 0 && $booking->expires_at && $booking->expires_at->isPast())
                ) {
                    $txError = match ($locale) {
                        'en' => 'This payment window has expired. Please create a new booking.',
                        'ar' => 'انتهت مهلة السداد لهذا الحجز. يُرجى إنشاء حجز جديد.',
                        default => 'Batas waktu pembayaran sudah berakhir. Silakan buat pemesanan ulang dari halaman paket.',
                    };

                    return;
                }

                if ($booking->invoices()->where('status', 'pending')->exists()) {
                    $txError = match ($locale) {
                        'en' => 'Your previous receipt is currently being verified by our team.',
                        'ar' => 'إيصال التحويل السابق قيد المراجعة حالياً.',
                        default => 'Bukti transfer Anda sebelumnya sedang dalam proses verifikasi tim kami.',
                    };

                    return;
                }

                $resolvedScheme = $booking->paid_amount > 0 ? 'settlement' : ($this->scheme === 'settlement' ? 'settlement' : 'dp');
                $amount = $resolvedScheme === 'dp'
                    ? $this->computeDpAmount($booking, $dpPercent)
                    : $remaining;

                $storedPath = $this->proofFile->store('payment-proofs/' . $booking->booking_code, 'local');
                $realPath = $this->proofFile->getRealPath();
                $checksum = $realPath && file_exists($realPath) ? hash_file('sha256', $realPath) : null;

                $doc = BookingDocument::create([
                    'booking_id' => $booking->id,
                    'uploaded_by' => auth()->id(),
                    'document_type' => 'payment_proof',
                    'original_name' => Str::limit($this->proofFile->getClientOriginalName(), 250, ''),
                    'disk' => 'local',
                    'storage_path' => $storedPath,
                    'mime_type' => Str::limit($this->proofFile->getMimeType() ?: 'application/octet-stream', 100, ''),
                    'file_size' => (int) $this->proofFile->getSize(),
                    'checksum_sha256' => $checksum,
                    'status' => 'pending',
                ]);

                // Pastikan DOC:{id}| dan |YYYY-MM-DD tidak pernah terpotong oleh VARCHAR(120)
                $cleanBank = trim((string) preg_replace('/[\r\n\|]+/', ' ', $validated['senderBank']));
                $cleanSender = trim((string) preg_replace('/[\r\n\|]+/', ' ', $validated['senderName']));
                $cleanDate = trim($validated['transferDate']);

                $prefix = "DOC:{$doc->id}|";
                $suffix = "|{$cleanDate}";
                $safeBank = mb_substr($cleanBank, 0, 35, 'UTF-8');
                $senderBudget = max(0, 120 - mb_strlen($prefix, 'UTF-8') - mb_strlen($safeBank, 'UTF-8') - 1 - mb_strlen($suffix, 'UTF-8'));
                $safeSender = mb_substr($cleanSender, 0, $senderBudget, 'UTF-8');
                $gatewayRef = $prefix . $safeBank . '|' . $safeSender . $suffix;

                $unpaid = $booking->invoices()
                    ->where('status', 'unpaid')
                    ->latest('id')
                    ->first();

                if ($unpaid) {
                    $unpaid->update([
                        'type' => $resolvedScheme,
                        'amount' => $amount,
                        'status' => 'pending',
                        'payment_method' => 'bank_transfer',
                        'payment_gateway' => 'manual_transfer',
                        'gateway_reference' => $gatewayRef,
                        'due_at' => $booking->expires_at ?? now()->addHours(24),
                    ]);
                } else {
                    Invoice::create([
                        'invoice_number' => $this->makeInvoiceNumber(),
                        'booking_id' => $booking->id,
                        'type' => $resolvedScheme,
                        'amount' => $amount,
                        'currency' => $booking->currency ?: 'IDR',
                        'status' => 'pending',
                        'payment_method' => 'bank_transfer',
                        'payment_gateway' => 'manual_transfer',
                        'gateway_reference' => $gatewayRef,
                        'due_at' => $booking->expires_at ?? now()->addHours(24),
                    ]);
                }

                $booking->update(['status' => 'pending_verification']);
            });
        } catch (\Throwable $e) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            throw $e;
        }

        if ($txError) {
            if ($storedPath) {
                Storage::disk('local')->delete($storedPath);
            }
            $this->flashError = $txError;

            return;
        }

        $this->reset(['senderBank', 'senderName', 'proofFile']);
        $this->transferDate = now()->format('Y-m-d');
        $this->flashSuccess = match ($locale) {
            'en' => 'Payment receipt uploaded securely. Our finance team will verify it shortly.',
            'ar' => 'تم رفع إيصال التحويل بأمان. سيقوم فريقنا بمراجعته وتأكيده قريباً.',
            default => 'Bukti transfer berhasil diunggah secara aman. Tim kami akan segera memverifikasi pembayaran Anda.',
        };
    }

    private function labels(string $locale, int $dpPercent): array
    {
        return match ($locale) {
            'en' => [
                'eyebrow' => 'Step 2 of 2 · Manual Bank Transfer',
                'title' => 'Complete Payment',
                'subtitle' => 'Choose a down payment or full settlement, transfer to our official account, and upload your receipt for verification.',
                'back_package' => 'View Program Details',
                'back_home' => 'Back to Programs',
                'booking_code' => 'Booking Code',
                'due_label' => 'Payment Deadline',
                'seats_held' => 'Seats temporarily reserved until deadline.',
                'summary_title' => 'Booking Summary',
                'program' => 'Program',
                'departure' => 'Departure',
                'room' => 'Room Type',
                'pax' => 'Pilgrims',
                'unit_price' => 'Price / Pilgrim',
                'total' => 'Total Amount',
                'paid' => 'Paid & Verified',
                'remaining' => 'Remaining Balance',
                'contact' => 'Primary Contact',
                'scheme_title' => 'Choose Payment Option',
                'scheme_dp_title' => "Down Payment (DP {$dpPercent}%)",
                'scheme_dp_desc' => 'Lock your departure seats now; settle the remaining balance later.',
                'scheme_full_title' => 'Full Settlement (100%)',
                'scheme_full_desc' => 'Pay the entire balance once with no remaining installments.',
                'scheme_remain_title' => 'Remaining Settlement',
                'scheme_remain_desc' => 'Complete the remaining balance after your verified DP.',
                'scheme_remain_heading' => 'Remaining Balance',
                'scheme_dp_verified_note' => 'Your DP of :paid has been verified. Settle the remaining balance below to complete this booking.',
                'transfer_title' => 'Official Transfer Account',
                'transfer_amount' => 'Exact Transfer Amount',
                'account_number' => 'Account Number',
                'account_holder' => 'Account Holder',
                'copy' => 'Copy',
                'copied' => 'Copied',
                'copy_failed' => 'Copy manually',
                'upload_title' => 'Upload Payment Receipt',
                'upload_subtitle' => 'Stored in private encrypted storage — visible only to our verification team.',
                'sender_bank' => 'Sender Bank',
                'sender_bank_ph' => 'e.g. BCA, Mandiri, BSI',
                'sender_name' => 'Account Holder Name',
                'sender_name_ph' => 'Name as shown on receipt',
                'transfer_date' => 'Transfer Date',
                'proof_label' => 'Receipt File (JPG / PNG / WebP / PDF)',
                'proof_hint' => 'Max 4 MB. Make sure the amount and reference number are legible.',
                'uploading' => 'Uploading file...',
                'submit_btn' => 'Submit Payment Proof',
                'submitting' => 'Submitting...',
                'pending_eyebrow' => 'Under Verification',
                'pending_title' => 'Receipt Received',
                'pending_body' => 'Our finance team is reviewing your transfer receipt. Once approved, your seat status and payment history update automatically.',
                'rejected_eyebrow' => 'Action Required',
                'rejected_title' => 'Previous Receipt Rejected',
                'rejected_body' => 'Please review the note below and re-upload a clear transfer receipt.',
                'rejected_reason_label' => 'Verification Note',
                'rejected_prev_inv' => 'Rejected Invoice',
                'paid_eyebrow' => 'Payment Complete',
                'paid_title' => 'Paid in Full',
                'paid_body' => 'Thank you. Your booking is settled in full. Our concierge team will send your Pilgrim Portal activation link via WhatsApp or email to upload travel documents.',
                'paid_body_linked_owner' => 'Thank you. Your booking is settled in full. Open your Pilgrim Portal to review your schedule and upload travel documents.',
                'paid_body_linked_guest' => 'Thank you. Your booking is settled in full. This booking is already connected to your Pilgrim Portal — sign in to review your schedule and upload travel documents.',
                'paid_body_linked_info' => 'Thank you. Your booking is settled in full and linked to a Pilgrim Portal account.',
                'open_portal' => 'Open Pilgrim Portal',
                'login_portal' => 'Sign In to Portal',
                'cancelled_eyebrow' => 'Booking Cancelled',
                'cancelled_title' => 'This Booking Was Cancelled',
                'cancelled_body' => 'Any held seats have been returned to availability. Return to the program page to make a new booking.',
                'expired_eyebrow' => 'Window Closed',
                'expired_title' => 'Payment Window Expired',
                'expired_body' => 'No payment was uploaded before the deadline. Please return to the program page to create a fresh booking.',
                'history_title' => 'Invoice & Payment History',
                'col_invoice' => 'Invoice',
                'col_type' => 'Type',
                'col_amount' => 'Amount',
                'col_status' => 'Status',
                'type_dp' => 'DP',
                'type_settlement' => 'Settlement',
                'type_installment' => 'Installment',
                'status_unpaid' => 'Unpaid',
                'status_pending' => 'Verifying',
                'status_paid' => 'Paid',
                'status_expired' => 'Expired',
                'status_void' => 'Rejected / Void',
                'status_refunded' => 'Refunded',
                'booking_pending_payment' => 'Awaiting Payment',
                'booking_pending_verification' => 'Pending Verification',
                'booking_partially_paid' => 'DP Paid',
                'booking_confirmed' => 'Confirmed',
                'booking_paid' => 'Paid in Full',
                'booking_cancelled' => 'Cancelled',
                'booking_expired' => 'Expired',
                'need_help' => 'Need help confirming your transfer?',
                'room_quad' => 'Quad (4)',
                'room_triple' => 'Triple (3)',
                'room_double' => 'Double (2)',
                'proof_file_lbl' => 'Uploaded File',
                'method_manual_note' => 'Manual bank transfer active now. Automated gateway (Midtrans) will be connected in the final phase.',
            ],
            'ar' => [
                'eyebrow' => 'الخطوة 2 من 2 · التحويل البنكي',
                'title' => 'إتمام الدفع',
                'subtitle' => 'اختر دفع العربون أو السداد الكامل، ثم حوّل المبلغ إلى حسابنا الرسمي وأرفق إيصال التحويل للمراجعة.',
                'back_package' => 'تفاصيل البرنامج',
                'back_home' => 'العودة إلى البرامج',
                'booking_code' => 'رمز الحجز',
                'due_label' => 'مهلة السداد',
                'seats_held' => 'المقاعد محجوزة مؤقتاً حتى انتهاء المهلة.',
                'summary_title' => 'ملخص الحجز',
                'program' => 'البرنامج',
                'departure' => 'الموعد',
                'room' => 'نوع الغرفة',
                'pax' => 'المعتمرون',
                'unit_price' => 'السعر / معتمر',
                'total' => 'الإجمالي',
                'paid' => 'المدفوع والمؤكد',
                'remaining' => 'المبلغ المتبقي',
                'contact' => 'بيانات التواصل',
                'scheme_title' => 'اختر خطة الدفع',
                'scheme_dp_title' => "دفعة مقدمة (عربون {$dpPercent}%)",
                'scheme_dp_desc' => 'ثبّت مقعدك الآن وأكمل المبلغ المتبقي لاحقاً.',
                'scheme_full_title' => 'سداد كامل (100%)',
                'scheme_full_desc' => 'ادفع كامل المبلغ مرة واحدة دون أقساط متبقية.',
                'scheme_remain_title' => 'سداد المبلغ المتبقي',
                'scheme_remain_desc' => 'أكمل باقي قيمة الحجز بعد اعتماد العربون.',
                'scheme_remain_heading' => 'المبلغ المتبقي للسداد',
                'scheme_dp_verified_note' => 'تم اعتماد العربون بقيمة :paid. أكمل المبلغ المتبقي أدناه لتأكيد السداد الكامل.',
                'transfer_title' => 'الحساب البنكي الرسمي',
                'transfer_amount' => 'المبلغ المطلوب تحويله',
                'account_number' => 'رقم الحساب',
                'account_holder' => 'اسم المستفيد',
                'copy' => 'نسخ',
                'copied' => 'تم النسخ',
                'copy_failed' => 'انسخ يدوياً',
                'upload_title' => 'رفع إيصال التحويل',
                'upload_subtitle' => 'يُحفظ الملف في مساحة خاصة لا يراها إلا فريق التحقق المالي.',
                'sender_bank' => 'البنك المُحوِّل',
                'sender_bank_ph' => 'مثال: BCA, Mandiri, BSI',
                'sender_name' => 'اسم صاحب الحساب المُحوِّل',
                'sender_name_ph' => 'الاسم كما يظهر في الإيصال',
                'transfer_date' => 'تاريخ التحويل',
                'proof_label' => 'ملف الإيصال (JPG / PNG / WebP / PDF)',
                'proof_hint' => 'الحد الأقصى 4 ميجابايت مع وضوح المبلغ ورقم المرجع.',
                'uploading' => 'جارٍ رفع الملف...',
                'submit_btn' => 'إرسال إيصال التحويل',
                'submitting' => 'جارٍ الإرسال...',
                'pending_eyebrow' => 'قيد المراجعة',
                'pending_title' => 'تم استلام الإيصال',
                'pending_body' => 'يقوم فريقنا المالي بمراجعة إيصال التحويل حالياً وسيتم تحديث حالة الحجز فور الاعتماد.',
                'rejected_eyebrow' => 'إجراء مطلوب',
                'rejected_title' => 'تم رفض الإيصال السابق',
                'rejected_body' => 'يُرجى مراجعة الملاحظة أدناه وإعادة رفع إيصال تحويل واضح.',
                'rejected_reason_label' => 'ملاحظة المراجعة',
                'rejected_prev_inv' => 'الفاتورة المرفوضة',
                'paid_eyebrow' => 'مكتمل السداد',
                'paid_title' => 'تم الدفع بالكامل',
                'paid_body' => 'شكراً لك. تم تأكيد سداد الحجز بالكامل. سيرسل لك فريقنا رابط تفعيل بوابة المعتمر عبر واتساب أو البريد الإلكتروني لرفع مستندات السفر.',
                'paid_body_linked_owner' => 'شكراً لك. تم تأكيد سداد الحجز بالكامل. افتح بوابة المعتمر للاطلاع على جدول رحلتك ورفع مستندات السفر.',
                'paid_body_linked_guest' => 'شكراً لك. تم تأكيد سداد الحجز بالكامل. هذا الحجز مرتبط بالفعل ببوابة المعتمر — سجّل الدخول للاطلاع على التفاصيل ورفع مستندات السفر.',
                'paid_body_linked_info' => 'شكراً لك. تم تأكيد سداد الحجز بالكامل وهو مرتبط بالفعل بحساب بوابة المعتمر.',
                'open_portal' => 'فتح بوابة المعتمر',
                'login_portal' => 'تسجيل الدخول إلى البوابة',
                'cancelled_eyebrow' => 'تم الإلغاء',
                'cancelled_title' => 'تم إلغاء هذا الحجز',
                'cancelled_body' => 'أُعيدت المقاعد المحجوزة إلى السعة المتاحة. يمكنك إنشاء حجز جديد من صفحة البرنامج.',
                'expired_eyebrow' => 'انتهت المهلة',
                'expired_title' => 'انتهت مهلة السداد',
                'expired_body' => 'لم يُرفع أي إيصال قبل انتهاء المهلة. يُرجى العودة لصفحة البرنامج لإنشاء حجز جديد.',
                'history_title' => 'سجل الفواتير والمدفوعات',
                'col_invoice' => 'الفاتورة',
                'col_type' => 'النوع',
                'col_amount' => 'المبلغ',
                'col_status' => 'الحالة',
                'type_dp' => 'عربون',
                'type_settlement' => 'سداد كامل',
                'type_installment' => 'دفعة',
                'status_unpaid' => 'غير مدفوع',
                'status_pending' => 'قيد المراجعة',
                'status_paid' => 'مدفوع',
                'status_expired' => 'منتهي',
                'status_void' => 'مرفوض / ملغى',
                'status_refunded' => 'مسترد',
                'booking_pending_payment' => 'بانتظار الدفع',
                'booking_pending_verification' => 'قيد التحقق',
                'booking_partially_paid' => 'مدفوع العربون',
                'booking_confirmed' => 'مؤكد',
                'booking_paid' => 'مدفوع بالكامل',
                'booking_cancelled' => 'ملغى',
                'booking_expired' => 'منتهي',
                'need_help' => 'هل تحتاج مساعدة في تأكيد التحويل؟',
                'room_quad' => 'رباعية (4)',
                'room_triple' => 'ثلاثية (3)',
                'room_double' => 'ثنائية (2)',
                'proof_file_lbl' => 'الملف المرفوع',
                'method_manual_note' => 'التحويل البنكي اليدوي مفعّل حالياً، وسيُضاف الربط الآلي لاحقاً.',
            ],
            default => [
                'eyebrow' => 'Tahap 2 dari 2 · Transfer Bank Manual',
                'title' => 'Pembayaran Pemesanan',
                'subtitle' => 'Pilih bayar DP atau pelunasan penuh, transfer sesuai nominal ke rekening resmi, lalu unggah bukti transfer untuk diverifikasi.',
                'back_package' => 'Lihat Detail Paket',
                'back_home' => 'Kembali ke Program',
                'booking_code' => 'Kode Booking',
                'due_label' => 'Batas Waktu Bayar',
                'seats_held' => 'Kursi ditahan sementara sampai batas waktu berakhir.',
                'summary_title' => 'Ringkasan Pemesanan',
                'program' => 'Program',
                'departure' => 'Jadwal Berangkat',
                'room' => 'Tipe Kamar',
                'pax' => 'Jumlah Jamaah',
                'unit_price' => 'Harga / Jamaah',
                'total' => 'Total Tagihan',
                'paid' => 'Sudah Terverifikasi',
                'remaining' => 'Sisa Tagihan',
                'contact' => 'Kontak Pemesan',
                'scheme_title' => 'Pilih Skema Pembayaran',
                'scheme_dp_title' => "Bayar DP ({$dpPercent}%)",
                'scheme_dp_desc' => 'Kunci kursi keberangkatan dulu; sisa tagihan bisa dilunasi menyusul.',
                'scheme_full_title' => 'Pelunasan Penuh (100%)',
                'scheme_full_desc' => 'Bayar seluruh biaya sekaligus tanpa sisa tagihan.',
                'scheme_remain_title' => 'Pelunasan Sisa Tagihan',
                'scheme_remain_desc' => 'Selesaikan kekurangan biaya setelah DP terverifikasi.',
                'scheme_remain_heading' => 'Sisa Tagihan Pelunasan',
                'scheme_dp_verified_note' => 'DP sebesar :paid sudah terverifikasi. Selesaikan sisa tagihan di bawah untuk melunasi seluruh biaya booking.',
                'transfer_title' => 'Rekening Transfer Resmi',
                'transfer_amount' => 'Nominal yang Harus Ditransfer',
                'account_number' => 'Nomor Rekening',
                'account_holder' => 'Atas Nama',
                'copy' => 'Salin',
                'copied' => 'Tersalin',
                'copy_failed' => 'Salin manual',
                'upload_title' => 'Konfirmasi & Upload Bukti Transfer',
                'upload_subtitle' => 'File bukti disimpan di penyimpanan privat — hanya bisa dibuka tim verifikasi.',
                'sender_bank' => 'Bank Pengirim',
                'sender_bank_ph' => 'Mis. BCA, Mandiri, BSI, BRI',
                'sender_name' => 'Nama Pemilik Rekening Pengirim',
                'sender_name_ph' => 'Sesuai yang tertera di bukti transfer',
                'transfer_date' => 'Tanggal Transfer',
                'proof_label' => 'File Bukti Transfer (JPG / PNG / WebP / PDF)',
                'proof_hint' => 'Maks. 4 MB. Pastikan nominal dan tanggal transfer terbaca jelas.',
                'uploading' => 'Mengunggah file...',
                'submit_btn' => 'Kirim Bukti Pembayaran',
                'submitting' => 'Mengirim...',
                'pending_eyebrow' => 'Menunggu Verifikasi',
                'pending_title' => 'Bukti Transfer Diterima',
                'pending_body' => 'Tim kami sedang mengecek mutasi transfer Anda. Setelah disetujui, status booking dan sisa tagihan otomatis diperbarui.',
                'rejected_eyebrow' => 'Perlu Unggah Ulang',
                'rejected_title' => 'Bukti Transfer Sebelumnya Ditolak',
                'rejected_body' => 'Periksa catatan dari tim verifikasi di bawah ini, lalu unggah ulang bukti transfer yang jelas dan sesuai nominal.',
                'rejected_reason_label' => 'Alasan Penolakan',
                'rejected_prev_inv' => 'Invoice Ditolak',
                'paid_eyebrow' => 'Pembayaran Selesai',
                'paid_title' => 'Pembayaran Lunas',
                'paid_body' => 'Terima kasih. Seluruh tagihan sudah terverifikasi lunas. Tim concierge akan mengirimkan link aktivasi Portal Jamaah melalui WhatsApp atau email untuk upload dokumen keberangkatan.',
                'paid_body_linked_owner' => 'Terima kasih. Seluruh tagihan sudah terverifikasi lunas. Buka Portal Jamaah untuk memantau jadwal dan mengunggah dokumen keberangkatan Anda.',
                'paid_body_linked_guest' => 'Terima kasih. Seluruh tagihan sudah terverifikasi lunas. Booking ini sudah terhubung dengan Portal Jamaah — silakan masuk untuk melihat jadwal dan mengunggah dokumen keberangkatan.',
                'paid_body_linked_info' => 'Terima kasih. Seluruh tagihan sudah terverifikasi lunas dan booking ini sudah terhubung dengan akun Portal Jamaah.',
                'open_portal' => 'Buka Portal Jamaah',
                'login_portal' => 'Login ke Portal Jamaah',
                'cancelled_eyebrow' => 'Booking Dibatalkan',
                'cancelled_title' => 'Pemesanan Ini Telah Dibatalkan',
                'cancelled_body' => 'Kuota kursi sementara telah dikembalikan. Silakan kembali ke halaman detail paket bila ingin membuat pemesanan baru.',
                'expired_eyebrow' => 'Batas Waktu Berakhir',
                'expired_title' => 'Waktu Pembayaran Habis',
                'expired_body' => 'Belum ada bukti transfer sebelum batas waktu berakhir. Silakan ulangi pemesanan dari halaman detail paket.',
                'history_title' => 'Riwayat Invoice & Pembayaran',
                'col_invoice' => 'Invoice',
                'col_type' => 'Skema',
                'col_amount' => 'Nominal',
                'col_status' => 'Status',
                'type_dp' => 'DP',
                'type_settlement' => 'Pelunasan',
                'type_installment' => 'Cicilan',
                'status_unpaid' => 'Belum Bayar',
                'status_pending' => 'Diverifikasi',
                'status_paid' => 'Terbayar',
                'status_expired' => 'Kedaluwarsa',
                'status_void' => 'Ditolak / Batal',
                'status_refunded' => 'Refund',
                'booking_pending_payment' => 'Menunggu Pembayaran',
                'booking_pending_verification' => 'Menunggu Verifikasi',
                'booking_partially_paid' => 'DP Terbayar',
                'booking_confirmed' => 'Terkonfirmasi',
                'booking_paid' => 'Lunas',
                'booking_cancelled' => 'Dibatalkan',
                'booking_expired' => 'Kedaluwarsa',
                'need_help' => 'Butuh bantuan konfirmasi transfer?',
                'room_quad' => 'Quad (4)',
                'room_triple' => 'Triple (3)',
                'room_double' => 'Double (2)',
                'proof_file_lbl' => 'File Bukti',
                'method_manual_note' => 'Saat ini memakai transfer bank manual. Pembayaran otomatis (Midtrans) akan disambungkan di tahap akhir.',
            ],
        };
    }

    public function render()
    {
        $locale = app()->getLocale();
        $settings = $this->getSettingsMap();
        $dpPercent = $settings['dp_percentage'];

        $booking = Booking::with(['package.translations', 'departure', 'lead', 'invoices', 'documents'])
            ->where('booking_code', $this->bookingCode)
            ->firstOrFail();

        $remainingAmount = max(0, $booking->total_amount - $booking->paid_amount);
        $dpAmount = $this->computeDpAmount($booking, $dpPercent);
        $allowDp = $booking->paid_amount === 0 && $dpAmount < $remainingAmount;

        $effectiveScheme = $allowDp ? $this->scheme : 'settlement';
        $payableAmount = $effectiveScheme === 'dp' ? $dpAmount : $remainingAmount;

        $invoicesSorted = $booking->invoices->sortByDesc('id')->values();
        $pendingInvoice = $invoicesSorted->firstWhere('status', 'pending');
        $pendingProof = $pendingInvoice ? $this->findLinkedProof($booking, $pendingInvoice) : null;

        $rejectedInvoice = null;
        $rejectedProof = null;
        if (!$pendingInvoice) {
            $latestNonUnpaid = $invoicesSorted->first(fn($inv) => $inv->status !== 'unpaid');
            if ($latestNonUnpaid && $latestNonUnpaid->status === 'void') {
                $candidate = $this->findLinkedProof($booking, $latestNonUnpaid);
                if ($candidate && $candidate->status === 'rejected') {
                    $rejectedInvoice = $latestNonUnpaid;
                    $rejectedProof = $candidate;
                }
            }
        }

        $isPaid = $remainingAmount <= 0 || in_array($booking->status, ['paid'], true);
        $isCancelled = !$isPaid && !$pendingInvoice && $booking->status === 'cancelled';
        $isExpired = !$isPaid && !$pendingInvoice && !$isCancelled && (
            $booking->status === 'expired'
            || ($booking->paid_amount === 0 && $booking->expires_at && $booking->expires_at->isPast())
        );

        $fullAccess = $this->canViewFullContact($booking);
        $contactName = $fullAccess
            ? ($booking->lead?->full_name ?? '—')
            : $this->maskName($booking->lead?->full_name);
        $contactPhone = $fullAccess
            ? ($booking->lead?->phone ?? '—')
            : $this->maskPhone($booking->lead?->phone);
        $contactEmail = $fullAccess
            ? ($booking->lead?->email ?? '—')
            : $this->maskEmail($booking->lead?->email);

        $t = $this->labels($locale, $dpPercent);
        $pendingMeta = $pendingInvoice ? $this->parseGatewayRef($pendingInvoice->gateway_reference) : null;

        $viewer = auth()->user();
        $hasPortalAccount = $booking->user_id !== null;
        $isOwnerLoggedIn = $viewer
            && (int) $viewer->id === (int) $booking->user_id
            && $viewer->hasRole('jamaah');
        $isStaffViewer = $viewer
            && ! $isOwnerLoggedIn
            && $viewer->hasRole(['admin', 'sales']);

        $portalUrl = Route::has('portal')
            ? route('portal', ['locale' => $locale])
            : (Route::has('portal.index')
                ? route('portal.index', ['locale' => $locale])
                : url("/{$locale}/portal"));

        $loginUrl = Route::has('login')
            ? route('login', ['locale' => $locale])
            : url("/{$locale}/login");

        return $this->view([
            'locale' => $locale,
            't' => $t,
            'booking' => $booking,
            'packageName' => $booking->package?->translation($locale)?->name ?? $booking->package?->slug ?? '—',
            'dpPercent' => $dpPercent,
            'dpAmount' => $dpAmount,
            'remainingAmount' => $remainingAmount,
            'allowDp' => $allowDp,
            'effectiveScheme' => $effectiveScheme,
            'payableAmount' => $payableAmount,
            'invoices' => $invoicesSorted,
            'pendingInvoice' => $pendingInvoice,
            'pendingMeta' => $pendingMeta,
            'pendingProof' => $pendingProof,
            'rejectedInvoice' => $rejectedInvoice,
            'rejectedProof' => $rejectedProof,
            'isPaid' => $isPaid,
            'isCancelled' => $isCancelled,
            'isExpired' => $isExpired,
            'contactName' => $contactName,
            'contactPhone' => $contactPhone,
            'contactEmail' => $contactEmail,
            'bankName' => $settings['bank_name'],
            'bankAccountNumber' => $settings['bank_account_number'],
            'bankAccountHolder' => $settings['bank_account_holder'],
            'contactPhoneOffice' => $settings['contact_phone'],
            'contactEmailOffice' => $settings['contact_email'],
            'hasPortalAccount' => $hasPortalAccount,
            'isOwnerLoggedIn' => $isOwnerLoggedIn,
            'isStaffViewer' => $isStaffViewer,
            'portalUrl' => $portalUrl,
            'loginUrl' => $loginUrl,
        ])->layout('layouts.app')->title($t['title'] . ' — ' . $booking->booking_code . ' · ' . $settings['brand_wordmark']);
    }
};
?>

<div class="rihlah-page pt-28 pb-20 sm:pt-32 sm:pb-24">
    <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
        {{-- Top Header --}}
        <div class="mb-10 flex flex-col justify-between gap-5 border-b border-hairline pb-8 text-start md:flex-row md:items-end">
            <div class="max-w-2xl space-y-2.5">
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    @if ($booking->package)
                        <a
                            href="{{ route('packages.show', ['locale' => $locale, 'slug' => $booking->package->slug]) }}"
                            class="inline-flex items-center gap-1.5 font-medium text-ink-muted transition-colors hover:text-ink"
                        >
                            <svg class="size-3.5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                            </svg>
                            <span>{{ $t['back_package'] }}</span>
                        </a>
                        <span class="text-ink-soft">/</span>
                    @endif
                    <span class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                        {{ $t['eyebrow'] }}
                    </span>
                </div>

                <h1 class="font-display text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                    {{ $t['title'] }}
                </h1>
                <p class="text-sm leading-relaxed text-ink-muted">{{ $t['subtitle'] }}</p>
            </div>

            <div class="flex flex-col items-start gap-2 md:items-end">
                <div class="rounded-xl border border-hairline bg-surface px-4 py-2.5">
                    <p class="text-[10px] uppercase tracking-[0.16em] text-ink-soft">{{ $t['booking_code'] }}</p>
                    <p class="mt-0.5 font-mono text-sm font-medium text-ink" dir="ltr">{{ $booking->booking_code }}</p>
                </div>
                <x-ui.badge variant="{{ $isPaid ? 'ink' : ($pendingInvoice ? 'warm' : 'muted') }}">
                    {{ $t['booking_' . $booking->status] ?? ucfirst(str_replace('_', ' ', $booking->status)) }}
                </x-ui.badge>
            </div>
        </div>

        @if ($flashSuccess)
            <div class="mb-6 rounded-xl border border-warm/40 bg-surface px-5 py-4 text-start text-sm font-medium text-ink">
                {{ $flashSuccess }}
            </div>
        @endif

        @if ($flashError)
            <div class="mb-6 rounded-xl border border-red-700/30 bg-red-500/10 px-5 py-4 text-start text-sm text-red-700 dark:text-red-400">
                {{ $flashError }}
            </div>
        @endif

        <div class="grid items-start gap-8 lg:grid-cols-12 lg:gap-10">
            {{-- LEFT COLUMN: PAYMENT ACTION / STATUS --}}
            <div class="space-y-6 text-start lg:col-span-7">
                @if ($isPaid)
                    {{-- STATE: LUNAS --}}
                    <x-ui.card class="space-y-4 p-6 sm:p-8">
                        <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">{{ $t['paid_eyebrow'] }}</p>
                        <h2 class="font-display text-3xl text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['paid_title'] }}</h2>
                        <p class="text-sm leading-relaxed text-ink-muted">
                            @if ($hasPortalAccount && $isOwnerLoggedIn)
                                {{ $t['paid_body_linked_owner'] }}
                            @elseif ($hasPortalAccount && $isStaffViewer)
                                {{ $t['paid_body_linked_info'] }}
                            @elseif ($hasPortalAccount)
                                {{ $t['paid_body_linked_guest'] }}
                            @else
                                {{ $t['paid_body'] }}
                            @endif
                        </p>
                        <div class="flex flex-wrap items-center gap-2.5 pt-2">
                            @if ($hasPortalAccount && $isOwnerLoggedIn)
                                <x-ui.button href="{{ $portalUrl }}" size="sm">
                                    {{ $t['open_portal'] }}
                                </x-ui.button>
                            @elseif ($hasPortalAccount && ! $isStaffViewer)
                                <x-ui.button href="{{ $loginUrl }}" size="sm">
                                    {{ $t['login_portal'] }}
                                </x-ui.button>
                            @endif
                            <x-ui.button href="{{ route('home', ['locale' => $locale]) }}#paket" variant="outline" size="sm">
                                {{ $t['back_home'] }}
                            </x-ui.button>
                        </div>
                    </x-ui.card>
                @elseif ($pendingInvoice)
                    {{-- STATE: MENUNGGU VERIFIKASI ADMIN --}}
                    <x-ui.card class="space-y-5 p-6 sm:p-8">
                        <div>
                            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm">{{ $t['pending_eyebrow'] }}</p>
                            <h2 class="font-display mt-1 text-3xl text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['pending_title'] }}</h2>
                            <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ $t['pending_body'] }}</p>
                        </div>

                        <div class="grid gap-3 rounded-xl border border-hairline bg-canvas p-4 text-xs sm:grid-cols-2">
                            <div>
                                <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['col_invoice'] }}</p>
                                <p class="mt-1 font-mono font-medium text-ink" dir="ltr">{{ $pendingInvoice->invoice_number }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['col_type'] }}</p>
                                <p class="mt-1 font-medium text-ink">{{ $t['type_' . $pendingInvoice->type] ?? strtoupper($pendingInvoice->type) }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['col_amount'] }}</p>
                                <p class="mt-1 font-mono text-sm font-medium text-ink" dir="ltr">
                                    Rp {{ number_format((int) $pendingInvoice->amount, 0, ',', '.') }}
                                </p>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['sender_bank'] }}</p>
                                <p class="mt-1 text-ink">{{ $pendingMeta['bank'] ?? '—' }} · {{ $pendingMeta['sender'] ?? '—' }}</p>
                            </div>
                            @if ($pendingProof)
                                <div class="border-t border-hairline pt-3 sm:col-span-2">
                                    <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['proof_file_lbl'] }}</p>
                                    <p class="mt-1 truncate font-mono text-[11px] text-ink-muted" dir="ltr">
                                        {{ $pendingProof->original_name }} · {{ number_format($pendingProof->file_size / 1024, 1) }} KB
                                    </p>
                                </div>
                            @endif
                        </div>

                        <p class="text-xs text-ink-soft">{{ $t['need_help'] }} <span class="font-mono text-ink-muted" dir="ltr">{{ $contactPhoneOffice }}</span></p>
                    </x-ui.card>
                @elseif ($isCancelled)
                    {{-- STATE: DIBATALKAN --}}
                    <x-ui.card class="space-y-4 p-6 sm:p-8">
                        <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-red-700 dark:text-red-400">{{ $t['cancelled_eyebrow'] }}</p>
                        <h2 class="font-display text-3xl text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['cancelled_title'] }}</h2>
                        <p class="text-sm leading-relaxed text-ink-muted">{{ $t['cancelled_body'] }}</p>
                        <div class="pt-2">
                            @if ($booking->package)
                                <x-ui.button href="{{ route('packages.show', ['locale' => $locale, 'slug' => $booking->package->slug]) }}" size="sm">
                                    {{ $t['back_package'] }}
                                </x-ui.button>
                            @else
                                <x-ui.button href="{{ route('home', ['locale' => $locale]) }}#paket" size="sm">
                                    {{ $t['back_home'] }}
                                </x-ui.button>
                            @endif
                        </div>
                    </x-ui.card>
                @elseif ($isExpired)
                    {{-- STATE: KEDALUWARSA --}}
                    <x-ui.card class="space-y-4 p-6 sm:p-8">
                        <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-red-700 dark:text-red-400">{{ $t['expired_eyebrow'] }}</p>
                        <h2 class="font-display text-3xl text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['expired_title'] }}</h2>
                        <p class="text-sm leading-relaxed text-ink-muted">{{ $t['expired_body'] }}</p>
                        <div class="pt-2">
                            @if ($booking->package)
                                <x-ui.button href="{{ route('packages.show', ['locale' => $locale, 'slug' => $booking->package->slug]) }}" size="sm">
                                    {{ $t['back_package'] }}
                                </x-ui.button>
                            @else
                                <x-ui.button href="{{ route('home', ['locale' => $locale]) }}#paket" size="sm">
                                    {{ $t['back_home'] }}
                                </x-ui.button>
                            @endif
                        </div>
                    </x-ui.card>
                @else
                    {{-- STATE: AKTIF — BANNER PENOLAKAN JIKA ADA --}}
                    @if ($rejectedProof)
                        <div class="space-y-2 rounded-2xl border border-red-700/35 bg-red-500/10 p-5 text-start">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-red-700 dark:text-red-400">
                                {{ $t['rejected_eyebrow'] }}
                            </p>
                            <h2 class="text-base font-semibold text-ink">{{ $t['rejected_title'] }}</h2>
                            <p class="text-xs leading-relaxed text-ink-muted">{{ $t['rejected_body'] }}</p>
                            <div class="mt-2 rounded-xl border border-red-700/25 bg-canvas/80 p-3.5 text-xs">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-ink-soft">
                                    {{ $t['rejected_reason_label'] }}
                                </p>
                                <p class="mt-1 font-medium text-red-700 dark:text-red-400">
                                    {{ $rejectedProof->rejection_reason }}
                                </p>
                                @if ($rejectedInvoice)
                                    <p class="mt-2 font-mono text-[10px] text-ink-soft" dir="ltr">
                                        {{ $t['rejected_prev_inv'] }}: {{ $rejectedInvoice->invoice_number }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    @endif

                    {{-- 1. Skema DP / Pelunasan --}}
                    <x-ui.card class="space-y-4 p-6 sm:p-7">
                        @if ($allowDp)
                            <div class="space-y-1">
                                <h2 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">{{ $t['scheme_title'] }}</h2>
                                <p class="text-xs text-ink-muted">
                                    {{ $t['room_' . $booking->room_type] ?? ucfirst($booking->room_type) }} · {{ $t['pax'] }}:
                                    <span class="font-mono text-ink" dir="ltr">{{ $booking->pax_count }} × Rp {{ number_format((int) $booking->unit_price, 0, ',', '.') }}</span>
                                    <span class="text-ink-soft">=</span>
                                    <span class="font-mono font-medium text-ink" dir="ltr">Rp {{ number_format((int) $booking->total_amount, 0, ',', '.') }}</span>
                                </p>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <button
                                    type="button"
                                    wire:click="selectScheme('dp')"
                                    class="flex flex-col justify-between rounded-xl border p-4 text-start transition-all {{ $effectiveScheme === 'dp' ? 'border-primary bg-primary text-primary-ink' : 'border-hairline bg-canvas text-ink hover:border-hairline-strong' }}"
                                >
                                    <div>
                                        <p class="text-xs font-semibold">{{ $t['scheme_dp_title'] }}</p>
                                        <p class="mt-1 text-[11px] leading-relaxed {{ $effectiveScheme === 'dp' ? 'text-primary-ink/75' : 'text-ink-muted' }}">
                                            {{ $t['scheme_dp_desc'] }}
                                        </p>
                                    </div>
                                    <p class="mt-4 font-mono text-lg font-medium" dir="ltr">
                                        Rp {{ number_format($dpAmount, 0, ',', '.') }}
                                    </p>
                                </button>

                                <button
                                    type="button"
                                    wire:click="selectScheme('settlement')"
                                    class="flex flex-col justify-between rounded-xl border p-4 text-start transition-all {{ $effectiveScheme === 'settlement' ? 'border-primary bg-primary text-primary-ink' : 'border-hairline bg-canvas text-ink hover:border-hairline-strong' }}"
                                >
                                    <div>
                                        <p class="text-xs font-semibold">{{ $t['scheme_full_title'] }}</p>
                                        <p class="mt-1 text-[11px] leading-relaxed {{ $effectiveScheme === 'settlement' ? 'text-primary-ink/75' : 'text-ink-muted' }}">
                                            {{ $t['scheme_full_desc'] }}
                                        </p>
                                    </div>
                                    <p class="mt-4 font-mono text-lg font-medium" dir="ltr">
                                        Rp {{ number_format($remainingAmount, 0, ',', '.') }}
                                    </p>
                                </button>
                            </div>
                        @else
                            <div class="space-y-1">
                                <h2 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">
                                    {{ (int) $booking->paid_amount > 0 ? $t['scheme_remain_heading'] : $t['scheme_full_title'] }}
                                </h2>
                                <p class="text-xs leading-relaxed text-ink-muted">
                                    @if ((int) $booking->paid_amount > 0)
                                        {{ str_replace(':paid', 'Rp ' . number_format((int) $booking->paid_amount, 0, ',', '.'), $t['scheme_dp_verified_note']) }}
                                    @else
                                        {{ $t['scheme_full_desc'] }}
                                    @endif
                                </p>
                            </div>

                            <div class="space-y-2 rounded-xl border border-hairline bg-canvas p-4 text-xs sm:p-5">
                                <div class="flex justify-between gap-3">
                                    <span class="text-ink-soft">{{ $t['room'] }} &amp; {{ $t['pax'] }}</span>
                                    <span class="text-end text-ink">
                                        {{ $t['room_' . $booking->room_type] ?? ucfirst($booking->room_type) }} ·
                                        <span class="font-mono" dir="ltr">{{ $booking->pax_count }} × Rp {{ number_format((int) $booking->unit_price, 0, ',', '.') }}</span>
                                    </span>
                                </div>
                                <div class="flex justify-between gap-3">
                                    <span class="text-ink-soft">{{ $t['total'] }}</span>
                                    <span class="font-mono font-medium text-ink" dir="ltr">
                                        Rp {{ number_format((int) $booking->total_amount, 0, ',', '.') }}
                                    </span>
                                </div>
                                @if ((int) $booking->paid_amount > 0)
                                    <div class="flex justify-between gap-3">
                                        <span class="text-ink-soft">{{ $t['paid'] }}</span>
                                        <span class="font-mono text-ink-muted" dir="ltr">
                                            − Rp {{ number_format((int) $booking->paid_amount, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endif
                                <div class="flex items-baseline justify-between gap-3 border-t border-hairline pt-3">
                                    <span class="font-semibold text-ink">{{ $t['remaining'] }}</span>
                                    <span class="font-mono text-xl font-medium text-warm" dir="ltr">
                                        Rp {{ number_format($remainingAmount, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @endif
                    </x-ui.card>

                    {{-- 2. Rekening Transfer & Salin (aman di HTTP lokal) --}}
                    <x-ui.card
                        class="space-y-5 p-6 sm:p-7"
                        x-data="{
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
                        }"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">{{ $t['transfer_title'] }}</h2>
                            @if ($booking->expires_at && $booking->paid_amount === 0)
                                <span class="font-mono text-[11px] text-warm" dir="ltr">
                                    {{ $t['due_label'] }}: {{ $booking->expires_at->format('d M Y, H:i') }}
                                </span>
                            @endif
                        </div>

                        <div class="rounded-xl border border-warm/40 bg-canvas p-4 sm:p-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-ink-soft">{{ $t['transfer_amount'] }}</p>
                                    <p class="mt-1 font-mono text-2xl font-medium text-ink sm:text-3xl" dir="ltr">
                                        Rp {{ number_format($payableAmount, 0, ',', '.') }}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    @click="copyText(@js((string) $payableAmount), 'amount')"
                                    class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-surface-alt"
                                >
                                    <span x-show="copiedKey !== 'amount' && copyFailedKey !== 'amount'">{{ $t['copy'] }}</span>
                                    <span x-show="copiedKey === 'amount'" x-cloak class="text-warm">{{ $t['copied'] }}</span>
                                    <span x-show="copyFailedKey === 'amount'" x-cloak class="text-red-700 dark:text-red-400">{{ $t['copy_failed'] }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="divide-y divide-hairline rounded-xl border border-hairline bg-canvas text-xs">
                            <div class="flex items-center justify-between gap-3 p-4">
                                <div>
                                    <p class="text-[10px] uppercase tracking-wider text-ink-soft">Bank</p>
                                    <p class="mt-0.5 text-sm font-medium text-ink">{{ $bankName }}</p>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 p-4">
                                <div>
                                    <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['account_number'] }}</p>
                                    <p class="mt-0.5 font-mono text-base font-medium text-ink" dir="ltr">{{ $bankAccountNumber }}</p>
                                </div>
                                <button
                                    type="button"
                                    @click="copyText(@js(preg_replace('/\s+/', '', $bankAccountNumber)), 'rek')"
                                    class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-surface-alt"
                                >
                                    <span x-show="copiedKey !== 'rek' && copyFailedKey !== 'rek'">{{ $t['copy'] }}</span>
                                    <span x-show="copiedKey === 'rek'" x-cloak class="text-warm">{{ $t['copied'] }}</span>
                                    <span x-show="copyFailedKey === 'rek'" x-cloak class="text-red-700 dark:text-red-400">{{ $t['copy_failed'] }}</span>
                                </button>
                            </div>
                            <div class="p-4">
                                <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['account_holder'] }}</p>
                                <p class="mt-0.5 text-sm font-medium text-ink">{{ $bankAccountHolder }}</p>
                            </div>
                        </div>

                        <p class="text-[11px] leading-relaxed text-ink-soft">{{ $t['method_manual_note'] }}</p>
                    </x-ui.card>

                    {{-- 3. Form Upload Bukti Transfer --}}
                    <x-ui.card class="space-y-5 p-6 sm:p-7">
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">{{ $t['upload_title'] }}</h2>
                            <p class="mt-1 text-xs text-ink-muted">{{ $t['upload_subtitle'] }}</p>
                        </div>

                        <form wire:submit="submitProof" class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['sender_bank'] }} *</label>
                                <input
                                    type="text"
                                    maxlength="40"
                                    wire:model="senderBank"
                                    placeholder="{{ $t['sender_bank_ph'] }}"
                                    class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                >
                                @error('senderBank') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['transfer_date'] }} *</label>
                                <input
                                    type="date"
                                    wire:model="transferDate"
                                    max="{{ now()->format('Y-m-d') }}"
                                    class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink focus:border-primary focus:outline-none"
                                >
                                @error('transferDate') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['sender_name'] }} *</label>
                                <input
                                    type="text"
                                    maxlength="65"
                                    wire:model="senderName"
                                    placeholder="{{ $t['sender_name_ph'] }}"
                                    class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                >
                                @error('senderName') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['proof_label'] }} *</label>
                                <input
                                    type="file"
                                    wire:model="proofFile"
                                    accept="image/jpeg,image/png,image/webp,application/pdf"
                                    class="block w-full rounded-lg border border-dashed border-hairline-strong bg-canvas p-3 text-xs text-ink-muted file:me-3 file:rounded-lg file:border file:border-hairline-strong file:bg-surface file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink"
                                >
                                <p class="mt-1.5 text-[11px] text-ink-soft">{{ $t['proof_hint'] }}</p>
                                <p wire:loading wire:target="proofFile" class="mt-1 text-xs font-medium text-warm">{{ $t['uploading'] }}</p>

                                @if ($proofFile)
                                    <div class="mt-3 rounded-lg border border-hairline bg-canvas p-3 text-xs">
                                        @if (str_starts_with($proofFile->getMimeType() ?? '', 'image/'))
                                            <img src="{{ $proofFile->temporaryUrl() }}" alt="Receipt preview" class="mb-2 max-h-48 rounded-lg object-contain">
                                        @endif
                                        <p class="truncate font-mono text-[11px] text-ink-muted" dir="ltr">
                                            {{ $proofFile->getClientOriginalName() }} · {{ number_format($proofFile->getSize() / 1024, 1) }} KB
                                        </p>
                                    </div>
                                @endif
                                @error('proofFile') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="pt-2 sm:col-span-2">
                                <x-ui.button type="submit" size="lg" wire:loading.attr="disabled" wire:target="submitProof,proofFile" class="w-full">
                                    <span wire:loading.remove wire:target="submitProof">{{ $t['submit_btn'] }}</span>
                                    <span wire:loading wire:target="submitProof">{{ $t['submitting'] }}</span>
                                </x-ui.button>
                            </div>
                        </form>
                    </x-ui.card>
                @endif

                {{-- RIWAYAT INVOICE --}}
                @if ($invoices->isNotEmpty())
                    <x-ui.card padding="p-0" class="overflow-hidden">
                        <div class="border-b border-hairline px-5 py-4">
                            <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">{{ $t['history_title'] }}</h2>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-start text-xs">
                                <thead class="bg-surface-alt/50 text-[10px] uppercase tracking-[0.14em] text-ink-soft">
                                    <tr>
                                        <th class="px-5 py-3 text-start font-medium">{{ $t['col_invoice'] }}</th>
                                        <th class="px-5 py-3 text-start font-medium">{{ $t['col_type'] }}</th>
                                        <th class="px-5 py-3 text-start font-medium">{{ $t['col_amount'] }}</th>
                                        <th class="px-5 py-3 text-end font-medium">{{ $t['col_status'] }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-hairline">
                                    @foreach ($invoices as $inv)
                                        @php
                                            $linkedProof = $inv->status === 'void' ? $this->findLinkedProof($booking, $inv) : null;
                                        @endphp
                                        <tr wire:key="inv-{{ $inv->id }}">
                                            <td class="px-5 py-3.5 font-mono text-[11px] text-ink" dir="ltr">{{ $inv->invoice_number }}</td>
                                            <td class="px-5 py-3.5 text-ink-muted">{{ $t['type_' . $inv->type] ?? strtoupper($inv->type) }}</td>
                                            <td class="px-5 py-3.5 font-mono text-ink" dir="ltr">
                                                Rp {{ number_format((int) $inv->amount, 0, ',', '.') }}
                                            </td>
                                            <td class="px-5 py-3.5 text-end">
                                                <x-ui.badge variant="{{ $inv->status === 'paid' ? 'ink' : ($inv->status === 'pending' ? 'warm' : 'muted') }}">
                                                    {{ $t['status_' . $inv->status] ?? ucfirst($inv->status) }}
                                                </x-ui.badge>
                                                @if ($linkedProof?->status === 'rejected' && $linkedProof->rejection_reason)
                                                    <p class="mt-1 text-[10px] text-red-700 dark:text-red-400">
                                                        {{ $t['rejected_reason_label'] }}: {{ $linkedProof->rejection_reason }}
                                                    </p>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </x-ui.card>
                @endif
            </div>

            {{-- RIGHT COLUMN: STICKY BOOKING SUMMARY --}}
            <div class="text-start lg:sticky lg:top-24 lg:col-span-5">
                <x-ui.card class="space-y-5 p-6 sm:p-7">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">{{ $t['summary_title'] }}</h2>

                    @if ($booking->package?->coverImageUrl())
                        <div class="aspect-[16/9] w-full overflow-hidden rounded-xl bg-surface-alt">
                            <img
                                src="{{ $booking->package->coverImageUrl() }}"
                                alt="{{ $packageName }}"
                                class="h-full w-full object-cover"
                            >
                        </div>
                    @endif

                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-soft">{{ $t['program'] }}</span>
                            <span class="text-end font-medium text-ink">{{ $packageName }}</span>
                        </div>
                        @if ($booking->departure)
                            <div class="flex justify-between gap-3">
                                <span class="text-ink-soft">{{ $t['departure'] }}</span>
                                <span class="font-mono text-ink" dir="ltr">
                                    {{ $booking->departure->departure_date?->format('d M Y') }}
                                </span>
                            </div>
                        @endif
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-soft">{{ $t['room'] }}</span>
                            <span class="text-ink">{{ $t['room_' . $booking->room_type] ?? ucfirst($booking->room_type) }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-soft">{{ $t['pax'] }}</span>
                            <span class="font-mono text-ink" dir="ltr">{{ $booking->pax_count }}</span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-soft">{{ $t['unit_price'] }}</span>
                            <span class="font-mono text-ink" dir="ltr">
                                Rp {{ number_format((int) $booking->unit_price, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2 border-t border-hairline pt-4 text-xs">
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-soft">{{ $t['total'] }}</span>
                            <span class="font-mono text-sm font-medium text-ink" dir="ltr">
                                Rp {{ number_format((int) $booking->total_amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex justify-between gap-3">
                            <span class="text-ink-soft">{{ $t['paid'] }}</span>
                            <span class="font-mono text-ink-muted" dir="ltr">
                                {{ (int) $booking->paid_amount > 0 ? '− ' : '' }}Rp {{ number_format((int) $booking->paid_amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-baseline justify-between gap-3 border-t border-hairline pt-3">
                            <span class="font-medium text-ink">{{ $t['remaining'] }}</span>
                            <span class="font-mono text-lg font-medium {{ $remainingAmount > 0 ? 'text-warm' : 'text-ink' }}" dir="ltr">
                                Rp {{ number_format($remainingAmount, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-1.5 border-t border-hairline pt-4 text-xs text-ink-muted">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">{{ $t['contact'] }}</p>
                        <p class="text-ink">{{ $contactName }}</p>
                        <p class="font-mono" dir="ltr">{{ $contactPhone }}</p>
                        @if ($contactEmail !== '—')
                            <p dir="ltr">{{ $contactEmail }}</p>
                        @endif
                    </div>

                    @if ($booking->paid_amount === 0 && $booking->expires_at && !$isExpired && !$isCancelled && !$pendingInvoice)
                        <p class="rounded-lg border border-hairline bg-canvas px-3.5 py-2.5 text-[11px] leading-relaxed text-ink-soft">
                            {{ $t['seats_held'] }}
                        </p>
                    @endif

                    <div class="border-t border-hairline pt-4 text-[11px] text-ink-soft">
                        <p class="font-medium text-ink-muted">{{ $t['need_help'] }}</p>
                        <p class="mt-1 font-mono" dir="ltr">{{ $contactPhoneOffice }} · {{ $contactEmailOffice }}</p>
                    </div>
                </x-ui.card>
            </div>
        </div>
    </div>
</div>