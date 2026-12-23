<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackageItinerary;
use Illuminate\Database\Seeder;

class RouteItinerarySeeder extends Seeder
{
    public function run(): void
    {
        $routes = [
            'sakinah-signature-9d' => $this->sakinah9d(),
            'haramain-private-family-10d' => $this->familyDubai10d(),
            'executive-haram-view-12d' => $this->executiveIstanbul12d(),
        ];

        foreach ($routes as $slug => $days) {
            $package = Package::where('slug', $slug)->first();

            if (!$package) {
                $this->command?->warn("Paket '{$slug}' tidak ditemukan, dilewati.");
                continue;
            }

            foreach ($days as $dayData) {
                $itinerary = PackageItinerary::updateOrCreate(
                    [
                        'package_id' => $package->id,
                        'day_number' => $dayData['day'],
                    ],
                    [
                        'city' => $dayData['city'],
                        'translations' => $dayData['translations'],
                        'guidance' => $dayData['guidance'] ?? null,
                    ]
                );

                $itinerary->stops()->delete();

                foreach ($dayData['stops'] as $stopData) {
                    $itinerary->stops()->create($stopData);
                }
            }

            $this->command?->info("Berhasil seed {$slug} (" . count($days) . ' hari).');
        }
    }

    private function sakinah9d(): array
    {
        return [
            $this->day(
                1,
                'Yogyakarta · Kuala Lumpur',
                ['title' => 'Keberangkatan YIA & Transit Malaysia', 'body' => 'Berkumpul di Bandara YIA, terbang menuju Kuala Lumpur untuk transit, lalu melanjutkan penerbangan malam ke Madinah.'],
                ['title' => 'Departure from YIA & Malaysia Transit', 'body' => 'Gather at YIA Airport, fly to Kuala Lumpur for transit, then continue on the overnight flight to Madinah.'],
                ['title' => 'المغادرة من يوجياكارتا والترانزيت في ماليزيا', 'body' => 'التجمع في مطار يوجياكارتا الدولي والسفر إلى كوالالمبور للترانزيت ثم مواصلة الرحلة إلى المدينة المنورة.'],
                [
                    $this->stop(
                        1,
                        'flight',
                        null,
                        'YIA',
                        'Yogyakarta',
                        'Indonesia',
                        -7.9000,
                        110.0544,
                        '09:00 WIB',
                        '2j 30m',
                        ['title' => 'Bandara Internasional Yogyakarta (YIA)', 'description' => 'Check-in bagasi, pengarahan akhir dari tour leader, dan doa safar bersama sebelum boarding.', 'tip' => 'Simpan paspor, boarding pass, dan 1 set pakaian ganti di tas kabin.'],
                        ['title' => 'Yogyakarta International Airport (YIA)', 'description' => 'Luggage check-in, briefing from your tour leader, and group travel prayer before boarding.', 'tip' => 'Keep passport, boarding pass, and a spare outfit in your cabin bag.'],
                        ['title' => 'مطار يوجياكارتا الدولي (YIA)', 'description' => 'تسليم الأمتعة وإرشادات المشرف ودعاء السفر قبل الصعود إلى الطائرة.', 'tip' => 'احتفظ بالجواز وبطاقة الصعود وملابس احتياطية في حقيبة اليد.']
                    ),
                    $this->stop(
                        2,
                        'transit',
                        'plane',
                        'KUL',
                        'Kuala Lumpur',
                        'Malaysia',
                        2.7456,
                        101.7099,
                        '12:30 MYT',
                        'Transit 4j',
                        ['title' => 'Transit KLIA Kuala Lumpur (KUL)', 'description' => 'Transit di Bandara Internasional Kuala Lumpur untuk istirahat, shalat jamak qashar, dan makan malam.', 'tip' => 'Gunakan waktu transit untuk peregangan ringan dan menjaga hidrasi.'],
                        ['title' => 'KLIA Kuala Lumpur Transit (KUL)', 'description' => 'International transit at KLIA for rest, traveler prayer, and dinner.', 'tip' => 'Stretch lightly and stay hydrated during the layover.'],
                        ['title' => 'ترانزيت مطار كوالالمبور الدولي (KUL)', 'description' => 'توقف للراحة وأداء الصلاة وتناول العشاء قبل الرحلة المتجهة للمدينة.', 'tip' => 'احرص على شرب الماء والمشي الخفيف خلال فترة التوقف.']
                    ),
                ],
                [$this->safarGuidance()]
            ),
            $this->day(
                2,
                'Madinah',
                ['title' => 'Tiba di Madinah & Masjid Nabawi', 'body' => 'Mendarat di Bandara Prince Mohammad bin Abdulaziz (MED), menuju hotel untuk beristirahat, lalu ibadah pertama di Masjid Nabawi.'],
                ['title' => 'Arrive in Madinah & Nabawi Mosque', 'body' => 'Land at MED Airport, check in to the hotel, and offer your first prayers at Al-Masjid an-Nabawi.'],
                ['title' => 'الوصول إلى المدينة والمسجد النبوي', 'body' => 'الوصول إلى مطار المدينة المنورة والتوجه للفندق ثم أداء أول صلاة في المسجد النبوي.'],
                [
                    $this->stop(
                        1,
                        'flight',
                        'plane',
                        'MED',
                        'Madinah',
                        'Saudi Arabia',
                        24.5534,
                        39.7051,
                        '00:45 AST',
                        '8j 45m',
                        ['title' => 'Bandara Internasional Madinah (MED)', 'description' => 'Proses imigrasi Saudi, pengambilan bagasi, dan penjemputan bus AC menuju pusat kota Madinah.', 'tip' => 'Siapkan e-visa/paspor fisik agar antrean imigrasi cepat selesai.'],
                        ['title' => 'Prince Mohammad bin Abdulaziz Airport (MED)', 'description' => 'Saudi immigration clearance, baggage claim, and coach transfer to central Madinah.', 'tip' => 'Keep printed visa/passport handy for smooth clearance.'],
                        ['title' => 'مطار الأمير محمد بن عبدالعزيز بالمدينة (MED)', 'description' => 'إجراءات الجوازات واستلام الأمتعة والانتقال بالحافلة إلى وسط المدينة.', 'tip' => 'جهّز الجواز وتأشيرة الدخول لتسهيل الإجراءات.']
                    ),
                    $this->stop(
                        2,
                        'hotel',
                        'bus',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4702,
                        39.6135,
                        '02:30 AST',
                        'Check-in',
                        ['title' => 'Hotel Area Masjid Nabawi', 'description' => 'Pembagian kunci kamar, istirahat memulihkan energi setelah penerbangan panjang, dan sarapan pagi.', 'tip' => 'Atur waktu istirahat agar tetap bugar untuk shalat berjamaah.'],
                        ['title' => 'Hotel near Al-Masjid an-Nabawi', 'description' => 'Room check-in, rest after the overnight flight, and morning breakfast.', 'tip' => 'Pace your rest so you stay energized for congregational prayers.'],
                        ['title' => 'الفندق قرب المسجد النبوي', 'description' => 'استلام الغرف والراحة بعد الرحلة الطويلة وتناول وجبة الإفطار.', 'tip' => 'نظّم وقت راحتك للحفاظ على النشاط طوال اليوم.']
                    ),
                    $this->stop(
                        3,
                        'ibadah',
                        'walk',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4672,
                        39.6111,
                        '16:00 AST',
                        'Ibadah',
                        ['title' => 'Masjid Nabawi & Raudhah', 'description' => 'Pengenalan gerbang masuk, salam di dekat makam Rasulullah ﷺ, serta ibadah shalat fardhu berjamaah.', 'tip' => 'Pastikan jadwal permit Raudhah melalui aplikasi Nusuk sesuai arahan muthawwif.'],
                        ['title' => 'Al-Masjid an-Nabawi & Rawdah', 'description' => 'Gate orientation, greetings at the Prophet’s Mosque, and congregational prayers.', 'tip' => 'Check your Rawdah slot on Nusuk as guided by our muthawwif.'],
                        ['title' => 'المسجد النبوي والروضة الشريفة', 'description' => 'التعرف على بوابات المسجد والسلام على النبي ﷺ وأداء الصلوات جماعة.', 'tip' => 'التزم بموعد تصريح الروضة عبر تطبيق نسك حسب توجيه المرشد.']
                    ),
                ],
                [$this->raudhahGuidance()]
            ),
            $this->day(
                3,
                'Madinah',
                ['title' => 'Ziarah Sejarah Kota Madinah', 'body' => 'Mengunjungi Masjid Quba, kawasan Jabal Uhud, dan Masjid Qiblatain bersama pembimbing sejarah.'],
                ['title' => 'Historical Tour of Madinah', 'body' => 'Visit Quba Mosque, Mount Uhud, and Qiblatain Mosque with our historical guide.'],
                ['title' => 'جولة معالم المدينة التاريخية', 'body' => 'زيارة مسجد قباء وجبل أحد ومسجد القبلتين برفقة المرشد التاريخي.'],
                [
                    $this->stop(
                        1,
                        'ziarah',
                        'bus',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4392,
                        39.6173,
                        '07:30 AST',
                        '1j',
                        ['title' => 'Masjid Quba', 'description' => 'Masjid pertama yang dibangun dalam sejarah Islam. Dianjurkan berwudhu dari hotel lalu shalat sunnah 2 rakaat.', 'tip' => 'Bawa kantong alas kaki sendiri agar lebih praktis saat keluar masjid.'],
                        ['title' => 'Quba Mosque', 'description' => 'The first mosque built in Islamic history. Perform wudu at the hotel and pray two rakaat.', 'tip' => 'Carry a small shoe bag for convenience.'],
                        ['title' => 'مسجد قباء', 'description' => 'أول مسجد بُني في الإسلام، يُستحب التوضؤ في الفندق وصلاة ركعتين فيه.', 'tip' => 'احمل كيساً صغيراً لحفظ الحذاء أثناء الزيارة.']
                    ),
                    $this->stop(
                        2,
                        'ziarah',
                        'bus',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.5030,
                        39.6118,
                        '09:15 AST',
                        '1j',
                        ['title' => 'Jabal Uhud & Makam Syuhada', 'description' => 'Tadabbur kisah Perang Uhud di Bukit Rumat dan memanjatkan doa bagi para syuhada.', 'tip' => 'Gunakan payung/topi ringan jika cuaca siang cukup terik.'],
                        ['title' => 'Mount Uhud & Martyrs Cemetery', 'description' => 'Reflect on the Battle of Uhud at Archers’ Hill and offer prayers for the martyrs.', 'tip' => 'Bring sunglasses or a light umbrella under bright sun.'],
                        ['title' => 'جبل أحد ومقبرة الشهداء', 'description' => 'استحضار سيرة غزوة أحد عند جبل الرماة والدعاء للشهداء.', 'tip' => 'استخدم نظارة شمسية أو مظلة خفيفة وقت الظهيرة.']
                    ),
                    $this->stop(
                        3,
                        'ziarah',
                        'bus',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4841,
                        39.5787,
                        '11:00 AST',
                        '45m',
                        ['title' => 'Masjid Qiblatain', 'description' => 'Lokasi bersejarah perpindahan arah kiblat dari Masjidil Aqsha ke Ka’bah.', 'tip' => 'Kembali ke hotel sebelum waktu Dzuhur agar tidak tergesa.'],
                        ['title' => 'Masjid Al-Qiblatain', 'description' => 'Historic site where the direction of prayer shifted toward the Kaaba.', 'tip' => 'Return to the hotel well before Dhuhr prayer.'],
                        ['title' => 'مسجد القبلتين', 'description' => 'الموقع التاريخي الذي تحوّلت فيه القبلة من المسجد الأقصى إلى الكعبة المشرفة.', 'tip' => 'العودة للفندق قبل أذان الظهر لتفادي الزحام.']
                    ),
                ]
            ),
            $this->day(
                4,
                'Madinah · Makkah',
                ['title' => 'Miqat Bir Ali & Pelaksanaan Umrah', 'body' => 'Check-out dari Madinah, mengambil miqat dan niat umrah di Dzulhulaifah (Bir Ali), lalu menuju Makkah untuk tawaf, sa’i, dan tahallul.'],
                ['title' => 'Bir Ali Miqat & First Umrah', 'body' => 'Check out of Madinah, assume Ihram at Dzulhulaifah (Bir Ali), then travel to Makkah for Tawaf, Sa’i, and Tahallul.'],
                ['title' => 'ميقات ذي الحليفة وأداء العمرة', 'body' => 'المغادرة من المدينة والإحرام من أبيار علي ثم التوجه إلى مكة للطواف والسعي والتحلل.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'bus',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4139,
                        39.5425,
                        '14:00 AST',
                        '1j',
                        ['title' => 'Masjid Dzulhulaifah (Bir Ali)', 'description' => 'Tempat miqat bagi jamaah dari arah Madinah: shalat sunnah ihram, melafalkan niat umrah, dan memulai talbiyah.', 'tip' => 'Pakai kain ihram sudah sejak di hotel agar di Bir Ali lebih tenang dan tidak antre lama.'],
                        ['title' => 'Dzulhulaifah Mosque (Bir Ali Miqat)', 'description' => 'Miqat station for pilgrims departing Madinah: optional prayer, Umrah intention, and beginning of Talbiyah.', 'tip' => 'Put on Ihram garments at the hotel so your stop here stays calm and unhurried.'],
                        ['title' => 'مسجد ذي الحليفة (ميقات أبيار علي)', 'description' => 'ميقات أهل المدينة: أداء ركعتين وعقد نية العمرة والبدء بالتلبية.', 'tip' => 'البس ملابس الإحرام من الفندق لتجنب الازدحام في الميقات.']
                    ),
                    $this->stop(
                        2,
                        'transfer',
                        'train',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4258,
                        39.7944,
                        '15:30 AST',
                        '2j 30m',
                        ['title' => 'Perjalanan ke Makkah (Kereta Cepat / Bus)', 'description' => 'Memperbanyak talbiyah sepanjang perjalanan dan menjaga larangan ihram (tidak memakai wewangian, dsb.).', 'tip' => 'Bawa botol air dan selendang/jaket tipis bila AC cukup dingin.'],
                        ['title' => 'Transfer to Makkah (High-Speed Rail / Coach)', 'description' => 'Recite Talbiyah along the journey while observing all Ihram guidelines.', 'tip' => 'Bring water and a light unstitched wrap if the cabin feels cold.'],
                        ['title' => 'الانتقال إلى مكة المكرمة', 'description' => 'الإكثار من التلبية طوال الطريق والالتزام بمحظورات الإحرام.', 'tip' => 'اصطحب ماءً ووشاحاً خفيفاً إذا كان التكييف بارداً.']
                    ),
                    $this->stop(
                        3,
                        'ibadah',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        '20:30 AST',
                        '3j',
                        ['title' => 'Masjidil Haram — Tawaf, Sa’i & Tahallul', 'description' => 'Menuju pelataran Ka’bah bersama muthawwif untuk menyelesaikan 7 putaran tawaf, 7 kali sa’i Shafa–Marwah, lalu tahallul.', 'tip' => 'Jaga kekompakan rombongan dan catat nama/nomor pintu tempat masuk masjid.'],
                        ['title' => 'Masjid al-Haram — Tawaf, Sa’i & Tahallul', 'description' => 'Perform 7 circuits of Tawaf, 7 laps of Sa’i between Safa and Marwah, and Tahallul with our guide.', 'tip' => 'Stay with the group and note your entry gate number.'],
                        ['title' => 'المسجد الحرام — الطواف والسعي والتحلل', 'description' => 'أداء 7 أشواط للطواف و7 أشواط للسعي بين الصفا والمروة ثم التحلل برفقة المرشد.', 'tip' => 'حافظ على البقاء مع المجموعة واحفظ رقم باب الدخول.']
                    ),
                ],
                [$this->ihramGuidance(), $this->umrahStepsGuidance()]
            ),
            $this->day(
                5,
                'Makkah',
                ['title' => 'Ibadah Tenang di Masjidil Haram', 'body' => 'Hari khusus memperbanyak ibadah, tadarus Al-Qur’an, tawaf sunnah, dan doa pribadi di Masjidil Haram.'],
                ['title' => 'Quiet Worship at Masjid al-Haram', 'body' => 'A full day dedicated to calm worship, Quran recitation, optional Tawaf, and personal dua.'],
                ['title' => 'يوم عبادة هادئ في المسجد الحرام', 'body' => 'يوم مخصص لتلاوة القرآن والطواف التطوعي والدعاء الخالص في المسجد الحرام.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'walk',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        'Sepanjang hari',
                        'Fleksibel',
                        ['title' => 'Masjidil Haram & Pelataran Ka’bah', 'description' => 'Waktu bebas terarah untuk shalat fardhu, i’tikaf singkat, dan kajian santai bersama pembimbing.', 'tip' => 'Pilih lantai 1 atau lantai atas jika membawa orang tua/kursi roda.'],
                        ['title' => 'Masjid al-Haram Courtyard', 'description' => 'Unrushed worship hours for prayers, quiet reflection, and an afternoon study circle.', 'tip' => 'Upper floors are calmer and smoother for seniors or wheelchairs.'],
                        ['title' => 'صحن المسجد الحرام', 'description' => 'وقت مرن لأداء الصلوات والتأمل وحلقة علمية هادئة مع المشرف.', 'tip' => 'الأدوار العلوية أكثر هدوءاً ومناسبة لكبار السن.']
                    ),
                ]
            ),
            $this->day(
                6,
                'Makkah',
                ['title' => 'Ziarah Kawasan Makkah & Manasik', 'body' => 'Mengunjungi Jabal Nur, Padang Arafah (Jabal Rahmah), Muzdalifah, dan Mina untuk memperdalam makna sejarah ibadah.'],
                ['title' => 'Makkah Heritage & Ritual Sites', 'body' => 'Visit Jabal Nur, Arafat (Jabal Rahmah), Muzdalifah, and Mina to deepen understanding of pilgrimage history.'],
                ['title' => 'جولة مشاعر مكة والمعالم التاريخية', 'body' => 'زيارة جبل النور وعرفات وجبل الرحمة ومزدلفة ومنى لاستحضار معاني المناسك.'],
                [
                    $this->stop(
                        1,
                        'ziarah',
                        'bus',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4575,
                        39.8597,
                        '07:30 AST',
                        '30m',
                        ['title' => 'Jabal Nur (Pandangan Luar Gua Hira)', 'description' => 'Berhenti di kaki bukit untuk kisah turunnya wahyu pertama kepada Nabi Muhammad ﷺ.', 'tip' => 'Kunjungan ini bersifat observasi dari bawah tanpa pendakian berat.'],
                        ['title' => 'Jabal al-Nour (Hira Cave Viewpoint)', 'description' => 'Viewpoint stop at the base to hear the story of the first revelation.', 'tip' => 'Ground-level stop only — no strenuous climb required.'],
                        ['title' => 'جبل النور (إطلالة غار حراء)', 'description' => 'وقفة عند سفح الجبل لاستعراض قصة نزول الوحي الأول.', 'tip' => 'الزيارة للمشاهدة من الأسفل دون صعود مرهق.']
                    ),
                    $this->stop(
                        2,
                        'ziarah',
                        'bus',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.3549,
                        39.9841,
                        '09:00 AST',
                        '1j',
                        ['title' => 'Padang Arafah & Jabal Rahmah', 'description' => 'Pengenalan area wukuf haji serta waktu berdoa di sekitar Jabal Rahmah.', 'tip' => 'Tetap berada dekat titik kumpul bus agar jadwal tetap terjaga.'],
                        ['title' => 'Plain of Arafat & Jabal Rahmah', 'description' => 'Orientation of the Hajj standing plain and time for quiet dua.', 'tip' => 'Stay near the coach meeting point to keep on schedule.'],
                        ['title' => 'صعيد عرفات وجبل الرحمة', 'description' => 'التعريف بمشعر عرفات ووقت مخصص للدعاء عند جبل الرحمة.', 'tip' => 'الالتزام بنقطة التجمع قرب الحافلة.']
                    ),
                    $this->stop(
                        3,
                        'ziarah',
                        'bus',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.3919,
                        39.9369,
                        '10:30 AST',
                        '20m',
                        ['title' => 'Muzdalifah', 'description' => 'Melintasi kawasan mabit haji antara Arafah dan Mina dengan penjelasan pembimbing.', 'tip' => 'Dokumentasi secukupnya dari dalam bus atau titik aman.'],
                        ['title' => 'Muzdalifah', 'description' => 'Pass through the overnight Hajj site between Arafat and Mina with guided commentary.', 'tip' => 'Keep photos brief from safe coach stops.'],
                        ['title' => 'مزدلفة', 'description' => 'المرور بمشعر مزدلفة بين عرفات ومنى مع شرح المشرف.', 'tip' => 'الالتزام بالتوقف الآمن للحافلة.']
                    ),
                    $this->stop(
                        4,
                        'ziarah',
                        'bus',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4133,
                        39.8933,
                        '11:00 AST',
                        '30m',
                        ['title' => 'Mina', 'description' => 'Gambaran kawasan tenda jamaah haji dan area Jamarat sebagai edukasi menyeluruh.', 'tip' => 'Kembali ke hotel sebelum waktu Dzuhur.'],
                        ['title' => 'Mina', 'description' => 'Overview of the tent valley and Jamarat area for educational insight.', 'tip' => 'Head back to the hotel before Dhuhr.'],
                        ['title' => 'منى', 'description' => 'جولة تعريفية بمدينة الخيام ومنطقة الجمرات.', 'tip' => 'العودة للفندق قبل صلاة الظهر.']
                    ),
                ]
            ),
            $this->day(
                7,
                'Makkah',
                ['title' => 'Umrah Kedua (Opsional) & Persiapan', 'body' => 'Kesempatan mengambil miqat di Masjid Aisyah (Tan’im) bagi yang ingin umrah sunnah kedua, dilanjutkan penataan koper kepulangan.'],
                ['title' => 'Optional Second Umrah & Packing', 'body' => 'Optional Miqat at Masjid Aisha (Tan’im) for a second Umrah, followed by calm packing ahead of departure.'],
                ['title' => 'عمرة ثانية اختيارية والاستعداد للعودة', 'body' => 'فرصة اختيارية للإحرام من مسجد عائشة بالتنعيم ثم تجهيز الأمتعة قبل السفر.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4664,
                        39.8004,
                        '08:00 AST',
                        '1j',
                        ['title' => 'Masjid Al-Tan’im (Masjid Aisyah)', 'description' => 'Lokasi miqat terdekat dari kota Makkah untuk jamaah yang ingin melaksanakan umrah kedua (opsional).', 'tip' => 'Sesuaikan dengan kondisi fisik — beristirahat juga bagian dari ikhtiar sehat.'],
                        ['title' => 'Masjid Al-Tan’im (Masjid Aisha)', 'description' => 'Nearest Miqat point to Makkah for guests choosing an optional second Umrah.', 'tip' => 'Listen to your energy levels — resting is completely fine.'],
                        ['title' => 'مسجد التنعيم (مسجد السيدة عائشة)', 'description' => 'أقرب ميقات لأهل مكة لمن يرغب في أداء عمرة تطوعية ثانية.', 'tip' => 'اختر ما يناسب قدرتك البدنية دون إجهاد.']
                    ),
                    $this->stop(
                        2,
                        'hotel',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        '16:00 AST',
                        'Packing',
                        ['title' => 'Masjidil Haram & Hotel Makkah', 'description' => 'Evaluasi perjalanan, pengemasan bagasi, serta pengecekan berat koper dan air zamzam.', 'tip' => 'Pisahkan barang cairan di koper bagasi sesuai regulasi maskapai.'],
                        ['title' => 'Masjid al-Haram & Makkah Hotel', 'description' => 'Closing reflection circle, luggage weighing, and Zamzam allotment check.', 'tip' => 'Pack liquids inside checked luggage according to airline rules.'],
                        ['title' => 'المسجد الحرام والفندق بمكة', 'description' => 'جلسة ختامية وترتيب الحقائب والتأكد من الأوزان وحصة ماء زمزم.', 'tip' => 'ضع السوائل في الأمتعة المشحونة وفق تعليمات الطيران.']
                    ),
                ]
            ),
            $this->day(
                8,
                'Makkah · Jeddah · Kuala Lumpur',
                ['title' => 'Tawaf Wada’, Jeddah & Penerbangan Pulang', 'body' => 'Melaksanakan Tawaf Wada’, singgah singkat di Jeddah Al-Balad, lalu terbang dari JED menuju Kuala Lumpur.'],
                ['title' => 'Farewell Tawaf, Jeddah & Return Flight', 'body' => 'Complete Tawaf al-Wada, brief stop at Historic Jeddah, and depart JED for Kuala Lumpur.'],
                ['title' => 'طواف الوداع وجدة ورحلة العودة', 'body' => 'أداء طواف الوداع والتوقف السريع في جدة التاريخية ثم السفر من مطار جدة إلى كوالالمبور.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'walk',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        '08:00 AST',
                        '1j 30m',
                        ['title' => 'Tawaf Wada’ di Masjidil Haram', 'description' => 'Tawaf perpisahan sebagai penutup ibadah di Kota Suci Makkah sebelum bertolak ke Jeddah.', 'tip' => 'Selesaikan check-out kamar segera setelah Tawaf Wada’.'],
                        ['title' => 'Tawaf al-Wada at Masjid al-Haram', 'description' => 'Farewell circuit around the Kaaba before departing Makkah for Jeddah.', 'tip' => 'Complete hotel check-out promptly afterward.'],
                        ['title' => 'طواف الوداع في المسجد الحرام', 'description' => 'طواف الوداع ختاماً للمناسك قبل الانطلاق إلى مدينة جدة.', 'tip' => 'استعد لتسليم الغرف فور الانتهاء من طواف الوداع.']
                    ),
                    $this->stop(
                        2,
                        'tour',
                        'bus',
                        null,
                        'Jeddah',
                        'Saudi Arabia',
                        21.4858,
                        39.1870,
                        '13:30 AST',
                        '2j',
                        ['title' => 'Kota Tua Jeddah (Al-Balad)', 'description' => 'Jalan santai melihat arsitektur kayu khas Hijaz dan waktu belanja oleh-oleh terakhir.', 'tip' => 'Perhatikan waktu kumpul menuju bandara agar terhindar dari macet.'],
                        ['title' => 'Historic Jeddah (Al-Balad)', 'description' => 'Easy stroll past historic coral-stone architecture and last-minute souvenir shopping.', 'tip' => 'Leave promptly to avoid evening traffic to the airport.'],
                        ['title' => 'جدة التاريخية (البلد)', 'description' => 'جولة خفيفة لمشاهدة العمارة الحجازية التراثية وشراء الهدايا الأخيرة.', 'tip' => 'الالتزام بوقت المغادرة إلى المطار لتجنب الازدحام.']
                    ),
                    $this->stop(
                        3,
                        'flight',
                        'car',
                        'JED',
                        'Jeddah',
                        'Saudi Arabia',
                        21.6796,
                        39.1565,
                        '21:15 AST',
                        '9j',
                        ['title' => 'Bandara King Abdulaziz (JED)', 'description' => 'Check-in penerbangan pulang menuju Kuala Lumpur dan pembagian air zamzam resmi bandara.', 'tip' => 'Cek label bagasi dan boarding pass sebelum masuk area imigrasi.'],
                        ['title' => 'King Abdulaziz International Airport (JED)', 'description' => 'Check-in for the return flight to Kuala Lumpur and Zamzam bottle collection.', 'tip' => 'Verify baggage tags and gate info before immigration.'],
                        ['title' => 'مطار الملك عبدالعزيز الدولي (JED)', 'description' => 'إنهاء إجراءات السفر إلى كوالالمبور واستلام عبوات ماء زمزم الرسمية.', 'tip' => 'تأكد من بطاقة الأمتعة ورقم البوابة قبل الدخول.']
                    ),
                ]
            ),
            $this->day(
                9,
                'Kuala Lumpur · Yogyakarta',
                ['title' => 'Transit Malaysia & Tiba di YIA', 'body' => 'Mendarat di KLIA untuk transit singkat, lalu kembali ke Bandara Internasional Yogyakarta (YIA).'],
                ['title' => 'Malaysia Transit & Arrive at YIA', 'body' => 'Brief transit at KLIA before flying home to Yogyakarta International Airport (YIA).'],
                ['title' => 'الترانزيت في ماليزيا والوصول إلى يوجياكارتا', 'body' => 'ترانزيت قصير في كوالالمبور ثم الوصول بسلامة الله إلى مطار يوجياكارتا الدولي.'],
                [
                    $this->stop(
                        1,
                        'transit',
                        'plane',
                        'KUL',
                        'Kuala Lumpur',
                        'Malaysia',
                        2.7456,
                        101.7099,
                        '11:20 MYT',
                        'Transit 3j',
                        ['title' => 'Transit KLIA Kuala Lumpur (KUL)', 'description' => 'Istirahat sejenak dan perpindahan gate menuju penerbangan lanjutan ke Yogyakarta.', 'tip' => 'Pastikan nomor gate terbaru di layar informasi bandara.'],
                        ['title' => 'KLIA Kuala Lumpur Transit (KUL)', 'description' => 'Short break and gate transfer to the Yogyakarta connecting flight.', 'tip' => 'Confirm your departure gate on the terminal displays.'],
                        ['title' => 'ترانزيت مطار كوالالمبور الدولي (KUL)', 'description' => 'استراحة قصيرة والانتقال إلى بوابة الرحلة المتجهة ليوجياكارتا.', 'tip' => 'تأكد من رقم البوابة المحدّث على شاشات المطار.']
                    ),
                    $this->stop(
                        2,
                        'flight',
                        'plane',
                        'YIA',
                        'Yogyakarta',
                        'Indonesia',
                        -7.9000,
                        110.0544,
                        '16:15 WIB',
                        '2j 45m',
                        ['title' => 'Tiba di Bandara YIA Yogyakarta', 'description' => 'Pengambilan bagasi, doa penutup perjalanan, dan kembali bersama keluarga tercinta. Semoga menjadi umrah mabrur.', 'tip' => 'Periksa ulang paspor, air zamzam, dan seluruh bagasi sebelum keluar terminal.'],
                        ['title' => 'Arrive at YIA Airport Yogyakarta', 'description' => 'Baggage pickup, closing prayer, and reunion with family. May your Umrah be accepted.', 'tip' => 'Double-check passport, Zamzam box, and all luggage before leaving.'],
                        ['title' => 'الوصول إلى مطار يوجياكارتا الدولي', 'description' => 'استلام الأمتعة ودعاء ختام الرحلة والعودة إلى الأهل سالمين. عمرة مقبولة بإذن الله.', 'tip' => 'تأكد من استلام جميع الحقائب وماء زمزم قبل مغادرة الصالة.']
                    ),
                ]
            ),
        ];
    }

    private function familyDubai10d(): array
    {
        return [
            $this->day(
                1,
                'Yogyakarta · Kuala Lumpur · Dubai',
                ['title' => 'YIA → Transit KUL → Dubai', 'body' => 'Berangkat dari YIA, transit singkat di Malaysia, dan melanjutkan penerbangan menuju Dubai untuk stopover keluarga.'],
                ['title' => 'YIA → KUL Transit → Dubai', 'body' => 'Depart YIA, connect in Kuala Lumpur, and continue to Dubai for a family stopover.'],
                ['title' => 'يوجياكارتا ← كوالالمبور ← دبي', 'body' => 'المغادرة من يوجياكارتا والترانزيت في كوالالمبور ثم التوجه إلى دبي.'],
                [
                    $this->stop(
                        1,
                        'flight',
                        null,
                        'YIA',
                        'Yogyakarta',
                        'Indonesia',
                        -7.9000,
                        110.0544,
                        '08:30 WIB',
                        '2j 30m',
                        ['title' => 'Bandara Internasional Yogyakarta (YIA)', 'description' => 'Check-in rombongan keluarga, briefing perlengkapan anak/lansia, dan doa safar.', 'tip' => 'Prioritaskan kursi berdampingan bagi keluarga saat check-in.'],
                        ['title' => 'Yogyakarta International Airport (YIA)', 'description' => 'Family check-in, senior/kids readiness briefing, and travel prayer.', 'tip' => 'Confirm adjacent seating for family members during check-in.'],
                        ['title' => 'مطار يوجياكارتا الدولي (YIA)', 'description' => 'تسجيل وصول العائلة ومراجعة الاحتياجات الخاصة ودعاء السفر.', 'tip' => 'تأكد من حجز المقاعد المتجاورة لأفراد الأسرة.']
                    ),
                    $this->stop(
                        2,
                        'transit',
                        'plane',
                        'KUL',
                        'Kuala Lumpur',
                        'Malaysia',
                        2.7456,
                        101.7099,
                        '12:00 MYT',
                        'Transit 3j 30m',
                        ['title' => 'Transit KLIA Kuala Lumpur (KUL)', 'description' => 'Istirahat santai, ruang ramah keluarga, dan makan siang sebelum terbang ke Dubai.', 'tip' => 'Manfaatkan lounge atau area bermain anak di terminal.'],
                        ['title' => 'KLIA Kuala Lumpur Transit (KUL)', 'description' => 'Rest, family-friendly terminal facilities, and lunch before flying to Dubai.', 'tip' => 'Take advantage of quiet lounges or kids’ zones during layover.'],
                        ['title' => 'ترانزيت كوالالمبور (KUL)', 'description' => 'استراحة عائلية وتناول الغداء قبل مواصلة الرحلة إلى دبي.', 'tip' => 'استفد من صالات الانتظار المريحة للعائلات.']
                    ),
                    $this->stop(
                        3,
                        'flight',
                        'plane',
                        'DXB',
                        'Dubai',
                        'UAE',
                        25.2532,
                        55.3657,
                        '19:45 GST',
                        '7j 15m',
                        ['title' => 'Bandara Internasional Dubai (DXB)', 'description' => 'Tiba di Dubai, transfer mobil privat menuju hotel untuk beristirahat.', 'tip' => 'Siapkan baju nyaman untuk cuaca hangat atau AC dalam ruangan.'],
                        ['title' => 'Dubai International Airport (DXB)', 'description' => 'Arrive in Dubai and transfer privately to your hotel for the night.', 'tip' => 'Bring a light layer for cool indoor air conditioning.'],
                        ['title' => 'مطار دبي الدولي (DXB)', 'description' => 'الوصول إلى دبي والانتقال بمركبة خاصة إلى الفندق للراحة.', 'tip' => 'احمل طبقة ملابس خفيفة لتكييف الأماكن المغلقة.']
                    ),
                ],
                [$this->safarGuidance()]
            ),
            $this->day(
                2,
                'Dubai',
                ['title' => 'City Tour Dubai Ramah Keluarga', 'body' => 'Menjelajahi ikon arsitektur dan sejarah Islam di Dubai: Masjid Jumeirah, Museum of the Future, dan kawasan Downtown / Burj Khalifa.'],
                ['title' => 'Family City Tour in Dubai', 'body' => 'Explore Dubai’s architectural landmarks including Jumeirah Mosque, Museum of the Future, and Downtown Burj Khalifa.'],
                ['title' => 'جولة عائلية في معالم دبي', 'body' => 'زيارة مسجد جميرا ومتحف المستقبل ومنطقة وسط المدينة وبرج خليفة.'],
                [
                    $this->stop(
                        1,
                        'tour',
                        'car',
                        null,
                        'Dubai',
                        'UAE',
                        25.2338,
                        55.2654,
                        '09:30 GST',
                        '1j 15m',
                        ['title' => 'Masjid Jumeirah', 'description' => 'Mengunjungi masjid ikonik berarsitektur Fatimiyah dan mendengar pengantar budaya Islam di UEA.', 'tip' => 'Tersedia area shalat nyaman dan berpakaian sopan selama kunjungan.'],
                        ['title' => 'Jumeirah Mosque', 'description' => 'Admire the Fatimid-style architecture and learn about Emirati Islamic heritage.', 'tip' => 'Modest attire is appreciated inside the mosque courtyard.'],
                        ['title' => 'مسجد جميرا', 'description' => 'زيارة المسجد الفاطمي الشهير والتعرف على الثقافة الإسلامية في الإمارات.', 'tip' => 'يُراعى ارتداء ملابس محتشمة أثناء الزيارة.']
                    ),
                    $this->stop(
                        2,
                        'tour',
                        'car',
                        null,
                        'Dubai',
                        'UAE',
                        25.2192,
                        55.2819,
                        '11:30 GST',
                        '1j 30m',
                        ['title' => 'Museum of the Future', 'description' => 'Singgah dan eksplorasi eksterior berkaligrafi Arab yang sangat edukatif untuk keluarga.', 'tip' => 'Waktu terbaik untuk foto keluarga sebelum matahari terlalu terik.'],
                        ['title' => 'Museum of the Future', 'description' => 'Explore the striking Arabic-calligraphy facade and optional interactive exhibits.', 'tip' => 'Midday indoor time beats the outdoor heat comfortably.'],
                        ['title' => 'متحف المستقبل', 'description' => 'استكشاف الواجهة المزينة بالخط العربي المعاصر وتجربة تفاعلية مناسبة للعائلة.', 'tip' => 'الوقت مثالي لالتقاط الصور العائلية.']
                    ),
                    $this->stop(
                        3,
                        'tour',
                        'car',
                        null,
                        'Dubai',
                        'UAE',
                        25.1972,
                        55.2744,
                        '17:00 GST',
                        '3j',
                        ['title' => 'Downtown Dubai & Burj Khalifa', 'description' => 'Makan malam santai menghadap air mancur dan pemandangan malam Burj Khalifa.', 'tip' => 'Pastikan waktu shalat Maghrib/Isya di mushola mall yang luas.'],
                        ['title' => 'Downtown Dubai & Burj Khalifa', 'description' => 'Relaxed family dinner overlooking the fountains and illuminated Burj Khalifa.', 'tip' => 'Spacious prayer rooms are available inside the mall.'],
                        ['title' => 'وسط مدينة دبي وبرج خليفة', 'description' => 'عشاء عائلي هادئ مع إطلالة على النافورة وبرج خليفة.', 'tip' => 'تتوفر مصليات واسعة داخل المركز التجاري.']
                    ),
                ]
            ),
            $this->day(
                3,
                'Dubai · Madinah',
                ['title' => 'Terbang ke Madinah & Check-in', 'body' => 'Berangkat dari Dubai menuju Madinah, beristirahat di hotel keluarga dekat Masjid Nabawi, lalu ibadah sore.'],
                ['title' => 'Fly to Madinah & Check-in', 'body' => 'Direct flight from Dubai to Madinah, hotel check-in, and calm evening prayers at Al-Masjid an-Nabawi.'],
                ['title' => 'السفر إلى المدينة المنورة', 'body' => 'رحلة مباشرة من دبي إلى المدينة والتوجه للفندق وأداء صلوات المساء في المسجد النبوي.'],
                [
                    $this->stop(
                        1,
                        'flight',
                        'plane',
                        'MED',
                        'Madinah',
                        'Saudi Arabia',
                        24.5534,
                        39.7051,
                        '12:40 AST',
                        '2j 45m',
                        ['title' => 'Bandara Internasional Madinah (MED)', 'description' => 'Penerbangan singkat dari Dubai menuju Tanah Suci Madinah, diikuti transfer privat ke hotel.', 'tip' => 'Pastikan kain ihram sudah siap di koper mudah dijangkau untuk hari ke-6.'],
                        ['title' => 'Madinah Airport (MED)', 'description' => 'Short regional flight from Dubai to Madinah followed by private transfer.', 'tip' => 'Keep Ihram garments accessible in your suitcase for Day 6.'],
                        ['title' => 'مطار المدينة المنورة (MED)', 'description' => 'رحلة قصيرة من دبي إلى المدينة يتبعها انتقال خاص للفندق.', 'tip' => 'أبقِ ملابس الإحرام في مكان يسهل الوصول إليه لليوم السادس.']
                    ),
                    $this->stop(
                        2,
                        'hotel',
                        'car',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4702,
                        39.6135,
                        '14:30 AST',
                        'Check-in',
                        ['title' => 'Hotel Keluarga Area Masjid Nabawi', 'description' => 'Istirahat santai setelah perjalanan dan persiapan menuju Masjid Nabawi pada waktu Ashar/Maghrib.', 'tip' => 'Koordinasikan kebutuhan kursi roda dengan tim concierge sejak tiba.'],
                        ['title' => 'Family Hotel near Masjid Nabawi', 'description' => 'Settle in comfortably before heading to the mosque for Asr or Maghrib.', 'tip' => 'Confirm any wheelchair needs with our concierge upon arrival.'],
                        ['title' => 'الفندق العائلي قرب المسجد النبوي', 'description' => 'استراحة مريحة قبل التوجه للمسجد لصلاة العصر أو المغرب.', 'tip' => 'أبلغ الفريق بأي احتياجات لكراسي متحركة منذ الوصول.']
                    ),
                ]
            ),
            $this->day(
                4,
                'Madinah',
                ['title' => 'Raudhah & Ibadah Tenang', 'body' => 'Fokus ibadah di Masjid Nabawi dan kunjungan Raudhah terpandu sesuai slot Nusuk keluarga.'],
                ['title' => 'Rawdah & Peaceful Worship', 'body' => 'Focus on prayers at Al-Masjid an-Nabawi and guided Rawdah visit following your Nusuk schedule.'],
                ['title' => 'الروضة الشريفة والعبادة الهادئة', 'body' => 'التركيز على الصلاة في المسجد النبوي وزيارة الروضة وفق موعد تطبيق نسك.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'walk',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4672,
                        39.6111,
                        '09:00 AST',
                        'Ibadah',
                        ['title' => 'Masjid Nabawi & Raudhah', 'description' => 'Menghabiskan waktu dengan dzikir, doa, dan kunjungan Raudhah yang tenang bersama pendamping.', 'tip' => 'Datang 30 menit sebelum jam permit agar antrean tetap lapang.'],
                        ['title' => 'Al-Masjid an-Nabawi & Rawdah', 'description' => 'Unhurried dhikr, dua, and guided entry into the Rawdah area.', 'tip' => 'Arrive 30 minutes ahead of your permit slot.'],
                        ['title' => 'المسجد النبوي والروضة الشريفة', 'description' => 'وقت هادئ للذكر والدعاء وزيارة الروضة الشريفة برفقة المرشد.', 'tip' => 'الحضور قبل الموعد بـ 30 دقيقة لتسهيل الدخول.']
                    ),
                ],
                [$this->raudhahGuidance()]
            ),
            $this->day(
                5,
                'Madinah',
                ['title' => 'Ziarah Madinah Ramah Keluarga', 'body' => 'Ritme santai mengunjungi Masjid Quba dan Jabal Uhud dengan kendaraan privat yang fleksibel bagi orang tua dan anak.'],
                ['title' => 'Gentle Family Tour of Madinah', 'body' => 'Slow-paced visits to Quba Mosque and Mount Uhud in a private vehicle suitable for seniors and children.'],
                ['title' => 'جولة عائلية هادئة في المدينة', 'body' => 'زيارة مسجد قباء وجبل أحد بمركبة خاصة مريحة لكبار السن والأطفال.'],
                [
                    $this->stop(
                        1,
                        'ziarah',
                        'car',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4392,
                        39.6173,
                        '08:00 AST',
                        '1j',
                        ['title' => 'Masjid Quba', 'description' => 'Shalat sunnah dua rakaat dan istirahat di pelataran marmer yang teduh.', 'tip' => 'Pagi hari lebih sejuk dan ramah bagi lansia.'],
                        ['title' => 'Quba Mosque', 'description' => 'Offer two rakaat and enjoy the calm morning marble courtyard.', 'tip' => 'Morning hours are cooler and gentler for seniors.'],
                        ['title' => 'مسجد قباء', 'description' => 'صلاة ركعتين والاستمتاع بأجواء الصباح الهادئة.', 'tip' => 'الصباح الباكر أكثر اعتدالاً وراحة لكبار السن.']
                    ),
                    $this->stop(
                        2,
                        'ziarah',
                        'car',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.5030,
                        39.6118,
                        '09:45 AST',
                        '1j',
                        ['title' => 'Jabal Uhud', 'description' => 'Sirah ringan untuk anak & keluarga di kawasan bersejarah Uhud, lalu kembali ke hotel.', 'tip' => 'Bawa air minum dan camilan ringan untuk anak-anak.'],
                        ['title' => 'Mount Uhud', 'description' => 'Family-friendly storytelling of Uhud history before returning to the hotel.', 'tip' => 'Pack water and light snacks for children.'],
                        ['title' => 'جبل أحد', 'description' => 'قصة تاريخية مبسطة للعائلة والأطفال ثم العودة للفندق.', 'tip' => 'احمل ماءً ووجبات خفيفة للأطفال.']
                    ),
                ]
            ),
            $this->day(
                6,
                'Madinah · Makkah',
                ['title' => 'Miqat Bir Ali & Umrah Keluarga', 'body' => 'Mengambil miqat di Bir Ali, perjalanan kereta cepat/privat menuju Makkah, dan pelaksanaan umrah terpandu.'],
                ['title' => 'Bir Ali Miqat & Family Umrah', 'body' => 'Assume Ihram at Bir Ali, transfer to Makkah, and complete your guided family Umrah.'],
                ['title' => 'ميقات أبيار علي وعمرة العائلة', 'body' => 'الإحرام من ذي الحليفة والانتقال إلى مكة وأداء العمرة برفقة المرشد.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'car',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4139,
                        39.5425,
                        '13:30 AST',
                        '45m',
                        ['title' => 'Masjid Dzulhulaifah (Bir Ali)', 'description' => 'Niat ihram umrah dan mulai bacaan talbiyah bersama seluruh anggota keluarga.', 'tip' => 'Pastikan semua sudah mandi sunnah dan memakai ihram sejak dari hotel.'],
                        ['title' => 'Bir Ali Miqat', 'description' => 'Umrah intention and first Talbiyah recited together as a family.', 'tip' => 'Prepare Ihram garments comfortably at the hotel beforehand.'],
                        ['title' => 'ميقات أبيار علي', 'description' => 'عقد نية العمرة والبدء بالتلبية مع أفراد الأسرة.', 'tip' => 'يُفضل التجهز بملابس الإحرام من الفندق مسبقاً.']
                    ),
                    $this->stop(
                        2,
                        'transfer',
                        'train',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4258,
                        39.7944,
                        '15:00 AST',
                        '2j 30m',
                        ['title' => 'Kereta Cepat Haramain menuju Makkah', 'description' => 'Perjalanan cepat dan nyaman menuju Makkah agar keluarga tiba dengan tenaga prima.', 'tip' => 'Hindari sabun/tisu berpewangi selama sudah berihram.'],
                        ['title' => 'Haramain High-Speed Rail to Makkah', 'description' => 'Smooth, quick transit so the family arrives rested for Umrah.', 'tip' => 'Avoid scented wipes or soaps while in Ihram.'],
                        ['title' => 'قطار الحرمين السريع إلى مكة', 'description' => 'رحلة مريحة وسريعة للوصول إلى مكة بطاقة جيدة.', 'tip' => 'تجنب الصابون والمناديل المعطرة أثناء الإحرام.']
                    ),
                    $this->stop(
                        3,
                        'ibadah',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        '20:30 AST',
                        '3j',
                        ['title' => 'Masjidil Haram — Pelaksanaan Umrah', 'description' => 'Tawaf 7 putaran, shalat sunnah, sa’i Shafa–Marwah, dan tahallul didampingi muthawwif.', 'tip' => 'Tersedia layanan kursi roda resmi bila diperlukan lansia.'],
                        ['title' => 'Masjid al-Haram — Umrah Rituals', 'description' => 'Guided Tawaf, prayer, Sa’i, and Tahallul with muthawwif assistance.', 'tip' => 'Official wheelchair assistance is available for seniors.'],
                        ['title' => 'المسجد الحرام — أداء العمرة', 'description' => 'الطواف والصلاة والسعي والتحلل بإشراف المرشد.', 'tip' => 'تتوفر عربات رسمية لكبار السن عند الحاجة.']
                    ),
                ],
                [$this->ihramGuidance(), $this->umrahStepsGuidance()]
            ),
            $this->day(
                7,
                'Makkah',
                ['title' => 'Ibadah Tenang & Istirahat Keluarga', 'body' => 'Memaksimalkan waktu di Masjidil Haram tanpa agenda luar kota yang melelahkan.'],
                ['title' => 'Calm Worship & Family Rest', 'body' => 'Unrushed worship at Masjid al-Haram with no tiring outside excursions.'],
                ['title' => 'عبادة هادئة وراحة للعائلة', 'body' => 'استثمار الوقت في المسجد الحرام دون جولات مرهقة.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'walk',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        'Fleksibel',
                        'Ibadah',
                        ['title' => 'Masjidil Haram', 'description' => 'Waktu berkualitas untuk doa keluarga, tadarus, dan tawaf sunnah.', 'tip' => 'Nikmati suasana malam yang lebih sejuk selepas Isya.'],
                        ['title' => 'Masjid al-Haram', 'description' => 'Quality hours for family prayers, Quran, and optional Tawaf.', 'tip' => 'Late evenings offer cooler courtyard temperatures.'],
                        ['title' => 'المسجد الحرام', 'description' => 'وقت مبارك للدعاء العائلي وتلاوة القرآن والطواف.', 'tip' => 'أجواء ما بعد العشاء أكثر برودة وهدوءاً.']
                    ),
                ]
            ),
            $this->day(
                8,
                'Makkah',
                ['title' => 'Ziarah Makkah Privat', 'body' => 'Mengenal Padang Arafah, Mina, dan Jabal Nur bersama keluarga dalam jadwal yang santai.'],
                ['title' => 'Private Makkah Heritage Tour', 'body' => 'Discover Arafat, Mina, and Jabal al-Nour at an easy family pace.'],
                ['title' => 'جولة مكة الخاصة', 'body' => 'التعرف على عرفات ومنى وجبل النور بوتيرة عائلية مريحة.'],
                [
                    $this->stop(
                        1,
                        'ziarah',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4575,
                        39.8597,
                        '08:00 AST',
                        '30m',
                        ['title' => 'Jabal Nur', 'description' => 'Pengantar sejarah wahyu pertama dari titik pandang kaki bukit.', 'tip' => 'Cukup dinikmati dari kendaraan/area datar.'],
                        ['title' => 'Jabal al-Nour', 'description' => 'Story of the first revelation from the base viewpoint.', 'tip' => 'Comfortable ground-level view only.'],
                        ['title' => 'جبل النور', 'description' => 'التعريف بقصة الوحي الأول من سفح الجبل.', 'tip' => 'مشاهدة مريحة من الأسفل.']
                    ),
                    $this->stop(
                        2,
                        'ziarah',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.3549,
                        39.9841,
                        '09:15 AST',
                        '45m',
                        ['title' => 'Padang Arafah & Jabal Rahmah', 'description' => 'Berdoa bersama keluarga dan mengenal lokasi puncak ibadah haji.', 'tip' => 'Jangan lupa membawa payung lipat.'],
                        ['title' => 'Arafat & Jabal Rahmah', 'description' => 'Family dua and orientation of the Hajj plain.', 'tip' => 'Bring a compact umbrella against midday sun.'],
                        ['title' => 'عرفات وجبل الرحمة', 'description' => 'الدعاء العائلي والتعريف بصعيد عرفات.', 'tip' => 'اصطحب مظلة صغيرة للشمس.']
                    ),
                    $this->stop(
                        3,
                        'ziarah',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4133,
                        39.8933,
                        '10:30 AST',
                        '30m',
                        ['title' => 'Mina', 'description' => 'Lintas kawasan tenda Mina sebelum kembali ke Masjidil Haram.', 'tip' => 'Kembali sebelum waktu Dzuhur.'],
                        ['title' => 'Mina', 'description' => 'Drive through the tent valley before returning to the hotel.', 'tip' => 'Return well before Dhuhr.'],
                        ['title' => 'منى', 'description' => 'المرور بمدينة الخيام قبل العودة للفندق.', 'tip' => 'العودة قبل صلاة الظهر.']
                    ),
                ]
            ),
            $this->day(
                9,
                'Makkah · Jeddah · Kuala Lumpur',
                ['title' => 'Tawaf Wada’, Masjid Terapung & Pulang', 'body' => 'Tawaf perpisahan, menikmati tepi laut Jeddah Corniche (Masjid Al-Rahmah), lalu penerbangan pulang JED → KUL.'],
                ['title' => 'Farewell Tawaf, Jeddah Corniche & Return', 'body' => 'Complete Farewell Tawaf, visit the Floating Mosque in Jeddah, and fly JED → KUL.'],
                ['title' => 'طواف الوداع وكورنيش جدة والعودة', 'body' => 'أداء طواف الوداع وزيارة مسجد الرحمة بجدة ثم المغادرة إلى كوالالمبور.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'walk',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        '08:00 AST',
                        '1j 30m',
                        ['title' => 'Tawaf Wada’', 'description' => 'Tawaf perpisahan bersama keluarga sebelum meninggalkan Tanah Suci Makkah.', 'tip' => 'Koordinasikan penjemputan bagasi bersama porter hotel.'],
                        ['title' => 'Tawaf al-Wada', 'description' => 'Farewell circuit around the Kaaba before leaving Makkah.', 'tip' => 'Coordinate baggage pickup with hotel bell staff.'],
                        ['title' => 'طواف الوداع', 'description' => 'طواف الوداع قبل مغادرة مكة المكرمة.', 'tip' => 'رتّب استلام الحقائب مع فريق الفندق.']
                    ),
                    $this->stop(
                        2,
                        'tour',
                        'car',
                        null,
                        'Jeddah',
                        'Saudi Arabia',
                        21.6416,
                        39.1066,
                        '14:30 AST',
                        '2j',
                        ['title' => 'Masjid Al-Rahmah & Jeddah Corniche', 'description' => 'Istirahat sore menikmati angin Laut Merah sebelum menuju bandara yang berada dekat.', 'tip' => 'Lokasi sangat dekat ke Bandara JED sehingga perjalanan tetap tenang.'],
                        ['title' => 'Al-Rahmah Floating Mosque & Corniche', 'description' => 'Relax by the Red Sea breeze before the short drive to the airport.', 'tip' => 'Close proximity to JED keeps departure stress-free.'],
                        ['title' => 'مسجد الرحمة وكورنيش جدة', 'description' => 'استراحة مسائية على البحر الأحمر قبل التوجه القريب للمطار.', 'tip' => 'قريب من مطار جدة مما يجعل المغادرة مريحة.']
                    ),
                    $this->stop(
                        3,
                        'flight',
                        'car',
                        'JED',
                        'Jeddah',
                        'Saudi Arabia',
                        21.6796,
                        39.1565,
                        '21:15 AST',
                        '9j',
                        ['title' => 'Bandara King Abdulaziz (JED)', 'description' => 'Check-in kepulangan menuju Kuala Lumpur.', 'tip' => 'Pastikan label zamzam terpasang rapi.'],
                        ['title' => 'King Abdulaziz Airport (JED)', 'description' => 'Return check-in to Kuala Lumpur.', 'tip' => 'Keep Zamzam receipts accessible.'],
                        ['title' => 'مطار الملك عبدالعزيز (JED)', 'description' => 'تسجيل الوصول لرحلة العودة إلى كوالالمبور.', 'tip' => 'احتفظ بإيصال ماء زمزم.']
                    ),
                ]
            ),
            $this->day(
                10,
                'Kuala Lumpur · Yogyakarta',
                ['title' => 'Transit KUL & Tiba di YIA', 'body' => 'Transit di KLIA dan mendarat kembali di Yogyakarta bersama keluarga.'],
                ['title' => 'KUL Transit & Arrive at YIA', 'body' => 'Connect at KLIA and land back in Yogyakarta.'],
                ['title' => 'الترانزيت في كوالالمبور والوصول ليوجياكارتا', 'body' => 'التوقف في كوالالمبور والوصول بالسلامة إلى مطار يوجياكارتا.'],
                [
                    $this->stop(
                        1,
                        'transit',
                        'plane',
                        'KUL',
                        'Kuala Lumpur',
                        'Malaysia',
                        2.7456,
                        101.7099,
                        '11:20 MYT',
                        'Transit 3j',
                        ['title' => 'Transit KLIA (KUL)', 'description' => 'Istirahat sejenak sebelum terbang ke YIA.', 'tip' => 'Cek ulang jadwal gate lanjutan.'],
                        ['title' => 'KLIA Transit (KUL)', 'description' => 'Brief layover before flying home to YIA.', 'tip' => 'Check your connecting gate on terminal boards.'],
                        ['title' => 'ترانزيت كوالالمبور (KUL)', 'description' => 'استراحة قصيرة قبل الرحلة إلى يوجياكارتا.', 'tip' => 'تأكد من بوابة المغادرة الجديدة.']
                    ),
                    $this->stop(
                        2,
                        'flight',
                        'plane',
                        'YIA',
                        'Yogyakarta',
                        'Indonesia',
                        -7.9000,
                        110.0544,
                        '16:15 WIB',
                        '2j 45m',
                        ['title' => 'Bandara Internasional Yogyakarta (YIA)', 'description' => 'Kembali ke tanah air membawa kenangan ibadah dan keluarga yang menenangkan.', 'tip' => 'Pastikan semua koper dan dokumen lengkap.'],
                        ['title' => 'Yogyakarta International Airport (YIA)', 'description' => 'Welcome home with peaceful memories of worship and family.', 'tip' => 'Verify all luggage before exit.'],
                        ['title' => 'مطار يوجياكارتا الدولي (YIA)', 'description' => 'العودة إلى أرض الوطن بذكريات إيمانية وعائلية مباركة.', 'tip' => 'تأكد من جميع الأمتعة قبل الخروج.']
                    ),
                ]
            ),
        ];
    }

    private function executiveIstanbul12d(): array
    {
        return [
            $this->day(
                1,
                'Yogyakarta · Kuala Lumpur · Istanbul',
                ['title' => 'YIA → Transit KUL → Istanbul', 'body' => 'Memulai perjalanan eksekutif dari Yogyakarta, transit di Kuala Lumpur, dan terbang ke Istanbul.'],
                ['title' => 'YIA → KUL Transit → Istanbul', 'body' => 'Begin your executive journey from Yogyakarta via Kuala Lumpur to Istanbul.'],
                ['title' => 'يوجياكارتا ← كوالالمبور ← إسطنبول', 'body' => 'الانطلاق من يوجياكارتا مروراً بكوالالمبور نحو إسطنبول.'],
                [
                    $this->stop(
                        1,
                        'flight',
                        null,
                        'YIA',
                        'Yogyakarta',
                        'Indonesia',
                        -7.9000,
                        110.0544,
                        '09:00 WIB',
                        '2j 30m',
                        ['title' => 'Bandara Internasional Yogyakarta (YIA)', 'description' => 'Pengarahan awal, bagasi terlabel rapi, dan keberangkatan menuju Malaysia.', 'tip' => 'Siapkan jaket ringan karena suhu Istanbul biasanya lebih sejuk.'],
                        ['title' => 'Yogyakarta International Airport (YIA)', 'description' => 'Orientation briefing, tagged luggage, and departure to Malaysia.', 'tip' => 'Pack a light jacket for Istanbul’s cooler breeze.'],
                        ['title' => 'مطار يوجياكارتا الدولي (YIA)', 'description' => 'الإرشادات الأولية وتسليم الأمتعة والمغادرة إلى ماليزيا.', 'tip' => 'أحضر سترة خفيفة لأجواء إسطنبول المعتدلة.']
                    ),
                    $this->stop(
                        2,
                        'transit',
                        'plane',
                        'KUL',
                        'Kuala Lumpur',
                        'Malaysia',
                        2.7456,
                        101.7099,
                        '12:30 MYT',
                        'Transit 4j',
                        ['title' => 'Transit KLIA Kuala Lumpur (KUL)', 'description' => 'Transit nyaman sebelum penerbangan malam menuju Istanbul.', 'tip' => 'Gunakan waktu istirahat untuk menjaga stamina lintas zona waktu.'],
                        ['title' => 'KLIA Transit (KUL)', 'description' => 'Comfortable layover prior to the long-haul flight to Istanbul.', 'tip' => 'Rest well to adapt gently to the time difference.'],
                        ['title' => 'ترانزيت كوالالمبور (KUL)', 'description' => 'استراحة مريحة قبل الرحلة الليلية إلى إسطنبول.', 'tip' => 'احصل على قسط من الراحة لتفادي إرهاق السفر.']
                    ),
                    $this->stop(
                        3,
                        'flight',
                        'plane',
                        'IST',
                        'Istanbul',
                        'Turkey',
                        41.2753,
                        28.7519,
                        '05:45 TRT',
                        '10j 30m',
                        ['title' => 'Bandara Istanbul (IST)', 'description' => 'Mendarat di Istanbul dan transfer eksekutif menuju hotel pusat kota.', 'tip' => 'Tukar sedikit mata uang lokal jika diperlukan.'],
                        ['title' => 'Istanbul Airport (IST)', 'description' => 'Arrive in Istanbul and transfer to your central hotel.', 'tip' => 'Prepare a small amount of Turkish Lira for incidentals.'],
                        ['title' => 'مطار إسطنبول (IST)', 'description' => 'الوصول إلى إسطنبول والانتقال إلى الفندق بوسط المدينة.', 'tip' => 'يمكن تبديل مبلغ بسيط بالليرة التركية عند الحاجة.']
                    ),
                ],
                [$this->safarGuidance()]
            ),
            $this->day(
                2,
                'Istanbul',
                ['title' => 'Jejak Peradaban Islam Istanbul', 'body' => 'Mengunjungi Hagia Sophia Grand Mosque dan Masjid Biru di kawasan bersejarah Sultanahmet.'],
                ['title' => 'Islamic Heritage of Istanbul', 'body' => 'Visit Hagia Sophia Grand Mosque and the Blue Mosque in historic Sultanahmet.'],
                ['title' => 'معالم الحضارة الإسلامية في إسطنبول', 'body' => 'زيارة جامع آيا صوفيا والجامع الأزرق في منطقة السلطان أحمد.'],
                [
                    $this->stop(
                        1,
                        'tour',
                        'car',
                        null,
                        'Istanbul',
                        'Turkey',
                        41.0086,
                        28.9802,
                        '10:00 TRT',
                        '1j 30m',
                        ['title' => 'Masjid Agung Hagia Sophia', 'description' => 'Tadabbur arsitektur legendaris dan sejarah penaklukan Konstantinopel oleh Muhammad Al-Fatih.', 'tip' => 'Gunakan sepatu mudah lepas sebelum memasuki area shalat.'],
                        ['title' => 'Hagia Sophia Grand Mosque', 'description' => 'Reflect on the architecture and history of Sultan Mehmed II.', 'tip' => 'Wear slip-on shoes for convenient entry.'],
                        ['title' => 'جامع آيا صوفيا الكبير', 'description' => 'تأمل العمارة التاريخية وسيرة فتح القسطنطينية.', 'tip' => 'يُفضل ارتداء حذاء سهل الخلع عند الدخول.']
                    ),
                    $this->stop(
                        2,
                        'tour',
                        'walk',
                        null,
                        'Istanbul',
                        'Turkey',
                        41.0054,
                        28.9768,
                        '12:00 TRT',
                        '1j 30m',
                        ['title' => 'Masjid Biru (Sultan Ahmed Mosque)', 'description' => 'Shalat Dzuhur berjamaah di masjid dengan enam menara ikonik dan keramik biru Iznik.', 'tip' => 'Tutup bahu dan kepala sesuai adab masjid.'],
                        ['title' => 'Blue Mosque (Sultan Ahmed)', 'description' => 'Pray Dhuhr beneath the domes lined with iconic blue Iznik tiles.', 'tip' => 'Modest dress code applies for all visitors.'],
                        ['title' => 'الجامع الأزرق (السلطان أحمد)', 'description' => 'أداء صلاة الظهر وسط قبة الجامع المزينة بخزف إزنيك الأزرق.', 'tip' => 'الالتزام باللباس المحتشم داخل المسجد.']
                    ),
                ]
            ),
            $this->day(
                3,
                'Istanbul',
                ['title' => 'Pelayaran Selat Bosphorus', 'body' => 'Menikmati panorama dua benua (Eropa & Asia) di Selat Bosphorus dan persiapan terbang esok hari ke Madinah.'],
                ['title' => 'Bosphorus Strait Cruise', 'body' => 'Enjoy views of Europe and Asia along the Bosphorus and prepare for tomorrow’s flight to Madinah.'],
                ['title' => 'رحلة مضيق البوسفور', 'body' => 'جولة بحرية بين قارتي أوروبا وآسيا والاستعداد للسفر إلى المدينة المنورة.'],
                [
                    $this->stop(
                        1,
                        'tour',
                        'car',
                        null,
                        'Istanbul',
                        'Turkey',
                        41.0177,
                        28.9708,
                        '10:30 TRT',
                        '2j',
                        ['title' => 'Dermaga Eminönü & Selat Bosphorus', 'description' => 'Cruise santai menyusuri selat yang membelah Eropa dan Asia dengan udara sejuk khas Istanbul.', 'tip' => 'Siapkan selendang atau windbreaker di dek terbuka kapal.'],
                        ['title' => 'Eminönü Pier & Bosphorus Cruise', 'description' => 'Relaxed ferry ride along the strait dividing Europe and Asia.', 'tip' => 'Bring a scarf or windbreaker on the open deck.'],
                        ['title' => 'ميناء إمينونو ومضيق البوسفور', 'description' => 'رحلة بحرية هادئة على المضيق الفاصل بين أوروبا وآسيا.', 'tip' => 'احمل وشاحاً أو سترة خفيفة على سطح السفينة.']
                    ),
                ]
            ),
            $this->day(
                4,
                'Istanbul · Madinah',
                ['title' => 'Terbang ke Madinah & Check-in', 'body' => 'Bertolak dari Bandara Istanbul langsung menuju Madinah, check-in hotel, dan shalat malam di Masjid Nabawi.'],
                ['title' => 'Fly to Madinah & Check-in', 'body' => 'Fly directly from Istanbul to Madinah, check in to your hotel, and pray at Al-Masjid an-Nabawi.'],
                ['title' => 'السفر إلى المدينة المنورة', 'body' => 'المغادرة من إسطنبول إلى المدينة واستلام الفندق والصلاة في المسجد النبوي.'],
                [
                    $this->stop(
                        1,
                        'flight',
                        'plane',
                        'MED',
                        'Madinah',
                        'Saudi Arabia',
                        24.5534,
                        39.7051,
                        '14:15 AST',
                        '3j 40m',
                        ['title' => 'Bandara Internasional Madinah (MED)', 'description' => 'Kedatangan langsung dari Turki dan transfer privat ke hotel area Masjid Nabawi.', 'tip' => 'Ganti setelan pakaian lebih sejuk saat mendarat di Saudi.'],
                        ['title' => 'Madinah Airport (MED)', 'description' => 'Arrival from Turkey followed by private hotel transfer.', 'tip' => 'Switch into lighter breathable attire upon arrival.'],
                        ['title' => 'مطار المدينة المنورة (MED)', 'description' => 'الوصول من تركيا والانتقال الخاص إلى الفندق قرب الحرم النبوي.', 'tip' => 'ارتدِ ملابس قطنية خفيفة تناسب أجواء المدينة.']
                    ),
                    $this->stop(
                        2,
                        'hotel',
                        'car',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4702,
                        39.6135,
                        '16:00 AST',
                        'Check-in',
                        ['title' => 'Hotel Eksekutif Area Masjid Nabawi', 'description' => 'Check-in cepat dan waktu istirahat sebelum menuju Masjid Nabawi.', 'tip' => 'Nikmati ketenangan sore di pelataran masjid.'],
                        ['title' => 'Executive Hotel near Masjid Nabawi', 'description' => 'Swift check-in and rest before visiting the Prophet’s Mosque.', 'tip' => 'Evening courtyard breezes are especially peaceful.'],
                        ['title' => 'الفندق الفاخر قرب المسجد النبوي', 'description' => 'تسجيل وصول سريع وراحة قبل التوجه للمسجد النبوي.', 'tip' => 'الأجواء المسائية في ساحات الحرم هادئة جداً.']
                    ),
                ]
            ),
            $this->day(
                5,
                'Madinah',
                ['title' => 'Masjid Nabawi & Raudhah', 'body' => 'Hari tenang memperbanyak ibadah dan kunjungan Raudhah sesuai jadwal Nusuk.'],
                ['title' => 'Al-Masjid an-Nabawi & Rawdah', 'body' => 'Dedicated worship day and Rawdah visit per Nusuk appointment.'],
                ['title' => 'المسجد النبوي والروضة الشريفة', 'body' => 'يوم مخصص للعبادة وزيارة الروضة الشريفة حسب تصريح نسك.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'walk',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4672,
                        39.6111,
                        '09:00 AST',
                        'Ibadah',
                        ['title' => 'Masjid Nabawi & Raudhah', 'description' => 'Ibadah khusyuk di salah satu masjid termulia serta salam di dekat makam Nabi ﷺ.', 'tip' => 'Jaga ketenangan dan ikuti arahan petugas keamanan masjid.'],
                        ['title' => 'Al-Masjid an-Nabawi & Rawdah', 'description' => 'Calm prayer and reflection in the noble garden of the mosque.', 'tip' => 'Maintain quiet demeanor and follow usher guidance.'],
                        ['title' => 'المسجد النبوي والروضة الشريفة', 'description' => 'صلاة ودعاء بخشوع في رحاب المسجد النبوي.', 'tip' => 'التزم بالهدوء وتعليمات المنظمين.']
                    ),
                ],
                [$this->raudhahGuidance()]
            ),
            $this->day(
                6,
                'Madinah',
                ['title' => 'Ziarah Madinah Lengkap', 'body' => 'Menelusuri Masjid Quba, Jabal Uhud, dan Masjid Qiblatain bersama sejarawan/pembimbing.'],
                ['title' => 'Full Madinah Heritage Tour', 'body' => 'Visit Quba Mosque, Mount Uhud, and Qiblatain Mosque with expert commentary.'],
                ['title' => 'جولة معالم المدينة الكاملة', 'body' => 'زيارة مسجد قباء وجبل أحد ومسجد القبلتين مع شرح تاريخي مفصل.'],
                [
                    $this->stop(
                        1,
                        'ziarah',
                        'bus',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4392,
                        39.6173,
                        '07:30 AST',
                        '1j',
                        ['title' => 'Masjid Quba', 'description' => 'Berangkat dalam keadaan berwudhu lalu shalat sunnah dua rakaat.', 'tip' => 'Pagi hari memberi kenyamanan maksimal.'],
                        ['title' => 'Quba Mosque', 'description' => 'Arrive in wudu to offer two rakaat of sunnah prayer.', 'tip' => 'Early departure avoids peak midday crowds.'],
                        ['title' => 'مسجد قباء', 'description' => 'التوجه على وضوء وصلاة ركعتين في مسجد قباء.', 'tip' => 'المغادرة مبكراً تضمن هدوء الزيارة.']
                    ),
                    $this->stop(
                        2,
                        'ziarah',
                        'bus',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.5030,
                        39.6118,
                        '09:15 AST',
                        '1j',
                        ['title' => 'Jabal Uhud', 'description' => 'Kisah keteladanan para sahabat dan doa untuk syuhada Uhud.', 'tip' => 'Siapkan kacamata hitam dan payung bila terik.'],
                        ['title' => 'Mount Uhud', 'description' => 'Reflections on the companions and prayers for the martyrs.', 'tip' => 'Bring sunglasses under bright morning sun.'],
                        ['title' => 'جبل أحد', 'description' => 'استعراض سيرة الصحابة والدعاء لشهداء أحد.', 'tip' => 'اصطحب نظارة شمسية في الصباح المشمس.']
                    ),
                    $this->stop(
                        3,
                        'ziarah',
                        'bus',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4841,
                        39.5787,
                        '11:00 AST',
                        '45m',
                        ['title' => 'Masjid Qiblatain', 'description' => 'Sejarah perpindahan arah kiblat menuju Masjidil Haram.', 'tip' => 'Kembali ke hotel sebelum waktu Dzuhur.'],
                        ['title' => 'Masjid Al-Qiblatain', 'description' => 'Learn the turning point when the qiblah shifted toward Makkah.', 'tip' => 'Return smoothly before Dhuhr.'],
                        ['title' => 'مسجد القبلتين', 'description' => 'قصة تحوّل القبلة نحو المسجد الحرام بمكة.', 'tip' => 'العودة للفندق قبل أذان الظهر.']
                    ),
                ]
            ),
            $this->day(
                7,
                'Madinah · Makkah',
                ['title' => 'Miqat Bir Ali & Umrah Eksekutif', 'body' => 'Ambil kain ihram, berniat umrah di Bir Ali, kereta cepat menuju Makkah, dan pelaksanaan umrah.'],
                ['title' => 'Bir Ali Miqat & Executive Umrah', 'body' => 'Assume Ihram at Bir Ali, board high-speed rail to Makkah, and complete your Umrah.'],
                ['title' => 'ميقات أبيار علي والعمرة', 'body' => 'الإحرام من أبيار علي والسفر بقطار الحرمين إلى مكة وأداء العمرة.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'car',
                        null,
                        'Madinah',
                        'Saudi Arabia',
                        24.4139,
                        39.5425,
                        '13:30 AST',
                        '45m',
                        ['title' => 'Masjid Dzulhulaifah (Bir Ali)', 'description' => 'Shalat sunnah ihram, melafalkan niat umrah, dan memulai talbiyah.', 'tip' => 'Gunakan ihram dari hotel agar lebih tenang dan teratur.'],
                        ['title' => 'Bir Ali Miqat', 'description' => 'Sunnah prayer, Umrah intention, and start of Talbiyah.', 'tip' => 'Wear Ihram from the hotel for an unhurried stop.'],
                        ['title' => 'ميقات ذي الحليفة (أبيار علي)', 'description' => 'صلاة الإحرام وعقد نية العمرة والبدء بالتلبية.', 'tip' => 'البس الإحرام في الفندق لراحة أكبر.']
                    ),
                    $this->stop(
                        2,
                        'transfer',
                        'train',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4258,
                        39.7944,
                        '15:00 AST',
                        '2j 30m',
                        ['title' => 'Kereta Cepat Haramain menuju Makkah', 'description' => 'Perjalanan nyaman kelas eksekutif sembari memperbanyak talbiyah.', 'tip' => 'Hindari penggunaan parfum sejak niat ihram.'],
                        ['title' => 'Haramain High-Speed Rail', 'description' => 'Comfortable executive transit while reciting Talbiyah.', 'tip' => 'Avoid perfumes from the moment Ihram begins.'],
                        ['title' => 'قطار الحرمين السريع', 'description' => 'رحلة مريحة إلى مكة مع الإكثار من التلبية.', 'tip' => 'تجنب العطور منذ عقد نية الإحرام.']
                    ),
                    $this->stop(
                        3,
                        'ibadah',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        '20:30 AST',
                        '3j',
                        ['title' => 'Masjidil Haram — Umrah Utama', 'description' => 'Tawaf 7 putaran, shalat sunnah, sa’i Shafa–Marwah, lalu tahallul.', 'tip' => 'Simpan alas kaki di kantong pribadi selama rangkaian ibadah.'],
                        ['title' => 'Masjid al-Haram — Main Umrah', 'description' => 'Complete Tawaf, prayer, Sa’i, and Tahallul with your guide.', 'tip' => 'Keep footwear in a compact pouch throughout.'],
                        ['title' => 'المسجد الحرام — أداء العمرة', 'description' => 'الطواف والصلاة والسعي والتحلل برفقة المرشد.', 'tip' => 'احفظ الحذاء في حقيبة صغيرة معك أثناء المناسك.']
                    ),
                ],
                [$this->ihramGuidance(), $this->umrahStepsGuidance()]
            ),
            $this->day(
                8,
                'Makkah',
                ['title' => 'Fokus Ibadah Haram View', 'body' => 'Hari tenang beribadah dekat Ka’bah dengan akses langsung hotel menuju pelataran masjid.'],
                ['title' => 'Unrushed Worship with Haram Access', 'body' => 'Dedicated worship day steps away from the Haram courtyard.'],
                ['title' => 'عبادة خالصة قرب الحرم', 'body' => 'يوم هادئ للعبادة مع سهولة الوصول المباشر إلى ساحات الحرم.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'walk',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        'Sepanjang hari',
                        'Ibadah',
                        ['title' => 'Masjidil Haram', 'description' => 'Khatamkan tilawah, perbanyak doa, dan shalat fardhu tepat waktu.', 'tip' => 'Atur jam istirahat siang agar kuat shalat malam.'],
                        ['title' => 'Masjid al-Haram', 'description' => 'Quiet Quran recitation, personal dua, and timely prayers.', 'tip' => 'Rest briefly midday to stay refreshed for night prayers.'],
                        ['title' => 'المسجد الحرام', 'description' => 'وقت للتلاوة والدعاء وأداء الصلوات في أوقاتها.', 'tip' => 'خذ قيلولة قصيرة للاستعداد لقيام الليل.']
                    ),
                ]
            ),
            $this->day(
                9,
                'Makkah',
                ['title' => 'Ziarah Makkah & Napak Tilas Haji', 'body' => 'Mengunjungi Jabal Nur, Arafah, Muzdalifah, dan Mina.'],
                ['title' => 'Makkah & Hajj Landmarks Tour', 'body' => 'Visit Jabal al-Nour, Arafat, Muzdalifah, and Mina.'],
                ['title' => 'جولة مكة ومشاعر الحج', 'body' => 'زيارة جبل النور وعرفات ومزدلفة ومنى.'],
                [
                    $this->stop(
                        1,
                        'ziarah',
                        'bus',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4575,
                        39.8597,
                        '07:30 AST',
                        '30m',
                        ['title' => 'Jabal Nur', 'description' => 'Penjelasan sejarah Gua Hira dari area dasar.', 'tip' => 'Observasi santai tanpa pendakian.'],
                        ['title' => 'Jabal al-Nour', 'description' => 'Briefing on the history of Hira Cave from below.', 'tip' => 'Relaxed ground-level stop.'],
                        ['title' => 'جبل النور', 'description' => 'شرح تاريخ غار حراء من أسفل الجبل.', 'tip' => 'وقفة مريحة من الأسفل.']
                    ),
                    $this->stop(
                        2,
                        'ziarah',
                        'bus',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.3549,
                        39.9841,
                        '09:00 AST',
                        '1j',
                        ['title' => 'Padang Arafah & Jabal Rahmah', 'description' => 'Berdoa di kawasan wukuf haji dan kajian singkat.', 'tip' => 'Tetap terhidrasi sepanjang tur pagi.'],
                        ['title' => 'Arafat & Jabal Rahmah', 'description' => 'Reflective dua stop and concise historical lesson.', 'tip' => 'Stay hydrated during the morning excursion.'],
                        ['title' => 'عرفات وجبل الرحمة', 'description' => 'وقفة دعاء وتأمل في مشعر عرفات.', 'tip' => 'احرص على شرب الماء خلال الجولة.']
                    ),
                    $this->stop(
                        3,
                        'ziarah',
                        'bus',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.3919,
                        39.9369,
                        '10:30 AST',
                        '20m',
                        ['title' => 'Muzdalifah', 'description' => 'Melintasi kawasan mabit haji.', 'tip' => 'Ikuti narasi pemandu di dalam bus.'],
                        ['title' => 'Muzdalifah', 'description' => 'Pass by the overnight Hajj gathering plain.', 'tip' => 'Listen to guide commentary aboard the coach.'],
                        ['title' => 'مزدلفة', 'description' => 'المرور بمشعر مزدلفة.', 'tip' => 'متابعة شرح المرشد داخل الحافلة.']
                    ),
                    $this->stop(
                        4,
                        'ziarah',
                        'bus',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4133,
                        39.8933,
                        '11:00 AST',
                        '30m',
                        ['title' => 'Mina', 'description' => 'Pengenalan kawasan tenda dan Jamarat.', 'tip' => 'Kembali ke hotel sebelum Dzuhur.'],
                        ['title' => 'Mina', 'description' => 'Overview of the tent city and Jamarat area.', 'tip' => 'Return to hotel before Dhuhr.'],
                        ['title' => 'منى', 'description' => 'التعريف بمدينة الخيام ومنطقة الجمرات.', 'tip' => 'العودة للفندق قبل الظهر.']
                    ),
                ]
            ),
            $this->day(
                10,
                'Makkah',
                ['title' => 'Umrah Sunnah (Opsional) & Persiapan', 'body' => 'Hari fleksibel untuk umrah kedua melalui Tan’im atau fokus ibadah di Masjidil Haram.'],
                ['title' => 'Optional Second Umrah & Rest', 'body' => 'Flexible day for an optional Umrah via Tan’im or calm prayer time at the Haram.'],
                ['title' => 'عمرة اختيارية وراحة', 'body' => 'يوم مرن لأداء عمرة ثانية من التنعيم أو التفرغ للعبادة في الحرم.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4664,
                        39.8004,
                        '08:00 AST',
                        '1j',
                        ['title' => 'Masjid Al-Tan’im', 'description' => 'Miqat terdekat di batas Tanah Haram bagi yang ingin umrah kedua.', 'tip' => 'Opsional — sesuaikan dengan stamina.'],
                        ['title' => 'Masjid Al-Tan’im', 'description' => 'Closest Miqat boundary for an optional second Umrah.', 'tip' => 'Optional — follow your comfort level.'],
                        ['title' => 'مسجد التنعيم', 'description' => 'أقرب ميقات للعمرة التطوعية الثانية.', 'tip' => 'اختياري حسب قدرتك البدنية.']
                    ),
                    $this->stop(
                        2,
                        'hotel',
                        'car',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        '16:00 AST',
                        'Packing',
                        ['title' => 'Masjidil Haram & Hotel Makkah', 'description' => 'Packing bagasi dan makan malam perpisahan.', 'tip' => 'Pastikan berat koper sesuai batas maskapai.'],
                        ['title' => 'Masjid al-Haram & Hotel', 'description' => 'Luggage prep and farewell group dinner.', 'tip' => 'Verify baggage weight before morning check-out.'],
                        ['title' => 'المسجد الحرام والفندق', 'description' => 'تجهيز الحقائب وعشاء ختامي للمجموعة.', 'tip' => 'راجع وزن الحقائب قبل المغادرة.']
                    ),
                ]
            ),
            $this->day(
                11,
                'Makkah · Jeddah · Kuala Lumpur',
                ['title' => 'Tawaf Wada’, Jeddah Al-Balad & JED → KUL', 'body' => 'Tawaf perpisahan, tur singkat Jeddah Al-Balad, lalu terbang pulang melalui Kuala Lumpur.'],
                ['title' => 'Farewell Tawaf, Al-Balad & Return', 'body' => 'Tawaf al-Wada, short Jeddah heritage stop, and return flight via Kuala Lumpur.'],
                ['title' => 'طواف الوداع وجدة ورحلة العودة', 'body' => 'أداء طواف الوداع وجولة جدة التاريخية ثم المغادرة إلى كوالالمبور.'],
                [
                    $this->stop(
                        1,
                        'ibadah',
                        'walk',
                        null,
                        'Makkah',
                        'Saudi Arabia',
                        21.4225,
                        39.8262,
                        '08:00 AST',
                        '1j 30m',
                        ['title' => 'Tawaf Wada’', 'description' => 'Penutup rangkaian ibadah di depan Ka’bah.', 'tip' => 'Siapkan barang kabin sebelum berangkat ke Jeddah.'],
                        ['title' => 'Tawaf al-Wada', 'description' => 'Closing farewell circuit in front of the Kaaba.', 'tip' => 'Prepare cabin bags before leaving for Jeddah.'],
                        ['title' => 'طواف الوداع', 'description' => 'ختام المناسك بالطواف حول الكعبة.', 'tip' => 'جهّز حقيبة اليد قبل الانطلاق لجدة.']
                    ),
                    $this->stop(
                        2,
                        'tour',
                        'bus',
                        null,
                        'Jeddah',
                        'Saudi Arabia',
                        21.4858,
                        39.1870,
                        '13:30 AST',
                        '2j',
                        ['title' => 'Jeddah Al-Balad', 'description' => 'Jalan santai kawasan cagar budaya dan oleh-oleh terakhir.', 'tip' => 'Berangkat lebih awal ke bandara untuk kenyamanan.'],
                        ['title' => 'Historic Jeddah (Al-Balad)', 'description' => 'Heritage walk and final souvenir stop.', 'tip' => 'Depart early for smooth airport arrival.'],
                        ['title' => 'جدة التاريخية (البلد)', 'description' => 'جولة تراثية سريعة وشراء الهدايا.', 'tip' => 'التحرك مبكراً نحو المطار.']
                    ),
                    $this->stop(
                        3,
                        'flight',
                        'car',
                        'JED',
                        'Jeddah',
                        'Saudi Arabia',
                        21.6796,
                        39.1565,
                        '21:15 AST',
                        '9j',
                        ['title' => 'Bandara King Abdulaziz (JED)', 'description' => 'Check-in kepulangan JED → KUL.', 'tip' => 'Ambil air zamzam di konter resmi bandara.'],
                        ['title' => 'King Abdulaziz Airport (JED)', 'description' => 'Check-in for JED → KUL return sector.', 'tip' => 'Collect official Zamzam box at the airport counter.'],
                        ['title' => 'مطار الملك عبدالعزيز (JED)', 'description' => 'إنهاء إجراءات العودة إلى كوالالمبور.', 'tip' => 'استلام عبوة ماء زمزم من المنفذ الرسمي.']
                    ),
                ]
            ),
            $this->day(
                12,
                'Kuala Lumpur · Yogyakarta',
                ['title' => 'Transit Malaysia & Tiba di YIA', 'body' => 'Transit di KLIA lalu kembali ke Yogyakarta.'],
                ['title' => 'Malaysia Transit & Arrive at YIA', 'body' => 'Brief connection at KLIA followed by arrival in Yogyakarta.'],
                ['title' => 'الترانزيت في ماليزيا والوصول ليوجياكارتا', 'body' => 'ترانزيت في كوالالمبور ثم العودة إلى مطار يوجياكارتا.'],
                [
                    $this->stop(
                        1,
                        'transit',
                        'plane',
                        'KUL',
                        'Kuala Lumpur',
                        'Malaysia',
                        2.7456,
                        101.7099,
                        '11:20 MYT',
                        'Transit 3j',
                        ['title' => 'Transit KLIA (KUL)', 'description' => 'Istirahat singkat menuju penerbangan lanjutan ke YIA.', 'tip' => 'Periksa kembali layar keberangkatan.'],
                        ['title' => 'KLIA Transit (KUL)', 'description' => 'Short layover before connecting to YIA.', 'tip' => 'Double-check gate number on screens.'],
                        ['title' => 'ترانزيت كوالالمبور (KUL)', 'description' => 'توقف قصير قبل الرحلة الأخيرة إلى يوجياكارتا.', 'tip' => 'تحقق من رقم البوابة على الشاشات.']
                    ),
                    $this->stop(
                        2,
                        'flight',
                        'plane',
                        'YIA',
                        'Yogyakarta',
                        'Indonesia',
                        -7.9000,
                        110.0544,
                        '16:15 WIB',
                        '2j 45m',
                        ['title' => 'Bandara Internasional Yogyakarta (YIA)', 'description' => 'Kembali di Yogyakarta dengan selamat. Semoga seluruh amal ibadah diterima.', 'tip' => 'Cek seluruh bagasi dan dokumen pribadi.'],
                        ['title' => 'Yogyakarta International Airport (YIA)', 'description' => 'Safe arrival home in Yogyakarta. May every prayer be accepted.', 'tip' => 'Check all personal belongings before exiting.'],
                        ['title' => 'مطار يوجياكارتا الدولي (YIA)', 'description' => 'الوصول بالسلامة إلى يوجياكارتا، تقبل الله الطاعات.', 'tip' => 'تأكد من استلام جميع الحقائب.']
                    ),
                ]
            ),
        ];
    }

    private function day(int $day, string $city, array $id, array $en, array $ar, array $stops, array $guidance = []): array
    {
        return [
            'day' => $day,
            'city' => $city,
            'translations' => ['id' => $id, 'en' => $en, 'ar' => $ar],
            'stops' => $stops,
            'guidance' => $guidance ?: null,
        ];
    }

    private function stop(
        int $order,
        string $type,
        ?string $mode,
        ?string $airportCode,
        string $city,
        string $country,
        float $lat,
        float $lng,
        string $time,
        string $duration,
        array $id,
        array $en,
        array $ar,
    ): array {
        return [
            'sort_order' => $order,
            'stop_type' => $type,
            'transport_mode' => $mode,
            'airport_code' => $airportCode,
            'city' => $city,
            'country' => $country,
            'latitude' => $lat,
            'longitude' => $lng,
            'time_label' => $time,
            'duration_label' => $duration,
            'image_path' => null,
            'translations' => ['id' => $id, 'en' => $en, 'ar' => $ar],
        ];
    }

    private function safarGuidance(): array
    {
        return [
            'key' => 'adab_safar',
            'status' => 'draft_review',
            'translations' => [
                'id' => [
                    'before_label' => 'Sebelum berangkat dari rumah & YIA',
                    'title' => 'Adab Safar & Persiapan Kain Ihram',
                    'summary' => 'Luruskan niat beribadah dan siapkan perlengkapan penting agar transit tetap tenang.',
                    'steps' => [
                        'Shalat sunnah safar 2 rakaat di rumah dan berpamitan dengan tenang kepada keluarga.',
                        'Simpan 1 set kain ihram (pria) atau busana syar’i nyaman (wanita) di tas yang mudah dijangkau (bukan terkubur di dasar koper).',
                        'Siapkan sandal terbuka, kantong alas kaki, botol minum, dan obat-obatan pribadi beserta resep.',
                    ],
                    'doa' => 'Subhanalladzi sakhkhara lana hadza wa ma kunna lahu muqrinin, wa inna ila rabbina lamunqalibun.',
                ],
                'en' => [
                    'before_label' => 'Before leaving home & YIA',
                    'title' => 'Travel Etiquette & Ihram Prep',
                    'summary' => 'Set sincere intentions and pack key essentials for a calm transit.',
                    'steps' => [
                        'Pray 2 rakaat of optional travel prayer at home before departure.',
                        'Keep your Ihram garments easy to reach in your suitcase or cabin bag.',
                        'Pack open sandals, a shoe pouch, refillable bottle, and personal prescriptions.',
                    ],
                    'doa' => 'Subhanalladzi sakhkhara lana hadza wa ma kunna lahu muqrinin, wa inna ila rabbina lamunqalibun.',
                ],
                'ar' => [
                    'before_label' => 'قبل المغادرة من المنزل والمطار',
                    'title' => 'آداب السفر وتجهيز ملابس الإحرام',
                    'summary' => 'استحضر النية الخالصة وجهّز مستلزماتك الأساسية لرحلة هادئة.',
                    'steps' => [
                        'أداء ركعتي السفر في المنزل وتوديع الأهل بطمأنينة.',
                        'وضع ملابس الإحرام في مكان سهل الوصول داخل الحقيبة.',
                        'تجهيز حذاء مفتوح وكيس للأحذية والأدوية الشخصية.',
                    ],
                    'doa' => 'سُبْحَانَ الَّذِي سَخَّرَ لَنَا هَذَا وَمَا كُنَّا لَهُ مُقْرِنِينَ وَإِنَّا إِلَى رَبِّنَا لَمُنقَلِبُونَ.',
                ],
            ],
        ];
    }

    private function raudhahGuidance(): array
    {
        return [
            'key' => 'raudhah_adab',
            'status' => 'draft_review',
            'translations' => [
                'id' => [
                    'before_label' => 'Sebelum masuk Masjid Nabawi & Raudhah',
                    'title' => 'Adab Memasuki Masjid Nabawi & Raudhah',
                    'summary' => 'Jaga ketenangan suara dan kekhusyukan selama berada di area Raudhah.',
                    'steps' => [
                        'Berwudhu dari hotel dan mengenakan pakaian bersih serta sopan.',
                        'Masuk dengan kaki kanan sambil membaca doa masuk masjid dan merendahkan suara.',
                        'Siapkan daftar doa singkat agar waktu terbatas di Raudhah dimanfaatkan dengan khusyuk.',
                    ],
                    'doa' => 'Allahummaftah li abwaba rahmatik.',
                ],
                'en' => [
                    'before_label' => 'Before entering Masjid Nabawi & Rawdah',
                    'title' => 'Etiquette in Al-Masjid an-Nabawi & Rawdah',
                    'summary' => 'Keep voices calm and focus on heartfelt dua during your visit.',
                    'steps' => [
                        'Perform wudu at the hotel and wear clean, modest attire.',
                        'Enter with the right foot, recite the mosque entry dua, and keep voices soft.',
                        'Prepare a concise dua list so your time inside Rawdah stays focused.',
                    ],
                    'doa' => 'Allahummaftah li abwaba rahmatik.',
                ],
                'ar' => [
                    'before_label' => 'قبل دخول المسجد النبوي والروضة',
                    'title' => 'آداب دخول المسجد النبوي والروضة الشريفة',
                    'summary' => 'احرص على خفض الصوت والخشوع أثناء زيارة الروضة الشريفة.',
                    'steps' => [
                        'الوضوء من الفندق وارتداء ملابس نظيفة ومحتشمة.',
                        'الدخول بالرجل اليمنى مع دعاء دخول المسجد وخفض الصوت.',
                        'تجهيز دعاء موجز لاستثمار الوقت داخل الروضة بخشوع.',
                    ],
                    'doa' => 'اللَّهُمَّ افْتَحْ لِي أَبْوَابَ رَحْمَتِكَ.',
                ],
            ],
        ];
    }

    private function ihramGuidance(): array
    {
        return [
            'key' => 'ihram_miqat',
            'status' => 'draft_review',
            'translations' => [
                'id' => [
                    'before_label' => 'Wajib sebelum melewati Miqat Bir Ali',
                    'title' => 'Kapan Mengambil Kain Ihram & Berniat Umrah',
                    'summary' => 'Jamaah laki-laki mengenakan 2 lembar kain ihram sejak dari hotel di Madinah agar di Bir Ali cukup shalat sunnah & berniat.',
                    'steps' => [
                        'Mandi sunnah ihram di hotel, memotong kuku/merapikan diri, lalu memakai wewangian hanya di badan sebelum niat.',
                        'Pria melepas seluruh pakaian berjahit (celana dalam, kaus, peci) dan memakai 2 helai kain ihram + sabuk jika perlu. Wanita memakai busana syar’i biasa tanpa cadar/sarung tangan.',
                        'Setiba di Masjid Dzulhulaifah (Bir Ali), shalat sunnah 2 rakaat lalu ucapkan niat umrah dan mulai membaca talbiyah.',
                        'Setelah berniat, jaga larangan ihram: dilarang memakai parfum/sabun berwangi, memotong rambut/kuku, atau menutup kepala (pria).',
                    ],
                    'doa' => 'Labbaikallahumma ‘umratan. Labbaikallahumma labbaik, labbaika la syarika laka labbaik...',
                ],
                'en' => [
                    'before_label' => 'Required before passing Bir Ali Miqat',
                    'title' => 'When to Wear Ihram & Set Umrah Intention',
                    'summary' => 'Put on Ihram garments at your Madinah hotel so you only pray and set intention at Bir Ali.',
                    'steps' => [
                        'Perform ghusl at the hotel and groom before putting on Ihram (no perfume after intention).',
                        'Men wear two unstitched white cloths and open sandals; women wear modest stitched attire without face veil or gloves.',
                        'At Dzulhulaifah (Bir Ali), offer 2 rakaat if desired, pronounce Umrah intention, and begin Talbiyah.',
                        'Observe Ihram restrictions until Tahallul: no scented products, no trimming hair/nails, and no head covering for men.',
                    ],
                    'doa' => 'Labbaikallahumma ‘umratan. Labbaikallahumma labbaik, labbaika la syarika laka labbaik...',
                ],
                'ar' => [
                    'before_label' => 'قبل مجاوزة ميقات أبيار علي',
                    'title' => 'متى يُلبَس الإحرام وتُعقَد نية العمرة',
                    'summary' => 'يُستحب للرجال لبس الإحرام من الفندق في المدينة ليكون التوقف في الميقات للصلاة والنية بهدوء.',
                    'steps' => [
                        'الاغتسال والتطيب في البدن قبل عقد النية فقط.',
                        'يرتدي الرجل إزاراً ورداءً غير مخيطين مع نعل مفتوح، وترتدي المرأة لباسها الشرعي المعتاد بدون نقاب أو قفازين.',
                        'في مسجد ذي الحليفة (أبيار علي): صلاة ركعتين ثم التلفظ بنية العمرة والبدء بالتلبية.',
                        'الالتزام بمحظورات الإحرام حتى التحلل: تجنب الطيب وقص الشعر والأظافر وتغطية الرأس للرجل.',
                    ],
                    'doa' => 'لَبَّيْكَ اللَّهُمَّ عُمْرَةً. لَبَّيْكَ اللَّهُمَّ لَبَّيْكَ، لَبَّيْكَ لَا شَرِيكَ لَكَ لَبَّيْكَ...',
                ],
            ],
        ];
    }

    private function umrahStepsGuidance(): array
    {
        return [
            'key' => 'umrah_steps',
            'status' => 'draft_review',
            'translations' => [
                'id' => [
                    'before_label' => 'Rangkaian utama setiba di Masjidil Haram',
                    'title' => 'Urutan Singkat Pelaksanaan Umrah',
                    'summary' => 'Ikuti ritme tenang bersama muthawwif agar setiap rukun terlaksana tertib.',
                    'steps' => [
                        'Tawaf 7 putaran berlawanan jarum jam dimulai dan diakhiri sejajar Hajar Aswad (dalam keadaan suci).',
                        'Shalat sunnah 2 rakaat di belakang Maqam Ibrahim atau di mana saja di dalam Masjidil Haram.',
                        'Sa’i 7 kali antara Bukit Shafa (mulai) dan Marwah (akhir).',
                        'Tahallul: mencukur rata/habis rambut (pria) atau memotong ujung rambut seukuran ruas jari (wanita) — setelah ini larangan ihram selesai.',
                    ],
                    'doa' => 'Rabbana atina fid-dunya hasanah wa fil-akhirati hasanah wa qina ‘adzaban-nar.',
                ],
                'en' => [
                    'before_label' => 'Main sequence upon arriving at Masjid al-Haram',
                    'title' => 'Quick Sequence of Umrah Rituals',
                    'summary' => 'Follow a calm, guided pace with our muthawwif through each pillar.',
                    'steps' => [
                        'Tawaf: 7 counter-clockwise circuits starting and ending in line with Hajar Aswad (in wudu).',
                        'Pray 2 optional rakaat behind Maqam Ibrahim or anywhere inside the mosque.',
                        'Sa’i: 7 walks beginning at Safa and concluding at Marwah.',
                        'Tahallul: shave/trim hair evenly (men) or clip a fingertip length (women) to conclude Ihram.',
                    ],
                    'doa' => 'Rabbana atina fid-dunya hasanah wa fil-akhirati hasanah wa qina ‘adzaban-nar.',
                ],
                'ar' => [
                    'before_label' => 'الترتيب الأساسي عند الوصول للمسجد الحرام',
                    'title' => 'خطوات أداء العمرة بإيجاز',
                    'summary' => 'اتبع وتيرة هادئة مع المرشد لأداء أركان العمرة بيسر وطمأنينة.',
                    'steps' => [
                        'الطواف 7 أشواط عكس عقارب الساعة بدءاً وانتهاءً بمحاذاة الحجر الأسود مع الطهارة.',
                        'صلاة ركعتين خلف مقام إبراهيم أو في أي موضع بالمسجد الحرام.',
                        'السعي 7 أشواط يبدأ بالصفا وينتهي بالمروة.',
                        'التحلل: الحلق أو التقصير للرجل وتقصير قدر أنملة للمرأة، وبذلك تتحلل من الإحرام.',
                    ],
                    'doa' => 'رَبَّنَا آتِنَا فِي الدُّنْيَا حَسَنَةً وَفِي الآخِرَةِ حَسَنَةً وَقِنَا عَذَابَ النَّارِ.',
                ],
            ],
        ];
    }
}