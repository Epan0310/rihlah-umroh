<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\HomepageSection;
use App\Models\Package;
use App\Models\SiteSetting;
use App\Models\SpiritualContent;
use App\Models\User;
use Illuminate\Database\Seeder;

class DomainSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@rihlah.local')->first();

        // 1. Pengaturan Situs Global
        $settings = [
            [
                'group' => 'brand',
                'key' => 'brand_wordmark',
                'label' => 'Nama Brand (Wordmark)',
                'type' => 'text',
                'is_translatable' => true,
                'translations' => ['id' => 'RIHLAH', 'en' => 'RIHLAH', 'ar' => 'رحلة'],
                'sort_order' => 1,
            ],
            [
                'group' => 'brand',
                'key' => 'brand_tagline',
                'label' => 'Sub-judul Brand',
                'type' => 'text',
                'is_translatable' => true,
                'translations' => ['id' => 'UMRAH CONCIERGE', 'en' => 'UMRAH CONCIERGE', 'ar' => 'خدمة العمرة الخاصة'],
                'sort_order' => 2,
            ],
            [
                'group' => 'contact',
                'key' => 'contact_phone',
                'label' => 'Nomor WhatsApp / Telepon (Placeholder)',
                'type' => 'text',
                'is_translatable' => false,
                'value' => '+62 800-0000-0000',
                'sort_order' => 1,
            ],
            [
                'group' => 'contact',
                'key' => 'contact_email',
                'label' => 'Email Concierge (Placeholder)',
                'type' => 'text',
                'is_translatable' => false,
                'value' => 'concierge@rihlah-travel.example',
                'sort_order' => 2,
            ],
            [
                'group' => 'contact',
                'key' => 'contact_office',
                'label' => 'Lokasi Kantor',
                'type' => 'text',
                'is_translatable' => false,
                'value' => 'Indonesia · ID / EN / AR',
                'sort_order' => 3,
            ],
            [
                'group' => 'footer',
                'key' => 'footer_about',
                'label' => 'Deskripsi Singkat Footer',
                'type' => 'textarea',
                'is_translatable' => true,
                'translations' => [
                    'id' => 'Layanan Umrah privat dan pendamping persiapan ibadah yang tenang, transparan, dan terkurasi.',
                    'en' => 'Private Umrah concierge and calm, transparent spiritual preparation curated around your family.',
                    'ar' => 'خدمة عمرة خاصة وتحضير روحي هادئ وشفاف مصمم بعناية لعائلتك.',
                ],
                'sort_order' => 1,
            ],
            [
                'group' => 'footer',
                'key' => 'footer_disclaimer',
                'label' => 'Catatan Hukum / Disclaimer Footer',
                'type' => 'textarea',
                'is_translatable' => true,
                'translations' => [
                    'id' => 'Konten contoh untuk tahap pengembangan. Seluruh izin PPIU, jadwal, dan harga final mengikuti konfirmasi resmi.',
                    'en' => 'Sample content for development stage. Official licensing, schedules, and final pricing follow formal confirmation.',
                    'ar' => 'محتوى تجريبي لمرحلة التطوير. تخضع التراخيص والجداول والأسعار النهائية للتأكيد الرسمي.',
                ],
                'sort_order' => 2,
            ],
        ];

        foreach ($settings as $item) {
            SiteSetting::updateOrCreate(
                ['key' => $item['key']],
                array_merge($item, ['updated_by' => $admin?->id])
            );
        }

        // 2. Section Beranda (Hero sampai Konsultasi — bisa diurutkan & di-toggle dari Admin)
        $sections = [
            [
                'key' => 'hero',
                'is_visible' => true,
                'sort_order' => 1,
                'eyebrow' => ['id' => 'Umrah Concierge Privat', 'en' => 'Private Umrah Concierge', 'ar' => 'خدمة العمرة الخاصة'],
                'title' => [
                    'id' => 'Perjalanan suci yang dirancang dengan tenang.',
                    'en' => 'A sacred journey composed in quiet clarity.',
                    'ar' => 'رحلة مقدسة مُصممة بسكينة ووضوح.',
                ],
                'subtitle' => [
                    'id' => 'Pendampingan menyeluruh mulai dari persiapan manasik, kurasi hotel dekat Haram, hingga portal dokumen privat untuk keluarga Anda.',
                    'en' => 'Thoughtful guidance from spiritual preparation and curated Haram-view stays to a private document portal for your family.',
                    'ar' => 'مرافقة متكاملة من التحضير الروحي والإقامة المختارة قرب الحرم حتى بوابة المستندات الخاصة بعائلتك.',
                ],
                'cta_label' => ['id' => 'Rencanakan Perjalanan', 'en' => 'Plan Your Journey', 'ar' => 'خطط لرحلتك'],
                'cta_url' => '#konsultasi',
                'media_path' => 'images/hero.jpg',
                'meta' => ['thumbnail' => 'images/thumb-makkah.jpg'],
            ],
            [
                'key' => 'packages',
                'is_visible' => true,
                'sort_order' => 2,
                'eyebrow' => ['id' => 'Program Terkurasi', 'en' => 'Curated Programs', 'ar' => 'برامج مختارة'],
                'title' => [
                    'id' => 'Pilihan perjalanan sesuai ritme keluarga.',
                    'en' => 'Journeys shaped around your family pace.',
                    'ar' => 'رحلات تتناغم مع وتيرة عائلتك.',
                ],
                'subtitle' => [
                    'id' => 'Seluruh harga, kuota kursi, dan fasilitas dikelola langsung secara transparan.',
                    'en' => 'Every rate, seat allocation, and inclusion is managed transparently.',
                    'ar' => 'تُدار جميع الأسعار والمقاعد والمزايا بشفافية تامة.',
                ],
            ],
            [
                'key' => 'tawaf_studio',
                'is_visible' => true,
                'sort_order' => 3,
                'eyebrow' => ['id' => 'Ruang Manasik', 'en' => 'Manasik Studio', 'ar' => 'استوديو المناسك'],
                'title' => [
                    'id' => 'Pelajari alur Tawaf sebelum berangkat.',
                    'en' => 'Rehearse Tawaf calmly before departure.',
                    'ar' => 'تعرّف على خطوات الطواف بهدوء قبل السفر.',
                ],
                'subtitle' => [
                    'id' => 'Pratinjau interaktif untuk membantu jamaah dan orang tua memahami setiap putaran.',
                    'en' => 'An interactive guide designed to help pilgrims visualize each circuit.',
                    'ar' => 'دليل تفاعلي يساعد المعتمرين على تصور كل شوط بوضوح.',
                ],
            ],
            [
                'key' => 'destinations',
                'is_visible' => true,
                'sort_order' => 4,
                'eyebrow' => ['id' => 'Peta Destinasi', 'en' => 'Destinations', 'ar' => 'الوجهات'],
                'title' => [
                    'id' => 'Jejak sejarah di Tanah Suci.',
                    'en' => 'Sacred landmarks across the Haramain.',
                    'ar' => 'معالم تاريخية في الحرمين الشريفين.',
                ],
                'subtitle' => [
                    'id' => 'Titik ziarah pilihan dengan panduan singkat dan jarak tempuh yang nyaman.',
                    'en' => 'Selected heritage stops with thoughtful pacing and clear guidance.',
                    'ar' => 'محطات زيارة مختارة بإيقاع مريح وإرشاد واضح.',
                ],
            ],
            [
                'key' => 'process_flow',
                'is_visible' => true,
                'sort_order' => 5,
                'eyebrow' => ['id' => 'Alur Pendampingan', 'en' => 'How It Works', 'ar' => 'آلية الرحلة'],
                'title' => [
                    'id' => 'Empat langkah sederhana menuju keberangkatan.',
                    'en' => 'Four calm steps toward departure.',
                    'ar' => 'أربع خطوات هادئة نحو المغادرة.',
                ],
                'subtitle' => [
                    'id' => 'Tanpa proses rumit — seluruh dokumen dan jadwal tersimpan rapi di portal privat.',
                    'en' => 'No clutter — every document and milestone lives inside your private portal.',
                    'ar' => 'بلا تعقيد — كل مستند وجدول محفوظ في بوابتك الخاصة.',
                ],
            ],
            [
                'key' => 'consultation',
                'is_visible' => true,
                'sort_order' => 6,
                'eyebrow' => ['id' => 'Konsultasi Privat', 'en' => 'Private Consultation', 'ar' => 'استشارة خاصة'],
                'title' => [
                    'id' => 'Ceritakan rencana ibadah Anda.',
                    'en' => 'Share your pilgrimage plans.',
                    'ar' => 'شاركنا خطة رحلتك.',
                ],
                'subtitle' => [
                    'id' => 'Tim konsultan kami akan menyiapkan proposal yang sesuai kebutuhan keluarga tanpa mewajibkan akun terlebih dahulu.',
                    'en' => 'Our concierge team will prepare a tailored proposal without requiring an account upfront.',
                    'ar' => 'سيقوم فريقنا بإعداد مقترح مناسب لعائلتك دون الحاجة لإنشاء حساب مسبقاً.',
                ],
                'cta_label' => ['id' => 'Kirim Permintaan', 'en' => 'Send Request', 'ar' => 'إرسال الطلب'],
            ],
        ];

        foreach ($sections as $section) {
            HomepageSection::updateOrCreate(
                ['key' => $section['key']],
                array_merge($section, ['updated_by' => $admin?->id])
            );
        }

        // 3. Destinasi (4 foto lokal public/images/dest-1..4.jpg)
        $destinations = [
            [
                'slug' => 'masjidil-haram-makkah',
                'city' => 'Makkah',
                'country' => 'Saudi Arabia',
                'category' => 'haramain',
                'image_path' => 'images/dest-1.jpg',
                'latitude' => 21.4224870,
                'longitude' => 39.8262060,
                'is_featured' => true,
                'sort_order' => 1,
                'translations' => [
                    'id' => ['name' => 'Masjidil Haram', 'tagline' => 'Pusat ibadah di Makkah Al-Mukarramah', 'description' => 'Lokasi pelaksanaan Tawaf, Sa’i antara Shafa dan Marwah, serta salat berjamaah menghadap Ka’bah.'],
                    'en' => ['name' => 'Masjid al-Haram', 'tagline' => 'The sacred heart of Makkah', 'description' => 'Home to the Kaaba, the Tawaf courtyard, and the Masa’a between Safa and Marwa.'],
                    'ar' => ['name' => 'المسجد الحرام', 'tagline' => 'قلب مكة المكرمة', 'description' => 'موطن الكعبة المشرفة ومطاف الطواف والمسعى بين الصفا والمروة.'],
                ],
            ],
            [
                'slug' => 'masjid-nabawi-madinah',
                'city' => 'Madinah',
                'country' => 'Saudi Arabia',
                'category' => 'haramain',
                'image_path' => 'images/dest-2.jpg',
                'latitude' => 24.4672130,
                'longitude' => 39.6111310,
                'is_featured' => true,
                'sort_order' => 2,
                'translations' => [
                    'id' => ['name' => 'Masjid Nabawi', 'tagline' => 'Ketenangan kota Madinah', 'description' => 'Kunjungan ke Raudhah dengan jadwal tasreh yang teratur dan suasana salat yang khusyuk.'],
                    'en' => ['name' => 'Al-Masjid an-Nabawi', 'tagline' => 'Serenity of Madinah', 'description' => 'Scheduled visits to Rawdah alongside calm prayer moments under the shaded courtyard.'],
                    'ar' => ['name' => 'المسجد النبوي', 'tagline' => 'سكينة المدينة المنورة', 'description' => 'زيارة منظمة للروضة الشريفة وأوقات صلاة هادئة في رحاب المسجد.'],
                ],
            ],
            [
                'slug' => 'masjid-quba-madinah',
                'city' => 'Madinah',
                'country' => 'Saudi Arabia',
                'category' => 'historical',
                'image_path' => 'images/dest-3.jpg',
                'latitude' => 24.4392520,
                'longitude' => 39.6173160,
                'is_featured' => true,
                'sort_order' => 3,
                'translations' => [
                    'id' => ['name' => 'Masjid Quba', 'tagline' => 'Masjid pertama dalam sejarah Islam', 'description' => 'Ziarah pagi yang nyaman menuju Masjid Quba dengan pendampingan sejarah yang ringkas dan akurat.'],
                    'en' => ['name' => 'Quba Mosque', 'tagline' => 'The first mosque in Islamic history', 'description' => 'A peaceful morning visit with concise historical context from our guide.'],
                    'ar' => ['name' => 'مسجد قباء', 'tagline' => 'أول مسجد في التاريخ الإسلامي', 'description' => 'زيارة صباحية هادئة مع شرح تاريخي موجز.'],
                ],
            ],
            [
                'slug' => 'jabal-uhud-madinah',
                'city' => 'Madinah',
                'country' => 'Saudi Arabia',
                'category' => 'historical',
                'image_path' => 'images/dest-4.jpg',
                'latitude' => 24.5034000,
                'longitude' => 39.6119000,
                'is_featured' => true,
                'sort_order' => 4,
                'translations' => [
                    'id' => ['name' => 'Jabal Uhud', 'tagline' => 'Jejak keteguhan di utara Madinah', 'description' => 'Mengenang peristiwa Uhud dengan waktu ziarah yang tenang dan ramah untuk jamaah lansia.'],
                    'en' => ['name' => 'Mount Uhud', 'tagline' => 'Echoes of resilience north of Madinah', 'description' => 'Reflective historical visit paced gently for families and senior pilgrims.'],
                    'ar' => ['name' => 'جبل أحد', 'tagline' => 'معالم الصبر شمال المدينة', 'description' => 'زيارة تأملية مريحة ومناسبة للعائلات وكبار السن.'],
                ],
            ],
        ];

        foreach ($destinations as $item) {
            $translations = $item['translations'];
            unset($item['translations']);

            $dest = Destination::updateOrCreate(['slug' => $item['slug']], $item);
            foreach ($translations as $locale => $data) {
                $dest->translations()->updateOrCreate(['locale' => $locale], $data);
            }
        }

        // 4. Paket Umrah (3 foto lokal public/images/pkg-1..3.jpg)
        $packages = [
            [
                'slug' => 'sakinah-signature-9d',
                'tier' => 'signature',
                'duration_days' => 9,
                'starting_price' => 39500000,
                'cover_image' => 'images/pkg-1.jpg',
                'hotel_makkah' => 'Hotel Bintang 5 Pelataran (Contoh)',
                'hotel_madinah' => 'Hotel Bintang 5 Markaziyah (Contoh)',
                'hotel_rating' => 5,
                'airline' => 'Saudia / Garuda (Direct)',
                'is_featured' => true,
                'status' => 'published',
                'sort_order' => 1,
                'translations' => [
                    'id' => [
                        'name' => 'Sakinah Signature',
                        'subtitle' => '9 Hari · Langsung · Hotel Ring 1',
                        'summary' => 'Dirancang untuk keseimbangan ibadah yang khusyuk dengan jarak jalan kaki singkat menuju masjid.',
                        'highlights' => ['Akomodasi bintang 5 dekat Haram', 'Kereta cepat Haramain Madinah–Makkah', 'Manasik privat sebelum keberangkatan'],
                        'inclusions' => ['Tiket pesawat PP kelas ekonomi', 'Visa Umrah & asuransi perjalanan', 'Hotel & makan fullboard', 'Muthawwif berpengalaman'],
                        'exclusions' => ['Pengeluaran pribadi', 'Pembuatan paspor baru', 'Vaksinasi mandiri'],
                    ],
                    'en' => [
                        'name' => 'Sakinah Signature',
                        'subtitle' => '9 Days · Direct · Front-Row Hotels',
                        'summary' => 'Balanced for focused worship with minimal walking distance to both mosques.',
                        'highlights' => ['5-star stays close to the Haram', 'Haramain High-Speed Rail transfer', 'Private pre-departure manasik'],
                        'inclusions' => ['Round-trip economy flights', 'Umrah visa & travel insurance', 'Full-board hotel stays', 'Dedicated muthawwif'],
                        'exclusions' => ['Personal expenses', 'Passport issuance', 'Independent vaccinations'],
                    ],
                    'ar' => [
                        'name' => 'سكينة سيجنتشر',
                        'subtitle' => '9 أيام · مباشر · فنادق قرب الحرم',
                        'summary' => 'برنامج متوازن لتركيز العبادة مع مسافة مشي قصيرة نحو الحرمين.',
                        'highlights' => ['إقامة 5 نجوم قرب الحرم', 'قطار الحرمين السريع', 'تهيئة مناسك خاصة قبل السفر'],
                        'inclusions' => ['تذاكر طيران ذهاب وعودة', 'تأشيرة العمرة والتأمين', 'الإقامة والوجبات الكاملة', 'مطوف مرافق'],
                        'exclusions' => ['المصاريف الشخصية', 'إصدار جواز السفر', 'التطعيمات الفردية'],
                    ],
                ],
                'departure' => [
                    'departure_code' => 'RHL-SKN-202703',
                    'departure_date' => '2027-03-10',
                    'return_date' => '2027-03-18',
                    'quota_total' => 24,
                    'price_quad' => 39500000,
                    'price_triple' => 42500000,
                    'price_double' => 46500000,
                ],
            ],
            [
                'slug' => 'haramain-private-family-10d',
                'tier' => 'private',
                'duration_days' => 10,
                'starting_price' => 54000000,
                'cover_image' => 'images/pkg-2.jpg',
                'hotel_makkah' => 'Suite Bintang 5 Haram View (Contoh)',
                'hotel_madinah' => 'Hotel Bintang 5 Dekat Pintu Utama (Contoh)',
                'hotel_rating' => 5,
                'airline' => 'Saudia / Garuda (Direct)',
                'is_featured' => true,
                'status' => 'published',
                'sort_order' => 2,
                'translations' => [
                    'id' => [
                        'name' => 'Haramain Private Family',
                        'subtitle' => '10 Hari · Keluarga Privat · Ramah Lansia',
                        'summary' => 'Jadwal fleksibel untuk 4–10 anggota keluarga lengkap dengan armada privat dan pendamping khusus.',
                        'highlights' => ['Transportasi GMC/Alphard privat', 'Muthawwif khusus untuk satu keluarga', 'Ritme ziarah ramah lansia & anak'],
                        'inclusions' => ['Tiket PP & pengurusan bagasi prioritas', 'Hotel suite & sarapan', 'Armada privat selama di Saudi', 'Pendampingan kursi roda bila perlu'],
                        'exclusions' => ['Upgrade kelas bisnis', 'Pengeluaran pribadi'],
                    ],
                    'en' => [
                        'name' => 'Haramain Private Family',
                        'subtitle' => '10 Days · Private Family · Senior-Friendly',
                        'summary' => 'Flexible pacing tailored for 4–10 family members with private vehicles and dedicated guide.',
                        'highlights' => ['Private SUV transfers', 'Dedicated family muthawwif', 'Gentle schedule for seniors and children'],
                        'inclusions' => ['Return flights & baggage handling', 'Suite stays & dining', 'Private ground fleet', 'Wheelchair assistance on request'],
                        'exclusions' => ['Business-class upgrades', 'Personal expenses'],
                    ],
                    'ar' => [
                        'name' => 'الحرمين للعائلات الخاصة',
                        'subtitle' => '10 أيام · عائلة خاصة · مناسب لكبار السن',
                        'summary' => 'جدول مرن لـ 4 إلى 10 أفراد مع مركبات خاصة ومطوف مخصص.',
                        'highlights' => ['مواصلات خاصة فاخرة', 'مطوف خاص للعائلة', 'وتيرة زيارة مناسبة لكبار السن والأطفال'],
                        'inclusions' => ['تذاكر طيران وخدمات الأمتعة', 'إقامة أجنحة فندقية', 'تنقلات خاصة في المملكة', 'دعم الكراسي المتحركة عند الطلب'],
                        'exclusions' => ['ترقية درجة الأعمال', 'المصاريف الشخصية'],
                    ],
                ],
                'departure' => [
                    'departure_code' => 'RHL-FAM-202704',
                    'departure_date' => '2027-04-05',
                    'return_date' => '2027-04-14',
                    'quota_total' => 10,
                    'price_quad' => 54000000,
                    'price_triple' => 58500000,
                    'price_double' => 63000000,
                ],
            ],
            [
                'slug' => 'executive-haram-view-12d',
                'tier' => 'executive',
                'duration_days' => 12,
                'starting_price' => 68000000,
                'cover_image' => 'images/pkg-3.jpg',
                'hotel_makkah' => 'Hotel Luxury Kaaba View (Contoh)',
                'hotel_madinah' => 'Hotel Luxury Courtyard (Contoh)',
                'hotel_rating' => 5,
                'airline' => 'Business Class Optional',
                'is_featured' => true,
                'status' => 'published',
                'sort_order' => 3,
                'translations' => [
                    'id' => [
                        'name' => 'Executive Haram View',
                        'subtitle' => '12 Hari · Suite Ka’bah · Concierge 24 Jam',
                        'summary' => 'Pengalaman menginap menghadap langsung Masjidil Haram dengan durasi ibadah lebih lapang di Makkah & Madinah.',
                        'highlights' => ['Kamar menghadap Ka’bah', 'Fast-track bandara & lounge', '12 hari tanpa tergesa-gesa'],
                        'inclusions' => ['Tiket PP & akses lounge', 'Suite pemandangan Haram', 'Kereta Haramain kelas bisnis', 'Concierge 24 jam'],
                        'exclusions' => ['Pengeluaran pribadi', 'Tambahan malam di luar paket'],
                    ],
                    'en' => [
                        'name' => 'Executive Haram View',
                        'subtitle' => '12 Days · Kaaba View · 24h Concierge',
                        'summary' => 'Unrushed 12-day stay overlooking Masjid al-Haram with full-time concierge support.',
                        'highlights' => ['Kaaba-facing suite option', 'Airport fast-track & lounge', 'Extended unhurried itinerary'],
                        'inclusions' => ['Return flights & lounge access', 'Haram-view suite', 'Haramain Rail business seat', '24-hour concierge'],
                        'exclusions' => ['Personal expenses', 'Extra nights outside itinerary'],
                    ],
                    'ar' => [
                        'name' => 'إكزيكتيف إطلالة الحرم',
                        'subtitle' => '12 يوماً · إطلالة الكعبة · كونسيرج 24 ساعة',
                        'summary' => 'إقامة مريحة لمدة 12 يوماً بإطلالة مباشرة على المسجد الحرام وخدمة مرافقة مستمرة.',
                        'highlights' => ['خيار جناح بإطلالة الكعبة', 'المسار السريع وصالات المطار', 'برنامج هادئ غير مستعجل'],
                        'inclusions' => ['تذاكر طيران وصالات المطار', 'جناح مطل على الحرم', 'قطار الحرمين درجة الأعمال', 'خدمة كونسيرج 24 ساعة'],
                        'exclusions' => ['المصاريف الشخصية', 'الليالي الإضافية'],
                    ],
                ],
                'departure' => [
                    'departure_code' => 'RHL-EXC-202705',
                    'departure_date' => '2027-05-12',
                    'return_date' => '2027-05-23',
                    'quota_total' => 12,
                    'price_quad' => 68000000,
                    'price_triple' => 74000000,
                    'price_double' => 81000000,
                ],
            ],
        ];

        foreach ($packages as $item) {
            $translations = $item['translations'];
            $departure = $item['departure'];
            unset($item['translations'], $item['departure']);

            $package = Package::updateOrCreate(
                ['slug' => $item['slug']],
                array_merge($item, ['created_by' => $admin?->id])
            );

            foreach ($translations as $locale => $data) {
                $package->translations()->updateOrCreate(['locale' => $locale], $data);
            }

            $package->departures()->updateOrCreate(
                ['departure_code' => $departure['departure_code']],
                $departure
            );

            $sampleDays = [
                1 => [
                    'city' => 'Madinah',
                    'translations' => [
                        'id' => ['title' => 'Keberangkatan & Tiba di Madinah', 'body' => 'Penerbangan langsung, check-in hotel, dan istirahat ringan.'],
                        'en' => ['title' => 'Departure & Arrival in Madinah', 'body' => 'Direct flight, hotel check-in, and gentle rest.'],
                        'ar' => ['title' => 'المغادرة والوصول إلى المدينة', 'body' => 'رحلة مباشرة وتسجيل الدخول للفندق ووقت للراحة.'],
                    ]
                ],
                2 => [
                    'city' => 'Madinah',
                    'translations' => [
                        'id' => ['title' => 'Ibadah Masjid Nabawi & Raudhah', 'body' => 'Salat berjamaah dan kunjungan Raudhah sesuai jadwal tasreh.'],
                        'en' => ['title' => 'Al-Masjid an-Nabawi & Rawdah', 'body' => 'Congregational prayers and scheduled Rawdah visit.'],
                        'ar' => ['title' => 'المسجد النبوي والروضة الشريفة', 'body' => 'الصلوات في المسجد وزيارة الروضة وفق الموعد المعتمد.'],
                    ]
                ],
                3 => [
                    'city' => 'Makkah',
                    'translations' => [
                        'id' => ['title' => 'Miqat, Perjalanan ke Makkah & Umrah', 'body' => 'Berihram dari Miqat dan pelaksanaan rangkaian Umrah bersama muthawwif.'],
                        'en' => ['title' => 'Miqat, Journey to Makkah & Umrah', 'body' => 'Enter Ihram at Miqat and perform Umrah guided by muthawwif.'],
                        'ar' => ['title' => 'الميقات والانتقال إلى مكة وأداء العمرة', 'body' => 'الإحرام من الميقات وأداء مناسك العمرة برفقة المطوف.'],
                    ]
                ],
            ];

            foreach ($sampleDays as $day => $dayData) {
                $package->itineraries()->updateOrCreate(
                    ['day_number' => $day],
                    $dayData
                );
            }
        }

        // 5. Contoh Konten Spiritual (status in_review agar tetap diverifikasi Pembimbing/Reviewer di M3)
        $contents = [
            [
                'slug' => 'niat-umrah-dan-talbiyah',
                'category' => 'miqat',
                'step_order' => 1,
                'arabic_text' => 'لَبَّيْكَ اللَّهُمَّ عُمْرَةً',
                'transliteration' => 'Labbaykallāhumma ‘umratan',
                'source_reference' => 'Draft contoh — wajib tinjauan Pembimbing/Reviewer',
                'status' => 'in_review',
                'translations' => [
                    'id' => ['title' => 'Niat Umrah di Miqat', 'summary' => 'Dibaca saat memasuki batas Miqat setelah mengenakan pakaian ihram.', 'meaning' => 'Aku penuhi panggilan-Mu ya Allah untuk menunaikan umrah.'],
                    'en' => ['title' => 'Intention at Miqat', 'summary' => 'Recited upon entering Ihram at the Miqat boundary.', 'meaning' => 'Here I am, O Allah, responding to Your call for Umrah.'],
                    'ar' => ['title' => 'نية العمرة عند الميقات', 'summary' => 'تُقال عند الدخول في الإحرام من الميقات.', 'meaning' => 'إجابة لدعوتك اللهم لأداء العمرة.'],
                ],
            ],
            [
                'slug' => 'tahallul-akhir-umrah',
                'category' => 'tahallul',
                'step_order' => 4,
                'arabic_text' => 'الْحَمْدُ لِلَّهِ رَبِّ الْعَالَمِينَ',
                'transliteration' => 'Alḥamdulillāhi rabbil-‘ālamīn',
                'source_reference' => 'Draft contoh — wajib tinjauan Pembimbing/Reviewer',
                'status' => 'in_review',
                'translations' => [
                    'id' => ['title' => 'Tahallul (Penutup Rangkaian)', 'summary' => 'Memotong atau mencukur rambut sebagai tanda berakhirnya larangan ihram.', 'meaning' => 'Segala puji bagi Allah, Tuhan semesta alam.'],
                    'en' => ['title' => 'Tahallul (Completion)', 'summary' => 'Trimming or shaving hair to mark completion of the Umrah rites.', 'meaning' => 'All praise is due to Allah, Lord of the worlds.'],
                    'ar' => ['title' => 'التحلل (ختام المناسك)', 'summary' => 'الحلق أو التقصير إيذاناً بإتمام مناسك العمرة.', 'meaning' => 'الحمد لله رب العالمين.'],
                ],
            ],
        ];

        foreach ($contents as $item) {
            $translations = $item['translations'];
            unset($item['translations']);

            $content = SpiritualContent::updateOrCreate(
                ['slug' => $item['slug']],
                array_merge($item, ['created_by' => $admin?->id])
            );

            foreach ($translations as $locale => $data) {
                $content->translations()->updateOrCreate(['locale' => $locale], $data);
            }
        }
    }
}