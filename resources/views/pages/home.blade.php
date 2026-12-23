<?php

use App\Models\Destination;
use App\Models\HomepageSection;
use App\Models\Lead;
use App\Models\Package;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public string $leadName = '';
    public string $leadEmail = '';
    public string $leadPhone = '';
    public string $leadPackageId = '';
    public string $leadMonth = '';
    public $leadPax = 2;
    public string $leadRoom = 'quad';
    public string $leadNotes = '';
    public ?string $leadSuccessRef = null;
    public ?string $leadError = null;

    public function submitLead(): void
    {
        $this->leadSuccessRef = null;
        $this->leadError = null;

        $throttleKey = 'lead-form:' . request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $locale = app()->getLocale();
            $this->leadError = match ($locale) {
                'en' => "Too many requests. Please wait {$seconds} seconds before trying again.",
                'ar' => "عدد كبير من الطلبات. يُرجى الانتظار {$seconds} ثانية قبل المحاولة مجدداً.",
                default => "Terlalu banyak pengiriman. Mohon tunggu {$seconds} detik sebelum mencoba kembali.",
            };

            return;
        }

        $validated = $this->validate([
            'leadName' => ['required', 'string', 'max:140'],
            'leadEmail' => ['nullable', 'email', 'max:150'],
            'leadPhone' => ['required', 'string', 'max:30'],
            'leadPackageId' => ['nullable', 'string', Rule::exists('packages', 'id')->where(fn ($q) => $q->where('status', 'published')->whereNull('deleted_at'))],
            'leadMonth' => ['nullable', 'string', 'max:30'],
            'leadPax' => ['required', 'integer', 'min:1', 'max:100'],
            'leadRoom' => ['nullable', Rule::in(['quad', 'triple', 'double'])],
            'leadNotes' => ['nullable', 'string', 'max:1000'],
        ], [
            'leadName.required' => app()->getLocale() === 'en' ? 'Full name is required.' : (app()->getLocale() === 'ar' ? 'الاسم الكامل مطلوب.' : 'Nama lengkap wajib diisi.'),
            'leadPhone.required' => app()->getLocale() === 'en' ? 'Phone / WhatsApp number is required.' : (app()->getLocale() === 'ar' ? 'رقم الهاتف / واتساب مطلوب.' : 'Nomor WhatsApp / telepon wajib diisi.'),
            'leadEmail.email' => app()->getLocale() === 'en' ? 'Please enter a valid email address.' : (app()->getLocale() === 'ar' ? 'يُرجى إدخال بريد إلكتروني صحيح.' : 'Format email belum valid.'),
        ]);

        RateLimiter::hit($throttleKey, 60);

        $referenceCode = 'RHL-LD-' . now()->format('ym') . '-' . strtoupper(Str::random(5));
        while (Lead::where('reference_code', $referenceCode)->exists()) {
            $referenceCode = 'RHL-LD-' . now()->format('ym') . '-' . strtoupper(Str::random(5));
        }

        Lead::create([
            'reference_code' => $referenceCode,
            'full_name' => trim($validated['leadName']),
            'email' => filled($validated['leadEmail']) ? trim($validated['leadEmail']) : null,
            'phone' => trim($validated['leadPhone']),
            'preferred_locale' => app()->getLocale(),
            'package_id' => filled($validated['leadPackageId']) ? (int) $validated['leadPackageId'] : null,
            'preferred_month' => filled($validated['leadMonth']) ? trim($validated['leadMonth']) : null,
            'pax_count' => (int) $validated['leadPax'],
            'room_preference' => $validated['leadRoom'] ?: null,
            'notes' => filled($validated['leadNotes']) ? trim($validated['leadNotes']) : null,
            'source' => 'landing_page',
            'status' => 'new',
        ]);

        $this->leadSuccessRef = $referenceCode;
        $this->reset(['leadName', 'leadEmail', 'leadPhone', 'leadMonth', 'leadNotes']);
        $this->leadPax = 2;
        $this->leadRoom = 'quad';
    }

    private function resolveMedia(?string $path, ?string $fallback = null): ?string
    {
        if (! $path) {
            return $fallback ? asset($fallback) : null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return str_starts_with($path, 'images/')
            ? asset($path)
            : Storage::disk('public')->url($path);
    }

    private function labels(string $locale): array
    {
        return match ($locale) {
            'en' => [
                'explore_packages' => 'Explore Programs',
                'featured' => 'Featured',
                'starting_from' => 'Starting from',
                'days' => 'Days',
                'seats_left' => 'seats left',
                'view_details' => 'View Details',
                'no_packages' => 'No published packages yet. Add or publish a package from the Admin Console.',
                'next_departure' => 'Next departure',
                'hotel_makkah' => 'Makkah Hotel',
                'hotel_madinah' => 'Madinah Hotel',
                'airline' => 'Airline',
                'room_rates' => 'Room Options & Rates',
                'highlights' => 'Highlights',
                'inclusions' => 'Included',
                'exclusions' => 'Not Included',
                'itinerary' => 'Sample Itinerary',
                'day' => 'Day',
                'consult_package' => 'Inquire About This Program',
                'close' => 'Close',
                'quad' => 'Quad (4)',
                'triple' => 'Triple (3)',
                'double' => 'Double (2)',
                'filter_all' => 'All',
                'cat_haramain' => 'Haramain',
                'cat_historical' => 'Historical',
                'cat_retreat' => 'Retreat',
                'no_destinations' => 'No active destinations found.',
                'tawaf_label' => 'Interactive Schematic Preview',
                'tawaf_lap' => 'Circuit',
                'tawaf_of' => 'of 7',
                'tawaf_done' => '7 Circuits Completed',
                'tawaf_play' => 'Start',
                'tawaf_pause' => 'Pause',
                'tawaf_reset' => 'Reset',
                'tawaf_step' => 'Next Circuit',
                'tawaf_speed' => 'Pace',
                'tawaf_note' => 'Counter-clockwise direction starting and ending in line with Hajar Aswad (Kaaba stays on your left).',
                'tawaf_disclaimer' => 'Visual preview only — full Fiqh guidance awaits Reviewer approval in Milestone 3.',
                'hajar_aswad' => 'Hajar Aswad (Start)',
                'rukn_yamani' => 'Rukn Yamani',
                'hijr_ismail' => 'Hijr Ismail',
                'maqam_ibrahim' => 'Maqam Ibrahim',
                'tawaf_laps_text' => [
                    1 => 'Begin facing Hajar Aswad with calm intention, keeping the Kaaba on your left.',
                    2 => 'Walk steadily along the eastern and northern walls around Hijr Ismail.',
                    3 => 'Maintain measured breathing and avoid rushing in dense areas.',
                    4 => 'Between Rukn Yamani and Hajar Aswad, recite Rabbana atina fid-dunya hasanah...',
                    5 => 'Use the outer ring when accompanying parents or senior family members.',
                    6 => 'Stay mindful of personal dhikr and dua in the language closest to your heart.',
                    7 => 'Conclude your final circuit aligned with Hajar Aswad, then prepare for 2 rakaat behind Maqam Ibrahim.',
                ],
                'steps' => [
                    ['num' => '01', 'title' => 'Private Consultation', 'body' => 'Share preferred dates, family size, and comfort needs with no account required upfront.'],
                    ['num' => '02', 'title' => 'Tailored Proposal', 'body' => 'Our concierge prepares clear hotel, flight, and room options tailored to your rhythm.'],
                    ['num' => '03', 'title' => 'Seat Lock & Payment', 'body' => 'Confirm your departure schedule with transparent invoices and verified payment milestones.'],
                    ['num' => '04', 'title' => 'Private Portal & Departure', 'body' => 'Receive your invite-only portal access for encrypted document uploads, manasik, and updates.'],
                ],
                'form_name' => 'Full Name',
                'form_name_ph' => 'e.g. Ahmad Fauzi',
                'form_phone' => 'WhatsApp / Phone',
                'form_phone_ph' => '+62 812-xxxx-xxxx',
                'form_email' => 'Email (Optional)',
                'form_email_ph' => 'name@example.com',
                'form_package' => 'Preferred Program',
                'form_package_any' => 'Not sure yet — recommend one',
                'form_month' => 'Target Departure Month',
                'form_month_ph' => 'e.g. Ramadan / April 2027',
                'form_pax' => 'Number of Pilgrims',
                'form_room' => 'Room Preference',
                'form_notes' => 'Notes or Special Needs',
                'form_notes_ph' => 'Senior assistance, wheelchair, private vehicle, etc.',
                'form_submit' => 'Send Request',
                'form_sending' => 'Sending...',
                'form_privacy' => 'No account required. We never request NIK or passport numbers during initial consultation.',
                'form_success_title' => 'Request received calmly.',
                'form_success_body' => 'Your reference code is below. Our concierge team will review your plans shortly.',
                'contact_direct' => 'Direct Contact',
                'hero_preview_tag' => 'Haramain Concierge',
                'hero_stat_programs' => 'Active Programs',
                'hero_stat_landmarks' => 'Curated Landmarks',
                'hero_stat_langs' => 'Languages',
            ],
            'ar' => [
                'explore_packages' => 'استكشف البرامج',
                'featured' => 'مميز',
                'starting_from' => 'يبدأ من',
                'days' => 'أيام',
                'seats_left' => 'مقاعد متاحة',
                'view_details' => 'عرض التفاصيل',
                'no_packages' => 'لا توجد برامج منشورة حالياً. يمكنك إضافتها من لوحة التحكم.',
                'next_departure' => 'موعد المغادرة',
                'hotel_makkah' => 'فندق مكة',
                'hotel_madinah' => 'فندق المدينة',
                'airline' => 'الطيران',
                'room_rates' => 'خيارات الغرف والأسعار',
                'highlights' => 'أبرز المزايا',
                'inclusions' => 'يشمل البرنامج',
                'exclusions' => 'لا يشمل',
                'itinerary' => 'نموذج الجدول اليومي',
                'day' => 'اليوم',
                'consult_package' => 'استفسر عن هذا البرنامج',
                'close' => 'إغلاق',
                'quad' => 'رباعية (4)',
                'triple' => 'ثلاثية (3)',
                'double' => 'ثنائية (2)',
                'filter_all' => 'الكل',
                'cat_haramain' => 'الحرمين',
                'cat_historical' => 'تاريخية',
                'cat_retreat' => 'تأملية',
                'no_destinations' => 'لا توجد وجهات نشطة حالياً.',
                'tawaf_label' => 'معاينة تفاعلية مبسطة',
                'tawaf_lap' => 'الشوط',
                'tawaf_of' => 'من 7',
                'tawaf_done' => 'اكتملت 7 أشواط',
                'tawaf_play' => 'تشغيل',
                'tawaf_pause' => 'إيقاف مؤقت',
                'tawaf_reset' => 'إعادة',
                'tawaf_step' => 'الشوط التالي',
                'tawaf_speed' => 'السرعة',
                'tawaf_note' => 'يكون الطواف عكس اتجاه عقارب الساعة بدءاً من الحجر الأسود مع إبقاء الكعبة عن اليسار.',
                'tawaf_disclaimer' => 'معاينة بصرية مبدئية — تخضع الإرشادات الشرعية الكاملة لاعتماد المراجع في المرحلة الثالثة.',
                'hajar_aswad' => 'الحجر الأسود (البداية)',
                'rukn_yamani' => 'الركن اليماني',
                'hijr_ismail' => 'حجر إسماعيل',
                'maqam_ibrahim' => 'مقام إبراهيم',
                'tawaf_laps_text' => [
                    1 => 'ابدأ باتجاه الحجر الأسود بنية خالصة وطمأنينة مع إبقاء الكعبة عن يسارك.',
                    2 => 'سر بوتيرة هادئة حول جدار الكعبة وحجر إسماعيل من الخارج.',
                    3 => 'حافظ على هدوء تنفسك وتجنب التدافع في أوقات الذروة.',
                    4 => 'بين الركن اليماني والحجر الأسود يُستحب الدعاء بـ: ربنا آتنا في الدنيا حسنة...',
                    5 => 'استفد من المسار الخارجي الأوسع عند مرافقة الوالدين أو كبار السن.',
                    6 => 'أكثر من الذكر والدعاء الخالص بما يطمئن به قلبك.',
                    7 => 'اختم الشوط السابع محاذياً للحجر الأسود ثم تهيأ لصلاة ركعتين خلف مقام إبراهيم.',
                ],
                'steps' => [
                    ['num' => '01', 'title' => 'استشارة خاصة', 'body' => 'شاركنا الموعد المقترح وعدد أفراد العائلة دون الحاجة لإنشاء حساب مسبق.'],
                    ['num' => '02', 'title' => 'مقترح مخصص', 'body' => 'يجهز فريقنا خيارات واضحة للفنادق والطيران والغرف بما يناسب وتيرتكم.'],
                    ['num' => '03', 'title' => 'تأكيد المقعد والدفع', 'body' => 'اعتمد جدول السفر بفواتير شفافة ومراحل سداد موثقة.'],
                    ['num' => '04', 'title' => 'البوابة الخاصة والمغادرة', 'body' => 'استلم رابط دعوتك الخاصة لرفع المستندات بأمان ومتابعة التحديثات.'],
                ],
                'form_name' => 'الاسم الكامل',
                'form_name_ph' => 'مثال: أحمد فوزي',
                'form_phone' => 'رقم الهاتف / واتساب',
                'form_phone_ph' => '+62 812-xxxx-xxxx',
                'form_email' => 'البريد الإلكتروني (اختياري)',
                'form_email_ph' => 'name@example.com',
                'form_package' => 'البرنامج المفضل',
                'form_package_any' => 'لست متأكداً بعد — أرشدوني',
                'form_month' => 'الشهر المستهدف للسفر',
                'form_month_ph' => 'مثال: رمضان / أبريل 2027',
                'form_pax' => 'عدد المعتمرين',
                'form_room' => 'نوع الغرفة المفضل',
                'form_notes' => 'ملاحظات أو احتياجات خاصة',
                'form_notes_ph' => 'مرافقة كبار السن، كرسي متحرك، مركبة خاصة...',
                'form_submit' => 'إرسال الطلب',
                'form_sending' => 'جارٍ الإرسال...',
                'form_privacy' => 'لا يُشترط وجود حساب. لا نطلب رقم الهوية أو جواز السفر في مرحلة الاستشارة الأولية.',
                'form_success_title' => 'تم استلام طلبك بكل سرور.',
                'form_success_body' => 'رمز المرجع الخاص بك أدناه، وسيتواصل معك فريقنا قريباً.',
                'contact_direct' => 'التواصل المباشر',
                'hero_preview_tag' => 'كونسيرج الحرمين',
                'hero_stat_programs' => 'برامج متاحة',
                'hero_stat_landmarks' => 'معالم مختارة',
                'hero_stat_langs' => 'لغات',
            ],
            default => [
                'explore_packages' => 'Jelajahi Program',
                'featured' => 'Unggulan',
                'starting_from' => 'Mulai dari',
                'days' => 'Hari',
                'seats_left' => 'kursi tersisa',
                'view_details' => 'Lihat Detail',
                'no_packages' => 'Belum ada paket berstatus published. Tambahkan atau tayangkan paket dari Admin Console.',
                'next_departure' => 'Keberangkatan terdekat',
                'hotel_makkah' => 'Hotel Makkah',
                'hotel_madinah' => 'Hotel Madinah',
                'airline' => 'Maskapai',
                'room_rates' => 'Pilihan Kamar & Harga',
                'highlights' => 'Keunggulan',
                'inclusions' => 'Sudah Termasuk',
                'exclusions' => 'Belum Termasuk',
                'itinerary' => 'Contoh Rencana Perjalanan',
                'day' => 'Hari',
                'consult_package' => 'Konsultasikan Program Ini',
                'close' => 'Tutup',
                'quad' => 'Quad (4)',
                'triple' => 'Triple (3)',
                'double' => 'Double (2)',
                'filter_all' => 'Semua',
                'cat_haramain' => 'Haramain',
                'cat_historical' => 'Sejarah',
                'cat_retreat' => 'Retreat',
                'no_destinations' => 'Belum ada destinasi aktif.',
                'tawaf_label' => 'Pratinjau Skema Interaktif',
                'tawaf_lap' => 'Putaran',
                'tawaf_of' => 'dari 7',
                'tawaf_done' => '7 Putaran Selesai',
                'tawaf_play' => 'Mulai',
                'tawaf_pause' => 'Jeda',
                'tawaf_reset' => 'Ulang',
                'tawaf_step' => 'Putaran Berikutnya',
                'tawaf_speed' => 'Kecepatan',
                'tawaf_note' => 'Arah berlawanan jarum jam dimulai dan diakhiri sejajar Hajar Aswad (Ka’bah selalu di sebelah kiri).',
                'tawaf_disclaimer' => 'Pratinjau visual sementara — materi fiqih lengkap menunggu persetujuan Pembimbing/Reviewer pada Milestone 3.',
                'hajar_aswad' => 'Hajar Aswad (Mulai)',
                'rukn_yamani' => 'Rukn Yamani',
                'hijr_ismail' => 'Hijr Ismail',
                'maqam_ibrahim' => 'Maqam Ibrahim',
                'tawaf_laps_text' => [
                    1 => 'Mulai sejajar Hajar Aswad dengan niat tenang, posisikan Ka’bah di sebelah kiri.',
                    2 => 'Melangkah stabil menyusuri sisi luar Hijr Ismail tanpa terburu-buru.',
                    3 => 'Jaga ritme napas dan pilih ruang yang lapang saat pelataran sedang padat.',
                    4 => 'Di antara Rukn Yamani dan Hajar Aswad dianjurkan membaca doa Rabbana atina fid-dunya hasanah...',
                    5 => 'Gunakan lingkaran luar yang lebih tenang bila mendampingi orang tua atau lansia.',
                    6 => 'Fokus pada zikir dan doa pribadi dengan bahasa yang paling menenangkan hati.',
                    7 => 'Akhiri putaran ketujuh sejajar Hajar Aswad, lalu bersiap salat sunnah dua rakaat di belakang Maqam Ibrahim.',
                ],
                'steps' => [
                    ['num' => '01', 'title' => 'Konsultasi Privat', 'body' => 'Sampaikan rencana bulan berangkat, jumlah keluarga, dan kebutuhan kenyamanan tanpa wajib membuat akun.'],
                    ['num' => '02', 'title' => 'Proposal Terkurasi', 'body' => 'Tim concierge menyusun rekomendasi hotel, maskapai, dan tipe kamar yang transparan sesuai ritme Anda.'],
                    ['num' => '03', 'title' => 'Kunci Kursi & Pembayaran', 'body' => 'Konfirmasi jadwal keberangkatan dengan invoice jelas dan pencatatan pembayaran yang terverifikasi.'],
                    ['num' => '04', 'title' => 'Portal Privat & Keberangkatan', 'body' => 'Terima tautan undangan khusus untuk mengunggah dokumen sensitif secara aman, memantau jadwal, dan persiapan manasik.'],
                ],
                'form_name' => 'Nama Lengkap',
                'form_name_ph' => 'Mis. Ahmad Fauzi',
                'form_phone' => 'Nomor WhatsApp / Telepon',
                'form_phone_ph' => '+62 812-xxxx-xxxx',
                'form_email' => 'Email (Opsional)',
                'form_email_ph' => 'nama@contoh.com',
                'form_package' => 'Program Pilihan',
                'form_package_any' => 'Belum menentukan — rekomendasikan',
                'form_month' => 'Rencana Bulan Berangkat',
                'form_month_ph' => 'Mis. Ramadan / April 2027',
                'form_pax' => 'Jumlah Jamaah',
                'form_room' => 'Preferensi Kamar',
                'form_notes' => 'Catatan atau Kebutuhan Khusus',
                'form_notes_ph' => 'Pendampingan lansia, kursi roda, kendaraan privat, dll.',
                'form_submit' => 'Kirim Permintaan',
                'form_sending' => 'Mengirim...',
                'form_privacy' => 'Tanpa akun wajib. Kami tidak pernah meminta NIK atau nomor paspor pada tahap konsultasi awal.',
                'form_success_title' => 'Permintaan Anda kami terima.',
                'form_success_body' => 'Simpan kode referensi di bawah ini. Tim konsultan kami akan segera menindaklanjuti.',
                'contact_direct' => 'Kontak Langsung',
                'hero_preview_tag' => 'Concierge Haramain',
                'hero_stat_programs' => 'Program Aktif',
                'hero_stat_landmarks' => 'Titik Ziarah',
                'hero_stat_langs' => 'Bahasa',
            ],
        };
    }

    public function render()
    {
        $locale = app()->getLocale();
        $siteSettings = SiteSetting::all()->keyBy('key');
        $getSetting = function (string $key, ?string $default = null) use ($siteSettings, $locale): ?string {
            $value = $siteSettings->get($key)?->localizedValue($locale);

            return filled($value) ? $value : $default;
        };

        $sections = HomepageSection::where('is_visible', true)
            ->orderBy('sort_order')
            ->get();

        $packages = Package::with(['translations', 'departures', 'itineraries'])
            ->where('status', 'published')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('id')
            ->get();

        $destinations = Destination::with('translations')
            ->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->get();

        $packagesPayload = $packages->map(function (Package $pkg) use ($locale) {
            $tr = $pkg->translation($locale);
            $dep = $pkg->departures->first();

            return [
                'id' => $pkg->id,
                'slug' => $pkg->slug,
                'tier' => strtoupper($pkg->tier),
                'is_featured' => (bool) $pkg->is_featured,
                'duration_days' => $pkg->duration_days,
                'price_formatted' => $pkg->formattedPrice(),
                'cover_url' => $pkg->coverImageUrl(),
                'hotel_makkah' => $pkg->hotel_makkah ?: '—',
                'hotel_madinah' => $pkg->hotel_madinah ?: '—',
                'hotel_rating' => $pkg->hotel_rating,
                'airline' => $pkg->airline ?: '—',
                'name' => $tr?->name ?? $pkg->slug,
                'subtitle' => $tr?->subtitle ?? '',
                'summary' => $tr?->summary ?? '',
                'highlights' => array_values($tr?->highlights ?? []),
                'inclusions' => array_values($tr?->inclusions ?? []),
                'exclusions' => array_values($tr?->exclusions ?? []),
                'departure' => $dep ? [
                    'code' => $dep->departure_code,
                    'date' => $dep->departure_date?->format('d M Y'),
                    'return_date' => $dep->return_date?->format('d M Y'),
                    'remaining' => $dep->remainingSeats(),
                    'quota_total' => $dep->quota_total,
                    'price_quad' => 'Rp ' . number_format((int) $dep->price_quad, 0, ',', '.'),
                    'price_triple' => $dep->price_triple ? 'Rp ' . number_format((int) $dep->price_triple, 0, ',', '.') : null,
                    'price_double' => $dep->price_double ? 'Rp ' . number_format((int) $dep->price_double, 0, ',', '.') : null,
                ] : null,
                'itineraries' => $pkg->itineraries->map(function ($item) use ($locale) {
                    $map = is_array($item->translations) ? $item->translations : [];
                    $localized = $map[$locale] ?? $map['id'] ?? $map['en'] ?? [];

                    return [
                        'day_number' => $item->day_number,
                        'city' => $item->city ?? '',
                        'title' => $localized['title'] ?? '',
                        'body' => $localized['body'] ?? '',
                    ];
                })->values()->all(),
            ];
        })->values()->all();

        $destinationCategories = $destinations->pluck('category')->filter()->unique()->values()->all();

        $brandWordmark = $getSetting('brand_wordmark', __('ui.brand_wordmark'));
        $brandTagline = $getSetting('brand_tagline', __('ui.brand_sub'));

        return $this->view([
            'locale' => $locale,
            't' => $this->labels($locale),
            'sections' => $sections,
            'packages' => $packages,
            'packagesPayload' => $packagesPayload,
            'destinations' => $destinations,
            'destinationCategories' => $destinationCategories,
            'contactPhone' => $getSetting('contact_phone', '+62 800-0000-0000'),
            'contactEmail' => $getSetting('contact_email', 'concierge@rihlah-travel.example'),
            'contactOffice' => $getSetting('contact_office', 'Indonesia · ID / EN / AR'),
            'heroThumbFallback' => $this->resolveMedia(null, 'images/thumb-makkah.jpg'),
        ])->layout('layouts.app')->title($brandWordmark . ' — ' . $brandTagline);
    }
};
?>

<div
    x-data="{
        activePkg: null,
        openPackage(id) {
            const el = document.getElementById('rihlah-packages-json');
            if (!el) return;
            const list = JSON.parse(el.textContent || '[]');
            this.activePkg = list.find(item => item.id === id) || null;
        },
        selectForConsult(id) {
            $wire.set('leadPackageId', String(id));
            this.activePkg = null;
            this.$nextTick(() => {
                document.getElementById('konsultasi')?.scrollIntoView({ behavior: 'smooth' });
            });
        }
    }"
    @keydown.escape.window="activePkg = null"
>
    {{-- Data JSON aman untuk modal detail paket --}}
    <script type="application/json" id="rihlah-packages-json">@json($packagesPayload)</script>

    @foreach ($sections as $section)
        @php
            $eyebrow = $section->localized('eyebrow', $locale);
            $title = $section->localized('title', $locale);
            $subtitle = $section->localized('subtitle', $locale);
            $ctaLabel = $section->localized('cta_label', $locale);
            $ctaUrl = $section->cta_url ?: '#konsultasi';
            $mediaUrl = $section->mediaUrl();
        @endphp

        @switch($section->key)
            {{-- 1. FULL-BLEED CINEMATIC HERO SECTION --}}
            @case('hero')
                @php
                    $heroBg = $mediaUrl ?: asset('images/hero.jpg');
                    $thumbPath = data_get($section->meta, 'thumbnail');
                    $heroThumb = $thumbPath
                        ? (str_starts_with($thumbPath, 'http') ? $thumbPath : (str_starts_with($thumbPath, 'images/') ? asset($thumbPath) : \Illuminate\Support\Facades\Storage::disk('public')->url($thumbPath)))
                        : $heroThumbFallback;
                @endphp
                <section
                    wire:key="section-{{ $section->id }}"
                    class="relative flex min-h-[100svh] w-full flex-col justify-end overflow-hidden bg-[#0a0c10]"
                >
                    {{-- Full-Bleed Background Photography --}}
                    <img
                        src="{{ $heroBg }}"
                        alt="{{ $title }}"
                        class="absolute inset-0 h-full w-full scale-[1.01] object-cover object-center"
                    >

                    {{-- Atmospheric Scrims (Menjaga sky/masjid tetap terang, teks tetap tajam) --}}
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-black/55 via-black/15 to-transparent"></div>
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#080a0d]/92 via-[#080a0d]/35 to-transparent"></div>
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#080a0d]/65 via-[#080a0d]/15 to-transparent rtl:bg-gradient-to-l"></div>

                    {{-- Foreground Editorial Composition --}}
                    <div class="relative z-10 mx-auto flex w-full max-w-[1320px] flex-col justify-end px-5 pt-36 pb-10 sm:px-8 sm:pb-14">
                        <div class="max-w-3xl space-y-6 text-start">
                            @if ($eyebrow)
                                <p class="inline-flex items-center gap-3 text-[11px] font-medium uppercase tracking-[0.26em] text-[#e0c38c] rtl:tracking-normal">
                                    <span class="h-px w-8 bg-[#e0c38c]/75"></span>
                                    <span>{{ $eyebrow }}</span>
                                </p>
                            @endif

                            <h1 class="font-display text-5xl leading-[1.04] font-normal tracking-[-0.025em] text-white sm:text-6xl lg:text-[76px] rtl:font-sans rtl:text-4xl rtl:leading-snug rtl:font-semibold sm:rtl:text-5xl">
                                {{ $title }}
                            </h1>

                            @if ($subtitle)
                                <p class="max-w-xl text-base leading-relaxed text-white/80 sm:text-[17px]">
                                    {{ $subtitle }}
                                </p>
                            @endif

                            <div class="flex flex-wrap items-center gap-3 pt-2">
                                <a
                                    href="{{ $ctaUrl }}"
                                    class="inline-flex items-center justify-center rounded-lg bg-white px-6 py-3 text-sm font-medium text-[#101318] transition-colors hover:bg-white/90"
                                >
                                    {{ $ctaLabel ?: $t['explore_packages'] }}
                                </a>
                                <a
                                    href="#paket"
                                    class="inline-flex items-center justify-center rounded-lg border border-white/35 bg-white/10 px-6 py-3 text-sm font-medium text-white backdrop-blur-sm transition-colors hover:bg-white/20"
                                >
                                    {{ $t['explore_packages'] }}
                                </a>
                            </div>
                        </div>

                        {{-- Minimal Bottom Rail: Stats & Frosted Preview Card --}}
                        <div class="mt-14 flex flex-col gap-6 border-t border-white/15 pt-6 sm:flex-row sm:items-end sm:justify-between">
                            <div class="flex flex-wrap items-center gap-6 sm:gap-10">
                                <div class="text-start">
                                    <p class="font-display text-3xl text-white sm:text-4xl">{{ $packages->count() }}</p>
                                    <p class="mt-0.5 text-[10px] font-medium uppercase tracking-[0.18em] text-white/65 rtl:tracking-normal">{{ $t['hero_stat_programs'] }}</p>
                                </div>
                                <div class="h-8 w-px bg-white/20"></div>
                                <div class="text-start">
                                    <p class="font-display text-3xl text-white sm:text-4xl">{{ $destinations->count() }}</p>
                                    <p class="mt-0.5 text-[10px] font-medium uppercase tracking-[0.18em] text-white/65 rtl:tracking-normal">{{ $t['hero_stat_landmarks'] }}</p>
                                </div>
                                <div class="h-8 w-px bg-white/20"></div>
                                <div class="text-start">
                                    <p class="font-display text-3xl text-white sm:text-4xl">3</p>
                                    <p class="mt-0.5 text-[10px] font-medium uppercase tracking-[0.18em] text-white/65 rtl:tracking-normal">{{ $t['hero_stat_langs'] }}</p>
                                </div>
                            </div>

                            <a
                                href="#paket"
                                class="group flex w-fit items-center gap-3.5 rounded-xl border border-white/20 bg-black/35 p-2.5 pe-4 text-white backdrop-blur-md transition-colors hover:border-white/40 hover:bg-black/50"
                            >
                                @if ($heroThumb)
                                    <img
                                        src="{{ $heroThumb }}"
                                        alt="Haramain"
                                        class="size-11 shrink-0 rounded-lg border border-white/20 object-cover"
                                    >
                                @endif
                                <div class="min-w-0 text-start">
                                    <p class="text-[9px] font-medium uppercase tracking-[0.22em] text-[#e0c38c] rtl:tracking-normal">
                                        {{ $t['hero_preview_tag'] }}
                                    </p>
                                    <p class="truncate text-xs font-medium text-white">
                                        Makkah · Madinah
                                    </p>
                                </div>
                                <svg class="ms-1 size-4 shrink-0 text-white/70 transition-transform group-hover:translate-y-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m0 0l-5-5m5 5l5-5"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </section>
                @break

            {{-- 2. PACKAGES SECTION --}}
            @case('packages')
                <section id="paket" wire:key="section-{{ $section->id }}" class="scroll-mt-24 border-t border-hairline py-20 sm:py-24">
                    <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
                        <div class="mb-12 flex flex-col justify-between gap-4 text-start md:flex-row md:items-end">
                            <div class="max-w-2xl">
                                @if ($eyebrow)
                                    <p class="text-[11px] font-medium uppercase tracking-[0.22em] text-warm rtl:tracking-normal">{{ $eyebrow }}</p>
                                @endif
                                <h2 class="font-display mt-2 text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                                    {{ $title }}
                                </h2>
                                @if ($subtitle)
                                    <p class="mt-3 text-sm leading-relaxed text-ink-muted sm:text-base">{{ $subtitle }}</p>
                                @endif
                            </div>

                            <x-ui.button href="#konsultasi" variant="outline" size="sm" class="self-start md:self-auto">
                                {{ $t['consult_package'] }}
                            </x-ui.button>
                        </div>

                        @if ($packages->isEmpty())
                            <x-ui.card class="py-12 text-center text-sm text-ink-muted">
                                {{ $t['no_packages'] }}
                            </x-ui.card>
                        @else
                            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                                @foreach ($packages as $pkg)
                                    @php
                                        $tr = $pkg->translation($locale);
                                        $dep = $pkg->departures->first();
                                    @endphp
                                    <article
                                        wire:key="pkg-{{ $pkg->id }}"
                                        class="group flex h-full flex-col overflow-hidden rounded-2xl border border-hairline bg-surface transition-colors duration-200 hover:border-hairline-strong"
                                    >
                                        <div class="relative aspect-[4/3] w-full overflow-hidden bg-surface-alt">
                                            @if ($pkg->coverImageUrl())
                                                <img
                                                    src="{{ $pkg->coverImageUrl() }}"
                                                    alt="{{ $tr?->name ?? $pkg->slug }}"
                                                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                                >
                                            @endif
                                            <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2">
                                                <span class="rounded-full bg-black/55 px-3 py-1 text-[10px] font-medium uppercase tracking-[0.16em] text-white backdrop-blur-sm">
                                                    {{ $pkg->tier }}
                                                </span>
                                                @if ($pkg->is_featured)
                                                    <span class="rounded-full border border-white/30 bg-white/90 px-2.5 py-0.5 text-[10px] font-medium text-[#111]">
                                                        {{ $t['featured'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex flex-1 flex-col justify-between p-6 text-start">
                                            <div class="space-y-3">
                                                <div class="flex items-center justify-between gap-2 text-[11px] font-medium text-ink-soft">
                                                    <span>{{ $pkg->duration_days }} {{ $t['days'] }}</span>
                                                    @if ($dep)
                                                        <span class="font-mono" dir="ltr">{{ $dep->remainingSeats() }} {{ $t['seats_left'] }}</span>
                                                    @endif
                                                </div>

                                                <h3 class="font-display text-3xl leading-tight font-normal text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">
                                                    {{ $tr?->name ?? $pkg->slug }}
                                                </h3>

                                                @if ($tr?->subtitle)
                                                    <p class="text-xs font-medium text-warm">{{ $tr->subtitle }}</p>
                                                @endif

                                                @if ($tr?->summary)
                                                    <p class="line-clamp-3 text-sm leading-relaxed text-ink-muted">{{ $tr->summary }}</p>
                                                @endif

                                                @if (! empty($tr?->highlights))
                                                    <ul class="space-y-1.5 pt-2 text-xs text-ink-muted">
                                                        @foreach (array_slice($tr->highlights, 0, 3) as $hl)
                                                            <li class="flex items-start gap-2">
                                                                <span class="mt-1.5 size-1 shrink-0 rounded-full bg-warm"></span>
                                                                <span>{{ $hl }}</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </div>

                                            <div class="mt-6 flex items-end justify-between gap-3 border-t border-hairline pt-5">
                                                <div>
                                                    <p class="text-[10px] uppercase tracking-[0.14em] text-ink-soft rtl:tracking-normal">
                                                        {{ $t['starting_from'] }}
                                                    </p>
                                                    <p class="mt-0.5 font-mono text-lg font-medium text-ink" dir="ltr">
                                                        {{ $pkg->formattedPrice() }}
                                                    </p>
                                                </div>
                                                <x-ui.button type="button" variant="outline" size="sm" @click="openPackage({{ $pkg->id }})">
                                                    {{ $t['view_details'] }}
                                                </x-ui.button>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
                @break

            {{-- 3. TAWAF STUDIO INTERACTIVE PREVIEW --}}
            @case('tawaf_studio')
                <section id="simulasi" wire:key="section-{{ $section->id }}" wire:ignore class="scroll-mt-24 border-t border-hairline bg-surface/60 py-20 sm:py-24">
                    <div
                        class="mx-auto max-w-[1320px] px-5 sm:px-8"
                        x-data="{
                            playing: false,
                            progress: 0,
                            speed: 1,
                            rafId: null,
                            lastTs: null,
                            lapNotes: JSON.parse(document.getElementById('rihlah-tawaf-notes').textContent || '{}'),
                            get currentLap() {
                                return this.progress >= 7 ? 7 : Math.floor(this.progress) + 1;
                            },
                            get isDone() {
                                return this.progress >= 7;
                            },
                            get angleRad() {
                                return (Math.PI / 4) - (this.progress * Math.PI * 2);
                            },
                            get dotX() {
                                return 180 + 110 * Math.cos(this.angleRad);
                            },
                            get dotY() {
                                return 180 + 110 * Math.sin(this.angleRad);
                            },
                            get ringOffset() {
                                const circumference = 929.91;
                                return circumference * (1 - Math.min(1, this.progress / 7));
                            },
                            get activeNote() {
                                return this.lapNotes[this.currentLap] || '';
                            },
                            togglePlay() {
                                if (this.isDone) {
                                    this.progress = 0;
                                }
                                this.playing = !this.playing;
                                if (this.playing) {
                                    this.lastTs = null;
                                    this.rafId = requestAnimationFrame((ts) => this.tick(ts));
                                } else if (this.rafId) {
                                    cancelAnimationFrame(this.rafId);
                                    this.rafId = null;
                                }
                            },
                            tick(ts) {
                                if (!this.playing) return;
                                if (this.lastTs === null) this.lastTs = ts;
                                const dt = (ts - this.lastTs) / 1000;
                                this.lastTs = ts;
                                this.progress = Math.min(7, this.progress + dt * 0.14 * this.speed);
                                if (this.progress >= 7) {
                                    this.playing = false;
                                    this.rafId = null;
                                    return;
                                }
                                this.rafId = requestAnimationFrame((t) => this.tick(t));
                            },
                            nextLap() {
                                this.playing = false;
                                if (this.rafId) cancelAnimationFrame(this.rafId);
                                const target = Math.min(7, Math.floor(this.progress) + 1);
                                this.progress = target;
                            },
                            reset() {
                                this.playing = false;
                                if (this.rafId) cancelAnimationFrame(this.rafId);
                                this.progress = 0;
                                this.lastTs = null;
                            },
                            destroy() {
                                if (this.rafId) cancelAnimationFrame(this.rafId);
                            }
                        }"
                    >
                        <script type="application/json" id="rihlah-tawaf-notes">@json($t['tawaf_laps_text'])</script>

                        <div class="grid items-center gap-12 lg:grid-cols-12">
                            {{-- Interactive SVG Canvas --}}
                            <div class="flex flex-col items-center lg:col-span-6">
                                <div class="relative w-full max-w-[420px] rounded-2xl border border-hairline bg-canvas p-6 sm:p-8">
                                    <svg viewBox="0 0 360 360" class="w-full" role="img" aria-label="Tawaf counter-clockwise diagram">
                                        {{-- Mataf Rings --}}
                                        <circle cx="180" cy="180" r="148" fill="none" stroke="currentColor" stroke-opacity="0.12" stroke-width="2" />
                                        <circle cx="180" cy="180" r="126" fill="none" stroke="currentColor" stroke-opacity="0.08" stroke-width="1" />
                                        <circle cx="180" cy="180" r="110" fill="none" stroke="currentColor" stroke-opacity="0.28" stroke-width="1.2" stroke-dasharray="4 5" />
                                        <circle cx="180" cy="180" r="88" fill="none" stroke="currentColor" stroke-opacity="0.08" stroke-width="1" />

                                        {{-- Counter-clockwise Total Progress Arc starting at Hajar Aswad (bottom-right) --}}
                                        <g transform="translate(180 180) scale(1 -1) rotate(-45)">
                                            <circle
                                                r="148"
                                                fill="none"
                                                stroke="#b5945b"
                                                stroke-width="3"
                                                stroke-linecap="round"
                                                stroke-dasharray="929.91"
                                                :stroke-dashoffset="ringOffset"
                                            />
                                        </g>

                                        {{-- Hijr Ismail Schematic Arc (top-left/north) --}}
                                        <path d="M 142 138 A 28 24 0 0 1 190 120" fill="none" stroke="currentColor" stroke-opacity="0.35" stroke-width="2.5" stroke-linecap="round" />
                                        <text x="166" y="106" text-anchor="middle" fill="currentColor" opacity="0.55" font-size="9">{{ $t['hijr_ismail'] }}</text>

                                        {{-- Maqam Ibrahim Marker (east/right) --}}
                                        <circle cx="242" cy="176" r="5" fill="#b5945b" opacity="0.85" />
                                        <text x="242" y="164" text-anchor="middle" fill="currentColor" opacity="0.55" font-size="8.5">{{ $t['maqam_ibrahim'] }}</text>

                                        {{-- Kaaba --}}
                                        <rect x="152" y="152" width="56" height="56" rx="3" fill="#14161a" stroke="#b5945b" stroke-width="1.5" />
                                        <line x1="152" y1="166" x2="208" y2="166" stroke="#b5945b" stroke-width="2.2" />

                                        {{-- Rukn Yamani (bottom-left corner) --}}
                                        <circle cx="152" cy="208" r="3.5" fill="#9ca3af" />
                                        <text x="116" y="232" text-anchor="middle" fill="currentColor" opacity="0.55" font-size="8.5">{{ $t['rukn_yamani'] }}</text>

                                        {{-- Hajar Aswad Corner Marker (bottom-right) --}}
                                        <circle cx="208" cy="208" r="4.5" fill="#b5945b" stroke="#fff" stroke-width="1" />
                                        <text x="256" y="234" text-anchor="middle" fill="#b5945b" font-size="9" font-weight="600">{{ $t['hajar_aswad'] }}</text>

                                        {{-- Animated Pilgrim Marker --}}
                                        <circle :cx="dotX" :cy="dotY" r="11" fill="#b5945b" opacity="0.22" />
                                        <circle :cx="dotX" :cy="dotY" r="6" fill="#b5945b" stroke="#ffffff" stroke-width="2" />
                                    </svg>

                                    <div class="mt-4 flex items-center justify-between border-t border-hairline pt-4 text-xs">
                                        <span class="font-mono text-ink-soft">{{ $t['tawaf_label'] }}</span>
                                        <span class="font-mono font-medium text-ink" dir="ltr" x-text="isDone ? '{{ $t['tawaf_done'] }}' : ('{{ $t['tawaf_lap'] }} ' + currentLap + ' {{ $t['tawaf_of'] }}')"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Controls & Editorial Guidance --}}
                            <div class="space-y-6 text-start lg:col-span-6">
                                @if ($eyebrow)
                                    <p class="text-[11px] font-medium uppercase tracking-[0.22em] text-warm rtl:tracking-normal">{{ $eyebrow }}</p>
                                @endif

                                <h2 class="font-display text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                                    {{ $title }}
                                </h2>

                                @if ($subtitle)
                                    <p class="text-sm leading-relaxed text-ink-muted sm:text-base">{{ $subtitle }}</p>
                                @endif

                                {{-- Lap Indicator Card --}}
                                <x-ui.card class="space-y-3 bg-canvas">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="font-mono text-[11px] uppercase tracking-[0.16em] text-warm">
                                            {{ $t['tawaf_lap'] }} <span x-text="currentLap"></span> {{ $t['tawaf_of'] }}
                                        </span>
                                        <span class="font-mono text-[11px] text-ink-soft" dir="ltr" x-text="Math.round((progress / 7) * 100) + '%'"></span>
                                    </div>

                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-surface-alt">
                                        <div class="h-full rounded-full bg-warm transition-all duration-150" :style="'width: ' + Math.min(100, (progress / 7) * 100) + '%'"></div>
                                    </div>

                                    <p class="pt-1 text-sm leading-relaxed text-ink" x-text="activeNote"></p>
                                    <p class="text-xs text-ink-muted">{{ $t['tawaf_note'] }}</p>
                                </x-ui.card>

                                {{-- Controls --}}
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <x-ui.button type="button" size="sm" @click="togglePlay()">
                                        <span x-show="!playing">{{ $t['tawaf_play'] }}</span>
                                        <span x-show="playing" x-cloak>{{ $t['tawaf_pause'] }}</span>
                                    </x-ui.button>
                                    <x-ui.button type="button" variant="outline" size="sm" @click="nextLap()">
                                        {{ $t['tawaf_step'] }}
                                    </x-ui.button>
                                    <x-ui.button type="button" variant="outline" size="sm" @click="reset()">
                                        {{ $t['tawaf_reset'] }}
                                    </x-ui.button>

                                    <div class="ms-auto flex items-center gap-2 text-xs text-ink-muted">
                                        <span>{{ $t['tawaf_speed'] }}</span>
                                        <select x-model.number="speed" class="rounded-lg border border-hairline-strong bg-canvas px-2 py-1 font-mono text-xs text-ink focus:outline-none">
                                            <option value="1">1×</option>
                                            <option value="2">2×</option>
                                            <option value="3">3×</option>
                                        </select>
                                    </div>
                                </div>

                                <p class="border-s-2 border-warm/50 ps-3.5 text-xs text-ink-soft">
                                    {{ $t['tawaf_disclaimer'] }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>
                @break

            {{-- 4. DESTINATIONS SECTION --}}
            @case('destinations')
                <section id="destinasi" wire:key="section-{{ $section->id }}" class="scroll-mt-24 border-t border-hairline py-20 sm:py-24">
                    <div
                        class="mx-auto max-w-[1320px] px-5 sm:px-8"
                        x-data="{ cat: 'all' }"
                    >
                        <div class="mb-10 flex flex-col justify-between gap-6 text-start md:flex-row md:items-end">
                            <div class="max-w-2xl">
                                @if ($eyebrow)
                                    <p class="text-[11px] font-medium uppercase tracking-[0.22em] text-warm rtl:tracking-normal">{{ $eyebrow }}</p>
                                @endif
                                <h2 class="font-display mt-2 text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                                    {{ $title }}
                                </h2>
                                @if ($subtitle)
                                    <p class="mt-3 text-sm leading-relaxed text-ink-muted sm:text-base">{{ $subtitle }}</p>
                                @endif
                            </div>

                            @if (count($destinationCategories) > 1)
                                <div class="flex flex-wrap gap-1.5 rounded-lg border border-hairline bg-surface p-1 text-xs">
                                    <button
                                        type="button"
                                        @click="cat = 'all'"
                                        :class="cat === 'all' ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:text-ink'"
                                        class="rounded-md px-3 py-1.5 font-medium transition-colors"
                                    >
                                        {{ $t['filter_all'] }}
                                    </button>
                                    @foreach ($destinationCategories as $category)
                                        <button
                                            type="button"
                                            @click="cat = '{{ $category }}'"
                                            :class="cat === '{{ $category }}' ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:text-ink'"
                                            class="rounded-md px-3 py-1.5 font-medium capitalize transition-colors"
                                        >
                                            {{ $t['cat_' . $category] ?? ucfirst($category) }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        @if ($destinations->isEmpty())
                            <x-ui.card class="py-10 text-center text-sm text-ink-muted">
                                {{ $t['no_destinations'] }}
                            </x-ui.card>
                        @else
                            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                                @foreach ($destinations as $dest)
                                    @php
                                        $dtr = $dest->translation($locale);
                                    @endphp
                                    <article
                                        wire:key="dest-{{ $dest->id }}"
                                        x-show="cat === 'all' || cat === '{{ $dest->category }}'"
                                        x-transition.opacity.duration.200ms
                                        class="group flex flex-col overflow-hidden rounded-2xl border border-hairline bg-surface transition-colors hover:border-hairline-strong"
                                    >
                                        <div class="relative aspect-[4/5] w-full overflow-hidden bg-surface-alt">
                                            @if ($dest->imageUrl())
                                                <img
                                                    src="{{ $dest->imageUrl() }}"
                                                    alt="{{ $dtr?->name ?? $dest->slug }}"
                                                    class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.04]"
                                                >
                                            @endif
                                            <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/15 to-transparent"></div>
                                            <div class="absolute inset-x-4 bottom-4 text-start text-white">
                                                <p class="text-[10px] font-medium uppercase tracking-[0.2em] text-white/80 rtl:tracking-normal">
                                                    {{ $dest->city }}
                                                </p>
                                                <h3 class="font-display mt-0.5 text-2xl leading-tight font-normal rtl:font-sans rtl:text-xl rtl:font-semibold">
                                                    {{ $dtr?->name ?? $dest->slug }}
                                                </h3>
                                            </div>
                                        </div>

                                        <div class="flex flex-1 flex-col justify-between p-4 text-start">
                                            <div class="space-y-1.5">
                                                @if ($dtr?->tagline)
                                                    <p class="text-xs font-medium text-warm">{{ $dtr->tagline }}</p>
                                                @endif
                                                @if ($dtr?->description)
                                                    <p class="line-clamp-3 text-xs leading-relaxed text-ink-muted">{{ $dtr->description }}</p>
                                                @endif
                                            </div>

                                            @if ($dest->latitude && $dest->longitude)
                                                <p class="mt-3 border-t border-hairline pt-2.5 font-mono text-[10px] text-ink-soft" dir="ltr">
                                                    {{ number_format((float) $dest->latitude, 4) }}, {{ number_format((float) $dest->longitude, 4) }}
                                                </p>
                                            @endif
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
                @break

            {{-- 5. PROCESS FLOW SECTION --}}
            @case('process_flow')
                @php
                    $metaSteps = data_get($section->meta, 'steps');
                    $steps = is_array($metaSteps) && count($metaSteps) > 0 ? $metaSteps : $t['steps'];
                @endphp
                <section id="alur" wire:key="section-{{ $section->id }}" class="scroll-mt-24 border-t border-hairline bg-surface/50 py-20 sm:py-24">
                    <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
                        <div class="mb-12 max-w-2xl text-start">
                            @if ($eyebrow)
                                <p class="text-[11px] font-medium uppercase tracking-[0.22em] text-warm rtl:tracking-normal">{{ $eyebrow }}</p>
                            @endif
                            <h2 class="font-display mt-2 text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                                {{ $title }}
                            </h2>
                            @if ($subtitle)
                                <p class="mt-3 text-sm leading-relaxed text-ink-muted sm:text-base">{{ $subtitle }}</p>
                            @endif
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($steps as $idx => $step)
                                <div class="flex flex-col justify-between rounded-2xl border border-hairline bg-canvas p-6 text-start">
                                    <div>
                                        <span class="font-mono text-xs font-medium text-warm">
                                            {{ $step['num'] ?? sprintf('%02d', $idx + 1) }}
                                        </span>
                                        <h3 class="font-display mt-4 text-2xl leading-snug text-ink rtl:font-sans rtl:text-xl rtl:font-semibold">
                                            {{ is_array($step['title'] ?? null) ? ($step['title'][$locale] ?? $step['title']['id'] ?? '') : ($step['title'] ?? '') }}
                                        </h3>
                                        <p class="mt-2.5 text-sm leading-relaxed text-ink-muted">
                                            {{ is_array($step['body'] ?? null) ? ($step['body'][$locale] ?? $step['body']['id'] ?? '') : ($step['body'] ?? '') }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>
                @break

            {{-- 6. CONSULTATION SECTION (LIVE -> LEADS TABLE) --}}
            @case('consultation')
                <section id="konsultasi" wire:key="section-{{ $section->id }}" class="scroll-mt-24 border-t border-hairline py-20 sm:py-24">
                    <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
                        <div class="grid items-start gap-12 lg:grid-cols-12">
                            <div class="space-y-6 text-start lg:col-span-5">
                                @if ($eyebrow)
                                    <p class="text-[11px] font-medium uppercase tracking-[0.22em] text-warm rtl:tracking-normal">{{ $eyebrow }}</p>
                                @endif
                                <h2 class="font-display text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                                    {{ $title }}
                                </h2>
                                @if ($subtitle)
                                    <p class="text-sm leading-relaxed text-ink-muted sm:text-base">{{ $subtitle }}</p>
                                @endif

                                <div class="space-y-3 border-t border-hairline pt-6 text-sm text-ink-muted">
                                    <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-ink-soft rtl:tracking-normal">
                                        {{ $t['contact_direct'] }}
                                    </p>
                                    <p dir="ltr" class="w-fit font-mono text-xs text-ink">{{ $contactPhone }}</p>
                                    <p dir="ltr" class="w-fit text-xs text-ink">{{ $contactEmail }}</p>
                                    <p class="text-xs">{{ $contactOffice }}</p>
                                </div>
                            </div>

                            <div class="lg:col-span-7">
                                <x-ui.card class="p-6 sm:p-8">
                                    @if ($leadSuccessRef)
                                        <div class="mb-6 rounded-xl border border-warm/40 bg-canvas p-5 text-start">
                                            <p class="font-display text-2xl text-ink rtl:font-sans rtl:text-lg rtl:font-semibold">
                                                {{ $t['form_success_title'] }}
                                            </p>
                                            <p class="mt-1 text-sm text-ink-muted">{{ $t['form_success_body'] }}</p>
                                            <p class="mt-3 inline-block rounded-lg border border-hairline-strong bg-surface px-3 py-1.5 font-mono text-xs font-medium text-ink" dir="ltr">
                                                {{ $leadSuccessRef }}
                                            </p>
                                        </div>
                                    @endif

                                    @if ($leadError)
                                        <div class="mb-5 rounded-lg border border-red-700/30 bg-red-500/10 px-4 py-3 text-xs text-red-700 dark:text-red-400">
                                            {{ $leadError }}
                                        </div>
                                    @endif

                                    <form wire:submit="submitLead" class="grid gap-4 text-start sm:grid-cols-2">
                                        <div>
                                            <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_name'] }} *</label>
                                            <input
                                                type="text"
                                                wire:model="leadName"
                                                placeholder="{{ $t['form_name_ph'] }}"
                                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                            >
                                            @error('leadName') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_phone'] }} *</label>
                                            <input
                                                type="text"
                                                dir="ltr"
                                                wire:model="leadPhone"
                                                placeholder="{{ $t['form_phone_ph'] }}"
                                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 font-mono text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                            >
                                            @error('leadPhone') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_email'] }}</label>
                                            <input
                                                type="email"
                                                dir="ltr"
                                                wire:model="leadEmail"
                                                placeholder="{{ $t['form_email_ph'] }}"
                                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                            >
                                            @error('leadEmail') <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_package'] }}</label>
                                            <select
                                                wire:model="leadPackageId"
                                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink focus:border-primary focus:outline-none"
                                            >
                                                <option value="">{{ $t['form_package_any'] }}</option>
                                                @foreach ($packages as $pkgOpt)
                                                    <option value="{{ $pkgOpt->id }}">
                                                        {{ $pkgOpt->translation($locale)?->name ?? $pkgOpt->slug }} ({{ $pkgOpt->duration_days }} {{ $t['days'] }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div>
                                            <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_month'] }}</label>
                                            <input
                                                type="text"
                                                wire:model="leadMonth"
                                                placeholder="{{ $t['form_month_ph'] }}"
                                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                            >
                                        </div>

                                        <div class="grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_pax'] }}</label>
                                                <input
                                                    type="number"
                                                    min="1"
                                                    max="100"
                                                    wire:model="leadPax"
                                                    class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 font-mono text-sm text-ink focus:border-primary focus:outline-none"
                                                >
                                            </div>
                                            <div>
                                                <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_room'] }}</label>
                                                <select
                                                    wire:model="leadRoom"
                                                    class="w-full rounded-lg border border-hairline-strong bg-canvas px-2.5 py-2.5 text-sm text-ink focus:border-primary focus:outline-none"
                                                >
                                                    <option value="quad">{{ $t['quad'] }}</option>
                                                    <option value="triple">{{ $t['triple'] }}</option>
                                                    <option value="double">{{ $t['double'] }}</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="sm:col-span-2">
                                            <label class="mb-1.5 block text-xs font-medium text-ink">{{ $t['form_notes'] }}</label>
                                            <textarea
                                                rows="3"
                                                wire:model="leadNotes"
                                                placeholder="{{ $t['form_notes_ph'] }}"
                                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none"
                                            ></textarea>
                                        </div>

                                        <div class="flex flex-col justify-between gap-4 pt-2 sm:col-span-2 sm:flex-row sm:items-center">
                                            <p class="max-w-sm text-[11px] leading-relaxed text-ink-soft">{{ $t['form_privacy'] }}</p>
                                            <x-ui.button type="submit" size="lg" wire:loading.attr="disabled" class="shrink-0">
                                                <span wire:loading.remove wire:target="submitLead">{{ $ctaLabel ?: $t['form_submit'] }}</span>
                                                <span wire:loading wire:target="submitLead">{{ $t['form_sending'] }}</span>
                                            </x-ui.button>
                                        </div>
                                    </form>
                                </x-ui.card>
                            </div>
                        </div>
                    </div>
                </section>
                @break
        @endswitch
    @endforeach

    {{-- PACKAGE DETAIL MODAL --}}
    <div
        x-show="activePkg !== null"
        x-cloak
        x-transition.opacity.duration.150ms
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs"
        @click.self="activePkg = null"
    >
        <template x-if="activePkg">
            <div class="relative max-h-[90vh] w-full max-w-3xl overflow-y-auto rounded-2xl border border-hairline bg-surface text-start shadow-2xl">
                <div class="relative aspect-[16/7] w-full overflow-hidden bg-surface-alt">
                    <template x-if="activePkg.cover_url">
                        <img :src="activePkg.cover_url" :alt="activePkg.name" class="h-full w-full object-cover">
                    </template>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/25 to-transparent"></div>

                    <button
                        type="button"
                        @click="activePkg = null"
                        aria-label="{{ $t['close'] }}"
                        class="absolute end-4 top-4 inline-flex size-9 items-center justify-center rounded-full border border-white/25 bg-black/45 text-white backdrop-blur-sm transition-colors hover:bg-black/70"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                    </button>

                    <div class="absolute inset-x-6 bottom-5 text-white">
                        <p class="font-mono text-[10px] uppercase tracking-[0.2em] text-white/80" x-text="activePkg.tier + ' · ' + activePkg.duration_days + ' {{ $t['days'] }}'"></p>
                        <h3 class="font-display mt-1 text-3xl sm:text-4xl rtl:font-sans rtl:text-2xl rtl:font-semibold" x-text="activePkg.name"></h3>
                        <p class="mt-0.5 text-xs text-white/85" x-text="activePkg.subtitle"></p>
                    </div>
                </div>

                <div class="space-y-6 p-6 sm:p-8">
                    <p class="text-sm leading-relaxed text-ink-muted" x-show="activePkg.summary" x-text="activePkg.summary"></p>

                    {{-- Logistics Strip --}}
                    <div class="grid gap-3 rounded-xl border border-hairline bg-canvas p-4 text-xs sm:grid-cols-3">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['hotel_makkah'] }}</p>
                            <p class="mt-0.5 font-medium text-ink" x-text="activePkg.hotel_makkah"></p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['hotel_madinah'] }}</p>
                            <p class="mt-0.5 font-medium text-ink" x-text="activePkg.hotel_madinah"></p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['airline'] }}</p>
                            <p class="mt-0.5 font-medium text-ink" x-text="activePkg.airline"></p>
                        </div>
                    </div>

                    {{-- Departure & Room Prices --}}
                    <template x-if="activePkg.departure">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">{{ $t['room_rates'] }}</h4>
                                <span class="font-mono text-xs text-ink-soft" dir="ltr" x-text="activePkg.departure.date + ' — ' + activePkg.departure.return_date + ' (' + activePkg.departure.remaining + '/' + activePkg.departure.quota_total + ')'"></span>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div class="rounded-lg border border-hairline bg-canvas p-3">
                                    <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['quad'] }}</p>
                                    <p class="mt-1 font-mono text-sm font-medium text-ink" dir="ltr" x-text="activePkg.departure.price_quad"></p>
                                </div>
                                <template x-if="activePkg.departure.price_triple">
                                    <div class="rounded-lg border border-hairline bg-canvas p-3">
                                        <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['triple'] }}</p>
                                        <p class="mt-1 font-mono text-sm font-medium text-ink" dir="ltr" x-text="activePkg.departure.price_triple"></p>
                                    </div>
                                </template>
                                <template x-if="activePkg.departure.price_double">
                                    <div class="rounded-lg border border-hairline bg-canvas p-3">
                                        <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['double'] }}</p>
                                        <p class="mt-1 font-mono text-sm font-medium text-ink" dir="ltr" x-text="activePkg.departure.price_double"></p>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    {{-- Inclusions / Exclusions --}}
                    <div class="grid gap-5 sm:grid-cols-2" x-show="activePkg.inclusions.length || activePkg.exclusions.length">
                        <div x-show="activePkg.inclusions.length">
                            <h4 class="mb-2 text-xs font-semibold uppercase tracking-[0.16em] text-ink">{{ $t['inclusions'] }}</h4>
                            <ul class="space-y-1.5 text-xs text-ink-muted">
                                <template x-for="(inc, idx) in activePkg.inclusions" :key="'inc-' + idx">
                                    <li class="flex items-start gap-2">
                                        <span class="mt-1.5 size-1 shrink-0 rounded-full bg-warm"></span>
                                        <span x-text="inc"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        <div x-show="activePkg.exclusions.length">
                            <h4 class="mb-2 text-xs font-semibold uppercase tracking-[0.16em] text-ink">{{ $t['exclusions'] }}</h4>
                            <ul class="space-y-1.5 text-xs text-ink-muted">
                                <template x-for="(exc, idx) in activePkg.exclusions" :key="'exc-' + idx">
                                    <li class="flex items-start gap-2">
                                        <span class="mt-1.5 size-1 shrink-0 rounded-full bg-ink-soft"></span>
                                        <span x-text="exc"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    {{-- Itineraries --}}
                    <div x-show="activePkg.itineraries.length" class="space-y-3">
                        <h4 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">{{ $t['itinerary'] }}</h4>
                        <div class="divide-y divide-hairline rounded-xl border border-hairline bg-canvas">
                            <template x-for="day in activePkg.itineraries" :key="'day-' + day.day_number">
                                <div class="flex gap-4 p-3.5 text-xs">
                                    <span class="w-16 shrink-0 font-mono font-medium text-warm" x-text="'{{ $t['day'] }} ' + day.day_number"></span>
                                    <div class="min-w-0">
                                        <p class="font-medium text-ink" x-text="day.title"></p>
                                        <p class="mt-0.5 text-ink-muted" x-text="day.body"></p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-hairline pt-5">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-ink-soft">{{ $t['starting_from'] }}</p>
                            <p class="font-mono text-xl font-medium text-ink" dir="ltr" x-text="activePkg.price_formatted"></p>
                        </div>
                        <div class="flex gap-2.5">
                            <x-ui.button type="button" variant="outline" size="sm" @click="activePkg = null">
                                {{ $t['close'] }}
                            </x-ui.button>
                            <x-ui.button type="button" size="sm" @click="selectForConsult(activePkg.id)">
                                {{ $t['consult_package'] }}
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>