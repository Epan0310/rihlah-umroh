@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';

    $siteSettings = \App\Models\SiteSetting::all()->keyBy('key');
    $setting = function (string $key, ?string $default = null) use ($siteSettings, $locale): ?string {
        $value = $siteSettings->get($key)?->localizedValue($locale);

        return filled($value) ? $value : $default;
    };

    $brandWordmark = $setting('brand_wordmark', __('ui.brand_wordmark'));
    $brandTagline = $setting('brand_tagline', __('ui.brand_sub'));
    $homeUrl = route('home', ['locale' => $locale]);

    $heroMedia = optional(\App\Models\HomepageSection::where('key', 'hero')->first())?->mediaUrl();
    $authPhoto = $heroMedia ?: asset('images/hero.jpg');

    $langUrl = function (string $targetLocale): string {
        if (request()->routeIs('login')) {
            return route('login', ['locale' => $targetLocale]);
        }

        if (request()->routeIs('password.request')) {
            return route('password.request', ['locale' => $targetLocale]);
        }

        if (request()->routeIs('password.reset') && request()->route('token')) {
            $params = [
                'locale' => $targetLocale,
                'token' => request()->route('token'),
            ];
            if (filled(request()->query('email'))) {
                $params['email'] = request()->query('email');
            }

            return route('password.reset', $params);
        }

        if (request()->routeIs('invite.accept') && request()->route('token')) {
            return route('invite.accept', [
                'locale' => $targetLocale,
                'token' => request()->route('token'),
            ]);
        }

        return route('home', ['locale' => $targetLocale]);
    };

    $authCopy = match ($locale) {
        'en' => [
            'eyebrow' => 'Haramain Private Concierge',
            'quote' => 'A sacred journey that begins with stillness, trust, and grace.',
            'pillars' => ['Invite-Only Access', 'Encrypted Data', 'ID · EN · AR'],
            'copyright' => 'Encrypted Private Access',
        ],
        'ar' => [
            'eyebrow' => 'كونسيرج الحرمين الخاص',
            'quote' => 'رحلة مباركة تبدأ بالسكينة والثقة والطمأنينة.',
            'pillars' => ['دخول بدعوة رسمية', 'بيانات مشفّرة', 'ID · EN · AR'],
            'copyright' => 'دخول خاص ومشفّر',
        ],
        default => [
            'eyebrow' => 'Concierge Haramain Privat',
            'quote' => 'Perjalanan suci yang dimulai dengan tenang, aman, dan penuh keberkahan.',
            'pillars' => ['Undangan Resmi', 'Data Terenkripsi', 'ID · EN · AR'],
            'copyright' => 'Akses Privat Terenkripsi',
        ],
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? ($brandWordmark . ' — ' . $brandTagline) }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Marcellus&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Noto+Sans+Arabic:wght@400;500;600&family=Scheherazade+New:wght@400;700&display=swap"
        rel="stylesheet">

    <script>
        try {
            if (!localStorage.getItem('flux.appearance')) {
                localStorage.setItem('flux.appearance', 'light');
            }
        } catch (e) { }
    </script>

    @fluxAppearance
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="rihlah-auth-body min-h-[100svh] overflow-x-clip bg-[#051c16] font-sans text-[#f2f6f3] antialiased selection:bg-[#e2c27e] selection:text-[#051c16]">

    <div x-data="{
            px: 0,
            py: 0,
            finePointer: false,
            init() {
                this.finePointer = window.matchMedia('(pointer: fine)').matches
                    && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            },
            track(e) {
                if (!this.finePointer) return;
                const nx = (e.clientX / window.innerWidth) - 0.5;
                const ny = (e.clientY / window.innerHeight) - 0.5;
                this.px = -(nx * 18);
                this.py = -(ny * 14);
            },
            reset() {
                this.px = 0;
                this.py = 0;
            }
        }" @mousemove.window="track($event)" @mouseleave.window="reset()"
        class="rihlah-auth-shell grid min-h-[100svh] grid-cols-1 lg:grid-cols-[1.18fr_1fr]">

        {{-- ===== Panel Visual Sinematik (Desktop) ===== --}}
        <aside class="relative isolate hidden min-h-[100svh] overflow-hidden lg:flex lg:flex-col lg:justify-between">
            {{-- Foto background dengan parallax + Ken Burns --}}
            <div class="rihlah-auth-parallax absolute -inset-5 -z-30"
                :style="`transform: translate3d(${px}px, ${py}px, 0)`">
                <img src="{{ $authPhoto }}" alt="{{ $brandWordmark }}"
                    class="rihlah-auth-kenburns h-full w-full object-cover object-center">
            </div>

            {{-- Layer scrim editorial agar menyatu mulus dengan panel zamrud --}}
            <div
                class="pointer-events-none absolute inset-0 -z-20 bg-gradient-to-b from-[#041813]/72 via-[#041813]/12 to-[#041813]/92">
            </div>
            <div
                class="pointer-events-none absolute inset-0 -z-20 ltr:bg-gradient-to-r rtl:bg-gradient-to-l from-[#041813]/38 via-transparent to-[#051c16]">
            </div>
            <div
                class="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-1/2 bg-[radial-gradient(ellipse_at_bottom,rgba(226,194,126,0.16),transparent_65%)]">
            </div>

            {{-- Bingkai lengkung mihrab halus --}}
            <div aria-hidden="true"
                class="rihlah-auth-arch pointer-events-none absolute inset-x-10 top-10 -bottom-8 -z-10 rounded-t-[999px] border border-[#e6cc93]/18">
            </div>

            {{-- Partikel cahaya emas lembut mengambang --}}
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 overflow-hidden">
                <span class="rihlah-auth-mote"
                    style="left:16%;bottom:14%;width:5px;height:5px;--d:14s;--delay:0s;"></span>
                <span class="rihlah-auth-mote"
                    style="left:31%;bottom:24%;width:3px;height:3px;--d:18s;--delay:3s;"></span>
                <span class="rihlah-auth-mote"
                    style="left:48%;bottom:10%;width:4px;height:4px;--d:16s;--delay:1.5s;"></span>
                <span class="rihlah-auth-mote"
                    style="left:64%;bottom:22%;width:6px;height:6px;--d:20s;--delay:5s;"></span>
                <span class="rihlah-auth-mote"
                    style="left:79%;bottom:16%;width:3px;height:3px;--d:13s;--delay:2.5s;"></span>
                <span class="rihlah-auth-mote"
                    style="left:86%;bottom:30%;width:4px;height:4px;--d:17s;--delay:7s;"></span>
            </div>

            {{-- Garis pemisah emas vertikal halus di tepi pertemuan panel --}}
            <div aria-hidden="true" class="rihlah-auth-seam pointer-events-none absolute inset-y-0 end-0 w-px"></div>

            {{-- Wordmark mengambang kiri atas --}}
            <div class="rihlah-auth-fade relative z-10 flex items-center justify-between px-10 pt-9 xl:px-12">
                <a wire:navigate.hover href="{{ $homeUrl }}"
                    class="group inline-flex items-center gap-3.5 rounded-full focus:outline-none">
                    <span
                        class="grid size-10 place-items-center rounded-full border border-[#e6cc93]/40 bg-[#041813]/45 backdrop-blur-md transition duration-500 group-hover:border-[#e6cc93] group-hover:bg-[#e6cc93]/15">
                        <span
                            class="size-2 rounded-full bg-[#e6cc93] transition duration-500 group-hover:scale-125"></span>
                    </span>
                    <span class="flex flex-col leading-none text-start">
                        <span class="font-display text-2xl tracking-[0.22em] text-white rtl:tracking-normal">
                            {{ $brandWordmark }}
                        </span>
                        <span
                            class="mt-1 text-[10px] font-medium uppercase tracking-[0.26em] text-[#e6cc93]/85 rtl:tracking-normal">
                            {{ $brandTagline }}
                        </span>
                    </span>
                </a>
            </div>

            {{-- Kalimat editorial & kepercayaan di bawah panel foto --}}
            <div class="rihlah-auth-stagger relative z-10 max-w-xl px-10 pb-11 text-start xl:px-12">
                <p
                    class="inline-flex items-center gap-2.5 rounded-full border border-[#e6cc93]/30 bg-[#041813]/50 px-4 py-1.5 text-[11px] font-medium tracking-[0.14em] text-[#f0daaa] uppercase backdrop-blur-md rtl:tracking-normal">
                    <span class="relative flex size-2">
                        <span
                            class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#e6cc93] opacity-75"></span>
                        <span class="relative inline-flex size-2 rounded-full bg-[#e6cc93]"></span>
                    </span>
                    {{ $authCopy['eyebrow'] }}
                </p>

                <p class="font-arabic-script mt-4 text-2xl text-[#e6cc93]/90" dir="rtl" lang="ar">
                    رِحْلَةٌ مُبَارَكَةٌ
                </p>

                <p
                    class="font-display mt-2 text-3xl leading-[1.28] font-normal tracking-[-0.015em] text-white xl:text-[2.15rem] rtl:font-sans rtl:text-2xl rtl:font-semibold rtl:leading-relaxed">
                    “{{ $authCopy['quote'] }}”
                </p>

                <div
                    class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-white/15 pt-5 text-xs text-white/75">
                    @foreach ($authCopy['pillars'] as $pillar)
                        <span class="inline-flex items-center gap-2">
                            <span class="size-1 rounded-full bg-[#e6cc93]/80"></span>
                            {{ $pillar }}
                        </span>
                    @endforeach
                </div>
            </div>
        </aside>

        {{-- ===== Panel Form Zamrud Frameless (Kanan di Desktop / Penuh di Mobile) ===== --}}
        <main class="rihlah-auth-stage relative isolate flex min-h-[100svh] flex-col overflow-hidden">
            {{-- Latar hidup aurora zamrud & emas --}}
            <div aria-hidden="true"
                class="rihlah-auth-aura-1 pointer-events-none absolute -top-32 -end-32 -z-10 size-[28rem] rounded-full">
            </div>
            <div aria-hidden="true"
                class="rihlah-auth-aura-2 pointer-events-none absolute -bottom-40 -start-28 -z-10 size-[26rem] rounded-full">
            </div>
            <div aria-hidden="true" class="rihlah-auth-grain pointer-events-none absolute inset-0 -z-10"></div>

            {{-- Header foto melengkung khusus layar Mobile / Tablet --}}
            <div class="relative h-44 w-full shrink-0 overflow-hidden rounded-b-[2.25rem] sm:h-52 lg:hidden">
                <img src="{{ $authPhoto }}" alt="{{ $brandWordmark }}"
                    class="rihlah-auth-kenburns h-full w-full object-cover object-center">
                <div class="absolute inset-0 bg-gradient-to-b from-[#041813]/75 via-[#041813]/25 to-[#051c16]"></div>

                <div class="absolute inset-x-0 top-0 flex items-center justify-between px-5 pt-5">
                    <a wire:navigate.hover href="{{ $homeUrl }}"
                        class="font-display text-xl tracking-[0.2em] text-white rtl:tracking-normal">
                        {{ $brandWordmark }}
                    </a>

                    <div
                        class="flex items-center gap-1 rounded-full border border-white/20 bg-[#041813]/50 p-1 text-[11px] font-medium backdrop-blur-md">
                        @foreach (['id' => 'ID', 'en' => 'EN', 'ar' => 'AR'] as $code => $label)
                            <a href="{{ $langUrl($code) }}"
                                class="rounded-full px-2.5 py-1 transition {{ $locale === $code ? 'bg-[#e2c27e] text-[#051c16]' : 'text-white/80 hover:text-white' }}">
                                {{ $label }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="absolute inset-x-5 bottom-4 text-start">
                    <p class="font-arabic-script text-lg leading-none text-[#e6cc93]" dir="rtl" lang="ar">
                        رِحْلَةٌ مُبَارَكَةٌ
                    </p>
                </div>
            </div>

            {{-- Utility bar minimal (Desktop) --}}
            <div class="relative z-10 hidden items-center justify-between px-8 pt-7 lg:flex xl:px-12">
                <a wire:navigate.hover href="{{ $homeUrl }}"
                    class="group inline-flex items-center gap-2 text-xs font-medium text-[#c5d7cf] transition-colors hover:text-[#f0daaa]">
                    <svg class="size-3.5 transition-transform duration-300 group-hover:-translate-x-1 rtl:rotate-180 rtl:group-hover:translate-x-1"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>{{ __('auth.back_home') }}</span>
                </a>

                <div
                    class="flex items-center gap-1 rounded-full border border-[#e6cc93]/20 bg-white/[0.04] p-1 text-[11px] font-medium backdrop-blur-md">
                    @foreach (['id' => 'ID', 'en' => 'EN', 'ar' => 'AR'] as $code => $label)
                        <a href="{{ $langUrl($code) }}"
                            class="rounded-full px-3 py-1 transition-all duration-300 {{ $locale === $code ? 'bg-[#e2c27e] text-[#051c16] shadow-[0_6px_16px_-6px_rgba(226,194,126,0.75)]' : 'text-[#c5d7cf] hover:text-white' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Konten Utama (Slot Livewire Form) --}}
            <div class="relative z-10 flex flex-1 items-center justify-center px-6 py-8 sm:px-10 lg:py-6">
                <div class="w-full max-w-[400px]">
                    {{ $slot }}
                </div>
            </div>

            {{-- Kaki minimal 1 baris (bukan footer website) --}}
            <div
                class="relative z-10 flex flex-wrap items-center justify-between gap-2 px-6 pb-6 text-[11px] text-[#8fa99e] sm:px-10 lg:px-8 xl:px-12">
                <span>&copy; {{ date('Y') }} {{ $brandWordmark }}</span>
                <div class="flex items-center gap-3">
                    <a wire:navigate.hover href="{{ $homeUrl }}" class="text-[#c5d7cf] hover:text-[#e6cc93] lg:hidden">
                        {{ __('auth.back_home') }}
                    </a>
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="size-3 text-[#e2c27e]/80" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 3l7 4v5c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V7l7-4z" />
                        </svg>
                        {{ $authCopy['copyright'] }}
                    </span>
                </div>
            </div>
        </main>
    </div>

    @fluxScripts
    <x-motion />
</body>

</html>