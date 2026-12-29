<?php

use App\Models\Booking;
use App\Models\BookingDocument;
use App\Models\BookingPilgrim;
use App\Models\Invoice;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    #[Locked]
    public ?int $selectedBookingId = null;

    // Upload dokumen keberangkatan
    public string $docType = 'ktp';
    public string $docPilgrimId = '';
    public $docFile = null;

    public ?string $flashSuccess = null;
    public ?string $flashError = null;

    public function mount(): void
    {
        $first = Booking::where('user_id', Auth::id())->latest('id')->first();
        $this->selectedBookingId = $first?->id;
    }

    #[On('manifest-updated')]
    public function handleManifestUpdated(): void
    {
        if ($this->docPilgrimId !== '' && $this->selectedBookingId) {
            $stillExists = ctype_digit(trim($this->docPilgrimId))
                && BookingPilgrim::query()
                    ->where('id', (int) trim($this->docPilgrimId))
                    ->where('booking_id', $this->selectedBookingId)
                    ->exists();

            if (!$stillExists) {
                $this->docPilgrimId = '';
            }
        }
    }

    public function selectBooking(int $bookingId): void
    {
        $exists = Booking::where('id', $bookingId)
            ->where('user_id', Auth::id())
            ->exists();

        if (!$exists) {
            return;
        }

        $this->selectedBookingId = $bookingId;
        $this->reset(['docFile', 'docPilgrimId']);
        $this->flashSuccess = null;
        $this->flashError = null;
        $this->resetValidation();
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

        return null;
    }

    public function uploadDocument(AuditLogService $audit): void
    {
        $this->flashSuccess = null;
        $this->flashError = null;
        $locale = app()->getLocale();

        $user = Auth::user();
        abort_unless($user && $user->hasRole('jamaah'), 403);
        $user->loadMissing('role');

        if (!$this->selectedBookingId) {
            return;
        }

        $throttleKey = 'portal-doc:' . $user->id;
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->flashError = match ($locale) {
                'en' => "Too many uploads. Please wait {$seconds} seconds.",
                'ar' => "عدد كبير من محاولات الرفع. يُرجى الانتظار {$seconds} ثانية.",
                default => "Terlalu banyak percobaan unggah. Mohon tunggu {$seconds} detik.",
            };

            return;
        }

        $validated = $this->validate([
            'docType' => ['required', Rule::in(['ktp', 'passport', 'kk', 'vaccine_meningitis', 'photo', 'other'])],
            'docPilgrimId' => ['nullable', 'string'],
            'docFile' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'docFile.required' => $locale === 'en' ? 'Please choose a file first.' : ($locale === 'ar' ? 'يُرجى اختيار ملف أولاً.' : 'Pilih file dokumen terlebih dahulu.'),
            'docFile.mimes' => $locale === 'en' ? 'Allowed formats: JPG, PNG, WebP, or PDF.' : ($locale === 'ar' ? 'الصيغ المسموحة: JPG أو PNG أو WebP أو PDF.' : 'Format file harus JPG, PNG, WebP, atau PDF.'),
            'docFile.max' => $locale === 'en' ? 'Maximum file size is 4 MB.' : ($locale === 'ar' ? 'الحد الأقصى لحجم الملف 4 ميجابايت.' : 'Ukuran file maksimal 4 MB.'),
        ]);

        $pilgrimId = null;
        $rawPilgrimId = trim((string) ($validated['docPilgrimId'] ?? ''));
        if ($rawPilgrimId !== '') {
            if (!ctype_digit($rawPilgrimId)) {
                $this->addError('docPilgrimId', match ($locale) {
                    'en' => 'Invalid pilgrim selection.',
                    'ar' => 'اختيار المعتمر غير صالح.',
                    default => 'Pilihan jamaah tidak valid.',
                });

                return;
            }

            $pilgrimId = (int) $rawPilgrimId;
        }

        RateLimiter::hit($throttleKey, 60);

        $storedPath = null;
        $txError = null;

        try {
            DB::transaction(function () use ($user, $validated, $pilgrimId, $locale, $audit, &$storedPath, &$txError) {
                $booking = Booking::where('id', $this->selectedBookingId)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $hasPendingInvoice = $booking->invoices()->where('status', 'pending')->exists();
                $isClosed = in_array($booking->status, ['cancelled', 'expired'], true)
                    || ((int) $booking->paid_amount === 0 && $booking->expires_at && $booking->expires_at->isPast() && !$hasPendingInvoice);

                if ($isClosed) {
                    $txError = match ($locale) {
                        'en' => 'Document upload is closed for cancelled or expired bookings.',
                        'ar' => 'تم إغلاق رفع المستندات للحجوزات الملغاة أو المنتهية.',
                        default => 'Upload dokumen ditutup karena booking berstatus dibatalkan atau kedaluwarsa.',
                    };

                    return;
                }

                if ($pilgrimId !== null) {
                    $validPilgrim = BookingPilgrim::query()
                        ->where('id', $pilgrimId)
                        ->where('booking_id', $booking->id)
                        ->exists();

                    if (!$validPilgrim) {
                        $txError = match ($locale) {
                            'en' => 'The selected pilgrim does not belong to this booking.',
                            'ar' => 'المعتمر المختار لا ينتمي إلى هذا الحجز.',
                            default => 'Jamaah yang dipilih tidak terdaftar pada booking ini.',
                        };

                        return;
                    }
                }

                $storedPath = $this->docFile->store('booking-documents/' . $booking->booking_code, 'local');
                $realPath = $this->docFile->getRealPath();
                $checksum = $realPath && file_exists($realPath) ? hash_file('sha256', $realPath) : null;

                $document = BookingDocument::create([
                    'booking_id' => $booking->id,
                    'booking_pilgrim_id' => $pilgrimId,
                    'uploaded_by' => $user->id,
                    'document_type' => $validated['docType'],
                    'original_name' => Str::limit($this->docFile->getClientOriginalName(), 250, ''),
                    'disk' => 'local',
                    'storage_path' => $storedPath,
                    'mime_type' => Str::limit($this->docFile->getMimeType() ?: 'application/octet-stream', 100, ''),
                    'file_size' => (int) $this->docFile->getSize(),
                    'checksum_sha256' => $checksum,
                    'status' => 'pending',
                ]);

                $audit->log('booking_document.uploaded', $document, null, [
                    'booking_id' => $booking->id,
                    'booking_code' => $booking->booking_code,
                    'booking_pilgrim_id' => $pilgrimId,
                    'document_type' => $document->document_type,
                    'mime_type' => $document->mime_type,
                    'file_size' => $document->file_size,
                ], $user);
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

        $this->reset(['docFile']);
        $this->dispatch('booking-documents-updated');
        $this->flashSuccess = match ($locale) {
            'en' => 'Document uploaded securely and queued for team verification.',
            'ar' => 'تم رفع المستند بأمان وهو بانتظار مراجعة الفريق.',
            default => 'Dokumen berhasil diunggah secara aman dan masuk antrean verifikasi tim.',
        };
    }

    private function labels(string $locale): array
    {
        return match ($locale) {
            'en' => [
                'no_booking_title' => 'No bookings linked yet',
                'no_booking_body' => 'Once your payment is verified and linked by our concierge team, your itinerary, invoices, and document uploads will appear here.',
                'booking_summary' => 'Active Booking',
                'departure' => 'Departure',
                'room' => 'Room',
                'pax' => 'Pilgrims',
                'total' => 'Total',
                'paid' => 'Verified Paid',
                'remaining' => 'Remaining Balance',
                'pay_now' => 'Continue Payment',
                'check_verification' => 'Check Verification Status',
                'view_payment' => 'View Invoices & Receipts',
                'rejected_proof_title' => 'Latest transfer receipt was rejected',
                'rejected_proof_cta' => 'Re-upload receipt on the payment page.',
                'docs_title' => 'Travel Documents',
                'docs_sub' => 'Files are stored in private encrypted storage — visible only to you and our concierge team.',
                'docs_closed' => 'Document upload is closed because this booking is cancelled or expired. Previously uploaded files remain accessible below.',
                'doc_type' => 'Document Type',
                'doc_pilgrim' => 'For Pilgrim (Optional)',
                'doc_pilgrim_general' => 'General / shared across booking (e.g., Family Card)',
                'doc_pilgrim_empty_hint' => 'Add pilgrim profiles above first so you can link documents to each traveler.',
                'doc_unassigned' => 'Shared',
                'doc_file' => 'File (JPG / PNG / WebP / PDF, max 4 MB)',
                'uploading' => 'Uploading...',
                'upload_btn' => 'Upload Document',
                'no_docs' => 'No travel documents uploaded yet.',
                'view' => 'View',
                'download' => 'Download',
                'reason' => 'Note',
                'room_quad' => 'Quad (4)',
                'room_triple' => 'Triple (3)',
                'room_double' => 'Double (2)',
                'type_dp' => 'DP',
                'type_settlement' => 'Settlement',
                'type_installment' => 'Installment',
                'inv_unpaid' => 'Unpaid',
                'inv_pending' => 'Pending Verification',
                'inv_paid' => 'Paid',
                'inv_expired' => 'Expired',
                'inv_void' => 'Rejected / Void',
                'inv_refunded' => 'Refunded',
                'bk_pending_payment' => 'Awaiting Payment',
                'bk_pending_verification' => 'Pending Verification',
                'bk_partially_paid' => 'DP Paid',
                'bk_confirmed' => 'Confirmed',
                'bk_paid' => 'Paid in Full',
                'bk_cancelled' => 'Cancelled',
                'bk_expired' => 'Expired',
                'doc_pending' => 'Pending Review',
                'doc_verified' => 'Verified',
                'doc_rejected' => 'Rejected',
                'dt_ktp' => 'National ID (KTP)',
                'dt_passport' => 'Passport',
                'dt_kk' => 'Family Card (KK)',
                'dt_vaccine_meningitis' => 'Meningitis Vaccine',
                'dt_photo' => 'Formal Photo',
                'dt_other' => 'Other Document',
                'history_title' => 'Invoice & Payment History',
                'col_invoice' => 'Invoice',
                'col_type' => 'Type',
                'col_amount' => 'Amount',
                'col_status' => 'Status',
                'unit_price' => 'Price / Pilgrim',
            ],
            'ar' => [
                'no_booking_title' => 'لا توجد حجوزات مرتبطة بعد',
                'no_booking_body' => 'بمجرد تأكيد الدفع وربط الحجز من قبل فريقنا، ستظهر تفاصيل الرحلة والفواتير ورفع المستندات هنا.',
                'booking_summary' => 'الحجز النشط',
                'departure' => 'الموعد',
                'room' => 'الغرفة',
                'pax' => 'المعتمرون',
                'total' => 'الإجمالي',
                'paid' => 'المدفوع والمؤكد',
                'remaining' => 'المتبقي',
                'pay_now' => 'إكمال الدفع',
                'check_verification' => 'التحقق من حالة المراجعة',
                'view_payment' => 'عرض الفواتير والإيصالات',
                'rejected_proof_title' => 'تم رفض إيصال التحويل الأخير',
                'rejected_proof_cta' => 'يُرجى إعادة رفع الإيصال من صفحة الدفع.',
                'docs_title' => 'مستندات السفر',
                'docs_sub' => 'تُحفظ الملفات في مساحة خاصة لا يطلع عليها إلا أنت وفريقنا.',
                'docs_closed' => 'تم إغلاق رفع المستندات لأن هذا الحجز ملغى أو منتهي الصلاحية. تبقى الملفات المرفوعة سابقاً متاحة أدناه.',
                'doc_type' => 'نوع المستند',
                'doc_pilgrim' => 'للمعتمر (اختياري)',
                'doc_pilgrim_general' => 'عام / مشترك للحجز (مثل بطاقة العائلة)',
                'doc_pilgrim_empty_hint' => 'أضف بيانات المعتمرين أعلاه أولاً لربط المستندات بكل مسافر.',
                'doc_unassigned' => 'عام',
                'doc_file' => 'الملف (JPG / PNG / WebP / PDF، حد أقصى 4 ميجابايت)',
                'uploading' => 'جارٍ الرفع...',
                'upload_btn' => 'رفع المستند',
                'no_docs' => 'لم تُرفع أي مستندات سفر بعد.',
                'view' => 'عرض',
                'download' => 'تحميل',
                'reason' => 'السبب',
                'room_quad' => 'رباعية (4)',
                'room_triple' => 'ثلاثية (3)',
                'room_double' => 'ثنائية (2)',
                'type_dp' => 'عربون',
                'type_settlement' => 'سداد',
                'type_installment' => 'دفعة',
                'inv_unpaid' => 'غير مدفوع',
                'inv_pending' => 'قيد المراجعة',
                'inv_paid' => 'مدفوع',
                'inv_expired' => 'منتهي',
                'inv_void' => 'مرفوض / ملغى',
                'inv_refunded' => 'مسترد',
                'bk_pending_payment' => 'بانتظار الدفع',
                'bk_pending_verification' => 'قيد التحقق',
                'bk_partially_paid' => 'مدفوع العربون',
                'bk_confirmed' => 'مؤكد',
                'bk_paid' => 'مدفوع بالكامل',
                'bk_cancelled' => 'ملغى',
                'bk_expired' => 'منتهي',
                'doc_pending' => 'قيد المراجعة',
                'doc_verified' => 'معتمد',
                'doc_rejected' => 'مرفوض',
                'dt_ktp' => 'الهوية',
                'dt_passport' => 'جواز السفر',
                'dt_kk' => 'بطاقة العائلة',
                'dt_vaccine_meningitis' => 'لقاح الحمى الشوكية',
                'dt_photo' => 'صورة شخصية',
                'dt_other' => 'مستند آخر',
                'history_title' => 'سجل الفواتير والمدفوعات',
                'col_invoice' => 'الفاتورة',
                'col_type' => 'النوع',
                'col_amount' => 'المبلغ',
                'col_status' => 'الحالة',
                'unit_price' => 'السعر / معتمر',
            ],
            default => [
                'no_booking_title' => 'Belum ada booking terhubung',
                'no_booking_body' => 'Setelah pembayaran diverifikasi dan booking dihubungkan oleh tim concierge, rincian keberangkatan, tagihan, dan upload dokumen akan tampil di sini.',
                'booking_summary' => 'Booking Aktif',
                'departure' => 'Jadwal Berangkat',
                'room' => 'Tipe Kamar',
                'pax' => 'Jumlah Jamaah',
                'total' => 'Total Biaya',
                'paid' => 'Sudah Terverifikasi',
                'remaining' => 'Sisa Tagihan',
                'pay_now' => 'Lanjutkan Pembayaran',
                'check_verification' => 'Cek Status Verifikasi',
                'view_payment' => 'Lihat Invoice & Pembayaran',
                'rejected_proof_title' => 'Bukti transfer terakhir ditolak',
                'rejected_proof_cta' => 'Silakan unggah ulang bukti transfer di halaman pembayaran.',
                'docs_title' => 'Dokumen Keberangkatan',
                'docs_sub' => 'Seluruh file disimpan di penyimpanan privat — hanya dapat diakses oleh Anda dan tim concierge.',
                'docs_closed' => 'Upload dokumen ditutup karena booking berstatus dibatalkan atau kedaluwarsa. Dokumen yang pernah diunggah tetap bisa diakses di bawah.',
                'doc_type' => 'Jenis Dokumen',
                'doc_pilgrim' => 'Untuk Jamaah (Opsional)',
                'doc_pilgrim_general' => 'Umum / tidak spesifik 1 jamaah (mis. KK)',
                'doc_pilgrim_empty_hint' => 'Tambahkan data jamaah di atas terlebih dahulu agar dokumen bisa ditempel ke peserta yang sesuai.',
                'doc_unassigned' => 'Umum',
                'doc_file' => 'File Dokumen (JPG / PNG / WebP / PDF, maks. 4 MB)',
                'uploading' => 'Mengunggah...',
                'upload_btn' => 'Unggah Dokumen',
                'no_docs' => 'Belum ada dokumen keberangkatan yang diunggah.',
                'view' => 'Lihat',
                'download' => 'Unduh',
                'reason' => 'Alasan',
                'room_quad' => 'Quad (4)',
                'room_triple' => 'Triple (3)',
                'room_double' => 'Double (2)',
                'type_dp' => 'DP',
                'type_settlement' => 'Pelunasan',
                'type_installment' => 'Cicilan',
                'inv_unpaid' => 'Belum Bayar',
                'inv_pending' => 'Menunggu Verifikasi',
                'inv_paid' => 'Terbayar',
                'inv_expired' => 'Kedaluwarsa',
                'inv_void' => 'Ditolak / Batal',
                'inv_refunded' => 'Refund',
                'bk_pending_payment' => 'Menunggu Pembayaran',
                'bk_pending_verification' => 'Menunggu Verifikasi',
                'bk_partially_paid' => 'DP Terbayar',
                'bk_confirmed' => 'Terkonfirmasi',
                'bk_paid' => 'Lunas',
                'bk_cancelled' => 'Dibatalkan',
                'bk_expired' => 'Kedaluwarsa',
                'doc_pending' => 'Menunggu Cek',
                'doc_verified' => 'Terverifikasi',
                'doc_rejected' => 'Ditolak',
                'dt_ktp' => 'KTP',
                'dt_passport' => 'Paspor',
                'dt_kk' => 'Kartu Keluarga (KK)',
                'dt_vaccine_meningitis' => 'Buku Kuning / Vaksin Meningitis',
                'dt_photo' => 'Pas Foto',
                'dt_other' => 'Dokumen Lainnya',
                'history_title' => 'Riwayat Invoice & Pembayaran',
                'col_invoice' => 'Invoice',
                'col_type' => 'Skema',
                'col_amount' => 'Nominal',
                'col_status' => 'Status',
                'unit_price' => 'Harga / Jamaah',
            ],
        };
    }

    public function render()
    {
        $locale = app()->getLocale();
        $user = Auth::user()->load('role');

        $bookings = Booking::with([
            'package.translations',
            'departure',
            'pilgrims' => fn($q) => $q->orderBy('id'),
            'invoices' => fn($q) => $q->latest('id'),
            'documents' => fn($q) => $q->with('pilgrim')->latest('id'),
        ])
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        $activeBooking = $bookings->firstWhere('id', $this->selectedBookingId) ?? $bookings->first();
        if ($activeBooking && $this->selectedBookingId !== $activeBooking->id) {
            $this->selectedBookingId = $activeBooking->id;
        }

        $pilgrims = $activeBooking ? $activeBooking->pilgrims : collect();

        $travelDocs = $activeBooking
            ? $activeBooking->documents->where('document_type', '!=', 'payment_proof')->values()
            : collect();

        $hasPendingInvoice = $activeBooking
            ? $activeBooking->invoices->contains('status', 'pending')
            : false;

        $isBookingClosed = $activeBooking
            ? (
                in_array($activeBooking->status, ['cancelled', 'expired'], true)
                || ((int) $activeBooking->paid_amount === 0
                    && $activeBooking->expires_at
                    && $activeBooking->expires_at->isPast()
                    && !$hasPendingInvoice)
            )
            : true;

        $rejectedProof = null;
        if ($activeBooking && !$hasPendingInvoice && !$isBookingClosed) {
            $latestNonUnpaid = $activeBooking->invoices->first(fn($inv) => $inv->status !== 'unpaid');
            if ($latestNonUnpaid && $latestNonUnpaid->status === 'void') {
                $candidate = $this->findLinkedProof($activeBooking, $latestNonUnpaid);
                if ($candidate && $candidate->status === 'rejected') {
                    $rejectedProof = $candidate;
                }
            }
        }

        return $this->view([
            'locale' => $locale,
            't' => $this->labels($locale),
            'user' => $user,
            'bookings' => $bookings,
            'activeBooking' => $activeBooking,
            'pilgrims' => $pilgrims,
            'travelDocs' => $travelDocs,
            'hasPendingInvoice' => $hasPendingInvoice,
            'isBookingClosed' => $isBookingClosed,
            'rejectedProof' => $rejectedProof,
        ])
            ->layout('layouts.app')
            ->title(__('auth.portal_eyebrow') . ' — ' . __('ui.brand_wordmark'));
    }
};
?>

<section class="rihlah-page min-h-[85svh] px-5 pt-28 pb-20 sm:px-8">
    <div class="mx-auto max-w-[960px] space-y-8 text-start">
        <div class="flex flex-col justify-between gap-4 border-b border-hairline pb-8 sm:flex-row sm:items-end">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                    {{ __('auth.portal_eyebrow') }}
                </p>
                <h1
                    class="font-display mt-2 text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                    {{ __('auth.portal_title', ['name' => $user->name]) }}
                </h1>
                <p class="mt-2 text-sm text-ink-muted">{{ __('auth.portal_subtitle') }}</p>
            </div>

            <form method="POST" action="{{ route('logout', ['locale' => $locale]) }}">
                @csrf
                <x-ui.button type="submit" variant="outline" size="sm">
                    {{ __('auth.logout') }}
                </x-ui.button>
            </form>
        </div>

        <x-ui.card>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">
                        {{ __('auth.email_label') }}
                    </p>
                    <p dir="ltr" class="mt-1 font-mono text-sm text-ink">{{ $user->email }}</p>
                </div>
                <x-ui.badge variant="ink">{{ $user->role?->name }}</x-ui.badge>
            </div>
        </x-ui.card>

        @if ($bookings->isEmpty())
            <x-ui.card class="space-y-2 p-6">
                <h2 class="text-base font-semibold text-ink">{{ $t['no_booking_title'] }}</h2>
                <p class="text-sm leading-relaxed text-ink-muted">{{ $t['no_booking_body'] }}</p>
            </x-ui.card>
        @else
            @if ($bookings->count() > 1)
                <div class="flex flex-wrap gap-2">
                    @foreach ($bookings as $bkItem)
                        <button type="button" wire:click="selectBooking({{ $bkItem->id }})"
                            class="rounded-full border px-3.5 py-1.5 font-mono text-xs transition-colors {{ $activeBooking?->id === $bkItem->id ? 'border-primary bg-primary text-primary-ink' : 'border-hairline bg-surface text-ink-muted hover:border-hairline-strong hover:text-ink' }}"
                            dir="ltr">
                            {{ $bkItem->booking_code }}
                        </button>
                    @endforeach
                </div>
            @endif

            @if ($activeBooking)
                @php
                    $pkgName = $activeBooking->package?->translation($locale)?->name ?? $activeBooking->package?->slug ?? '—';
                    $remaining = max(0, (int) $activeBooking->total_amount - (int) $activeBooking->paid_amount);
                    $progressPct = (int) $activeBooking->total_amount > 0
                        ? min(100, (int) round(((int) $activeBooking->paid_amount / (int) $activeBooking->total_amount) * 100))
                        : 0;
                    $badgeVariant = in_array($activeBooking->status, ['paid', 'confirmed'], true)
                        ? 'ink'
                        : (in_array($activeBooking->status, ['partially_paid', 'pending_verification'], true) ? 'warm' : 'muted');
                    $isVerifying = $hasPendingInvoice || $activeBooking->status === 'pending_verification';
                    $ctaLabel = ($remaining > 0 && !$isBookingClosed)
                        ? ($isVerifying ? $t['check_verification'] : $t['pay_now'])
                        : $t['view_payment'];
                    $ctaVariant = ($remaining > 0 && !$isBookingClosed && !$isVerifying) ? 'primary' : 'outline';
                @endphp

                {{-- Ringkasan Booking Aktif --}}
                <x-ui.card class="space-y-5 p-6 sm:p-7">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-warm">
                                {{ $t['booking_summary'] }}
                            </p>
                            <h2
                                class="font-display mt-1 text-3xl font-normal text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">
                                {{ $pkgName }}
                            </h2>
                            <p class="mt-1 font-mono text-xs text-ink-soft" dir="ltr">
                                {{ $activeBooking->booking_code }}
                            </p>
                        </div>

                        <x-ui.badge variant="{{ $badgeVariant }}">
                            {{ $t['bk_' . $activeBooking->status] ?? ucfirst(str_replace('_', ' ', $activeBooking->status)) }}
                        </x-ui.badge>
                    </div>

                    @if ($rejectedProof && $rejectedProof->rejection_reason)
                        <div class="rounded-xl border border-red-700/30 bg-red-500/10 p-4 text-xs">
                            <p class="font-semibold text-red-700 dark:text-red-400">{{ $t['rejected_proof_title'] }}</p>
                            <p class="mt-1 text-ink">{{ $t['reason'] }}: {{ $rejectedProof->rejection_reason }}</p>
                            <p class="mt-1 text-ink-muted">{{ $t['rejected_proof_cta'] }}</p>
                        </div>
                    @endif

                    <div class="grid gap-4 rounded-xl border border-hairline bg-canvas p-4 text-xs sm:grid-cols-3">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['departure'] }}</p>
                            <p class="mt-1 font-mono text-ink" dir="ltr">
                                {{ $activeBooking->departure?->departure_date?->format('d M Y') ?? '—' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['room'] }}</p>
                            <p class="mt-1 text-ink">
                                {{ $t['room_' . $activeBooking->room_type] ?? ucfirst($activeBooking->room_type) }}
                            </p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['pax'] }}</p>
                            <p class="mt-1 font-mono text-ink" dir="ltr">{{ $activeBooking->pax_count }}</p>
                        </div>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <div class="h-2 w-full overflow-hidden rounded-full bg-surface-alt">
                            <div class="h-full rounded-full bg-warm transition-all" style="width: {{ $progressPct }}%"></div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <p class="text-ink-soft">{{ $t['total'] }}</p>
                                <p class="mt-0.5 font-mono text-sm font-medium text-ink" dir="ltr">
                                    Rp {{ number_format((int) $activeBooking->total_amount, 0, ',', '.') }}
                                </p>
                                <p class="mt-0.5 font-mono text-[11px] text-ink-soft" dir="ltr">
                                    {{ $activeBooking->pax_count }} × Rp
                                    {{ number_format((int) $activeBooking->unit_price, 0, ',', '.') }}
                                </p>
                            </div>
                            <div>
                                <p class="text-ink-soft">{{ $t['paid'] }}</p>
                                <p class="mt-0.5 font-mono text-sm font-medium text-ink" dir="ltr">
                                    {{ (int) $activeBooking->paid_amount > 0 ? '− ' : '' }}Rp
                                    {{ number_format((int) $activeBooking->paid_amount, 0, ',', '.') }} ({{ $progressPct }}%)
                                </p>
                            </div>
                            <div>
                                <p class="text-ink-soft">{{ $t['remaining'] }}</p>
                                <p class="mt-0.5 font-mono text-sm font-medium {{ $remaining > 0 ? 'text-warm' : 'text-ink' }}"
                                    dir="ltr">
                                    Rp {{ number_format($remaining, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <x-ui.button
                            href="{{ route('payment.show', ['locale' => $locale, 'code' => $activeBooking->booking_code]) }}"
                            variant="{{ $ctaVariant }}" size="sm">
                            {{ $ctaLabel }}
                        </x-ui.button>
                    </div>
                </x-ui.card>

                {{-- Manifest Data Jamaah --}}
                <livewire:booking-manifest :booking-id="$activeBooking->id" :key="'portal-manifest-' . $activeBooking->id" />

                {{-- Upload Dokumen Keberangkatan --}}
                <x-ui.card class="space-y-5 p-6 sm:p-7">
                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">{{ $t['docs_title'] }}</h3>
                        <p class="mt-1 text-xs text-ink-muted">{{ $t['docs_sub'] }}</p>
                    </div>

                    @if ($flashSuccess)
                        <div class="rounded-xl border border-warm/40 bg-canvas px-4 py-3 text-xs font-medium text-ink">
                            {{ $flashSuccess }}
                        </div>
                    @endif

                    @if ($flashError)
                        <div
                            class="rounded-xl border border-red-700/30 bg-red-500/10 px-4 py-3 text-xs text-red-700 dark:text-red-400">
                            {{ $flashError }}
                        </div>
                    @endif

                    @if ($isBookingClosed)
                        <div class="rounded-xl border border-hairline bg-canvas px-4 py-3.5 text-xs leading-relaxed text-ink-muted">
                            {{ $t['docs_closed'] }}
                        </div>
                    @else
                        <form wire:submit="uploadDocument"
                            class="grid gap-4 rounded-xl border border-hairline bg-canvas p-4 sm:grid-cols-12">
                            <div class="sm:col-span-6">
                                <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['doc_type'] }}</label>
                                <select wire:model="docType"
                                    class="w-full rounded-lg border border-hairline-strong bg-surface px-3 py-2.5 text-xs text-ink focus:border-primary focus:outline-none">
                                    <option value="ktp">{{ $t['dt_ktp'] }}</option>
                                    <option value="passport">{{ $t['dt_passport'] }}</option>
                                    <option value="kk">{{ $t['dt_kk'] }}</option>
                                    <option value="vaccine_meningitis">{{ $t['dt_vaccine_meningitis'] }}</option>
                                    <option value="photo">{{ $t['dt_photo'] }}</option>
                                    <option value="other">{{ $t['dt_other'] }}</option>
                                </select>
                            </div>

                            <div class="sm:col-span-6">
                                <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['doc_pilgrim'] }}</label>
                                <select wire:model="docPilgrimId"
                                    class="w-full rounded-lg border border-hairline-strong bg-surface px-3 py-2.5 text-xs text-ink focus:border-primary focus:outline-none">
                                    <option value="">{{ $t['doc_pilgrim_general'] }}</option>
                                    @foreach ($pilgrims as $idx => $pilgrim)
                                        <option value="{{ $pilgrim->id }}">
                                            {{ $idx + 1 }}. {{ $pilgrim->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($pilgrims->isEmpty())
                                    <p class="mt-1 text-[11px] text-ink-soft">{{ $t['doc_pilgrim_empty_hint'] }}</p>
                                @endif
                                @error('docPilgrimId')
                                    <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="sm:col-span-12">
                                <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['doc_file'] }}</label>
                                <input type="file" wire:model="docFile" accept="image/jpeg,image/png,image/webp,application/pdf"
                                    class="block w-full rounded-lg border border-dashed border-hairline-strong bg-surface p-2 text-xs text-ink-muted file:me-3 file:rounded-lg file:border file:border-hairline-strong file:bg-canvas file:px-3 file:py-1 file:text-xs file:font-medium file:text-ink">
                                <p wire:loading wire:target="docFile" class="mt-1 text-xs font-medium text-warm">
                                    {{ $t['uploading'] }}
                                </p>
                                @error('docFile')
                                <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-12">
                                <x-ui.button type="submit" size="sm" wire:loading.attr="disabled"
                                    wire:target="uploadDocument,docFile">
                                    <span wire:loading.remove wire:target="uploadDocument">{{ $t['upload_btn'] }}</span>
                                    <span wire:loading wire:target="uploadDocument">{{ $t['uploading'] }}</span>
                                </x-ui.button>
                            </div>
                        </form>
                    @endif

                    @if ($travelDocs->isEmpty())
                        <p class="text-xs text-ink-soft">{{ $t['no_docs'] }}</p>
                    @else
                        <div class="divide-y divide-hairline overflow-hidden rounded-xl border border-hairline">
                            @foreach ($travelDocs as $doc)
                                <div wire:key="pdoc-{{ $doc->id }}"
                                    class="flex flex-wrap items-center justify-between gap-3 bg-canvas p-3.5 text-xs">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="font-medium text-ink">
                                                {{ $t['dt_' . $doc->document_type] ?? strtoupper($doc->document_type) }}
                                            </p>
                                            @if ($doc->pilgrim)
                                                <span class="rounded-full border border-hairline-strong bg-surface px-2 py-0.5 text-[10px] font-medium text-ink-muted">
                                                    {{ $doc->pilgrim->full_name }}
                                                </span>
                                            @else
                                                <span class="rounded-full border border-hairline bg-surface-alt/60 px-2 py-0.5 text-[10px] text-ink-soft">
                                                    {{ $t['doc_unassigned'] }}
                                                </span>
                                            @endif
                                        </div>
                                        <p class="truncate font-mono text-[11px] text-ink-soft" dir="ltr">
                                            {{ $doc->original_name }} · {{ number_format($doc->file_size / 1024, 1) }} KB
                                        </p>
                                        @if ($doc->status === 'rejected' && $doc->rejection_reason)
                                            <p class="text-[11px] text-red-700 dark:text-red-400">
                                                {{ $t['reason'] }}: {{ $doc->rejection_reason }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.badge
                                            variant="{{ $doc->status === 'verified' ? 'ink' : ($doc->status === 'pending' ? 'warm' : 'muted') }}">
                                            {{ $t['doc_' . $doc->status] ?? ucfirst($doc->status) }}
                                        </x-ui.badge>
                                        <a href="{{ route('portal.document', ['locale' => $locale, 'document' => $doc->id]) }}"
                                            target="_blank" rel="noopener noreferrer"
                                            class="rounded-lg border border-hairline-strong bg-surface px-2.5 py-1 text-[11px] font-medium text-ink hover:bg-surface-alt">
                                            {{ $t['view'] }}
                                        </a>
                                        <a href="{{ route('portal.document', ['locale' => $locale, 'document' => $doc->id, 'download' => 1]) }}"
                                            class="rounded-lg border border-hairline-strong bg-surface px-2.5 py-1 text-[11px] font-medium text-ink hover:bg-surface-alt">
                                            {{ $t['download'] }}
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-ui.card>

                {{-- Riwayat Invoice --}}
                @if ($activeBooking->invoices->isNotEmpty())
                    <x-ui.card padding="p-0" class="overflow-hidden">
                        <div class="border-b border-hairline px-5 py-4">
                            <h3 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">{{ $t['history_title'] }}</h3>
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
                                    @foreach ($activeBooking->invoices as $inv)
                                        @php
                                            $linkedProof = $inv->status === 'void' ? $this->findLinkedProof($activeBooking, $inv) : null;
                                        @endphp
                                        <tr wire:key="pinv-{{ $inv->id }}">
                                            <td class="px-5 py-3.5 font-mono text-[11px] text-ink" dir="ltr">{{ $inv->invoice_number }}
                                            </td>
                                            <td class="px-5 py-3.5 text-ink-muted">
                                                {{ $t['type_' . $inv->type] ?? strtoupper($inv->type) }}
                                            </td>
                                            <td class="px-5 py-3.5 font-mono text-ink" dir="ltr">
                                                Rp {{ number_format((int) $inv->amount, 0, ',', '.') }}
                                            </td>
                                            <td class="px-5 py-3.5 text-end">
                                                <x-ui.badge
                                                    variant="{{ $inv->status === 'paid' ? 'ink' : ($inv->status === 'pending' ? 'warm' : 'muted') }}">
                                                    {{ $t['inv_' . $inv->status] ?? ucfirst($inv->status) }}
                                                </x-ui.badge>
                                                @if ($linkedProof?->status === 'rejected' && $linkedProof->rejection_reason)
                                                    <p class="mt-1 text-[10px] text-red-700 dark:text-red-400">
                                                        {{ $t['reason'] }}: {{ $linkedProof->rejection_reason }}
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
            @endif
        @endif

        <x-ui.callout>
            {{ __('auth.portal_notice') }}
        </x-ui.callout>
    </div>
</section>