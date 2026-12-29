<?php

use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Lead;
use App\Models\Package;
use App\Models\PackageDeparture;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component {
    public string $slug = '';

    // Pilihan paket / jadwal / kamar
    public ?int $selectedDepartureId = null;
    public string $roomPreference = 'quad';
    public $paxCount = 2;

    // Form pemesanan & persetujuan
    public string $fullName = '';
    public string $phone = '';
    public string $email = '';
    public string $preferredMonth = '';
    public string $notes = '';
    public bool $agreed = false;

    public ?array $submittedOrder = null;
    public ?string $orderError = null;

    public function mount(): void
    {
        $this->slug = (string) request()->route('slug');

        $package = Package::with('departures')
            ->where('slug', $this->slug)
            ->where('status', 'published')
            ->firstOrFail();

        $firstDep = $package->departures->first();
        if ($firstDep) {
            $this->selectedDepartureId = $firstDep->id;
            $this->preferredMonth = $firstDep->departure_date?->format('M Y') ?? '';
        }
    }

    private function getDpPercentage(): int
    {
        $raw = SiteSetting::where('key', 'dp_percentage')->first()?->localizedValue(app()->getLocale());
        $pct = filled($raw) ? (int) $raw : 30;

        return max(10, min(90, $pct));
    }

    public function selectDeparture(int $departureId): void
    {
        $package = Package::with('departures')
            ->where('slug', $this->slug)
            ->where('status', 'published')
            ->firstOrFail();

        $departure = $package->departures->firstWhere('id', $departureId);
        if (!$departure) {
            return;
        }

        $this->selectedDepartureId = $departure->id;
        $this->preferredMonth = $departure->departure_date?->format('M Y') ?? '';

        if ($this->roomPreference === 'triple' && !$departure->price_triple) {
            $this->roomPreference = 'quad';
        }
        if ($this->roomPreference === 'double' && !$departure->price_double) {
            $this->roomPreference = 'quad';
        }
    }

    public function selectRoom(string $room): void
    {
        if (!in_array($room, ['quad', 'triple', 'double'], true)) {
            return;
        }

        $package = Package::with('departures')
            ->where('slug', $this->slug)
            ->where('status', 'published')
            ->firstOrFail();

        $departure = $package->departures->firstWhere('id', $this->selectedDepartureId);
        if ($departure) {
            if ($room === 'triple' && !$departure->price_triple) {
                return;
            }
            if ($room === 'double' && !$departure->price_double) {
                return;
            }
        }

        $this->roomPreference = $room;
    }

    public function startNewOrder(): void
    {
        $this->submittedOrder = null;
        $this->orderError = null;
        $this->resetValidation();
    }

    public function submitOrder()
    {
        $this->orderError = null;
        $locale = app()->getLocale();

        $throttleKey = 'package-order:' . request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->orderError = match ($locale) {
                'en' => "Too many submissions. Please wait {$seconds} seconds before trying again.",
                'ar' => "عدد كبير من الطلبات. يُرجى الانتظار {$seconds} ثانية قبل المحاولة مجدداً.",
                default => "Terlalu banyak pengiriman. Mohon tunggu {$seconds} detik sebelum mencoba kembali.",
            };

            return null;
        }

        $package = Package::with(['translations', 'departures'])
            ->where('slug', $this->slug)
            ->where('status', 'published')
            ->firstOrFail();

        $validated = $this->validate([
            'fullName' => ['required', 'string', 'max:140'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'paxCount' => ['required', 'integer', 'min:1', 'max:50'],
            'roomPreference' => ['required', Rule::in(['quad', 'triple', 'double'])],
            'preferredMonth' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'agreed' => ['accepted'],
        ], [
            'fullName.required' => $locale === 'en' ? 'Full name is required.' : ($locale === 'ar' ? 'الاسم الكامل مطلوب.' : 'Nama lengkap wajib diisi.'),
            'phone.required' => $locale === 'en' ? 'WhatsApp / phone number is required.' : ($locale === 'ar' ? 'رقم الهاتف / واتساب مطلوب.' : 'Nomor WhatsApp / telepon wajib diisi.'),
            'email.email' => $locale === 'en' ? 'Please enter a valid email address.' : ($locale === 'ar' ? 'يُرجى إدخال بريد إلكتروني صحيح.' : 'Format email belum valid.'),
            'paxCount.min' => $locale === 'en' ? 'Minimum 1 pilgrim.' : ($locale === 'ar' ? 'الحد الأدنى معتمر واحد.' : 'Minimal 1 jamaah.'),
            'paxCount.max' => $locale === 'en' ? 'Maximum 50 pilgrims per request.' : ($locale === 'ar' ? 'الحد الأقصى 50 معتمراً لكل طلب.' : 'Maksimal 50 jamaah per pengajuan.'),
            'agreed.accepted' => $locale === 'en' ? 'Please confirm your agreement to continue.' : ($locale === 'ar' ? 'يُرجى تأكيد الموافقة للمتابعة.' : 'Centang persetujuan terlebih dahulu untuk melanjutkan.'),
        ]);

        $pax = (int) $validated['paxCount'];
        $room = $validated['roomPreference'];
        $userNotes = trim($validated['notes'] ?? '');
        $hasDeparture = $package->departures->isNotEmpty();

        // Fallback aman bila paket belum memiliki jadwal keberangkatan (booking butuh package_departure_id)
        if (!$hasDeparture) {
            RateLimiter::hit($throttleKey, 60);

            $referenceCode = 'RHL-LD-' . now()->format('ym') . '-' . strtoupper(Str::random(5));
            while (Lead::where('reference_code', $referenceCode)->exists()) {
                $referenceCode = 'RHL-LD-' . now()->format('ym') . '-' . strtoupper(Str::random(5));
            }

            Lead::create([
                'reference_code' => $referenceCode,
                'full_name' => trim($validated['fullName']),
                'email' => filled($validated['email']) ? trim($validated['email']) : null,
                'phone' => trim($validated['phone']),
                'preferred_locale' => $locale,
                'package_id' => $package->id,
                'preferred_month' => filled($validated['preferredMonth']) ? trim($validated['preferredMonth']) : null,
                'pax_count' => $pax,
                'room_preference' => $room,
                'notes' => $userNotes !== '' ? $userNotes : 'Menunggu jadwal keberangkatan dibuka.',
                'source' => 'package_detail',
                'status' => 'new',
            ]);

            $this->submittedOrder = [
                'reference_code' => $referenceCode,
                'package_name' => $package->translation($locale)?->name ?? $package->slug,
                'room_label' => $this->labels($locale)['room_' . $room] ?? ucfirst($room),
                'pax_count' => $pax,
            ];
            $this->reset(['fullName', 'phone', 'email', 'notes', 'agreed']);

            return null;
        }

        $targetDepartureId = $this->selectedDepartureId ?: $package->departures->first()->id;
        $dpPercent = $this->getDpPercentage();
        $seatError = null;

        RateLimiter::hit($throttleKey, 60);

        $booking = DB::transaction(function () use ($package, $targetDepartureId, $validated, $locale, $pax, $room, $userNotes, $dpPercent, &$seatError) {
            $lockedDeparture = PackageDeparture::where('id', $targetDepartureId)
                ->where('package_id', $package->id)
                ->lockForUpdate()
                ->firstOrFail();

            $remaining = $lockedDeparture->remainingSeats();
            if ($remaining < $pax) {
                $seatError = match ($locale) {
                    'en' => $remaining > 0 ? "Only {$remaining} seats remain on this departure." : 'This departure is currently full. Please choose another date.',
                    'ar' => $remaining > 0 ? "يتبقى {$remaining} مقاعد فقط في هذه الرحلة." : 'هذه الرحلة مكتملة حالياً. يُرجى اختيار موعد آخر.',
                    default => $remaining > 0 ? "Kursi tersisa pada jadwal ini hanya {$remaining} kursi." : 'Kursi pada jadwal ini sudah penuh. Silakan pilih jadwal lain.',
                };

                return null;
            }

            $resolvedRoom = $room;
            if ($resolvedRoom === 'triple' && !$lockedDeparture->price_triple) {
                $resolvedRoom = 'quad';
            }
            if ($resolvedRoom === 'double' && !$lockedDeparture->price_double) {
                $resolvedRoom = 'quad';
            }

            $unitPrice = match ($resolvedRoom) {
                'triple' => (int) ($lockedDeparture->price_triple ?? 0),
                'double' => (int) ($lockedDeparture->price_double ?? 0),
                default => (int) ($lockedDeparture->price_quad ?? 0),
            };

            if ($unitPrice <= 0) {
                $seatError = match ($locale) {
                    'en' => 'Pricing for this departure is not available yet.',
                    'ar' => 'السعر لهذا الموعد غير متاح حالياً.',
                    default => 'Harga untuk jadwal ini belum tersedia.',
                };

                return null;
            }

            $totalAmount = $unitPrice * $pax;
            $dpAmount = min($totalAmount, max(1, (int) round(($totalAmount * $dpPercent) / 100)));
            $expiresAt = now()->addHours(24);

            $leadRef = 'RHL-LD-' . now()->format('ym') . '-' . strtoupper(Str::random(5));
            while (Lead::where('reference_code', $leadRef)->exists()) {
                $leadRef = 'RHL-LD-' . now()->format('ym') . '-' . strtoupper(Str::random(5));
            }

            $lead = Lead::create([
                'reference_code' => $leadRef,
                'full_name' => trim($validated['fullName']),
                'email' => filled($validated['email']) ? trim($validated['email']) : null,
                'phone' => trim($validated['phone']),
                'preferred_locale' => $locale,
                'package_id' => $package->id,
                'preferred_month' => $lockedDeparture->departure_date?->format('M Y'),
                'pax_count' => $pax,
                'room_preference' => $resolvedRoom,
                'notes' => $userNotes !== '' ? $userNotes : null,
                'source' => 'package_detail',
                'status' => 'qualified',
            ]);

            $bookingCode = 'RHL-BK-' . now()->format('ym') . '-' . strtoupper(Str::random(8));
            while (Booking::where('booking_code', $bookingCode)->exists()) {
                $bookingCode = 'RHL-BK-' . now()->format('ym') . '-' . strtoupper(Str::random(8));
            }

            $booking = Booking::create([
                'booking_code' => $bookingCode,
                'user_id' => auth()->id(),
                'lead_id' => $lead->id,
                'package_id' => $package->id,
                'package_departure_id' => $lockedDeparture->id,
                'room_type' => $resolvedRoom,
                'pax_count' => $pax,
                'unit_price' => $unitPrice,
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'currency' => 'IDR',
                'status' => 'pending_payment',
                'special_requests' => $userNotes !== '' ? $userNotes : null,
                'expires_at' => $expiresAt,
            ]);

            $invoiceNumber = 'RHL-INV-' . now()->format('ym') . '-' . strtoupper(Str::random(6));
            while (Invoice::where('invoice_number', $invoiceNumber)->exists()) {
                $invoiceNumber = 'RHL-INV-' . now()->format('ym') . '-' . strtoupper(Str::random(6));
            }

            Invoice::create([
                'invoice_number' => $invoiceNumber,
                'booking_id' => $booking->id,
                'type' => 'dp',
                'amount' => $dpAmount,
                'currency' => 'IDR',
                'status' => 'unpaid',
                'payment_method' => 'bank_transfer',
                'payment_gateway' => 'manual_transfer',
                'due_at' => $expiresAt,
            ]);

            $lockedDeparture->increment('quota_reserved', $pax);

            return $booking;
        });

        if ($seatError || !$booking) {
            $this->addError('paxCount', $seatError ?? 'Terjadi kendala saat menyimpan pemesanan.');

            return null;
        }

        return redirect()->route('payment.show', [
            'locale' => $locale,
            'code' => $booking->booking_code,
        ]);
    }

    private function labels(string $locale): array
    {
        $dpPct = $this->getDpPercentage();

        return match ($locale) {
            'en' => [
                'back_to_packages' => 'Back to Programs',
                'featured' => 'Featured',
                'days' => 'Days',
                'starting_from' => 'Starting from',
                'seats_left' => 'seats left',
                'seat_full' => 'Full',
                'cta_jump_form' => 'Proceed to Booking',
                'cta_view_route' => 'Interactive Route',
                'section_overview' => 'Program Overview',
                'hotel_makkah' => 'Makkah Hotel',
                'hotel_madinah' => 'Madinah Hotel',
                'airline' => 'Airline',
                'highlights' => 'Program Highlights',
                'departures' => 'Available Departures',
                'room_rates' => 'Choose Room Type',
                'room_quad' => 'Quad (4)',
                'room_triple' => 'Triple (3)',
                'room_double' => 'Double (2)',
                'per_person' => '/ pilgrim',
                'selected' => 'Selected',
                'inclusions' => 'Included',
                'exclusions' => 'Not Included',
                'itinerary' => 'Sample Itinerary',
                'day' => 'Day',
                'route_card_eyebrow' => 'Route & Daily Rundown',
                'route_card_title' => 'Explore the interactive route map & worship checkpoints below.',
                'route_card_btn' => 'Open Route Map',
                'route_days_unit' => 'Days',
                'route_stops_unit' => 'Waypoints',
                'form_eyebrow' => 'Step 1 of 2 · Registration',
                'form_title' => 'Confirm & Register',
                'form_subtitle' => "Choose your schedule & room, then proceed to choose DP ({$dpPct}%) or full payment on the next page.",
                'summary_departure' => 'Departure',
                'summary_room' => 'Room',
                'summary_pax' => 'Pilgrims',
                'summary_est' => 'Estimated Total',
                'summary_dp_note' => "DP {$dpPct}% or full payment selectable next",
                'summary_tba' => 'Confirmed by concierge',
                'form_name' => 'Full Name',
                'form_name_ph' => 'e.g. Ahmad Fauzi',
                'form_phone' => 'WhatsApp / Phone',
                'form_phone_ph' => '+62 812-xxxx-xxxx',
                'form_email' => 'Email (Optional)',
                'form_email_ph' => 'name@example.com',
                'form_month' => 'Preferred Departure Month',
                'form_month_ph' => 'e.g. Ramadan / April 2027',
                'form_pax' => 'Number of Pilgrims',
                'form_room' => 'Room Preference',
                'form_notes' => 'Notes or Special Needs',
                'form_notes_ph' => 'Senior assistance, wheelchair, adjacent rooms, etc.',
                'form_agree' => 'I have reviewed the program details, room selection, and estimated cost above and agree to proceed to the payment step.',
                'form_submit' => 'Agree & Continue to Payment',
                'form_sending' => 'Creating Booking...',
                'form_privacy' => 'Seats are reserved for 24 hours upon submission. No NIK or passport numbers requested yet.',
                'done_eyebrow' => 'Consultation Saved',
                'done_title' => 'Departure Date Pending',
                'done_body' => 'This package has no open departure dates yet. Your inquiry has been recorded under the reference code below.',
                'done_ref' => 'Reference Code',
                'done_new' => 'Submit Another',
                'done_home' => 'Back to Programs',
                'contact_direct' => 'Need assistance?',
            ],
            'ar' => [
                'back_to_packages' => 'العودة إلى البرامج',
                'featured' => 'مميز',
                'days' => 'أيام',
                'starting_from' => 'يبدأ من',
                'seats_left' => 'مقاعد متاحة',
                'seat_full' => 'مكتمل',
                'cta_jump_form' => 'متابعة التسجيل',
                'cta_view_route' => 'المسار التفاعلي',
                'section_overview' => 'نبذة عن البرنامج',
                'hotel_makkah' => 'فندق مكة',
                'hotel_madinah' => 'فندق المدينة',
                'airline' => 'الطيران',
                'highlights' => 'أبرز المزايا',
                'departures' => 'المواعيد المتاحة',
                'room_rates' => 'اختر نوع الغرفة',
                'room_quad' => 'رباعية (4)',
                'room_triple' => 'ثلاثية (3)',
                'room_double' => 'ثنائية (2)',
                'per_person' => '/ معتمر',
                'selected' => 'محدد',
                'inclusions' => 'يشمل البرنامج',
                'exclusions' => 'لا يشمل',
                'itinerary' => 'نموذج الجدول اليومي',
                'day' => 'اليوم',
                'route_card_eyebrow' => 'المسار والبرنامج اليومي',
                'route_card_title' => 'استعرض خريطة المسار التفاعلية وإرشادات المناسك بالأسفل.',
                'route_card_btn' => 'فتح خريطة المسار',
                'route_days_unit' => 'أيام',
                'route_stops_unit' => 'محطات',
                'form_eyebrow' => 'الخطوة 1 من 2 · التسجيل',
                'form_title' => 'التأكيد والتسجيل',
                'form_subtitle' => "اختر الموعد والغرفة، ثم اختر دفع العربون ({$dpPct}%) أو السداد الكامل في الصفحة التالية.",
                'summary_departure' => 'الموعد',
                'summary_room' => 'الغرفة',
                'summary_pax' => 'المعتمرون',
                'summary_est' => 'التقدير الإجمالي',
                'summary_dp_note' => "يمكن اختيار عربون {$dpPct}% أو الدفع الكامل لاحقاً",
                'summary_tba' => 'يُؤكد عبر المستشار',
                'form_name' => 'الاسم الكامل',
                'form_name_ph' => 'مثال: أحمد فوزي',
                'form_phone' => 'رقم الهاتف / واتساب',
                'form_phone_ph' => '+62 812-xxxx-xxxx',
                'form_email' => 'البريد الإلكتروني (اختياري)',
                'form_email_ph' => 'name@example.com',
                'form_month' => 'الشهر المستهدف للسفر',
                'form_month_ph' => 'مثال: رمضان / أبريل 2027',
                'form_pax' => 'عدد المعتمرين',
                'form_room' => 'نوع الغرفة',
                'form_notes' => 'ملاحظات أو احتياجات خاصة',
                'form_notes_ph' => 'مرافقة كبار السن، كرسي متحرك، غرف متجاورة...',
                'form_agree' => 'اطلعت على تفاصيل البرنامج ونوع الغرفة والتقدير الإجمالي وأوافق على المتابعة لمرحلة الدفع.',
                'form_submit' => 'موافق ومتابعة الدفع',
                'form_sending' => 'جارٍ إنشاء الحجز...',
                'form_privacy' => 'تُحجز المقاعد لمدة 24 ساعة. لا نطلب رقم الهوية أو جواز السفر الآن.',
                'done_eyebrow' => 'تم حفظ الطلب',
                'done_title' => 'بانتظار تحديد الموعد',
                'done_body' => 'لا تتوفر مواعيد مفتوحة حالياً لهذا البرنامج. تم حفظ طلبك برمز المرجع أدناه.',
                'done_ref' => 'رمز المرجع',
                'done_new' => 'طلب آخر',
                'done_home' => 'العودة إلى البرامج',
                'contact_direct' => 'تحتاج مساعدة؟',
            ],
            default => [
                'back_to_packages' => 'Kembali ke Program',
                'featured' => 'Unggulan',
                'days' => 'Hari',
                'starting_from' => 'Mulai dari',
                'seats_left' => 'kursi tersisa',
                'seat_full' => 'Penuh',
                'cta_jump_form' => 'Setuju & Pesan',
                'cta_view_route' => 'Lihat Rute Interaktif',
                'section_overview' => 'Ringkasan Program',
                'hotel_makkah' => 'Hotel Makkah',
                'hotel_madinah' => 'Hotel Madinah',
                'airline' => 'Maskapai',
                'highlights' => 'Keunggulan Program',
                'departures' => 'Pilih Jadwal Keberangkatan',
                'room_rates' => 'Pilih Tipe Kamar',
                'room_quad' => 'Quad (4)',
                'room_triple' => 'Triple (3)',
                'room_double' => 'Double (2)',
                'per_person' => '/ jamaah',
                'selected' => 'Dipilih',
                'inclusions' => 'Sudah Termasuk',
                'exclusions' => 'Belum Termasuk',
                'itinerary' => 'Contoh Rencana Perjalanan',
                'day' => 'Hari',
                'route_card_eyebrow' => 'Rute & Rundown Harian',
                'route_card_title' => 'Peta rute interaktif & panduan ibadah tersedia di bawah.',
                'route_card_btn' => 'Buka Peta Rute',
                'route_days_unit' => 'Hari',
                'route_stops_unit' => 'Titik',
                'form_eyebrow' => 'Tahap 1 dari 2 · Pendaftaran',
                'form_title' => 'Konfirmasi & Isi Data',
                'form_subtitle' => "Setelah setuju, Anda langsung masuk ke halaman pembayaran untuk memilih DP {$dpPct}% atau pelunasan penuh.",
                'summary_departure' => 'Jadwal',
                'summary_room' => 'Kamar',
                'summary_pax' => 'Jumlah Jamaah',
                'summary_est' => 'Estimasi Total',
                'summary_dp_note' => "Opsi DP {$dpPct}% atau lunas tersedia di halaman berikutnya",
                'summary_tba' => 'Dikonfirmasi concierge',
                'form_name' => 'Nama Lengkap',
                'form_name_ph' => 'Mis. Ahmad Fauzi',
                'form_phone' => 'Nomor WhatsApp / Telepon',
                'form_phone_ph' => '+62 812-xxxx-xxxx',
                'form_email' => 'Email (Opsional)',
                'form_email_ph' => 'nama@contoh.com',
                'form_month' => 'Rencana Bulan Berangkat',
                'form_month_ph' => 'Mis. Ramadan / April 2027',
                'form_pax' => 'Jumlah Jamaah',
                'form_room' => 'Preferensi Kamar',
                'form_notes' => 'Catatan atau Kebutuhan Khusus',
                'form_notes_ph' => 'Pendampingan lansia, kursi roda, kamar bersebelahan, dll.',
                'form_agree' => 'Saya sudah membaca rincian program, pilihan kamar, serta estimasi biaya di atas dan setuju lanjut ke tahap pembayaran.',
                'form_submit' => 'Setuju & Lanjut Pembayaran',
                'form_sending' => 'Membuat Booking...',
                'form_privacy' => 'Kursi ditahan sementara 24 jam setelah submit. Belum perlu mengirim NIK atau nomor paspor.',
                'done_eyebrow' => 'Permintaan Tersimpan',
                'done_title' => 'Jadwal Belum Dibuka',
                'done_body' => 'Paket ini belum memiliki tanggal keberangkatan aktif. Pengajuan Anda tercatat untuk dikonfirmasi concierge terlebih dahulu.',
                'done_ref' => 'Kode Referensi',
                'done_new' => 'Buat Pengajuan Lain',
                'done_home' => 'Kembali ke Program',
                'contact_direct' => 'Butuh bantuan?',
            ],
        };
    }

    public function render()
    {
        $locale = app()->getLocale();
        $package = Package::with(['translations', 'departures', 'itineraries.stops'])
            ->where('slug', $this->slug)
            ->where('status', 'published')
            ->firstOrFail();

        $tr = $package->translation($locale);
        $selectedDeparture = $package->departures->firstWhere('id', $this->selectedDepartureId)
            ?? $package->departures->first();

        $siteSettings = SiteSetting::all()->keyBy('key');
        $getSetting = function (string $key, ?string $default = null) use ($siteSettings, $locale): ?string {
            $value = $siteSettings->get($key)?->localizedValue($locale);

            return filled($value) ? $value : $default;
        };

        $roomOptions = [
            'quad' => $selectedDeparture?->price_quad ? (int) $selectedDeparture->price_quad : null,
            'triple' => $selectedDeparture?->price_triple ? (int) $selectedDeparture->price_triple : null,
            'double' => $selectedDeparture?->price_double ? (int) $selectedDeparture->price_double : null,
        ];

        $unitPrice = $roomOptions[$this->roomPreference] ?? $roomOptions['quad'];
        $safePax = max(1, min(50, (int) ($this->paxCount ?: 1)));
        $estimatedTotal = $unitPrice !== null ? $unitPrice * $safePax : null;

        $routeStops = $package->itineraries->flatMap(fn ($item) => $item->stops);
        $routeAirports = $routeStops->pluck('airport_code')->filter()->unique()->values()->all();
        $routeStopsCount = $routeStops->count();

        $brandWordmark = $getSetting('brand_wordmark', __('ui.brand_wordmark'));

        return $this->view([
            'locale' => $locale,
            't' => $this->labels($locale),
            'package' => $package,
            'tr' => $tr,
            'selectedDeparture' => $selectedDeparture,
            'roomOptions' => $roomOptions,
            'unitPrice' => $unitPrice,
            'safePax' => $safePax,
            'estimatedTotal' => $estimatedTotal,
            'itineraries' => $package->itineraries,
            'routeAirports' => $routeAirports,
            'routeStopsCount' => $routeStopsCount,
            'contactPhone' => $getSetting('contact_phone', '+62 800-0000-0000'),
            'contactEmail' => $getSetting('contact_email', 'concierge@rihlah-travel.example'),
        ])->layout('layouts.app')->title(($tr?->name ?? $package->slug) . ' — ' . $brandWordmark);
    }
};
?>

<div>
    {{-- FULL-BLEED PACKAGE HERO --}}
    <section class="rihlah-detail relative flex min-h-[62svh] w-full flex-col justify-end overflow-hidden bg-[#0a0c10]">
        @if ($package->coverImageUrl())
            <img
                src="{{ $package->coverImageUrl() }}"
                alt="{{ $tr?->name ?? $package->slug }}"
                class="absolute inset-0 h-full w-full scale-[1.01] object-cover object-center"
            >
        @endif

        <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/60 via-black/20 to-transparent"></div>
        <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#080a0d]/95 via-[#080a0d]/40 to-transparent"></div>

        <div class="relative z-10 mx-auto flex w-full max-w-[1320px] flex-col justify-end px-5 pt-32 pb-10 sm:px-8 sm:pb-12">
            <a
                href="{{ route('home', ['locale' => $locale]) }}#paket"
                class="mb-8 inline-flex w-fit items-center gap-2 text-xs font-medium text-white/80 transition-colors hover:text-white"
            >
                <svg class="size-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                </svg>
                <span>{{ $t['back_to_packages'] }}</span>
            </a>

            <div class="flex flex-col justify-between gap-8 lg:flex-row lg:items-end">
                <div class="max-w-3xl space-y-4 text-start">
                    <div class="flex flex-wrap items-center gap-2.5 text-[10px] font-medium uppercase tracking-[0.2em]">
                        <span class="rounded-full border border-white/25 bg-black/45 px-3 py-1 text-white backdrop-blur-sm">
                            {{ $package->tier }}
                        </span>
                        <span class="rounded-full border border-white/25 bg-black/45 px-3 py-1 text-white/90 backdrop-blur-sm">
                            {{ $package->duration_days }} {{ $t['days'] }}
                        </span>
                        @if ($package->is_featured)
                            <span class="rounded-full bg-[#e0c38c] px-3 py-1 text-[#101318]">
                                {{ $t['featured'] }}
                            </span>
                        @endif
                    </div>

                    <h1 class="font-display text-5xl leading-[1.04] font-normal tracking-[-0.02em] text-white sm:text-6xl rtl:font-sans rtl:text-4xl rtl:font-semibold">
                        {{ $tr?->name ?? $package->slug }}
                    </h1>

                    @if ($tr?->subtitle)
                        <p class="text-base text-white/85 sm:text-lg">{{ $tr->subtitle }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-end gap-5 text-start lg:text-end">
                    <div>
                        <p class="text-[10px] uppercase tracking-[0.18em] text-white/65 rtl:tracking-normal">{{ $t['starting_from'] }}</p>
                        <p class="mt-1 font-mono text-2xl font-medium text-white sm:text-3xl" dir="ltr">
                            {{ $package->formattedPrice() }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        @if ($itineraries->isNotEmpty())
                            <a
                                href="#peta-rute"
                                class="inline-flex items-center justify-center rounded-lg border border-white/30 bg-white/10 px-5 py-3 text-sm font-medium text-white backdrop-blur-sm transition-colors hover:bg-white/20"
                            >
                                {{ $t['cta_view_route'] }}
                            </a>
                        @endif
                        <a
                            href="#form-pesan"
                            class="inline-flex items-center justify-center rounded-lg bg-white px-5 py-3 text-sm font-medium text-[#101318] transition-colors hover:bg-white/90"
                        >
                            {{ $t['cta_jump_form'] }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- MAIN DETAIL & BOOKING WORKSPACE --}}
    <section class="py-12 sm:py-16">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
            <div class="grid items-start gap-10 lg:grid-cols-12 lg:gap-12">
                {{-- LEFT COLUMN: EDITORIAL DETAILS --}}
                <div class="space-y-12 text-start lg:col-span-7">
                    @if ($tr?->summary)
                        <div class="space-y-3">
                            <p class="text-[11px] font-medium uppercase tracking-[0.22em] text-warm rtl:tracking-normal">{{ $t['section_overview'] }}</p>
                            <p class="text-base leading-relaxed text-ink-muted sm:text-[17px]">
                                {{ $tr->summary }}
                            </p>
                        </div>
                    @endif

                    <div class="grid gap-4 rounded-2xl border border-hairline bg-surface p-5 sm:grid-cols-3 sm:p-6">
                        <div>
                            <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-ink-soft rtl:tracking-normal">{{ $t['hotel_makkah'] }}</p>
                            <p class="mt-1.5 text-sm font-medium text-ink">{{ $package->hotel_makkah ?: '—' }}</p>
                            @if ($package->hotel_rating)
                                <p class="mt-0.5 text-[11px] text-warm">{{ str_repeat('★', (int) $package->hotel_rating) }}</p>
                            @endif
                        </div>
                        <div class="border-t border-hairline pt-4 sm:border-s sm:border-t-0 sm:ps-4 sm:pt-0">
                            <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-ink-soft rtl:tracking-normal">{{ $t['hotel_madinah'] }}</p>
                            <p class="mt-1.5 text-sm font-medium text-ink">{{ $package->hotel_madinah ?: '—' }}</p>
                        </div>
                        <div class="border-t border-hairline pt-4 sm:border-s sm:border-t-0 sm:ps-4 sm:pt-0">
                            <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-ink-soft rtl:tracking-normal">{{ $t['airline'] }}</p>
                            <p class="mt-1.5 text-sm font-medium text-ink">{{ $package->airline ?: '—' }}</p>
                        </div>
                    </div>

                    @if (!empty($tr?->highlights))
                        <div class="space-y-4">
                            <h2 class="font-display text-3xl font-normal text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['highlights'] }}</h2>
                            <ul class="grid gap-3 sm:grid-cols-2">
                                @foreach ($tr->highlights as $hl)
                                    <li class="flex items-start gap-2.5 rounded-xl border border-hairline bg-surface p-4 text-sm text-ink-muted">
                                        <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-warm"></span>
                                        <span>{{ $hl }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($package->departures->isNotEmpty())
                        <div class="space-y-4">
                            <h2 class="font-display text-3xl font-normal text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['departures'] }}</h2>
                            <div class="grid gap-3">
                                @foreach ($package->departures as $dep)
                                    @php
                                        $isDepSelected = $selectedDeparture?->id === $dep->id;
                                        $remaining = $dep->remainingSeats();
                                    @endphp
                                    <button
                                        type="button"
                                        wire:key="dep-{{ $dep->id }}"
                                        wire:click="selectDeparture({{ $dep->id }})"
                                        class="flex w-full flex-col justify-between gap-3 rounded-xl border p-4 text-start transition-colors sm:flex-row sm:items-center {{ $isDepSelected ? 'border-primary bg-surface ring-1 ring-primary/20' : 'border-hairline bg-surface/60 hover:border-hairline-strong' }}"
                                    >
                                        <div class="space-y-1">
                                            <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-warm" dir="ltr">
                                                {{ $dep->departure_code }}
                                            </p>
                                            <p class="text-sm font-medium text-ink" dir="ltr">
                                                {{ $dep->departure_date?->format('d M Y') }} — {{ $dep->return_date?->format('d M Y') }}
                                            </p>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-3">
                                            <x-ui.badge variant="{{ $remaining > 0 ? 'ink' : 'muted' }}">
                                                @if ($remaining > 0)
                                                    {{ $remaining }}/{{ $dep->quota_total }} {{ $t['seats_left'] }}
                                                @else
                                                    {{ $t['seat_full'] }}
                                                @endif
                                            </x-ui.badge>
                                            <span class="font-mono text-sm font-medium text-ink" dir="ltr">
                                                Rp {{ number_format((int) $dep->price_quad, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($selectedDeparture)
                        <div class="space-y-4">
                            <h2 class="font-display text-3xl font-normal text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['room_rates'] }}</h2>
                            <div class="grid gap-3 sm:grid-cols-3">
                                @foreach (['quad', 'triple', 'double'] as $roomKey)
                                    @php
                                        $priceVal = $roomOptions[$roomKey];
                                        $isActiveRoom = $roomPreference === $roomKey && $priceVal !== null;
                                    @endphp
                                    @if ($priceVal !== null)
                                        <button
                                            type="button"
                                            wire:key="room-{{ $roomKey }}"
                                            wire:click="selectRoom('{{ $roomKey }}')"
                                            class="flex flex-col justify-between rounded-xl border p-4 text-start transition-all {{ $isActiveRoom ? 'border-primary bg-primary text-primary-ink' : 'border-hairline bg-surface text-ink hover:border-hairline-strong' }}"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-[11px] font-semibold uppercase tracking-[0.14em] {{ $isActiveRoom ? 'text-primary-ink/80' : 'text-ink-soft' }}">
                                                    {{ $t['room_' . $roomKey] }}
                                                </span>
                                                @if ($isActiveRoom)
                                                    <span class="rounded bg-white/15 px-1.5 py-0.5 text-[9px] uppercase tracking-wider">{{ $t['selected'] }}</span>
                                                @endif
                                            </div>
                                            <p class="mt-3 font-mono text-lg font-medium" dir="ltr">
                                                Rp {{ number_format($priceVal, 0, ',', '.') }}
                                            </p>
                                            <p class="mt-0.5 text-[11px] {{ $isActiveRoom ? 'text-primary-ink/70' : 'text-ink-soft' }}">
                                                {{ $t['per_person'] }}
                                            </p>
                                        </button>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (!empty($tr?->inclusions) || !empty($tr?->exclusions))
                        <div class="grid gap-6 border-t border-hairline pt-10 sm:grid-cols-2">
                            @if (!empty($tr?->inclusions))
                                <div class="space-y-3">
                                    <h3 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">{{ $t['inclusions'] }}</h3>
                                    <ul class="space-y-2.5 text-sm text-ink-muted">
                                        @foreach ($tr->inclusions as $inc)
                                            <li class="flex items-start gap-2.5">
                                                <span class="mt-2 size-1.5 shrink-0 rounded-full bg-warm"></span>
                                                <span>{{ $inc }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if (!empty($tr?->exclusions))
                                <div class="space-y-3">
                                    <h3 class="text-xs font-semibold uppercase tracking-[0.18em] text-ink">{{ $t['exclusions'] }}</h3>
                                    <ul class="space-y-2.5 text-sm text-ink-muted">
                                        @foreach ($tr->exclusions as $exc)
                                            <li class="flex items-start gap-2.5">
                                                <span class="mt-2 size-1.5 shrink-0 rounded-full bg-ink-soft"></span>
                                                <span>{{ $exc }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($itineraries->isNotEmpty())
                        <div class="border-t border-hairline pt-10">
                            <div class="flex flex-col justify-between gap-5 rounded-2xl border border-warm/35 bg-surface p-6 sm:flex-row sm:items-center">
                                <div class="space-y-2">
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                                        {{ $t['route_card_eyebrow'] }}
                                    </p>
                                    <h2 class="font-display text-2xl font-normal text-ink sm:text-3xl rtl:font-sans rtl:text-xl rtl:font-semibold">
                                        {{ $t['route_card_title'] }}
                                    </h2>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 pt-0.5 text-xs text-ink-muted">
                                        <span class="font-mono" dir="ltr">{{ $itineraries->count() }} {{ $t['route_days_unit'] }}</span>
                                        @if ($routeStopsCount > 0)
                                            <span class="text-ink-soft">·</span>
                                            <span class="font-mono" dir="ltr">{{ $routeStopsCount }} {{ $t['route_stops_unit'] }}</span>
                                        @endif
                                        @if (!empty($routeAirports))
                                            <span class="text-ink-soft">·</span>
                                            <span class="font-mono text-warm" dir="ltr">{{ implode(' · ', $routeAirports) }}</span>
                                        @endif
                                    </div>
                                </div>

                                <x-ui.button href="#peta-rute" variant="outline" size="sm" class="shrink-0 self-start sm:self-center">
                                    {{ $t['route_card_btn'] }}
                                </x-ui.button>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- RIGHT COLUMN: STICKY AGREEMENT & ORDER FORM --}}
                <div id="form-pesan" class="scroll-mt-24 text-start lg:sticky lg:top-24 lg:col-span-5">
                    <x-ui.card class="p-6 sm:p-8">
                        @if ($submittedOrder)
                            <div class="space-y-5">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">{{ $t['done_eyebrow'] }}</p>
                                    <h2 class="font-display mt-1.5 text-3xl text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['done_title'] }}</h2>
                                    <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ $t['done_body'] }}</p>
                                </div>

                                <div class="rounded-xl border border-warm/40 bg-canvas p-4">
                                    <p class="text-[10px] uppercase tracking-[0.16em] text-ink-soft">{{ $t['done_ref'] }}</p>
                                    <p class="mt-1 font-mono text-lg font-medium text-ink" dir="ltr">{{ $submittedOrder['reference_code'] }}</p>
                                </div>

                                <div class="flex flex-col gap-2.5 sm:flex-row">
                                    <x-ui.button type="button" variant="outline" size="sm" wire:click="startNewOrder" class="flex-1">
                                        {{ $t['done_new'] }}
                                    </x-ui.button>
                                    <x-ui.button href="{{ route('home', ['locale' => $locale]) }}#paket" size="sm" class="flex-1">
                                        {{ $t['done_home'] }}
                                    </x-ui.button>
                                </div>
                            </div>
                        @else
                            <div class="space-y-5">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">{{ $t['form_eyebrow'] }}</p>
                                    <h2 class="font-display mt-1 text-3xl font-normal text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">{{ $t['form_title'] }}</h2>
                                    <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">{{ $t['form_subtitle'] }}</p>
                                </div>

                                {{-- Live Order Summary Box --}}
                                <div class="space-y-2 rounded-xl border border-hairline bg-canvas p-4 text-xs">
                                    @if ($selectedDeparture)
                                        <div class="flex justify-between gap-2">
                                            <span class="text-ink-soft">{{ $t['summary_departure'] }}</span>
                                            <span class="font-mono text-ink" dir="ltr">{{ $selectedDeparture->departure_date?->format('d M Y') }}</span>
                                        </div>
                                    @endif
                                    <div class="flex justify-between gap-2">
                                        <span class="text-ink-soft">{{ $t['summary_room'] }}</span>
                                        <span class="text-ink">{{ $t['room_' . $roomPreference] }}</span>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <span class="text-ink-soft">{{ $t['summary_pax'] }}</span>
                                        <span class="font-mono text-ink" dir="ltr">{{ $safePax }}</span>
                                    </div>
                                    <div class="flex items-baseline justify-between gap-2 border-t border-hairline pt-2.5">
                                        <span class="font-medium text-ink">{{ $t['summary_est'] }}</span>
                                        @if ($estimatedTotal !== null)
                                            <span class="font-mono text-base font-medium text-ink" dir="ltr">
                                                Rp {{ number_format($estimatedTotal, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-xs text-ink-soft">{{ $t['summary_tba'] }}</span>
                                        @endif
                                    </div>
                                    @if ($estimatedTotal !== null && $selectedDeparture)
                                        <p class="text-[11px] text-warm">{{ $t['summary_dp_note'] }}</p>
                                    @endif
                                </div>

                                @if ($orderError)
                                    <div class="rounded-lg border border-red-700/30 bg-red-500/10 px-4 py-3 text-xs text-red-700 dark:text-red-400">
                                        {{ $orderError }}
                                    </div>
                                @endif

                                <form wire:submit="submitOrder" class="space-y-4">
                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_name'] }} *</label>
                                        <input
                                            type="text"
                                            wire:model="fullName"
                                            placeholder="{{ $t['form_name_ph'] }}"
                                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                        >
                                        @error('fullName') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_phone'] }} *</label>
                                        <input
                                            type="text"
                                            dir="ltr"
                                            wire:model="phone"
                                            placeholder="{{ $t['form_phone_ph'] }}"
                                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 font-mono text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                        >
                                        @error('phone') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                    </div>

                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_email'] }}</label>
                                        <input
                                            type="email"
                                            dir="ltr"
                                            wire:model="email"
                                            placeholder="{{ $t['form_email_ph'] }}"
                                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                        >
                                        @error('email') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_pax'] }} *</label>
                                            <input
                                                type="number"
                                                min="1"
                                                max="50"
                                                wire:model.live.debounce.200ms="paxCount"
                                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 font-mono text-sm text-ink focus:border-primary focus:outline-none"
                                            >
                                            @error('paxCount') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_room'] }}</label>
                                            <select
                                                wire:model.live="roomPreference"
                                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-2.5 py-2.5 text-sm text-ink focus:border-primary focus:outline-none"
                                            >
                                                <option value="quad">{{ $t['room_quad'] }}</option>
                                                @if ($roomOptions['triple'] !== null || !$selectedDeparture)
                                                    <option value="triple">{{ $t['room_triple'] }}</option>
                                                @endif
                                                @if ($roomOptions['double'] !== null || !$selectedDeparture)
                                                    <option value="double">{{ $t['room_double'] }}</option>
                                                @endif
                                            </select>
                                        </div>
                                    </div>

                                    @if (!$selectedDeparture)
                                        <div>
                                            <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_month'] }}</label>
                                            <input
                                                type="text"
                                                wire:model="preferredMonth"
                                                placeholder="{{ $t['form_month_ph'] }}"
                                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                            >
                                        </div>
                                    @endif

                                    <div>
                                        <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_notes'] }}</label>
                                        <textarea
                                            rows="3"
                                            wire:model="notes"
                                            placeholder="{{ $t['form_notes_ph'] }}"
                                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                        ></textarea>
                                    </div>

                                    <div>
                                        <label class="flex items-start gap-2.5 text-xs leading-relaxed text-ink-muted">
                                            <input
                                                type="checkbox"
                                                wire:model="agreed"
                                                class="mt-0.5 size-4 shrink-0 rounded border-hairline-strong accent-[#101925]"
                                            >
                                            <span>{{ $t['form_agree'] }}</span>
                                        </label>
                                        @error('agreed') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                    </div>

                                    <x-ui.button type="submit" size="lg" wire:loading.attr="disabled" class="w-full">
                                        <span wire:loading.remove wire:target="submitOrder">{{ $t['form_submit'] }}</span>
                                        <span wire:loading wire:target="submitOrder">{{ $t['form_sending'] }}</span>
                                    </x-ui.button>

                                    <p class="text-[11px] leading-relaxed text-ink-soft">{{ $t['form_privacy'] }}</p>
                                </form>

                                <div class="border-t border-hairline pt-4 text-[11px] text-ink-soft">
                                    <p class="font-medium text-ink-muted">{{ $t['contact_direct'] }}</p>
                                    <p class="mt-1 font-mono" dir="ltr">{{ $contactPhone }} · {{ $contactEmail }}</p>
                                </div>
                            </div>
                        @endif
                    </x-ui.card>
                </div>
            </div>
        </div>
    </section>

    {{-- FULL-WIDTH INTERACTIVE ROUTE & DAILY RUNDOWN --}}
    <div id="peta-rute" class="scroll-mt-20">
        <x-route-explorer
            :itineraries="$itineraries"
            :locale="$locale"
            :package-name="$tr?->name ?? $package->slug"
            :airline="$package->airline"
        />
    </div>
</div>