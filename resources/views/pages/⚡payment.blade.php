<?php

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\Invoice;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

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
        if (! $user) {
            return false;
        }

        return $user->id === $booking->user_id || $user->hasRole(['admin', 'sales']);
    }

    private function maskPhone(?string $phone): string
    {
        if (! $phone) {
            return '—';
        }
        $clean = trim($phone);
        $len = strlen($clean);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return substr($clean, 0, 5) . str_repeat('*', max(3, $len - 8)) . substr($clean, -3);
    }

    private function maskEmail(?string $email): string
    {
        if (! $email || ! str_contains($email, '@')) {
            return '—';
        }
        [$local, $domain] = explode('@', $email, 2);
        $prefix = substr($local, 0, min(2, strlen($local)));

        return $prefix . '***@' . $domain;
    }

    private function parseGatewayRef(?string $ref): array
    {
        if (! $ref) {
            return ['bank' => '—', 'sender' => '—', 'date' => '—'];
        }

        $parts = explode('|', $ref);
        if (count($parts) >= 4 && str_starts_with($parts[0], 'DOC:')) {
            return [
                'bank' => trim($parts[1]) ?: '—',
                'sender' => trim($parts[2]) ?: '—',
                'date' => trim($parts[3]) ?: '—',
            ];
        }

        return ['bank' => $ref, 'sender' => '—', 'date' => '—'];
    }

    public function selectScheme(string $scheme): void
    {
        $this->flashError = null;

        if (! in_array($scheme, ['dp', 'settlement'], true)) {
            return;
        }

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

            if (in_array($booking->status, ['cancelled', 'expired'], true)) {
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
            'senderBank' => ['required', 'string', 'max:60'],
            'senderName' => ['required', 'string', 'max:120'],
            'transferDate' => ['required', 'date', 'before_or_equal:today'],
            'proofFile' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'senderBank.required' => $locale === 'en' ? 'Sender bank name is required.' : ($locale === 'ar' ? 'اسم البنك المُحوِّل مطلوب.' : 'Nama bank pengirim wajib diisi.'),
            'senderName.required' => $locale === 'en' ? 'Account holder name is required.' : ($locale === 'ar' ? 'اسم صاحب الحساب مطلوب.' : 'Nama pemilik rekening pengirim wajib diisi.'),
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

                if (in_array($booking->status, ['cancelled', 'expired'], true)
                    || ($booking->paid_amount === 0 && $booking->expires_at && $booking->expires_at->isPast())) {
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

                // Direct assignment agar aman terhadap variasi $fillable pada model BookingDocument
                $doc = new BookingDocument();
                $doc->booking_id = $booking->id;
                $doc->uploaded_by = auth()->id();
                $doc->document_type = 'payment_proof';
                $doc->original_name = Str::limit($this->proofFile->getClientOriginalName(), 250, '');
                $doc->disk = 'local';
                $doc->storage_path = $storedPath;
                $doc->mime_type = Str::limit($this->proofFile->getMimeType() ?: 'application/octet-stream', 100, '');
                $doc->file_size = (int) $this->proofFile->getSize();
                $doc->checksum_sha256 = $checksum;
                $doc->status = 'pending';
                $doc->save();

                $cleanBank = trim(str_replace('|', ' ', $validated['senderBank']));
                $cleanSender = trim(str_replace('|', ' ', $validated['senderName']));
                $cleanDate = trim($validated['transferDate']);
                $gatewayRef = Str::limit("DOC:{$doc->id}|{$cleanBank}|{$cleanSender}|{$cleanDate}", 120, '');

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
                'scheme_dp_desc' => "Lock your departure seats now; settle the remaining balance later.",
                'scheme_full_title' => 'Full Settlement (100%)',
                'scheme_full_desc' => 'Pay the entire balance once with no remaining installments.',
                'scheme_remain_title' => 'Remaining Settlement',
                'scheme_remain_desc' => 'Complete the remaining balance after your verified DP.',
                'transfer_title' => 'Official Transfer Account',
                'transfer_amount' => 'Exact Transfer Amount',
                'account_number' => 'Account Number',
                'account_holder' => 'Account Holder',
                'copy' => 'Copy',
                'copied' => 'Copied',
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
                'paid_eyebrow' => 'Payment Complete',
                'paid_title' => 'Paid in Full',
                'paid_body' => 'Thank you. Your booking is settled in full. Our concierge team will reach out with your private portal invite.',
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
                'status_void' => 'Void',
                'status_refunded' => 'Refunded',
                'booking_pending_payment' => 'Awaiting Payment',
                'booking_pending_verification' => 'Pending Verification',
                'booking_partially_paid' => 'DP Paid',
                'booking_confirmed' => 'Confirmed',
                'booking_paid' => 'Paid',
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
                'transfer_title' => 'الحساب البنكي الرسمي',
                'transfer_amount' => 'المبلغ المطلوب تحويله',
                'account_number' => 'رقم الحساب',
                'account_holder' => 'اسم المستفيد',
                'copy' => 'نسخ',
                'copied' => 'تم النسخ',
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
                'paid_eyebrow' => 'مكتمل السداد',
                'paid_title' => 'تم الدفع بالكامل',
                'paid_body' => 'شكراً لك. تم تأكيد سداد الحجز بالكامل وسيتواصل معك فريقنا لدعوة البوابة الخاصة.',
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
                'status_void' => 'ملغى',
                'status_refunded' => 'مسترد',
                'booking_pending_payment' => 'بانتظار الدفع',
                'booking_pending_verification' => 'قيد التحقق',
                'booking_partially_paid' => 'مدفوع العربون',
                'booking_confirmed' => 'مؤكد',
                'booking_paid' => 'مدفوع',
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
                'transfer_title' => 'Rekening Transfer Resmi',
                'transfer_amount' => 'Nominal yang Harus Ditransfer',
                'account_number' => 'Nomor Rekening',
                'account_holder' => 'Atas Nama',
                'copy' => 'Salin',
                'copied' => 'Tersalin',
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
                'paid_eyebrow' => 'Pembayaran Selesai',
                'paid_title' => 'Pembayaran Lunas',
                'paid_body' => 'Terima kasih. Seluruh tagihan sudah terverifikasi lunas. Tim concierge akan mengirimkan undangan Portal Jamaah untuk upload dokumen.',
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
                'status_paid' => 'Lunas',
                'status_expired' => 'Kedaluwarsa',
                'status_void' => 'Dibatalkan',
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
        $latestProof = $booking->documents
            ->where('document_type', 'payment_proof')
            ->sortByDesc('id')
            ->first();

        $isPaid = $remainingAmount <= 0 || in_array($booking->status, ['paid'], true);
        $isExpired = ! $isPaid && ! $pendingInvoice && (
            in_array($booking->status, ['cancelled', 'expired'], true)
            || ($booking->paid_amount === 0 && $booking->expires_at && $booking->expires_at->isPast())
        );

        $fullAccess = $this->canViewFullContact($booking);
        $contactName = $fullAccess
            ? ($booking->lead?->full_name ?? '—')
            : ($booking->lead?->full_name ? Str::limit($booking->lead->full_name, 18) : '—');
        $contactPhone = $fullAccess
            ? ($booking->lead?->phone ?? '—')
            : $this->maskPhone($booking->lead?->phone);
        $contactEmail = $fullAccess
            ? ($booking->lead?->email ?? '—')
            : $this->maskEmail($booking->lead?->email);

        $t = $this->labels($locale, $dpPercent);
        $pendingMeta = $pendingInvoice ? $this->parseGatewayRef($pendingInvoice->gateway_reference) : null;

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
            'latestProof' => $latestProof,
            'isPaid' => $isPaid,
            'isExpired' => $isExpired,
            'contactName' => $contactName,
            'contactPhone' => $contactPhone,
            'contactEmail' => $contactEmail,
            'bankName' => $settings['bank_name'],
            'bankAccountNumber' => $settings['bank_account_number'],
            'bankAccountHolder' => $settings['bank_account_holder'],
            'contactPhoneOffice' => $settings['contact_phone'],
            'contactEmailOffice' => $settings['contact_email'],
        ])->layout('layouts.app')->title($t['title'] . ' — ' . $booking->booking_code . ' · ' . $settings['brand_wordmark']);
    }
};
?>

<div class="pt-28 pb-20 sm:pt-32 sm:pb-24">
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
                        <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm">{{ $t['paid_eyebrow'] }}</p>
                        <h2 class="font-display text-3xl text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['paid_title'] }}</h2>
                        <p class="text-sm leading-relaxed text-ink-muted">{{ $t['paid_body'] }}</p>
                        <div class="pt-2">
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
                            @if ($latestProof)
                                <div class="sm:col-span-2 border-t border-hairline pt-3">
                                    <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['proof_file_lbl'] }}</p>
                                    <p class="mt-1 truncate font-mono text-[11px] text-ink-muted" dir="ltr">
                                        {{ $latestProof->original_name }} · {{ number_format($latestProof->file_size / 1024, 1) }} KB
                                    </p>
                                </div>
                            @endif
                        </div>

                        <p class="text-xs text-ink-soft">{{ $t['need_help'] }} <span class="font-mono text-ink-muted" dir="ltr">{{ $contactPhoneOffice }}</span></p>
                    </x-ui.card>
                @elseif ($isExpired)
                    {{-- STATE: KEDALUWARSA / DIBATALKAN --}}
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
                    {{-- STATE: AKTIF — PILIH SKEMA & TRANSFER MANUAL --}}
                    {{-- 1. Skema DP / Pelunasan --}}
                    <x-ui.card class="space-y-4 p-6 sm:p-7">
                        <h2 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">{{ $t['scheme_title'] }}</h2>

                        <div class="grid gap-3 {{ $allowDp ? 'sm:grid-cols-2' : '' }}">
                            @if ($allowDp)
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
                            @endif

                            <button
                                type="button"
                                wire:click="selectScheme('settlement')"
                                class="flex flex-col justify-between rounded-xl border p-4 text-start transition-all {{ $effectiveScheme === 'settlement' ? 'border-primary bg-primary text-primary-ink' : 'border-hairline bg-canvas text-ink hover:border-hairline-strong' }}"
                            >
                                <div>
                                    <p class="text-xs font-semibold">{{ $allowDp ? $t['scheme_full_title'] : $t['scheme_remain_title'] }}</p>
                                    <p class="mt-1 text-[11px] leading-relaxed {{ $effectiveScheme === 'settlement' ? 'text-primary-ink/75' : 'text-ink-muted' }}">
                                        {{ $allowDp ? $t['scheme_full_desc'] : $t['scheme_remain_desc'] }}
                                    </p>
                                </div>
                                <p class="mt-4 font-mono text-lg font-medium" dir="ltr">
                                    Rp {{ number_format($remainingAmount, 0, ',', '.') }}
                                </p>
                            </button>
                        </div>
                    </x-ui.card>

                    {{-- 2. Rekening Transfer & Salin --}}
                    <x-ui.card
                        class="space-y-5 p-6 sm:p-7"
                        x-data="{
                            copiedKey: null,
                            copyText(val, key) {
                                if (navigator.clipboard && navigator.clipboard.writeText) {
                                    navigator.clipboard.writeText(val);
                                }
                                this.copiedKey = key;
                                setTimeout(() => { if (this.copiedKey === key) this.copiedKey = null; }, 1800);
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
                                    @click="copyText('{{ $payableAmount }}', 'amount')"
                                    class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-surface-alt"
                                >
                                    <span x-show="copiedKey !== 'amount'">{{ $t['copy'] }}</span>
                                    <span x-show="copiedKey === 'amount'" x-cloak class="text-warm">{{ $t['copied'] }}</span>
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
                                    @click="copyText('{{ preg_replace('/\s+/', '', $bankAccountNumber) }}', 'rek')"
                                    class="rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-surface-alt"
                                >
                                    <span x-show="copiedKey !== 'rek'">{{ $t['copy'] }}</span>
                                    <span x-show="copiedKey === 'rek'" x-cloak class="text-warm">{{ $t['copied'] }}</span>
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
                                Rp {{ number_format((int) $booking->paid_amount, 0, ',', '.') }}
                            </span>
                        </div>
                        <div class="flex items-baseline justify-between gap-3 border-t border-hairline pt-3">
                            <span class="font-medium text-ink">{{ $t['remaining'] }}</span>
                            <span class="font-mono text-lg font-medium text-warm" dir="ltr">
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

                    @if ($booking->paid_amount === 0 && $booking->expires_at && ! $isExpired && ! $pendingInvoice)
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