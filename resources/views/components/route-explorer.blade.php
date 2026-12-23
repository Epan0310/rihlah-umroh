@props([
    'itineraries' => collect(),
    'locale' => app()->getLocale(),
    'packageName' => '',
    'airline' => null,
])

@php
    $locale = in_array($locale, ['id', 'en', 'ar'], true) ? $locale : 'id';

    $decodeArray = static function ($value): array {
        if (is_array($value)) {
            return $value;
        }
        if ($value instanceof \Illuminate\Support\Collection) {
            return $value->all();
        }
        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    };

    $pickText = static function ($value) use ($locale): string {
        if (is_string($value) || is_numeric($value)) {
            return trim((string) $value);
        }
        if (is_array($value)) {
            foreach ([$locale, 'id', 'en', 'ar'] as $lang) {
                $candidate = $value[$lang] ?? null;
                if (is_string($candidate) && trim($candidate) !== '') {
                    return trim($candidate);
                }
            }
            foreach ($value as $candidate) {
                if (is_string($candidate) && trim($candidate) !== '') {
                    return trim($candidate);
                }
            }
        }
        return '';
    };

    $pickGuides = static function ($value) use ($locale, $pickText): array {
        if ($value === null || $value === '') {
            return [];
        }

        $formatItem = static function ($entry) use ($pickText): string {
            if (is_array($entry)) {
                $head = $pickText($entry['title'] ?? $entry['label'] ?? '');
                $tail = $pickText($entry['body'] ?? $entry['description'] ?? $entry['text'] ?? $entry['note'] ?? '');
                if ($head !== '' && $tail !== '') {
                    return $head . ': ' . $tail;
                }
                return $head !== '' ? $head : $tail;
            }
            return $pickText($entry);
        };

        if (is_string($value)) {
            $trimmed = trim($value);
            return $trimmed !== '' ? [$trimmed] : [];
        }

        if (is_array($value)) {
            if (isset($value[$locale]) || isset($value['id']) || isset($value['en']) || isset($value['ar'])) {
                $localized = $value[$locale] ?? $value['id'] ?? $value['en'] ?? $value['ar'];
                if (is_array($localized)) {
                    $items = [];
                    foreach ($localized as $entry) {
                        $line = $formatItem($entry);
                        if ($line !== '') {
                            $items[] = $line;
                        }
                    }
                    return $items;
                }
                $text = $pickText($localized);
                return $text !== '' ? [$text] : [];
            }

            $items = [];
            foreach ($value as $entry) {
                $line = $formatItem($entry);
                if ($line !== '') {
                    $items[] = $line;
                }
            }
            return $items;
        }

        return [];
    };

    $ui = match ($locale) {
        'en' => [
            'eyebrow' => 'Interactive Route Map & Daily Rundown',
            'title' => 'Journey & Worship Route',
            'subtitle' => 'Explore flight arcs, city transfers, hotels, and miqat checkpoints day by day.',
            'all_routes' => 'All Route',
            'day' => 'Day',
            'days_unit' => 'Days',
            'stops_unit' => 'Waypoints',
            'legend_flight' => 'Flight Arc',
            'legend_ground' => 'Land / Transfer',
            'legend_miqat' => 'Miqat / Ihram',
            'worship_guide' => 'Worship Guide',
            'miqat_badge' => 'Miqat / Ihram',
            'hotel' => 'Hotel',
            'meals' => 'Meals',
            'prev_day' => 'Prev Day',
            'next_day' => 'Next Day',
            'click_hint' => 'Select a stop to focus the map',
            'stops_heading' => 'Day Checkpoints',
            'no_stops' => 'No specific waypoints listed for this day yet.',
            'no_coords' => 'Map preview is unavailable because no coordinates were found for this route.',
            'map_loading' => 'Loading interactive map...',
            'map_error' => 'Map tiles could not be loaded. Check your internet connection; the rundown stays readable.',
            'zoom_reset' => 'Reset View',
            'airline' => 'Airline',
            'style_street' => 'Map',
            'style_satellite' => 'Satellite',
        ],
        'ar' => [
            'eyebrow' => 'خريطة المسار التفاعلية والبرنامج اليومي',
            'title' => 'مسار الرحلة والمناسك',
            'subtitle' => 'استكشف مسارات الطيران والتنقلات والفنادق ونقاط الميقات يوماً بيوم.',
            'all_routes' => 'كامل المسار',
            'day' => 'اليوم',
            'days_unit' => 'أيام',
            'stops_unit' => 'محطات',
            'legend_flight' => 'مسار طيران',
            'legend_ground' => 'تنقل بري',
            'legend_miqat' => 'ميقات / إحرام',
            'worship_guide' => 'إرشادات المناسك',
            'miqat_badge' => 'ميقات / إحرام',
            'hotel' => 'الفندق',
            'meals' => 'الوجبات',
            'prev_day' => 'اليوم السابق',
            'next_day' => 'اليوم التالي',
            'click_hint' => 'اضغط على أي محطة للتركيز على الخريطة',
            'stops_heading' => 'محطات اليوم',
            'no_stops' => 'لا توجد محطات محددة لهذا اليوم بعد.',
            'no_coords' => 'معاينة الخريطة غير متاحة لعدم توفر إحداثيات لهذا المسار.',
            'map_loading' => 'جارٍ تحميل الخريطة التفاعلية...',
            'map_error' => 'تعذر تحميل طبقة الخريطة. تأكد من الاتصال بالإنترنت؛ الجدول اليومي متاح للقراءة.',
            'zoom_reset' => 'إعادة الضبط',
            'airline' => 'الطيران',
            'style_street' => 'خريطة',
            'style_satellite' => 'قمر صناعي',
        ],
        default => [
            'eyebrow' => 'Peta Rute Interaktif & Rundown Harian',
            'title' => 'Alur Perjalanan & Ibadah',
            'subtitle' => 'Telusuri rute penerbangan, perpindahan antar kota, lokasi hotel, hingga titik Miqat per hari.',
            'all_routes' => 'Semua Rute',
            'day' => 'Hari',
            'days_unit' => 'Hari',
            'stops_unit' => 'Titik',
            'legend_flight' => 'Rute Penerbangan',
            'legend_ground' => 'Transfer Darat',
            'legend_miqat' => 'Miqat / Ihram',
            'worship_guide' => 'Panduan Ibadah',
            'miqat_badge' => 'Miqat / Ihram',
            'hotel' => 'Hotel',
            'meals' => 'Konsumsi',
            'prev_day' => 'Hari Sebelumnya',
            'next_day' => 'Hari Berikutnya',
            'click_hint' => 'Klik titik untuk mengarahkan peta',
            'stops_heading' => 'Titik Perjalanan Hari Ini',
            'no_stops' => 'Belum ada titik koordinat khusus pada hari ini.',
            'no_coords' => 'Pratinjau peta belum tampil karena data koordinat rute belum tersedia.',
            'map_loading' => 'Memuat peta interaktif...',
            'map_error' => 'Tile peta gagal dimuat. Periksa koneksi internet Anda; seluruh rundown tetap bisa dibaca.',
            'zoom_reset' => 'Reset Peta',
            'airline' => 'Maskapai',
            'style_street' => 'Peta',
            'style_satellite' => 'Satelit',
        ],
    };

    $sortedItineraries = \Illuminate\Support\Collection::wrap($itineraries)
        ->sortBy(fn($item) => (int) ($item->day_number ?? 0))
        ->values();

    $daysPayload = [];
    $allAirports = [];
    $totalStops = 0;
    $coordStopsCount = 0;

    foreach ($sortedItineraries as $dayIndex => $item) {
        $dayTranslations = $decodeArray($item->translations ?? null);
        $dayLocalized = [];
        if (isset($dayTranslations[$locale]) || isset($dayTranslations['id']) || isset($dayTranslations['en']) || isset($dayTranslations['ar'])) {
            $dayLocalized = $decodeArray($dayTranslations[$locale] ?? $dayTranslations['id'] ?? $dayTranslations['en'] ?? $dayTranslations['ar'] ?? []);
        }

        $dayNumber = (int) ($item->day_number ?? ($dayIndex + 1));
        $dayCity = $pickText($item->city ?? ($dayLocalized['city'] ?? ''));
        $dayTitle = $pickText($dayLocalized['title'] ?? ($item->title ?? ($dayTranslations['title'] ?? '')));
        $dayBody = $pickText($dayLocalized['body'] ?? ($dayLocalized['description'] ?? ($dayLocalized['summary'] ?? ($item->body ?? ($item->description ?? '')))));
        $dayHotel = $pickText($dayLocalized['hotel'] ?? ($item->hotel ?? ($item->hotel_name ?? '')));
        $dayMeals = $pickText($dayLocalized['meals'] ?? ($item->meals ?? ''));

        $worshipGuides = array_merge(
            $pickGuides($dayLocalized['worship_guide'] ?? null),
            $pickGuides($dayLocalized['spiritual_guide'] ?? null),
            $pickGuides($dayLocalized['ibadah_guide'] ?? null),
            $pickGuides($dayLocalized['worship_note'] ?? null),
            $pickGuides($dayLocalized['guidance'] ?? null),
            $pickGuides($dayLocalized['ihram_note'] ?? null),
            $pickGuides($dayLocalized['miqat_note'] ?? null),
            $pickGuides($dayLocalized['prayer_note'] ?? null),
            $pickGuides($item->worship_guide ?? null),
            $pickGuides($item->spiritual_guide ?? null),
            $pickGuides($item->ibadah_guide ?? null),
            $pickGuides($item->guidance ?? null),
            $pickGuides($item->miqat_note ?? null),
            $pickGuides($item->ihram_note ?? null),
        );

        $rawStops = \Illuminate\Support\Collection::wrap($item->stops ?? [])
            ->sortBy(fn($stop) => (int) ($stop->sort_order ?? $stop->sequence ?? $stop->order ?? $stop->position ?? $stop->id ?? 0))
            ->values();

        $stopsPayload = [];
        $hasMiqat = false;
        $hasAirport = false;

        foreach ($rawStops as $stopIndex => $stop) {
            $stopTranslations = $decodeArray($stop->translations ?? null);
            $stopLocalized = [];
            if (isset($stopTranslations[$locale]) || isset($stopTranslations['id']) || isset($stopTranslations['en']) || isset($stopTranslations['ar'])) {
                $stopLocalized = $decodeArray($stopTranslations[$locale] ?? $stopTranslations['id'] ?? $stopTranslations['en'] ?? $stopTranslations['ar'] ?? []);
            }

            $airportCode = strtoupper(trim((string) ($stop->airport_code ?? $stop->iata_code ?? $stopLocalized['airport_code'] ?? '')));
            if ($airportCode !== '') {
                $hasAirport = true;
                if (!in_array($airportCode, $allAirports, true)) {
                    $allAirports[] = $airportCode;
                }
            }

            $stopCity = $pickText($stop->city ?? $stop->city_name ?? ($stopLocalized['city'] ?? $dayCity));
            $stopTitle = $pickText(
                $stopLocalized['title']
                ?? $stopLocalized['name']
                ?? $stopLocalized['label']
                ?? $stop->title
                ?? $stop->name
                ?? $stop->label
                ?? ($airportCode !== '' ? $airportCode : $stopCity)
            );
            $stopDesc = $pickText(
                $stopLocalized['description']
                ?? $stopLocalized['body']
                ?? $stopLocalized['summary']
                ?? $stop->description
                ?? $stop->body
                ?? $stop->summary
                ?? ''
            );
            $stopTime = $pickText(
                $stop->time_label
                ?? $stop->scheduled_time
                ?? $stop->start_time
                ?? $stop->time
                ?? ($stopLocalized['time'] ?? '')
            );
            $stopType = strtolower(trim((string) ($stop->stop_type ?? $stop->type ?? $stop->category ?? $stop->kind ?? ($airportCode !== '' ? 'airport' : 'stop'))));
            $transport = strtolower(trim((string) ($stop->transport_mode ?? $stop->transport ?? $stop->mode ?? '')));

            $latRaw = $stop->latitude ?? $stop->lat ?? null;
            $lngRaw = $stop->longitude ?? $stop->lng ?? $stop->lon ?? null;
            $lat = is_numeric($latRaw) ? (float) $latRaw : null;
            $lng = is_numeric($lngRaw) ? (float) $lngRaw : null;
            $hasCoords = $lat !== null && $lng !== null && abs($lat) <= 90 && abs($lng) <= 180 && !($lat == 0.0 && $lng == 0.0);

            if ($hasCoords) {
                $coordStopsCount++;
            }

            $stopGuides = array_merge(
                $pickGuides($stopLocalized['worship_guide'] ?? null),
                $pickGuides($stopLocalized['worship_note'] ?? null),
                $pickGuides($stopLocalized['spiritual_note'] ?? null),
                $pickGuides($stopLocalized['guidance'] ?? null),
                $pickGuides($stopLocalized['miqat_note'] ?? null),
                $pickGuides($stopLocalized['ihram_note'] ?? null),
                $pickGuides($stopLocalized['prayer'] ?? null),
                $pickGuides($stopLocalized['doa'] ?? null),
                $pickGuides($stopLocalized['notes'] ?? null),
                $pickGuides($stop->worship_guide ?? null),
                $pickGuides($stop->worship_note ?? null),
                $pickGuides($stop->spiritual_note ?? null),
                $pickGuides($stop->guidance ?? null),
                $pickGuides($stop->miqat_note ?? null),
                $pickGuides($stop->ihram_note ?? null),
                $pickGuides($stop->ritual_note ?? null),
                $pickGuides($stop->notes ?? null),
            );

            $haystack = strtolower($stopType . ' ' . $stopTitle . ' ' . $stopCity . ' ' . $stopDesc);
            $isMiqat = (bool) ($stop->is_miqat ?? $stop->is_ihram ?? false)
                || str_contains($haystack, 'miqat')
                || str_contains($haystack, 'bir ali')
                || str_contains($haystack, 'dzul hulaifah')
                || str_contains($haystack, 'dhul hulaifah')
                || str_contains($haystack, 'yalamlam')
                || str_contains($haystack, 'qarnul')
                || str_contains($haystack, 'juhfah')
                || str_contains($haystack, 'ihram');

            if ($isMiqat) {
                $hasMiqat = true;
            }

            foreach ($stopGuides as $g) {
                if (!in_array($g, $worshipGuides, true)) {
                    $worshipGuides[] = $g;
                }
            }

            $totalStops++;

            $stopsPayload[] = [
                'key' => 'd' . $dayNumber . '-s' . ($stop->id ?? $stopIndex),
                'order' => $stopIndex + 1,
                'day_number' => $dayNumber,
                'title' => $stopTitle !== '' ? $stopTitle : ($ui['day'] . ' ' . $dayNumber),
                'city' => $stopCity,
                'description' => $stopDesc,
                'time' => $stopTime,
                'airport_code' => $airportCode !== '' ? $airportCode : null,
                'stop_type' => $stopType,
                'transport' => $transport,
                'is_miqat' => $isMiqat,
                'lat' => $hasCoords ? $lat : null,
                'lng' => $hasCoords ? $lng : null,
                'has_coords' => $hasCoords,
                'worship_notes' => array_values(array_unique($stopGuides)),
            ];
        }

        if (str_contains(strtolower($dayTitle . ' ' . $dayBody), 'miqat') || str_contains(strtolower($dayTitle . ' ' . $dayBody), 'bir ali')) {
            $hasMiqat = true;
        }

        $daysPayload[] = [
            'day_number' => $dayNumber,
            'city' => $dayCity,
            'title' => $dayTitle !== '' ? $dayTitle : ($ui['day'] . ' ' . $dayNumber),
            'body' => $dayBody,
            'hotel' => $dayHotel,
            'meals' => $dayMeals,
            'has_miqat' => $hasMiqat,
            'has_airport' => $hasAirport,
            'worship_guides' => array_values(array_unique($worshipGuides)),
            'stops' => $stopsPayload,
        ];
    }

    $uid = 'route-exp-' . substr(md5($packageName . '-' . $locale . '-' . count($daysPayload)), 0, 10);
    $payloadJson = json_encode([
        'days' => $daysPayload,
        'airports' => $allAirports,
        'hasCoords' => $coordStopsCount > 0,
        'ui' => $ui,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
@endphp

@if (!empty($daysPayload))
    <div>
        @once
            <style>
                [x-cloak] {
                    display: none !important;
                }

                .rihlah-route-map {
                    position: relative;
                    z-index: 1;
                }

                .rihlah-route-map .leaflet-pane img {
                    max-width: none !important;
                    max-height: none !important;
                }

                .rihlah-route-map .leaflet-container {
                    background: #dce7ef;
                    font-family: inherit;
                }

                .rihlah-route-map.is-dark-street .leaflet-tile-pane {
                    filter: brightness(0.84) contrast(1.06) saturate(0.88);
                }

                .rihlah-route-map.is-dark-street .leaflet-container {
                    background: #1b222c;
                }

                .rihlah-route-map.is-satellite .leaflet-container {
                    background: #0d1620;
                }

                .rihlah-route-map .leaflet-control-zoom {
                    border: 1px solid rgba(16, 25, 37, 0.16) !important;
                    border-radius: 10px !important;
                    overflow: hidden;
                    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18) !important;
                    margin-top: 12px !important;
                    margin-right: 12px !important;
                }

                .rihlah-route-map .leaflet-control-zoom a {
                    background: rgba(255, 255, 255, 0.94);
                    color: #101925;
                    border-color: rgba(16, 25, 37, 0.12);
                    font-weight: 600;
                }

                .rihlah-route-map .leaflet-control-zoom a:hover {
                    background: #101925;
                    color: #e0c38c;
                }

                .rihlah-route-map .leaflet-control-attribution {
                    background: rgba(255, 255, 255, 0.82);
                    color: rgba(16, 25, 37, 0.72);
                    font-size: 9px;
                    backdrop-filter: blur(4px);
                }

                .rihlah-route-map .leaflet-control-attribution a {
                    color: #0f3a60;
                }

                .rihlah-route-map.is-satellite .leaflet-control-attribution {
                    background: rgba(16, 20, 26, 0.72);
                    color: rgba(255, 255, 255, 0.78);
                }

                .rihlah-route-map.is-satellite .leaflet-control-attribution a {
                    color: #e0c38c;
                }

                .rihlah-flight-arc {
                    animation: rihlahFlightDash 1.4s linear infinite;
                }

                @media (prefers-reduced-motion: reduce) {
                    .rihlah-flight-arc {
                        animation: none;
                    }
                }

                @keyframes rihlahFlightDash {
                    to {
                        stroke-dashoffset: -28;
                    }
                }

                .rihlah-marker-wrap {
                    background: transparent;
                    border: 0;
                }

                .rihlah-pin-airport {
                    transform: translate(-50%, -50%);
                    display: inline-flex;
                    align-items: center;
                    gap: 4px;
                    padding: 3px 9px;
                    border-radius: 9999px;
                    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                    font-size: 10px;
                    font-weight: 700;
                    letter-spacing: 0.08em;
                    background: #101925;
                    color: #e0c38c;
                    border: 1.5px solid #e0c38c;
                    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35);
                    white-space: nowrap;
                }

                .rihlah-pin-dot {
                    width: 26px;
                    height: 26px;
                    border-radius: 9999px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
                    font-size: 11px;
                    font-weight: 700;
                    background: #101925;
                    color: #ffffff;
                    border: 2px solid #e0c38c;
                    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.32);
                }

                .rihlah-pin-miqat {
                    width: 30px;
                    height: 30px;
                    border-radius: 9999px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    background: #e0c38c;
                    color: #101318;
                    border: 2.5px solid #101925;
                    box-shadow: 0 0 0 4px rgba(224, 195, 140, 0.42), 0 6px 18px rgba(0, 0, 0, 0.32);
                }

                .rihlah-pin-dim {
                    opacity: 0.38;
                    transform: scale(0.86);
                }

                .rihlah-route-map .leaflet-popup-content-wrapper {
                    background: #11161d;
                    color: #f4f1ea;
                    border: 1px solid rgba(224, 195, 140, 0.35);
                    border-radius: 12px;
                    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.45);
                }

                .rihlah-route-map .leaflet-popup-tip {
                    background: #11161d;
                }

                .rihlah-scroll-thin::-webkit-scrollbar {
                    height: 4px;
                    width: 5px;
                }

                .rihlah-scroll-thin::-webkit-scrollbar-thumb {
                    background: rgba(148, 163, 184, 0.4);
                    border-radius: 9999px;
                }

                .rihlah-miqat-pill {
                    background: rgba(224, 195, 140, 0.22);
                    color: #8c6a2b;
                }

                html.dark .rihlah-miqat-pill,
                [data-theme="dark"] .rihlah-miqat-pill {
                    color: #e0c38c;
                }

                .rihlah-map-box {
                    height: 360px;
                }

                @media (min-width: 640px) {
                    .rihlah-map-box {
                        height: 460px;
                    }
                }

                @media (min-width: 1024px) {
                    .rihlah-map-box {
                        height: 540px;
                    }
                }
            </style>

            <script>
                window.rihlahLoadLeaflet = window.rihlahLoadLeaflet || function () {
                    if (window.L) {
                        return Promise.resolve(window.L);
                    }
                    if (window.__rihlahLeafletPromise) {
                        return window.__rihlahLeafletPromise;
                    }

                    window.__rihlahLeafletPromise = new Promise((resolve, reject) => {
                        if (!document.getElementById('rihlah-leaflet-css')) {
                            const css = document.createElement('link');
                            css.id = 'rihlah-leaflet-css';
                            css.rel = 'stylesheet';
                            css.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                            css.crossOrigin = '';
                            document.head.appendChild(css);
                        }

                        const existingScript = document.getElementById('rihlah-leaflet-js');
                        if (existingScript) {
                            existingScript.addEventListener('load', () => resolve(window.L));
                            existingScript.addEventListener('error', reject);
                            return;
                        }

                        const script = document.createElement('script');
                        script.id = 'rihlah-leaflet-js';
                        script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                        script.crossOrigin = '';
                        script.onload = () => resolve(window.L);
                        script.onerror = (err) => {
                            window.__rihlahLeafletPromise = null;
                            reject(err);
                        };
                        document.head.appendChild(script);
                    });

                    return window.__rihlahLeafletPromise;
                };

                window.rihlahRouteExplorer = window.rihlahRouteExplorer || function (dataElId) {
                    const esc = (str) => String(str ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');

                    const detectDark = () => {
                        const html = document.documentElement;
                        const themeAttr = (html.getAttribute('data-theme') || html.getAttribute('data-mode') || '').toLowerCase();
                        if (html.classList.contains('dark') || themeAttr === 'dark') {
                            return true;
                        }
                        if (html.classList.contains('light') || themeAttr === 'light') {
                            return false;
                        }
                        return Boolean(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    };

                    const haversineKm = (a, b) => {
                        const toRad = (deg) => (deg * Math.PI) / 180;
                        const R = 6371;
                        const dLat = toRad(b[0] - a[0]);
                        const dLng = toRad(b[1] - a[1]);
                        const s = Math.sin(dLat / 2) ** 2 +
                            Math.cos(toRad(a[0])) * Math.cos(toRad(b[0])) * Math.sin(dLng / 2) ** 2;
                        return R * 2 * Math.atan2(Math.sqrt(s), Math.sqrt(1 - s));
                    };

                    const buildArcPoints = (from, to, segments = 36) => {
                        const lat1 = from[0];
                        const lng1 = from[1];
                        const lat2 = to[0];
                        const lng2 = to[1];
                        const dLat = lat2 - lat1;
                        const dLng = lng2 - lng1;
                        const dist = Math.hypot(dLat, dLng);
                        if (dist < 0.01) {
                            return [from, to];
                        }

                        const curvature = Math.min(0.24, Math.max(0.11, dist * 0.012));
                        const midLat = (lat1 + lat2) / 2;
                        const midLng = (lng1 + lng2) / 2;
                        const sign = dLng >= 0 ? 1 : -1;
                        const ctrlLat = midLat + (-dLng * curvature * sign);
                        const ctrlLng = midLng + (dLat * curvature * sign);

                        const pts = [];
                        for (let i = 0; i <= segments; i++) {
                            const t = i / segments;
                            const inv = 1 - t;
                            pts.push([
                                inv * inv * lat1 + 2 * inv * t * ctrlLat + t * t * lat2,
                                inv * inv * lng1 + 2 * inv * t * ctrlLng + t * t * lng2,
                            ]);
                        }
                        return pts;
                    };

                    return {
                        days: [],
                        airports: [],
                        ui: {},
                        hasCoords: false,
                        selectedDay: 'all',
                        activeStopKey: null,
                        worshipOpen: false,
                        mapLoading: true,
                        mapError: false,
                        isDark: false,
                        mapStyle: 'street',
                        map: null,
                        tileLayer: null,
                        lineLayer: null,
                        markerLayer: null,
                        markersByKey: {},
                        themeObserver: null,
                        resizeObserver: null,
                        _lastDetailMode: null,

                        init() {
                            const dataEl = document.getElementById(dataElId);
                            if (dataEl) {
                                try {
                                    const parsed = JSON.parse(dataEl.textContent || '{}');
                                    this.days = Array.isArray(parsed.days) ? parsed.days : [];
                                    this.airports = Array.isArray(parsed.airports) ? parsed.airports : [];
                                    this.hasCoords = Boolean(parsed.hasCoords);
                                    this.ui = parsed.ui || {};
                                } catch (e) {
                                    this.days = [];
                                }
                            }

                            this.isDark = detectDark();

                            if (!this.hasCoords) {
                                this.mapLoading = false;
                                return;
                            }

                            this.$nextTick(() => this.bootMap());
                        },

                        get currentDay() {
                            if (this.selectedDay === 'all') {
                                return null;
                            }
                            return this.days.find((d) => Number(d.day_number) === Number(this.selectedDay)) || null;
                        },

                        get currentDayIndex() {
                            if (this.selectedDay === 'all') {
                                return -1;
                            }
                            return this.days.findIndex((d) => Number(d.day_number) === Number(this.selectedDay));
                        },

                        get activeLabel() {
                            if (this.currentDay) {
                                const cityPart = this.currentDay.city ? ` · ${this.currentDay.city}` : '';
                                return `${this.ui.day || 'Day'} ${this.currentDay.day_number}${cityPart}`;
                            }
                            return this.airports.length ? this.airports.join(' → ') : (this.ui.all_routes || 'All Route');
                        },

                        setMapStyle(style) {
                            if (this.mapStyle === style) {
                                return;
                            }
                            this.mapStyle = style;
                            this.applyTiles();
                        },

                        async bootMap() {
                            const el = this.$refs.mapCanvas;
                            if (!el) {
                                this.mapLoading = false;
                                return;
                            }

                            try {
                                await window.rihlahLoadLeaflet();
                                if (this.map) {
                                    this.map.remove();
                                }

                                this.map = window.L.map(el, {
                                    zoomControl: false,
                                    scrollWheelZoom: false,
                                    worldCopyJump: true,
                                }).setView([18.5, 62.0], 4);

                                window.L.control.zoom({ position: 'topright' }).addTo(this.map);

                                this.applyTiles();
                                this.lineLayer = window.L.layerGroup().addTo(this.map);
                                this.markerLayer = window.L.layerGroup().addTo(this.map);

                                this.map.on('zoomend', () => {
                                    if (this.selectedDay !== 'all') {
                                        return;
                                    }
                                    const showDetail = this.map.getZoom() >= 8;
                                    if (showDetail !== this._lastDetailMode) {
                                        this.renderMap(false);
                                    }
                                });

                                this.mapLoading = false;
                                this.renderMap(true);

                                this.themeObserver = new MutationObserver(() => {
                                    const nextDark = detectDark();
                                    if (nextDark !== this.isDark) {
                                        this.isDark = nextDark;
                                    }
                                });
                                this.themeObserver.observe(document.documentElement, {
                                    attributes: true,
                                    attributeFilter: ['class', 'data-theme', 'data-mode'],
                                });

                                if (window.ResizeObserver) {
                                    this.resizeObserver = new ResizeObserver(() => {
                                        if (this.map) {
                                            this.map.invalidateSize({ animate: false });
                                        }
                                    });
                                    this.resizeObserver.observe(el);
                                }

                                setTimeout(() => {
                                    if (this.map) {
                                        this.map.invalidateSize({ animate: false });
                                        this.fitCurrentBounds(false);
                                    }
                                }, 180);
                            } catch (err) {
                                this.mapLoading = false;
                                this.mapError = true;
                            }
                        },

                        applyTiles() {
                            if (!this.map || !window.L) {
                                return;
                            }
                            if (this.tileLayer) {
                                this.map.removeLayer(this.tileLayer);
                            }

                            if (this.mapStyle === 'satellite') {
                                this.tileLayer = window.L.tileLayer(
                                    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                                    {
                                        attribution: 'Tiles &copy; Esri',
                                        maxZoom: 19,
                                    }
                                ).addTo(this.map);
                            } else {
                                this.tileLayer = window.L.tileLayer(
                                    'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                                    {
                                        attribution: '&copy; OpenStreetMap contributors',
                                        maxZoom: 19,
                                    }
                                ).addTo(this.map);
                            }
                        },

                        collectAllStops() {
                            const list = [];
                            this.days.forEach((day) => {
                                (day.stops || []).forEach((stop) => {
                                    if (stop.has_coords && typeof stop.lat === 'number' && typeof stop.lng === 'number') {
                                        list.push(stop);
                                    }
                                });
                            });
                            return list;
                        },

                        renderMap(shouldFit = true) {
                            if (!this.map || !window.L || !this.lineLayer || !this.markerLayer) {
                                return;
                            }

                            this.lineLayer.clearLayers();
                            this.markerLayer.clearLayers();
                            this.markersByKey = {};

                            const allStops = this.collectAllStops();
                            if (!allStops.length) {
                                return;
                            }

                            const isAll = this.selectedDay === 'all';
                            const focusDayNum = isAll ? null : Number(this.selectedDay);
                            const showDetailPins = !isAll || this.map.getZoom() >= 8;
                            this._lastDetailMode = showDetailPins;

                            for (let i = 1; i < allStops.length; i++) {
                                const prev = allStops[i - 1];
                                const curr = allStops[i];
                                const p1 = [prev.lat, prev.lng];
                                const p2 = [curr.lat, curr.lng];
                                const distKm = haversineKm(p1, p2);
                                if (distKm < 0.25) {
                                    continue;
                                }

                                const isFlight = curr.transport === 'plane' ||
                                    curr.transport === 'flight' ||
                                    (Boolean(prev.airport_code) && Boolean(curr.airport_code)) ||
                                    distKm > 400;

                                const isHighlighted = isAll ||
                                    Number(curr.day_number) === focusDayNum ||
                                    Number(prev.day_number) === focusDayNum;

                                if (isFlight) {
                                    const arc = buildArcPoints(p1, p2, 36);
                                    window.L.polyline(arc, {
                                        color: '#101925',
                                        weight: isHighlighted ? 4.6 : 2,
                                        opacity: isHighlighted ? 0.52 : 0.12,
                                        lineCap: 'round',
                                        interactive: false,
                                    }).addTo(this.lineLayer);

                                    window.L.polyline(arc, {
                                        color: '#e0c38c',
                                        weight: isHighlighted ? 2.4 : 1.2,
                                        opacity: isHighlighted ? 0.98 : 0.28,
                                        dashArray: '7 7',
                                        lineCap: 'round',
                                        className: isHighlighted ? 'rihlah-flight-arc' : '',
                                        interactive: false,
                                    }).addTo(this.lineLayer);
                                } else {
                                    const isRail = curr.transport === 'train';
                                    const isWalk = curr.transport === 'walk';

                                    window.L.polyline([p1, p2], {
                                        color: '#101925',
                                        weight: isHighlighted ? (isWalk ? 4 : 5.2) : 2,
                                        opacity: isHighlighted ? 0.72 : 0.16,
                                        lineCap: 'round',
                                        interactive: false,
                                    }).addTo(this.lineLayer);

                                    window.L.polyline([p1, p2], {
                                        color: '#e0c38c',
                                        weight: isHighlighted ? (isWalk ? 2 : 2.6) : 1.2,
                                        opacity: isHighlighted ? 0.95 : 0.24,
                                        dashArray: isRail ? '8 5' : (isWalk ? '2 5' : null),
                                        lineCap: 'round',
                                        interactive: false,
                                    }).addTo(this.lineLayer);
                                }
                            }

                            const seenAirports = new Set();

                            allStops.forEach((stop) => {
                                const isActiveDay = isAll || Number(stop.day_number) === focusDayNum;
                                const dimClass = isActiveDay ? '' : ' rihlah-pin-dim';

                                if (stop.airport_code) {
                                    if (isAll && seenAirports.has(stop.airport_code)) {
                                        return;
                                    }
                                    seenAirports.add(stop.airport_code);
                                } else if (!showDetailPins) {
                                    return;
                                }

                                let icon;
                                if (stop.airport_code) {
                                    icon = window.L.divIcon({
                                        className: 'rihlah-marker-wrap',
                                        html: `<div class="rihlah-pin-airport${dimClass}"><span>&#9992;</span><span>${esc(stop.airport_code)}</span></div>`,
                                        iconSize: null,
                                    });
                                } else if (stop.is_miqat) {
                                    icon = window.L.divIcon({
                                        className: 'rihlah-marker-wrap',
                                        html: `<div class="rihlah-pin-miqat${dimClass}" title="${esc(stop.title)}"><svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l2.4 7.4H22l-6.1 4.4 2.3 7.2L12 16.6 5.8 21l2.3-7.2L2 9.4h7.6L12 2z"/></svg></div>`,
                                        iconSize: [30, 30],
                                        iconAnchor: [15, 15],
                                    });
                                } else {
                                    icon = window.L.divIcon({
                                        className: 'rihlah-marker-wrap',
                                        html: `<div class="rihlah-pin-dot${dimClass}">${esc(stop.order)}</div>`,
                                        iconSize: [26, 26],
                                        iconAnchor: [13, 13],
                                    });
                                }

                                const popupParts = [
                                    `<div style="min-width:190px;max-width:260px;line-height:1.45;">`,
                                    `<div style="font-family:ui-monospace,monospace;font-size:10px;text-transform:uppercase;letter-spacing:0.12em;color:#e0c38c;">${esc(this.ui.day || 'Day')} ${esc(stop.day_number)}${stop.time ? ' &middot; ' + esc(stop.time) : ''}</div>`,
                                    `<div style="margin-top:3px;font-weight:600;font-size:13px;">${esc(stop.title)}</div>`,
                                ];
                                if (stop.city) {
                                    popupParts.push(`<div style="font-size:11px;opacity:0.75;">${esc(stop.city)}</div>`);
                                }
                                if (stop.description) {
                                    popupParts.push(`<div style="margin-top:6px;font-size:11px;opacity:0.9;">${esc(stop.description)}</div>`);
                                }
                                if (stop.is_miqat) {
                                    popupParts.push(`<div style="margin-top:6px;display:inline-block;padding:2px 7px;border-radius:9999px;background:rgba(224,195,140,0.22);color:#e0c38c;font-size:10px;font-weight:600;">${esc(this.ui.miqat_badge || 'Miqat')}</div>`);
                                }
                                popupParts.push(`</div>`);

                                const marker = window.L.marker([stop.lat, stop.lng], {
                                    icon,
                                    zIndexOffset: isActiveDay ? (stop.is_miqat ? 600 : (stop.airport_code ? 400 : 200)) : 0,
                                }).bindPopup(popupParts.join(''));

                                marker.on('click', () => {
                                    this.activeStopKey = stop.key;
                                });

                                marker.addTo(this.markerLayer);
                                this.markersByKey[stop.key] = marker;
                            });

                            if (shouldFit) {
                                this.fitCurrentBounds(true);
                            }
                        },

                        fitCurrentBounds(animate = true) {
                            if (!this.map || !window.L) {
                                return;
                            }
                            const allStops = this.collectAllStops();
                            const targets = this.selectedDay === 'all'
                                ? allStops
                                : allStops.filter((s) => Number(s.day_number) === Number(this.selectedDay));

                            const pts = (targets.length ? targets : allStops).map((s) => [s.lat, s.lng]);
                            if (!pts.length) {
                                return;
                            }

                            if (pts.length === 1) {
                                this.map.setView(pts[0], 13, { animate });
                                return;
                            }

                            const bounds = window.L.latLngBounds(pts);
                            this.map.fitBounds(bounds, {
                                padding: [52, 52],
                                maxZoom: this.selectedDay === 'all' ? 6 : 13,
                                animate,
                            });
                        },

                        selectDay(dayNum) {
                            this.selectedDay = dayNum;
                            this.activeStopKey = null;
                            const dayObj = this.currentDay;
                            this.worshipOpen = Boolean(dayObj && dayObj.has_miqat && dayObj.worship_guides.length);
                            this.renderMap(true);
                        },

                        stepDay(delta) {
                            if (!this.days.length) {
                                return;
                            }
                            if (this.selectedDay === 'all') {
                                this.selectDay(delta > 0 ? this.days[0].day_number : this.days[this.days.length - 1].day_number);
                                return;
                            }
                            const nextIdx = this.currentDayIndex + delta;
                            if (nextIdx >= 0 && nextIdx < this.days.length) {
                                this.selectDay(this.days[nextIdx].day_number);
                            }
                        },

                        focusStop(stop) {
                            if (!stop) {
                                return;
                            }
                            this.activeStopKey = stop.key;
                            if (!this.map || !stop.has_coords) {
                                return;
                            }
                            const zoom = stop.airport_code ? 9 : 14;
                            this.map.flyTo([stop.lat, stop.lng], zoom, {
                                duration: 0.65,
                            });
                            const marker = this.markersByKey[stop.key];
                            if (marker) {
                                setTimeout(() => marker.openPopup(), 280);
                            }
                        },

                        destroy() {
                            if (this.themeObserver) {
                                this.themeObserver.disconnect();
                                this.themeObserver = null;
                            }
                            if (this.resizeObserver) {
                                this.resizeObserver.disconnect();
                                this.resizeObserver = null;
                            }
                            if (this.map) {
                                this.map.remove();
                                this.map = null;
                            }
                        },
                    };
                };
            </script>
        @endonce

        <script type="application/json" id="{{ $uid }}-data">{!! $payloadJson !!}</script>

        <section
            wire:ignore
            x-data="window.rihlahRouteExplorer('{{ $uid }}-data')"
            class="border-t border-hairline bg-canvas py-14 sm:py-20"
        >
            <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
                {{-- HEADER --}}
                <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                    <div class="max-w-2xl space-y-2.5 text-start">
                        <p class="text-[11px] font-medium uppercase tracking-[0.22em] text-warm rtl:tracking-normal">
                            {{ $ui['eyebrow'] }}
                        </p>
                        <h2 class="font-display text-4xl font-normal text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                            {{ $ui['title'] }}
                        </h2>
                        <p class="text-sm leading-relaxed text-ink-muted sm:text-[15px]">
                            {{ $ui['subtitle'] }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                        <span class="rounded-full border border-hairline bg-surface px-3 py-1.5 font-mono" dir="ltr">
                            {{ count($daysPayload) }} {{ $ui['days_unit'] }}
                        </span>
                        @if ($totalStops > 0)
                            <span class="rounded-full border border-hairline bg-surface px-3 py-1.5 font-mono" dir="ltr">
                                {{ $totalStops }} {{ $ui['stops_unit'] }}
                            </span>
                        @endif
                        @if ($airline)
                            <span class="rounded-full border border-hairline bg-surface px-3 py-1.5">
                                <span class="text-ink-soft">{{ $ui['airline'] }}:</span> {{ $airline }}
                            </span>
                        @endif
                        @if (!empty($allAirports))
                            <span class="rounded-full border border-warm/40 px-3 py-1.5 font-mono text-warm" style="background: rgba(224,195,140,0.12);" dir="ltr">
                                {{ implode(' · ', $allAirports) }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- DAY TABS --}}
                <div class="rihlah-scroll-thin mt-8 flex items-center gap-2 overflow-x-auto pb-2">
                    <button
                        type="button"
                        @click="selectDay('all')"
                        :class="selectedDay === 'all' ? 'border-primary bg-primary text-primary-ink' : 'border-hairline bg-surface text-ink-muted hover:border-hairline-strong hover:text-ink'"
                        class="shrink-0 rounded-full border px-4 py-2 text-xs font-medium transition-colors"
                    >
                        {{ $ui['all_routes'] }}
                    </button>

                    <template x-for="day in days" :key="day.day_number">
                        <button
                            type="button"
                            @click="selectDay(day.day_number)"
                            :class="Number(selectedDay) === Number(day.day_number) ? 'border-primary bg-primary text-primary-ink' : 'border-hairline bg-surface text-ink-muted hover:border-hairline-strong hover:text-ink'"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-3.5 py-2 text-xs font-medium transition-colors"
                        >
                            <span class="font-mono" x-text="`{{ $ui['day'] }} ${day.day_number}`"></span>
                            <span
                                x-show="day.has_miqat"
                                class="size-1.5 rounded-full"
                                style="background:#e0c38c;"
                                title="{{ $ui['miqat_badge'] }}"
                            ></span>
                        </button>
                    </template>
                </div>

                {{-- SPLIT PANE: MAP + RUNDOWN --}}
                <div class="mt-6 grid items-start gap-6 lg:grid-cols-12 lg:gap-8">
                    {{-- MAP PANE --}}
                    <div class="lg:sticky lg:top-24 lg:col-span-7">
                        <div class="overflow-hidden rounded-2xl border border-hairline bg-surface shadow-sm">
                            <div
                                class="rihlah-route-map rihlah-map-box relative w-full"
                                :class="{
                                    'is-satellite': mapStyle === 'satellite',
                                    'is-dark-street': mapStyle === 'street' && isDark
                                }"
                            >
                                <div
                                    x-ref="mapCanvas"
                                    dir="ltr"
                                    style="width:100%;height:100%;"
                                    x-show="hasCoords && !mapError"
                                ></div>

                                {{-- LOADING OVERLAY --}}
                                <div
                                    x-show="mapLoading"
                                    x-cloak
                                    class="absolute inset-0 z-20 flex items-center justify-center bg-surface/90 text-xs text-ink-muted backdrop-blur-sm"
                                >
                                    {{ $ui['map_loading'] }}
                                </div>

                                {{-- ERROR / NO-COORDS FALLBACK --}}
                                <div
                                    x-show="!hasCoords || mapError"
                                    x-cloak
                                    class="absolute inset-0 z-20 flex flex-col items-center justify-center gap-2 bg-surface px-8 text-center"
                                >
                                    <p class="text-sm font-medium text-ink" x-text="mapError ? ui.map_error : ui.no_coords"></p>
                                </div>

                                {{-- MAP STYLE SWITCHER (TOP-LEFT, TIDAK TABRAKAN DENGAN ZOOM DI KANAN ATAS) --}}
                                <div
                                    x-show="hasCoords && !mapError"
                                    class="absolute top-3 left-3 inline-flex overflow-hidden rounded-lg border border-black/15 bg-white/95 p-0.5 text-[11px] font-medium shadow-md backdrop-blur-md"
                                    style="z-index: 400;"
                                >
                                    <button
                                        type="button"
                                        @click="setMapStyle('street')"
                                        :style="mapStyle === 'street' ? 'background:#101925;color:#e0c38c;' : 'color:#334155;'"
                                        class="rounded-md px-2.5 py-1 transition-colors"
                                    >
                                        {{ $ui['style_street'] }}
                                    </button>
                                    <button
                                        type="button"
                                        @click="setMapStyle('satellite')"
                                        :style="mapStyle === 'satellite' ? 'background:#101925;color:#e0c38c;' : 'color:#334155;'"
                                        class="rounded-md px-2.5 py-1 transition-colors"
                                    >
                                        {{ $ui['style_satellite'] }}
                                    </button>
                                </div>
                            </div>

                            {{-- FOOTER STRIP DI LUAR PETA: STATUS + LEGENDA + RESET --}}
                            <div class="flex flex-col gap-3 border-t border-hairline bg-surface px-4 py-3 text-xs sm:flex-row sm:items-center sm:justify-between">
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-ink-muted">
                                    <span class="rounded bg-canvas px-2 py-0.5 font-mono text-[10px] font-semibold text-ink" dir="ltr" x-text="activeLabel"></span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="inline-block h-0 w-4 border-t-2 border-dashed" style="border-color:#c9a66b;"></span>
                                        <span>{{ $ui['legend_flight'] }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="inline-block h-[3px] w-4 rounded-full" style="background:#c9a66b;outline:1px solid #101925;"></span>
                                        <span>{{ $ui['legend_ground'] }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="inline-block size-2.5 rounded-full" style="background:#e0c38c;border:1.5px solid #101925;"></span>
                                        <span>{{ $ui['legend_miqat'] }}</span>
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    x-show="hasCoords && !mapError"
                                    @click="fitCurrentBounds(true)"
                                    class="shrink-0 self-start rounded-lg border border-hairline-strong bg-canvas px-3 py-1.5 text-[11px] font-medium text-ink transition-colors hover:border-warm hover:text-warm sm:self-auto"
                                >
                                    {{ $ui['zoom_reset'] }}
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- RUNDOWN PANE --}}
                    <div class="text-start lg:col-span-5">
                        {{-- ALL DAYS OVERVIEW --}}
                        <div x-show="selectedDay === 'all'" class="rihlah-scroll-thin space-y-3 lg:max-h-[598px] lg:overflow-y-auto lg:pe-1">
                            <template x-for="day in days" :key="`overview-${day.day_number}`">
                                <button
                                    type="button"
                                    @click="selectDay(day.day_number)"
                                    class="group flex w-full flex-col gap-2 rounded-2xl border border-hairline bg-surface p-5 text-start transition-colors hover:border-warm/60"
                                >
                                    <div class="flex w-full items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-semibold text-warm" x-text="`{{ $ui['day'] }} ${day.day_number}`"></span>
                                            <span x-show="day.city" class="text-[11px] uppercase tracking-wider text-ink-soft" x-text="day.city"></span>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                x-show="day.has_miqat"
                                                class="rihlah-miqat-pill rounded-full px-2 py-0.5 text-[9px] font-semibold uppercase tracking-wider"
                                            >
                                                {{ $ui['miqat_badge'] }}
                                            </span>
                                            <span
                                                x-show="day.stops.length > 0"
                                                class="font-mono text-[10px] text-ink-soft"
                                                x-text="`${day.stops.length} {{ $ui['stops_unit'] }}`"
                                            ></span>
                                        </div>
                                    </div>
                                    <p class="text-sm font-medium text-ink transition-colors group-hover:text-warm" x-text="day.title"></p>
                                    <p x-show="day.body" class="line-clamp-2 text-xs leading-relaxed text-ink-muted" x-text="day.body"></p>
                                </button>
                            </template>
                        </div>

                        {{-- SINGLE DAY DETAIL --}}
                        <div x-show="currentDay" x-cloak class="space-y-4">
                            <template x-if="currentDay">
                                <div class="space-y-4 rounded-2xl border border-hairline bg-surface p-5 sm:p-6">
                                    {{-- DAY NAV --}}
                                    <div class="flex items-center justify-between gap-2 border-b border-hairline pb-4">
                                        <div>
                                            <p class="font-mono text-xs font-semibold text-warm" x-text="`{{ $ui['day'] }} ${currentDay.day_number}${currentDay.city ? ' · ' + currentDay.city : ''}`"></p>
                                            <h3 class="mt-1 text-lg font-medium text-ink" x-text="currentDay.title"></h3>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1.5">
                                            <button
                                                type="button"
                                                @click="stepDay(-1)"
                                                :disabled="currentDayIndex <= 0"
                                                aria-label="{{ $ui['prev_day'] }}"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-hairline bg-canvas text-ink transition-colors hover:border-hairline-strong disabled:cursor-not-allowed disabled:opacity-35"
                                            >
                                                <svg class="size-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                @click="stepDay(1)"
                                                :disabled="currentDayIndex >= days.length - 1"
                                                aria-label="{{ $ui['next_day'] }}"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-hairline bg-canvas text-ink transition-colors hover:border-hairline-strong disabled:cursor-not-allowed disabled:opacity-35"
                                            >
                                                <svg class="size-4 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    <p x-show="currentDay.body" class="text-sm leading-relaxed text-ink-muted" x-text="currentDay.body"></p>

                                    {{-- HOTEL / MEALS --}}
                                    <div x-show="currentDay.hotel || currentDay.meals" class="flex flex-wrap gap-2 text-xs">
                                        <span x-show="currentDay.hotel" class="rounded-lg border border-hairline bg-canvas px-2.5 py-1.5 text-ink-muted">
                                            <strong class="font-medium text-ink">{{ $ui['hotel'] }}:</strong>
                                            <span x-text="currentDay.hotel"></span>
                                        </span>
                                        <span x-show="currentDay.meals" class="rounded-lg border border-hairline bg-canvas px-2.5 py-1.5 text-ink-muted">
                                            <strong class="font-medium text-ink">{{ $ui['meals'] }}:</strong>
                                            <span x-text="currentDay.meals"></span>
                                        </span>
                                    </div>

                                    {{-- WORSHIP GUIDE ACCORDION --}}
                                    <div
                                        x-show="currentDay.worship_guides.length > 0"
                                        class="overflow-hidden rounded-xl border border-warm/40"
                                        style="background: rgba(224,195,140,0.08);"
                                    >
                                        <button
                                            type="button"
                                            @click="worshipOpen = !worshipOpen"
                                            class="flex w-full items-center justify-between gap-2 px-4 py-3 text-start text-xs font-semibold text-warm"
                                        >
                                            <span class="inline-flex items-center gap-2">
                                                <span class="inline-block size-2 rounded-full" style="background:#e0c38c;"></span>
                                                <span>{{ $ui['worship_guide'] }}</span>
                                                <span x-show="currentDay.has_miqat" class="rounded-full px-2 py-0.5 text-[9px] uppercase tracking-wider" style="background:#e0c38c;color:#101318;">
                                                    {{ $ui['miqat_badge'] }}
                                                </span>
                                            </span>
                                            <svg
                                                class="size-4 transition-transform"
                                                :class="{ 'rotate-180': worshipOpen }"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>
                                        <div x-show="worshipOpen" x-collapse class="border-t border-warm/25 px-4 py-3">
                                            <ul class="space-y-2 text-xs leading-relaxed text-ink-muted">
                                                <template x-for="(guide, gIdx) in currentDay.worship_guides" :key="`g-${gIdx}`">
                                                    <li class="flex items-start gap-2">
                                                        <span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-warm"></span>
                                                        <span x-text="guide"></span>
                                                    </li>
                                                </template>
                                            </ul>
                                        </div>
                                    </div>

                                    {{-- STOPS LIST --}}
                                    <div class="space-y-2.5 pt-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-ink-soft">
                                                {{ $ui['stops_heading'] }}
                                            </p>
                                            <p x-show="hasCoords && currentDay.stops.length > 0" class="text-[10px] text-ink-soft">
                                                {{ $ui['click_hint'] }}
                                            </p>
                                        </div>

                                        <p x-show="currentDay.stops.length === 0" class="rounded-xl border border-hairline bg-canvas p-4 text-xs text-ink-soft">
                                            {{ $ui['no_stops'] }}
                                        </p>

                                        <template x-for="stop in currentDay.stops" :key="stop.key">
                                            <button
                                                type="button"
                                                @click="focusStop(stop)"
                                                :class="activeStopKey === stop.key ? 'border-warm bg-canvas ring-1 ring-warm/30' : 'border-hairline bg-canvas/70 hover:border-hairline-strong'"
                                                class="flex w-full items-start gap-3 rounded-xl border p-3.5 text-start transition-all"
                                            >
                                                <span
                                                    :style="stop.is_miqat ? 'background:#e0c38c;color:#101318;' : ''"
                                                    :class="stop.is_miqat ? '' : 'bg-surface text-ink border border-hairline-strong'"
                                                    class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full font-mono text-[10px] font-bold"
                                                    x-text="stop.airport_code ? '✈' : stop.order"
                                                ></span>
                                                <span class="min-w-0 flex-1 space-y-1">
                                                    <span class="flex flex-wrap items-center gap-1.5">
                                                        <span class="text-sm font-medium text-ink" x-text="stop.title"></span>
                                                        <span
                                                            x-show="stop.airport_code"
                                                            class="rounded bg-primary px-1.5 py-0.5 font-mono text-[9px] font-semibold text-primary-ink"
                                                            dir="ltr"
                                                            x-text="stop.airport_code"
                                                        ></span>
                                                        <span
                                                            x-show="stop.is_miqat"
                                                            class="rihlah-miqat-pill rounded px-1.5 py-0.5 text-[9px] font-semibold"
                                                        >
                                                            {{ $ui['miqat_badge'] }}
                                                        </span>
                                                    </span>
                                                    <span x-show="stop.time || stop.city" class="block font-mono text-[10px] text-ink-soft" x-text="[stop.time, stop.city].filter(Boolean).join(' · ')"></span>
                                                    <span x-show="stop.description" class="block text-xs leading-relaxed text-ink-muted" x-text="stop.description"></span>
                                                </span>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endif