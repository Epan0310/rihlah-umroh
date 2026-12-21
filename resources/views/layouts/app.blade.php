<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
    class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? __('ui.brand_dummy') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=inter:400,500,600,700|noto-sans-arabic:400,500,600,700|scheherazade-new:400,700"
        rel="stylesheet" />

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

<body class="min-h-screen bg-[var(--rihlah-surface-muted)] text-[var(--rihlah-text)] antialiased transition-colors">
    <header
        class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="{{ route('home', ['locale' => app()->getLocale()]) }}"
                class="flex items-center gap-2.5 text-start">
                <span
                    class="inline-flex size-9 items-center justify-center rounded-xl bg-emerald-700 text-sm font-bold text-white dark:bg-emerald-600">
                    R
                </span>
                <span class="text-sm font-semibold sm:text-base">{{ __('ui.brand_dummy') }}</span>
            </a>

            <nav aria-label="Main navigation"
                class="hidden items-center gap-5 text-sm font-medium text-slate-700 md:flex dark:text-slate-300">
                <a href="#preview"
                    class="hover:text-emerald-700 dark:hover:text-emerald-400">{{ __('ui.nav.packages') }}</a>
                <a href="#preview"
                    class="hover:text-emerald-700 dark:hover:text-emerald-400">{{ __('ui.nav.destinations') }}</a>
                <a href="#preview"
                    class="hover:text-emerald-700 dark:hover:text-emerald-400">{{ __('ui.nav.spiritual') }}</a>
                <a href="#preview"
                    class="hover:text-emerald-700 dark:hover:text-emerald-400">{{ __('ui.nav.simulation') }}</a>
            </nav>

            <div class="flex items-center gap-2">
                {{-- Language Switcher (ID / EN / AR) --}}
                <flux:dropdown position="bottom" align="end">
                    <flux:button variant="ghost" size="sm" icon="globe-alt" aria-label="{{ __('ui.lang.label') }}">
                        {{ strtoupper(app()->getLocale()) }}
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item href="{{ route('home', ['locale' => 'id']) }}">
                            {{ __('ui.lang.id') }} (ID)
                        </flux:menu.item>
                        <flux:menu.item href="{{ route('home', ['locale' => 'en']) }}">
                            {{ __('ui.lang.en') }} (EN)
                        </flux:menu.item>
                        <flux:menu.item href="{{ route('home', ['locale' => 'ar']) }}">
                            {{ __('ui.lang.ar') }} (AR)
                        </flux:menu.item>
                    </flux:menu>
                </flux:dropdown>

                {{-- Light / Dark / System Toggle --}}
                <flux:dropdown position="bottom" align="end" x-data>
                    <flux:button variant="ghost" size="sm" aria-label="{{ __('ui.theme.toggle') }}">
                        <flux:icon name="sun" variant="mini" class="block dark:hidden" />
                        <flux:icon name="moon" variant="mini" class="hidden dark:block" />
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item icon="sun" x-on:click="$flux.appearance = 'light'">
                            {{ __('ui.theme.light') }}
                        </flux:menu.item>
                        <flux:menu.item icon="moon" x-on:click="$flux.appearance = 'dark'">
                            {{ __('ui.theme.dark') }}
                        </flux:menu.item>
                        <flux:menu.item icon="computer-desktop" x-on:click="$flux.appearance = 'system'">
                            {{ __('ui.theme.system') }}
                        </flux:menu.item>
                    </flux:menu>
                </flux:dropdown>

                <flux:button variant="primary" size="sm" href="#preview" class="hidden sm:inline-flex">
                    {{ __('ui.nav.consultation') }}
                </flux:button>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white py-6 dark:border-slate-800 dark:bg-slate-950">
        <div class="mx-auto max-w-6xl px-4 text-center text-xs text-slate-600 sm:px-6 dark:text-slate-400">
            <p class="font-medium">{{ __('ui.brand_dummy') }} &copy; {{ date('Y') }}</p>
            <p class="mt-1">{{ __('ui.footer.disclaimer') }}</p>
        </div>
    </footer>

    @fluxScripts
</body>

</html>