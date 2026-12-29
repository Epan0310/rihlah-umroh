<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
    class="scroll-smooth">

<head>
    @php
        $siteSettings = \App\Models\SiteSetting::all()->keyBy('key');
        $setting = function (string $key, ?string $default = null) use ($siteSettings): ?string {
            $value = $siteSettings->get($key)?->localizedValue();

            return filled($value) ? $value : $default;
        };

        $brandWordmark = $setting('brand_wordmark', __('ui.brand_wordmark'));
        $brandTagline = $setting('brand_tagline', __('ui.brand_sub'));
        $homeUrl = route('home', ['locale' => app()->getLocale()]);
        $articlesUrl = route('articles.index', ['locale' => app()->getLocale()]);
        $authTargetRoute = auth()->check() && auth()->user()->role?->slug === 'jamaah' ? 'portal' : 'dashboard';
        $authTargetLabel = auth()->check() && auth()->user()->role?->slug === 'jamaah' ? __('auth.portal_eyebrow') : __('auth.dashboard_eyebrow');

        $isHeroHeader = request()->routeIs('packages.show')
            || request()->routeIs('articles.*')
            || (request()->routeIs('home')
                && optional(\App\Models\HomepageSection::where('is_visible', true)->orderBy('sort_order')->first())->key === 'hero');

        $langUrl = function (string $targetLocale): string {
            if (request()->routeIs('packages.show')) {
                return route('packages.show', [
                    'locale' => $targetLocale,
                    'slug' => request()->route('slug'),
                ]);
            }

            if (request()->routeIs('articles.index')) {
                $query = array_filter(request()->only(['q', 'kategori']));

                return route('articles.index', array_merge(['locale' => $targetLocale], $query));
            }

            if (request()->routeIs('articles.show') && request()->route('slug')) {
                return route('articles.show', [
                    'locale' => $targetLocale,
                    'slug' => request()->route('slug'),
                ]);
            }

            if (request()->routeIs('payment.show')) {
                return route('payment.show', [
                    'locale' => $targetLocale,
                    'code' => request()->route('code'),
                ]);
            }

            if (request()->routeIs('login')) {
                return route('login', ['locale' => $targetLocale]);
            }

            if (request()->routeIs('password.request')) {
                return route('password.request', ['locale' => $targetLocale]);
            }

            if (request()->routeIs('password.reset') && request()->route('token')) {
                return route('password.reset', array_filter([
                    'locale' => $targetLocale,
                    'token' => request()->route('token'),
                    'email' => request()->query('email'),
                ]));
            }

            if (request()->routeIs('invite.accept') && request()->route('token')) {
                return route('invite.accept', [
                    'locale' => $targetLocale,
                    'token' => request()->route('token'),
                ]);
            }

            return route('home', ['locale' => $targetLocale]);
        };
    @endphp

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
    class="min-h-screen bg-canvas font-sans text-ink antialiased transition-colors duration-200 selection:bg-primary selection:text-primary-ink">
    <header x-data="{ scrolled: false, mobileOpen: false, isHeroHeader: {{ $isHeroHeader ? 'true' : 'false' }} }"
        x-init="scrolled = window.scrollY > 40" @scroll.window.passive="scrolled = window.scrollY > 40" :class="(!scrolled && isHeroHeader)
            ? 'bg-transparent border-transparent text-white'
            : 'bg-canvas/92 backdrop-blur-md border-hairline text-ink shadow-[0_10px_30px_-24px_rgba(6,36,30,0.4)]'"
        class="fixed inset-x-0 top-0 z-40 border-b transition-[background-color,border-color,color,box-shadow] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] {{ $isHeroHeader ? 'bg-transparent border-transparent text-white' : 'bg-canvas/92 backdrop-blur-md border-hairline text-ink' }}">
        <div x-show="!scrolled && isHeroHeader" x-transition.opacity.duration.300ms aria-hidden="true"
            class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-28 bg-gradient-to-b from-black/62 via-black/28 to-transparent">
        </div>
        <div class="mx-auto grid h-18 max-w-[1320px] grid-cols-3 items-center px-5 sm:px-8">
            {{-- Left Nav (Desktop) / Menu Toggle (Mobile) --}}
            <div class="flex items-center justify-start">
                <nav aria-label="Primary" :class="(!scrolled && isHeroHeader) ? 'text-white/85' : 'text-ink/80'"
                    class="hidden items-center gap-5 text-[13px] font-medium transition-colors lg:flex xl:gap-7">
                    <a href="{{ $homeUrl }}#destinasi"
                        :class="(!scrolled && isHeroHeader) ? 'hover:text-white' : 'hover:text-ink'"
                        class="whitespace-nowrap transition-colors">{{ __('ui.nav.destinations') }}</a>
                    <a href="{{ $homeUrl }}#paket"
                        :class="(!scrolled && isHeroHeader) ? 'hover:text-white' : 'hover:text-ink'"
                        class="whitespace-nowrap transition-colors">{{ __('ui.nav.packages') }}</a>
                    <a wire:navigate.hover href="{{ $articlesUrl }}"
                        :class="(!scrolled && isHeroHeader) ? '{{ request()->routeIs('articles.*') ? 'text-[#e6cc93]' : 'hover:text-white' }}' : '{{ request()->routeIs('articles.*') ? 'text-warm' : 'hover:text-ink' }}'"
                        class="whitespace-nowrap transition-colors">{{ __('ui.nav.articles') }}</a>
                    <a href="{{ $homeUrl }}#alur"
                        :class="(!scrolled && isHeroHeader) ? 'hover:text-white' : 'hover:text-ink'"
                        class="whitespace-nowrap transition-colors">{{ __('ui.nav.how') }}</a>
                </nav>

                <button type="button" @click="mobileOpen = !mobileOpen"
                    :class="(!scrolled && isHeroHeader) ? 'border-white/30 bg-black/25 text-white backdrop-blur-sm' : 'border-hairline text-ink'"
                    class="inline-flex size-9 items-center justify-center rounded-lg border transition-colors lg:hidden"
                    aria-label="Menu">
                    <svg x-show="!mobileOpen" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.6">
                        <path stroke-linecap="round" d="M4 8h16M4 16h16" />
                    </svg>
                    <svg x-show="mobileOpen" x-cloak class="size-4" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>
            </div>

            {{-- Centered Editorial Wordmark (from SiteSetting) --}}
            <div class="flex justify-center">
                <a wire:navigate.hover href="{{ $homeUrl }}" class="flex flex-col items-center leading-none">
                    <span :class="(!scrolled && isHeroHeader) ? 'text-white' : 'text-ink'"
                        class="font-display text-2xl tracking-[0.22em] transition-colors sm:text-[27px] rtl:tracking-normal">
                        {{ $brandWordmark }}
                    </span>
                    <span :class="(!scrolled && isHeroHeader) ? 'text-white/70' : 'text-ink-muted'"
                        class="mt-1 hidden text-[8px] font-medium uppercase tracking-[0.28em] transition-colors sm:block rtl:tracking-normal">
                        {{ $brandTagline }}
                    </span>
                </a>
            </div>

            {{-- Right Utility Cluster --}}
            <div class="flex items-center justify-end gap-1.5 sm:gap-3">
                <a href="{{ $homeUrl }}#simulasi"
                    :class="(!scrolled && isHeroHeader) ? 'text-white/85 hover:text-white' : 'text-ink/80 hover:text-ink'"
                    class="hidden whitespace-nowrap text-[13px] font-medium transition-colors xl:inline-block">
                    {{ __('ui.nav.simulation') }}
                </a>

                {{-- Language Switcher --}}
                <flux:dropdown position="bottom" align="end">
                    <flux:button variant="ghost" size="sm" aria-label="{{ __('ui.lang.label') }}"
                        x-bind:class="(!scrolled && isHeroHeader) ? '!text-white/90 hover:!text-white hover:!bg-white/10' : '!text-ink/80 hover:!text-ink'"
                        class="px-2 text-[12px] font-medium transition-colors">
                        {{ strtoupper(app()->getLocale()) }}
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item href="{{ $langUrl('id') }}">{{ __('ui.lang.id') }} (ID)</flux:menu.item>
                        <flux:menu.item href="{{ $langUrl('en') }}">{{ __('ui.lang.en') }} (EN)</flux:menu.item>
                        <flux:menu.item href="{{ $langUrl('ar') }}">{{ __('ui.lang.ar') }} (AR)</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>

                {{-- Theme Switcher --}}
                <flux:dropdown position="bottom" align="end">
                    <flux:button variant="ghost" size="sm" aria-label="{{ __('ui.theme.toggle') }}"
                        x-bind:class="(!scrolled && isHeroHeader) ? '!text-white/90 hover:!text-white hover:!bg-white/10' : '!text-ink/80 hover:!text-ink'"
                        class="px-2 transition-colors">
                        <flux:icon name="sun" variant="mini" class="block size-4 dark:hidden" />
                        <flux:icon name="moon" variant="mini" class="hidden size-4 dark:block" />
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item icon="sun"
                            x-on:click="window.rihlahTransition ? window.rihlahTransition(() => { $flux.appearance = 'light' }) : ($flux.appearance = 'light')">
                            {{ __('ui.theme.light') }}
                        </flux:menu.item>
                        <flux:menu.item icon="moon"
                            x-on:click="window.rihlahTransition ? window.rihlahTransition(() => { $flux.appearance = 'dark' }) : ($flux.appearance = 'dark')">
                            {{ __('ui.theme.dark') }}
                        </flux:menu.item>
                        <flux:menu.item icon="computer-desktop"
                            x-on:click="window.rihlahTransition ? window.rihlahTransition(() => { $flux.appearance = 'system' }) : ($flux.appearance = 'system')">
                            {{ __('ui.theme.system') }}
                        </flux:menu.item>
                    </flux:menu>
                </flux:dropdown>

                @auth
                    <a wire:navigate.hover href="{{ route($authTargetRoute, ['locale' => app()->getLocale()]) }}"
                        :class="(!scrolled && isHeroHeader) ? 'text-white/85 hover:text-white' : 'text-ink/80 hover:text-ink'"
                        class="hidden whitespace-nowrap text-[12px] font-medium transition-colors sm:inline-block">
                        {{ $authTargetLabel }}
                    </a>
                @else
                    <a wire:navigate.hover href="{{ route('login', ['locale' => app()->getLocale()]) }}"
                        :class="(!scrolled && isHeroHeader) ? 'text-white/85 hover:text-white' : 'text-ink/80 hover:text-ink'"
                        class="hidden whitespace-nowrap text-[12px] font-medium transition-colors sm:inline-block">
                        {{ __('ui.nav.login') }}
                    </a>
                @endauth

                <a href="{{ $homeUrl }}#konsultasi"
                    :class="(!scrolled && isHeroHeader) ? 'bg-white text-[#101318] hover:bg-white/90' : 'bg-primary text-primary-ink hover:opacity-90'"
                    class="hidden items-center justify-center whitespace-nowrap rounded-lg px-4 py-2 text-xs font-medium tracking-wide transition-colors sm:inline-flex">
                    {{ __('ui.nav.cta') }}
                </a>
            </div>
        </div>

        {{-- Mobile Drawer --}}
        <div x-show="mobileOpen" x-cloak x-transition:enter="transition duration-250 ease-[cubic-bezier(0.22,1,0.36,1)]"
            x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="border-t border-hairline bg-surface px-5 py-5 text-ink lg:hidden">
            <nav class="flex flex-col gap-3.5 text-sm font-medium text-ink">
                <a @click="mobileOpen = false" href="{{ $homeUrl }}#destinasi">{{ __('ui.nav.destinations') }}</a>
                <a @click="mobileOpen = false" href="{{ $homeUrl }}#paket">{{ __('ui.nav.packages') }}</a>
                <a wire:navigate.hover @click="mobileOpen = false" href="{{ $articlesUrl }}"
                    class="{{ request()->routeIs('articles.*') ? 'text-warm' : '' }}">{{ __('ui.nav.articles') }}</a>
                <a @click="mobileOpen = false" href="{{ $homeUrl }}#simulasi">{{ __('ui.nav.simulation') }}</a>
                <a @click="mobileOpen = false" href="{{ $homeUrl }}#alur">{{ __('ui.nav.how') }}</a>
                @auth
                    <a wire:navigate.hover @click="mobileOpen = false"
                        href="{{ route($authTargetRoute, ['locale' => app()->getLocale()]) }}">{{ $authTargetLabel }}</a>
                @else
                    <a wire:navigate.hover @click="mobileOpen = false"
                        href="{{ route('login', ['locale' => app()->getLocale()]) }}">{{ __('ui.nav.login') }}</a>
                @endauth
                <x-ui.button @click="mobileOpen = false" href="{{ $homeUrl }}#konsultasi" class="mt-2 w-full">
                    {{ __('ui.nav.cta') }}
                </x-ui.button>
            </nav>
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer class="border-t border-hairline bg-surface pt-16 pb-10">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
            <div class="grid gap-10 pb-12 sm:grid-cols-2 lg:grid-cols-4">
                <div class="space-y-4 text-start">
                    <span class="font-display text-2xl tracking-[0.22em] text-ink rtl:tracking-normal">
                        {{ $brandWordmark }}
                    </span>
                    <p class="max-w-xs text-sm leading-relaxed text-ink-muted">
                        {{ $setting('footer_about', __('ui.footer.about')) }}
                    </p>
                </div>

                <div class="text-start">
                    <h3 class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink">
                        {{ __('ui.footer.col_explore') }}
                    </h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-muted">
                        <li><a href="{{ $homeUrl }}#destinasi"
                                class="transition-colors hover:text-ink">{{ __('ui.nav.destinations') }}</a></li>
                        <li><a href="{{ $homeUrl }}#paket"
                                class="transition-colors hover:text-ink">{{ __('ui.nav.packages') }}</a></li>
                        <li><a wire:navigate.hover href="{{ $articlesUrl }}"
                                class="transition-colors hover:text-ink">{{ __('ui.nav.articles') }}</a></li>
                        <li><a href="{{ $homeUrl }}#simulasi"
                                class="transition-colors hover:text-ink">{{ __('ui.nav.simulation') }}</a></li>
                        <li><a href="{{ $homeUrl }}#alur"
                                class="transition-colors hover:text-ink">{{ __('ui.nav.how') }}</a></li>
                    </ul>
                </div>

                <div class="text-start">
                    <h3 class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink">
                        {{ __('ui.footer.col_info') }}
                    </h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-muted">
                        @foreach (__('ui.footer.info_links') as $linkLabel)
                            <li><a href="{{ $homeUrl }}#konsultasi"
                                    class="transition-colors hover:text-ink">{{ $linkLabel }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <div class="text-start">
                    <h3 class="text-[11px] font-semibold uppercase tracking-[0.16em] text-ink">
                        {{ __('ui.footer.col_contact') }}
                    </h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-muted">
                        <li><span dir="ltr"
                                class="inline-block font-mono text-xs">{{ $setting('contact_phone', '+62 800-0000-0000') }}</span>
                        </li>
                        <li><span dir="ltr" class="inline-block text-xs">{{ $setting('contact_email',
                                'concierge@rihlah-travel.example') }}</span>
                        </li>
                        <li class="text-xs">{{ $setting('contact_office', 'Indonesia · ID / EN / AR') }}</li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-hairline pt-6 text-xs text-ink-soft sm:flex sm:items-center sm:justify-between">
                <p>&copy; {{ date('Y') }} {{ $brandWordmark }}. All rights reserved.</p>
                <p class="mt-2 max-w-xl sm:mt-0 sm:text-end">
                    {{ $setting('footer_disclaimer', __('ui.footer.disclaimer')) }}
                </p>
            </div>
        </div>
    </footer>

    @fluxScripts
    <x-motion />
</body>

</html>