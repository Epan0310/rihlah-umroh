<?php

use App\Models\Article;
use App\Models\Destination;
use App\Models\HomepageSection;
use App\Models\Package;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

new class extends Component
{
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
                'consult_package' => 'Inquire About This Program',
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
                'consult_card_eyebrow' => 'Quick Start',
                'consult_card_title' => 'Choose your program first, then book directly on its detail page.',
                'consult_card_body' => 'Review hotel details, pricing tiers, and available departure dates on each package page and submit your booking form right there. Prefer a custom family or group plan? Reach our concierge team directly.',
                'consult_wa_btn' => 'Chat Concierge on WhatsApp',
                'consult_email_btn' => 'Send an Email',
                'consult_card_note' => 'No account required upfront. The booking form is available directly on every package detail page.',
                'contact_direct' => 'Direct Contact',
                'hero_preview_tag' => 'Haramain Concierge',
                'hero_stat_programs' => 'Active Programs',
                'hero_stat_landmarks' => 'Curated Landmarks',
                'hero_stat_langs' => 'Languages',
                'articles_eyebrow' => 'Journal & Umrah Guides',
                'articles_title' => 'Insights Before Your Journey.',
                'articles_subtitle' => 'Field-verified notes on regulations, weather, health prep, Haramain rail, and calm worship etiquette.',
                'articles_all' => 'View All Articles',
                'articles_read' => 'Read Article',
                'articles_min_read' => 'min read',
                'articles_featured' => 'Editor’s Pick',
            ],
            'ar' => [
                'explore_packages' => 'استكشف البرامج',
                'featured' => 'مميز',
                'starting_from' => 'يبدأ من',
                'days' => 'أيام',
                'seats_left' => 'مقاعد متاحة',
                'view_details' => 'عرض التفاصيل',
                'no_packages' => 'لا توجد برامج منشورة حالياً. يمكنك إضافتها من لوحة التحكم.',
                'consult_package' => 'استفسر عن هذا البرنامج',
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
                'consult_card_eyebrow' => 'بداية سريعة',
                'consult_card_title' => 'اختر برنامجك أولاً، ثم أكمل الحجز من صفحة التفاصيل.',
                'consult_card_body' => 'اطّلع على تفاصيل الفنادق والفئات والمواعيد المتاحة في صفحة كل برنامج وقدّم نموذج الحجز مباشرة هناك. وللرحلات العائلية أو الخاصة، تواصل مع فريقنا مباشرة.',
                'consult_wa_btn' => 'تواصل عبر واتساب',
                'consult_email_btn' => 'إرسال بريد إلكتروني',
                'consult_card_note' => 'لا يُشترط إنشاء حساب مسبق. نموذج الحجز متوفر مباشرة داخل صفحة كل برنامج.',
                'contact_direct' => 'التواصل المباشر',
                'hero_preview_tag' => 'كونسيرج الحرمين',
                'hero_stat_programs' => 'برامج متاحة',
                'hero_stat_landmarks' => 'معالم مختارة',
                'hero_stat_langs' => 'لغات',
                'articles_eyebrow' => 'المجلة والأدلة',
                'articles_title' => 'معرفة تسبق خطواتك إلى الحرمين.',
                'articles_subtitle' => 'مقالات موثقة حول الأنظمة والطقس والاستعداد الصحي وقطار الحرمين وآداب العبادة.',
                'articles_all' => 'عرض جميع المقالات',
                'articles_read' => 'اقرأ المقال',
                'articles_min_read' => 'دقيقة قراءة',
                'articles_featured' => 'مقال مميز',
            ],
            default => [
                'explore_packages' => 'Jelajahi Program',
                'featured' => 'Unggulan',
                'starting_from' => 'Mulai dari',
                'days' => 'Hari',
                'seats_left' => 'kursi tersisa',
                'view_details' => 'Lihat Detail',
                'no_packages' => 'Belum ada paket berstatus published. Tambahkan atau tayangkan paket dari Admin Console.',
                'consult_package' => 'Konsultasikan Program Ini',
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
                'consult_card_eyebrow' => 'Mulai Lebih Praktis',
                'consult_card_title' => 'Pilih program dulu, lalu isi form langsung di halaman detail.',
                'consult_card_body' => 'Cek rincian hotel, harga kamar, dan jadwal berangkat di tiap halaman paket untuk langsung melakukan pemesanan. Butuh rencana khusus keluarga atau rombongan? Hubungi tim concierge kami secara langsung.',
                'consult_wa_btn' => 'Chat WhatsApp Concierge',
                'consult_email_btn' => 'Kirim Email',
                'consult_card_note' => 'Tanpa akun wajib di awal. Form pemesanan tersedia langsung di setiap halaman detail paket.',
                'contact_direct' => 'Kontak Langsung',
                'hero_preview_tag' => 'Concierge Haramain',
                'hero_stat_programs' => 'Program Aktif',
                'hero_stat_landmarks' => 'Titik Ziarah',
                'hero_stat_langs' => 'Bahasa',
                'articles_eyebrow' => 'Jurnal & Panduan Umrah',
                'articles_title' => 'Wawasan Sebelum Menuju Baitullah.',
                'articles_subtitle' => 'Catatan terkurasi seputar regulasi 2026, cuaca, persiapan kesehatan, kereta cepat Haramain, dan adab ibadah.',
                'articles_all' => 'Lihat Semua Artikel',
                'articles_read' => 'Baca Artikel',
                'articles_min_read' => 'menit baca',
                'articles_featured' => 'Artikel Pilihan',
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

        $packages = Package::with(['translations', 'departures'])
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

        $destinationCategories = $destinations->pluck('category')->filter()->unique()->values()->all();

        $latestArticles = Article::published()
            ->ordered()
            ->limit(4)
            ->get();

        $brandWordmark = $getSetting('brand_wordmark', __('ui.brand_wordmark'));
        $brandTagline = $getSetting('brand_tagline', __('ui.brand_sub'));
        $contactPhone = $getSetting('contact_phone', '+62 800-0000-0000');
        $contactEmail = $getSetting('contact_email', 'concierge@rihlah-travel.example');
        $contactOffice = $getSetting('contact_office', 'Indonesia · ID / EN / AR');
        $waPhone = $this->normalizeWaPhone($contactPhone);
        $waMessage = match ($locale) {
            'en' => "Assalamu'alaikum, I would like to inquire about planning an Umrah journey with {$brandWordmark}.",
            'ar' => "السلام عليكم، أرغب في الاستفسار عن التخطيط لرحلة العمرة مع {$brandWordmark}.",
            default => "Assalamu'alaikum, saya ingin berkonsultasi mengenai rencana perjalanan umrah bersama {$brandWordmark}.",
        };
        $contactWaUrl = $waPhone !== ''
            ? 'https://wa.me/' . $waPhone . '?text=' . rawurlencode($waMessage)
            : null;

        return $this->view([
            'locale' => $locale,
            't' => $this->labels($locale),
            'sections' => $sections,
            'packages' => $packages,
            'destinations' => $destinations,
            'destinationCategories' => $destinationCategories,
            'latestArticles' => $latestArticles,
            'contactPhone' => $contactPhone,
            'contactEmail' => $contactEmail,
            'contactOffice' => $contactOffice,
            'contactWaUrl' => $contactWaUrl,
            'heroThumbFallback' => $this->resolveMedia(null, 'images/thumb-makkah.jpg'),
        ])->layout('layouts.app')->title($brandWordmark . ' — ' . $brandTagline);
    }
};
?>

<div>
    @php $articlesRendered = false; @endphp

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
                <section wire:key="section-{{ $section->id }}" class="relative isolate flex min-h-[100svh] flex-col justify-end overflow-hidden rounded-b-[2.5rem] bg-[#0b1512] text-white">
                    <img src="{{ $heroBg }}" alt="{{ $title }}" fetchpriority="high" class="rihlah-zoom absolute inset-0 -z-20 h-full w-full object-cover">
                    <div class="absolute inset-0 -z-10 ltr:bg-gradient-to-r rtl:bg-gradient-to-l from-black/80 via-black/40 to-black/10"></div>
                    <div class="absolute inset-x-0 top-0 -z-10 h-44 bg-gradient-to-b from-black/65 via-black/28 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 -z-10 h-1/2 bg-gradient-to-t from-black/75 to-transparent"></div>

                    <div class="mx-auto w-full max-w-[1320px] px-5 pt-32 pb-8 sm:px-8">
                        <div class="grid items-end gap-10 lg:grid-cols-[1.2fr_1fr]">
                            <div class="rihlah-hero-in space-y-6 text-start">
                                @if ($eyebrow)
                                    <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm backdrop-blur-xl"><span class="size-2 rounded-full bg-[#e6cc93]"></span>{{ $eyebrow }}</p>
                                @endif
                                <h1 class="font-display text-5xl leading-[1.02] sm:text-6xl lg:text-[76px] rtl:text-4xl rtl:leading-snug">{{ $title }}</h1>
                                @if ($subtitle)
                                    <p class="max-w-lg text-lg text-white/85">{{ $subtitle }}</p>
                                @endif
                                <div class="flex flex-wrap items-center gap-3">
                                    <a href="{{ $ctaUrl }}" class="group inline-flex items-center gap-4 rounded-full bg-white py-2 ps-7 pe-2 font-semibold text-[#0b1512]">{{ $ctaLabel ?: $t['explore_packages'] }}<span class="grid size-11 place-items-center rounded-full bg-[#0c3b32] text-white transition group-hover:rotate-45 rtl:-scale-x-100">↗</span></a>
                                    <a href="#paket" class="rounded-full border border-white/30 bg-white/10 px-7 py-4 font-medium backdrop-blur-xl hover:bg-white/20">{{ $t['explore_packages'] }}</a>
                                </div>
                            </div>

                            <div @class([
                                'rihlah-no-scrollbar flex min-w-0 snap-x gap-4 overflow-x-auto pb-2 pe-2',
                                '[mask-image:linear-gradient(to_right,black_84%,transparent_100%)] rtl:[mask-image:linear-gradient(to_left,black_84%,transparent_100%)]' => $packages->count() > 2,
                            ])>
                                @foreach ($packages as $pkg)
                                    <a wire:navigate.hover href="{{ route('packages.show', ['locale' => $locale, 'slug' => $pkg->slug]) }}" class="group relative aspect-[3/4] w-56 shrink-0 snap-start overflow-hidden rounded-3xl border border-white/25 bg-white/10">
                                        @if ($pkg->coverImageUrl())
                                            <img src="{{ $pkg->coverImageUrl() }}" alt="" class="h-full w-full object-cover transition duration-500 group-hover:scale-110">
                                        @endif
                                        <span class="absolute inset-x-2 bottom-2 rounded-2xl bg-black/45 p-3 text-sm font-semibold backdrop-blur-xl">{{ $pkg->translation($locale)?->name ?? $pkg->slug }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <dl class="mt-8 grid grid-cols-3 gap-3">
                            @foreach ([[$packages->count(), $t['hero_stat_programs']], [$destinations->count(), $t['hero_stat_landmarks']], [3, $t['hero_stat_langs']]] as [$n, $label])
                                <div class="flex flex-col-reverse items-center justify-end gap-1 rounded-3xl border border-white/15 bg-white/10 p-4 text-center backdrop-blur-xl sm:flex-row-reverse sm:justify-center sm:gap-3">
                                    <dt class="text-sm text-white/80">{{ $label }}</dt>
                                    <dd class="font-display text-3xl">{{ $n }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </section>
                @break

            {{-- 2. PACKAGES SECTION --}}
            @case('packages')
                <section id="paket" wire:key="section-{{ $section->id }}" class="scroll-mt-24 border-t border-hairline py-20 sm:py-24">
                    <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
                        <div class="rihlah-reveal mb-12 flex flex-col justify-between gap-4 text-start md:flex-row md:items-end">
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
                            <x-ui.card class="rihlah-reveal py-12 text-center text-sm text-ink-muted">
                                {{ $t['no_packages'] }}
                            </x-ui.card>
                        @else
                            <div class="grid gap-7 md:grid-cols-2 lg:grid-cols-3">
                                @foreach ($packages as $pkg)
                                    @php
                                        $tr = $pkg->translation($locale);
                                        $dep = $pkg->departures->first();
                                        $detailUrl = route('packages.show', ['locale' => $locale, 'slug' => $pkg->slug]);
                                    @endphp
                                    <article wire:key="pkg-{{ $pkg->id }}" class="rihlah-card group flex flex-col overflow-hidden rounded-3xl border border-hairline bg-surface text-start">
                                        <a wire:navigate.hover href="{{ $detailUrl }}" class="rihlah-shine relative block aspect-[4/3] overflow-hidden bg-surface-alt">
                                            @if ($pkg->coverImageUrl())
                                                <img src="{{ $pkg->coverImageUrl() }}" alt="{{ $tr?->name ?? $pkg->slug }}" loading="lazy" class="h-full w-full object-cover transition duration-700 group-hover:scale-110">
                                            @endif
                                            @if ($pkg->is_featured)
                                                <span class="absolute start-4 top-4 rounded-full bg-white px-4 py-1.5 text-sm font-semibold text-[#0b1512]">★ {{ $t['featured'] }}</span>
                                            @endif
                                        </a>
                                        <div class="flex flex-1 flex-col gap-4 p-6">
                                            <p class="text-sm font-medium text-warm">{{ $pkg->duration_days }} {{ $t['days'] }}@if ($dep) · {{ $dep->remainingSeats() }} {{ $t['seats_left'] }}@endif</p>
                                            <h3 class="font-display text-2xl leading-snug text-ink">{{ $tr?->name ?? $pkg->slug }}</h3>
                                            <ul class="space-y-2 text-ink-muted">
                                                @foreach (array_slice($tr?->highlights ?? [], 0, 3) as $hl)
                                                    <li class="flex gap-2"><span class="text-warm">✓</span><span>{{ $hl }}</span></li>
                                                @endforeach
                                            </ul>
                                            <div class="mt-auto space-y-3 border-t border-hairline pt-4">
                                                <p><span class="block text-sm text-ink-soft">{{ $t['starting_from'] }}</span><span class="font-display text-2xl text-ink" dir="ltr">{{ $pkg->formattedPrice() }}</span></p>
                                                <a wire:navigate.hover href="{{ $detailUrl }}" class="block rounded-full bg-primary px-6 py-3.5 text-center font-semibold text-primary-ink">{{ $t['view_details'] }} →</a>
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
                            <div class="rihlah-reveal flex flex-col items-center lg:col-span-6">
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
                            <div class="rihlah-reveal space-y-6 text-start lg:col-span-6">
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
                                        <div class="h-full rounded-full bg-warm transition-[width] duration-150 ease-out" :style="'width: ' + Math.min(100, (progress / 7) * 100) + '%'"></div>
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
                        <div class="rihlah-reveal mb-10 flex flex-col justify-between gap-6 text-start md:flex-row md:items-end">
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
                            <x-ui.card class="rihlah-reveal py-10 text-center text-sm text-ink-muted">
                                {{ $t['no_destinations'] }}
                            </x-ui.card>
                        @else
                            <div class="rihlah-reveal grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                                @foreach ($destinations as $dest)
                                    @php
                                        $dtr = $dest->translation($locale);
                                    @endphp
                                    <article
                                        wire:key="dest-{{ $dest->id }}"
                                        x-show="cat === 'all' || cat === '{{ $dest->category }}'"
                                        x-transition:enter="transition duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]"
                                        x-transition:enter-start="opacity-0 scale-[0.98]"
                                        x-transition:enter-end="opacity-100 scale-100"
                                        x-transition:leave="transition duration-150 ease-in"
                                        x-transition:leave-start="opacity-100"
                                        x-transition:leave-end="opacity-0"
                                        class="rihlah-card-lift group flex flex-col overflow-hidden rounded-2xl border border-hairline bg-surface"
                                    >
                                        <div class="relative aspect-[4/5] w-full overflow-hidden bg-surface-alt">
                                            @if ($dest->imageUrl())
                                                <img
                                                    src="{{ $dest->imageUrl() }}"
                                                    alt="{{ $dtr?->name ?? $dest->slug }}"
                                                    loading="lazy"
                                                    decoding="async"
                                                    class="h-full w-full object-cover transition-transform duration-500 ease-[cubic-bezier(0.22,1,0.36,1)] group-hover:scale-[1.04]"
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
                        <div class="rihlah-reveal mb-12 max-w-2xl text-start">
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

                        <div class="rihlah-reveal grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                            @foreach ($steps as $idx => $step)
                                <div class="rihlah-card-lift flex flex-col justify-between rounded-2xl border border-hairline bg-canvas p-6 text-start">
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

            {{-- 6. ARTICLES + CONSULTATION SECTION (CTA & DIRECT CONTACT) --}}
            @case('consultation')
                @if (! $articlesRendered && $latestArticles->isNotEmpty())
                    @php $articlesRendered = true; @endphp
                    @include('partials.home-articles')
                @endif

                <section id="konsultasi" wire:key="section-{{ $section->id }}" class="scroll-mt-24 border-t border-hairline py-20 sm:py-24">
                    <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
                        <div class="grid items-start gap-12 lg:grid-cols-12">
                            <div class="rihlah-reveal space-y-6 text-start lg:col-span-5">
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
                                    <a
                                        href="tel:{{ preg_replace('/[^\d+]+/', '', $contactPhone) }}"
                                        dir="ltr"
                                        class="block w-fit font-mono text-xs text-ink underline-offset-2 hover:text-warm hover:underline"
                                    >
                                        {{ $contactPhone }}
                                    </a>
                                    <a
                                        href="mailto:{{ $contactEmail }}"
                                        dir="ltr"
                                        class="block w-fit text-xs text-ink underline-offset-2 hover:text-warm hover:underline"
                                    >
                                        {{ $contactEmail }}
                                    </a>
                                    <p class="text-xs">{{ $contactOffice }}</p>
                                </div>
                            </div>

                            <div class="rihlah-reveal lg:col-span-7">
                                <x-ui.card class="space-y-6 p-6 text-start sm:p-8">
                                    <div class="space-y-2.5">
                                        <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-warm rtl:tracking-normal">
                                            {{ $t['consult_card_eyebrow'] }}
                                        </p>
                                        <h3 class="font-display text-3xl leading-snug font-normal tracking-[-0.02em] text-ink rtl:font-sans rtl:text-2xl rtl:font-semibold">
                                            {{ $t['consult_card_title'] }}
                                        </h3>
                                        <p class="max-w-xl text-sm leading-relaxed text-ink-muted">
                                            {{ $t['consult_card_body'] }}
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-3">
                                        <x-ui.button href="#paket" size="lg">
                                            {{ $t['explore_packages'] }}
                                        </x-ui.button>

                                        @if ($contactWaUrl)
                                            <a
                                                href="{{ $contactWaUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-hairline-strong bg-canvas px-6 py-3 text-sm font-medium text-ink transition-colors hover:bg-surface-alt"
                                            >
                                                <span>{{ $t['consult_wa_btn'] }}</span>
                                                <svg class="size-4 shrink-0 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5m0-5L10 14"/>
                                                </svg>
                                            </a>
                                        @elseif ($contactEmail)
                                            <a
                                                href="mailto:{{ $contactEmail }}"
                                                class="inline-flex items-center justify-center gap-2 rounded-lg border border-hairline-strong bg-canvas px-6 py-3 text-sm font-medium text-ink transition-colors hover:bg-surface-alt"
                                            >
                                                <span>{{ $t['consult_email_btn'] }}</span>
                                            </a>
                                        @endif
                                    </div>

                                    <p class="border-t border-hairline pt-5 text-[11px] leading-relaxed text-ink-soft">
                                        {{ $t['consult_card_note'] }}
                                    </p>
                                </x-ui.card>
                            </div>
                        </div>
                    </div>
                </section>
                @break
        @endswitch
    @endforeach

    @if (! $articlesRendered && $latestArticles->isNotEmpty())
        @include('partials.home-articles')
    @endif
</div>