<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
    class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('ui.brand_name') . ' — ' . __('ui.brand_sub') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600,700|plus-jakarta-sans:400,500,600,700|noto-sans-arabic:400,500,600,700|scheherazade-new:400,700" rel="stylesheet" />

    <script>
        try {
            if (! localStorage.getItem('flux.appearance')) {
                localStorage.setItem('flux.appearance', 'light');
            }
        } catch (e) {}
    </script>

    @fluxAppearance
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas font-sans text-ink antialiased transition-colors duration-200 selection:bg-gold-soft selection:text-gold-ink">
    <header
        x-data="{ mobileOpen: false }"
        class="sticky top-0 z-40 border-b border-hairline/80 bg-[#faf8f4]/90 backdrop-blur-md transition-colors dark:bg-[#09110e]/90"
    >
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6">
            {{-- Bespoke Rihlah Geometric Emblem --}}
            <a href="{{ route('home', ['locale' => app()->getLocale()]) }}" class="group flex items-center gap-3 text-start">
                <span class="relative inline-flex size-10 items-center justify-center rounded-xl border border-gold/40 bg-[#0b4a3b] text-[#d9b36c] shadow-xs transition-transform duration-200 group-hover:scale-105 dark:bg-[#132d25]">
                    <svg class="size-6" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <path d="M16 3.5 L19.8 11.4 L28.5 12.6 L22.2 18.8 L23.8 27.5 L16 23.4 L8.2 27.5 L9.8 18.8 L3.5 12.6 L12.2 11.4 Z" stroke="currentColor" stroke-width="1.35" stroke-linejoin="round" opacity="0.45"/>
                        <path d="M16 6.5 C12.4 9.5 10.5 12.8 10.5 16.5 C10.5 19.8 12.9 22.5 16 22.5 C19.1 22.5 21.5 19.8 21.5 16.5 C21.5 12.8 19.6 9.5 16 6.5 Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                        <circle cx="16" cy="15.5" r="2.2" fill="currentColor"/>
                    </svg>
                </span>
                <span class="flex flex-col leading-tight">
                    <span class="font-display text-xl font-semibold tracking-tight text-ink sm:text-2xl">{{ __('ui.brand_name') }}</span>
                    <span class="hidden text-[10px] font-medium uppercase tracking-[0.14em] text-gold-ink sm:block">{{ __('ui.brand_sub') }}</span>
                </span>
            </a>

            {{-- Desktop Nav --}}
            <nav aria-label="Primary" class="hidden items-center gap-6 text-sm font-medium text-ink-muted lg:flex">
                <a href="#paket" class="transition-colors hover:text-brand dark:hover:text-[#6ad3b2]">{{ __('ui.nav.packages') }}</a>
                <a href="#destinasi" class="transition-colors hover:text-brand dark:hover:text-[#6ad3b2]">{{ __('ui.nav.destinations') }}</a>
                <a href="#simulasi" class="transition-colors hover:text-brand dark:hover:text-[#6ad3b2]">{{ __('ui.nav.simulation') }}</a>
                <a href="#alur" class="transition-colors hover:text-brand dark:hover:text-[#6ad3b2]">{{ __('ui.nav.how') }}</a>
            </nav>

            {{-- Actions --}}
            <div class="flex items-center gap-2">
                {{-- Language Switcher --}}
                <flux:dropdown position="bottom" align="end">
                    <flux:button variant="ghost" size="sm" icon="globe-alt" aria-label="{{ __('ui.lang.label') }}" class="text-ink-muted hover:text-ink">
                        <span class="text-xs font-semibold">{{ strtoupper(app()->getLocale()) }}</span>
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item href="{{ route('home', ['locale' => 'id']) }}">{{ __('ui.lang.id') }} (ID)</flux:menu.item>
                        <flux:menu.item href="{{ route('home', ['locale' => 'en']) }}">{{ __('ui.lang.en') }} (EN)</flux:menu.item>
                        <flux:menu.item href="{{ route('home', ['locale' => 'ar']) }}">{{ __('ui.lang.ar') }} (AR)</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>

                {{-- Theme Switcher --}}
                <flux:dropdown position="bottom" align="end" x-data>
                    <flux:button variant="ghost" size="sm" aria-label="{{ __('ui.theme.toggle') }}" class="text-ink-muted hover:text-ink">
                        <flux:icon name="sun" variant="mini" class="block dark:hidden" />
                        <flux:icon name="moon" variant="mini" class="hidden dark:block" />
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item icon="sun" x-on:click="$flux.appearance = 'light'">{{ __('ui.theme.light') }}</flux:menu.item>
                        <flux:menu.item icon="moon" x-on:click="$flux.appearance = 'dark'">{{ __('ui.theme.dark') }}</flux:menu.item>
                        <flux:menu.item icon="computer-desktop" x-on:click="$flux.appearance = 'system'">{{ __('ui.theme.system') }}</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>

                <x-ui.button href="#konsultasi" size="sm" class="hidden sm:inline-flex">
                    {{ __('ui.nav.consultation') }}
                </x-ui.button>

                {{-- Mobile Menu Toggle --}}
                <button
                    type="button"
                    @click="mobileOpen = !mobileOpen"
                    class="inline-flex size-9 items-center justify-center rounded-lg border border-hairline text-ink-muted transition-colors hover:bg-surface-alt hover:text-ink lg:hidden"
                    aria-label="Menu"
                >
                    <svg x-show="!mobileOpen" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                    <svg x-show="mobileOpen" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Drawer --}}
        <div
            x-show="mobileOpen"
            x-cloak
            x-transition.opacity.duration.150ms
            class="border-t border-hairline bg-surface px-4 py-4 lg:hidden"
        >
            <nav class="flex flex-col gap-3 text-sm font-medium text-ink">
                <a @click="mobileOpen = false" href="#paket" class="py-1.5">{{ __('ui.nav.packages') }}</a>
                <a @click="mobileOpen = false" href="#destinasi" class="py-1.5">{{ __('ui.nav.destinations') }}</a>
                <a @click="mobileOpen = false" href="#simulasi" class="py-1.5">{{ __('ui.nav.simulation') }}</a>
                <a @click="mobileOpen = false" href="#alur" class="py-1.5">{{ __('ui.nav.how') }}</a>
                <x-ui.button @click="mobileOpen = false" href="#konsultasi" class="mt-2 w-full">
                    {{ __('ui.nav.consultation') }}
                </x-ui.button>
            </nav>
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer class="border-t border-hairline bg-surface-alt/70 pt-14 pb-8 transition-colors">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid gap-10 pb-10 sm:grid-cols-2 lg:grid-cols-4">
                <div class="space-y-4 text-start">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex size-8 items-center justify-center rounded-lg bg-[#0b4a3b] text-[#d9b36c] dark:bg-[#132d25]">
                            <svg class="size-5" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                                <path d="M16 6.5 C12.4 9.5 10.5 12.8 10.5 16.5 C10.5 19.8 12.9 22.5 16 22.5 C19.1 22.5 21.5 19.8 21.5 16.5 C21.5 12.8 19.6 9.5 16 6.5 Z" stroke="currentColor" stroke-width="1.8"/>
                                <circle cx="16" cy="15.5" r="2.2" fill="currentColor"/>
                            </svg>
                        </span>
                        <span class="font-display text-2xl font-semibold text-ink">{{ __('ui.brand_name') }}</span>
                    </div>
                    <p class="text-sm leading-relaxed text-ink-muted">{{ __('ui.footer.about') }}</p>
                    <p class="text-xs italic text-gold-ink">{{ __('ui.tagline') }}</p>
                </div>

                <div class="text-start">
                    <h3 class="text-xs font-bold uppercase tracking-[0.14em] text-ink">{{ __('ui.footer.col_explore') }}</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-muted">
                        <li><a href="#paket" class="hover:text-brand dark:hover:text-[#6ad3b2]">{{ __('ui.nav.packages') }}</a></li>
                        <li><a href="#destinasi" class="hover:text-brand dark:hover:text-[#6ad3b2]">{{ __('ui.nav.destinations') }}</a></li>
                        <li><a href="#simulasi" class="hover:text-brand dark:hover:text-[#6ad3b2]">{{ __('ui.nav.simulation') }}</a></li>
                        <li><a href="#alur" class="hover:text-brand dark:hover:text-[#6ad3b2]">{{ __('ui.nav.how') }}</a></li>
                    </ul>
                </div>

                <div class="text-start">
                    <h3 class="text-xs font-bold uppercase tracking-[0.14em] text-ink">{{ __('ui.footer.col_info') }}</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-muted">
                        @foreach (__('ui.footer.info_links') as $linkLabel)
                            <li><a href="#konsultasi" class="hover:text-brand dark:hover:text-[#6ad3b2]">{{ $linkLabel }}</a></li>
                        @endforeach
                    </ul>
                </div>

                <div class="text-start">
                    <h3 class="text-xs font-bold uppercase tracking-[0.14em] text-ink">{{ __('ui.footer.col_contact') }}</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-ink-muted">
                        <li><span dir="ltr" class="inline-block font-mono">+62 800-0000-0000</span></li>
                        <li><span dir="ltr" class="inline-block">info@rihlah-travel.example</span></li>
                        <li>Indonesia · ID / EN / AR</li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-hairline pt-6 text-center text-xs text-ink-muted sm:flex sm:items-center sm:justify-between sm:text-start">
                <p>&copy; {{ date('Y') }} {{ __('ui.brand_name') }} — {{ __('ui.brand_sub') }}.</p>
                <p class="mt-2 max-w-xl sm:mt-0 sm:text-end">{{ __('ui.footer.disclaimer') }}</p>
            </div>
        </div>
    </footer>

    @fluxScripts
</body>
</html>