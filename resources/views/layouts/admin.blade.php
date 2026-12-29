<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Admin — RIHLAH' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Marcellus&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Noto+Sans+Arabic:wght@400;500;600&display=swap"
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

<body x-data="{ sidebarOpen: false }"
    class="min-h-screen bg-canvas font-sans text-ink antialiased transition-colors duration-200">
    @php
        $locale = app()->getLocale();
        $user = auth()->user()?->loadMissing('role');
        $currentRoute = request()->route()?->getName() ?? 'dashboard';
        $canCatalog = $user?->hasRole(['admin', 'content_manager']) ?? false;
        $canBookings = $user?->hasRole(['admin', 'sales']) ?? false;
        $isAdmin = $user?->hasRole('admin') ?? false;
        $pendingVerificationCount = $canBookings
            ? \App\Models\Booking::where('status', 'pending_verification')->count()
            : 0;

        $adminLangUrl = function (string $targetLocale) use ($currentRoute): string {
            $allowed = [
                'dashboard',
                'admin.packages',
                'admin.homepage',
                'admin.destinations',
                'admin.bookings',
                'dashboard.articles.index',
                'dashboard.articles.create',
                'dashboard.articles.edit',
            ];

            if (!in_array($currentRoute, $allowed, true)) {
                return route('dashboard', ['locale' => $targetLocale]);
            }

            if ($currentRoute === 'dashboard.articles.edit') {
                $articleParam = request()->route('article');

                return route('dashboard.articles.edit', [
                    'locale' => $targetLocale,
                    'article' => is_object($articleParam) ? $articleParam->getKey() : $articleParam,
                ]);
            }

            return route($currentRoute, ['locale' => $targetLocale]);
        };
    @endphp

    {{-- Mobile Backdrop --}}
    <div x-show="sidebarOpen" x-cloak x-transition.opacity.duration.200ms @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-black/45 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside data-sidebar
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full lg:translate-x-0 lg:rtl:translate-x-0'"
        class="fixed inset-y-0 start-0 z-50 flex w-64 flex-col border-e border-hairline bg-surface transition-transform duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]">
        {{-- Brand Header --}}
        <div class="flex h-16 items-center justify-between border-b border-hairline px-5">
            <a wire:navigate.hover href="{{ route('dashboard', ['locale' => $locale]) }}" @click="sidebarOpen = false"
                class="flex flex-col leading-none">
                <span class="font-display text-2xl tracking-[0.2em] text-ink rtl:tracking-normal">RIHLAH</span>
                <span
                    class="mt-0.5 text-[9px] font-medium uppercase tracking-[0.22em] text-ink-soft rtl:tracking-normal">
                    Admin Console
                </span>
            </a>

            <button type="button" @click="sidebarOpen = false"
                class="inline-flex size-8 items-center justify-center rounded-lg border border-hairline text-ink-muted hover:text-ink lg:hidden"
                aria-label="Tutup Menu">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>
        </div>

        {{-- Navigation Groups --}}
        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5 text-[13px]">
            <div>
                <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Utama</p>
                <div class="space-y-0.5">
                    <a wire:navigate.hover href="{{ route('dashboard', ['locale' => $locale]) }}"
                        @click="sidebarOpen = false"
                        class="flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ $currentRoute === 'dashboard' ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:bg-surface-alt hover:text-ink' }}">
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.6">
                            <rect x="3" y="3" width="7" height="7" rx="1" />
                            <rect x="14" y="3" width="7" height="7" rx="1" />
                            <rect x="3" y="14" width="7" height="7" rx="1" />
                            <rect x="14" y="14" width="7" height="7" rx="1" />
                        </svg>
                        <span>Ringkasan</span>
                    </a>
                </div>
            </div>

            @if ($canCatalog)
                <div>
                    <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Konten &amp;
                        Katalog</p>
                    <div class="space-y-0.5">
                        <a wire:navigate.hover href="{{ route('admin.homepage', ['locale' => $locale]) }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ $currentRoute === 'admin.homepage' ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:bg-surface-alt hover:text-ink' }}">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6h-6v6H4a1 1 0 0 1-1-1v-9.5z" />
                            </svg>
                            <span>Manajemen Beranda</span>
                        </a>

                        <a wire:navigate.hover href="{{ route('admin.packages', ['locale' => $locale]) }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ $currentRoute === 'admin.packages' ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:bg-surface-alt hover:text-ink' }}">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M20.25 7.5l-8.25 4.5-8.25-4.5M12 12v9m9-13.5v9L12 21l-9-4.5v-9L12 3l9 4.5z" />
                            </svg>
                            <span>Paket Umrah</span>
                        </a>

                        <a wire:navigate.hover href="{{ route('admin.destinations', ['locale' => $locale]) }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ $currentRoute === 'admin.destinations' ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:bg-surface-alt hover:text-ink' }}">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z" />
                                <circle cx="12" cy="10" r="2.5" />
                            </svg>
                            <span>Destinasi &amp; Peta</span>
                        </a>

                        <a wire:navigate.hover href="{{ route('dashboard.articles.index', ['locale' => $locale]) }}"
                            @click="sidebarOpen = false"
                            class="flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition-colors {{ request()->routeIs('dashboard.articles.*') ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:bg-surface-alt hover:text-ink' }}">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9z" />
                            </svg>
                            <span>Artikel &amp; Jurnal</span>
                        </a>
                    </div>
                </div>
            @endif

            <div>
                <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Operasional</p>
                <div class="space-y-0.5 text-ink-soft">
                    @if ($canBookings)
                        <a wire:navigate.hover href="{{ route('admin.bookings', ['locale' => $locale]) }}"
                            @click="sidebarOpen = false"
                            class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 font-medium transition-colors {{ $currentRoute === 'admin.bookings' ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:bg-surface-alt hover:text-ink' }}">
                            <span class="flex min-w-0 items-center gap-3">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2" />
                                </svg>
                                <span class="truncate">Booking &amp; Pembayaran</span>
                            </span>
                            @if ($pendingVerificationCount > 0)
                                <span
                                    class="shrink-0 rounded-full px-1.5 py-0.5 font-mono text-[10px] font-semibold {{ $currentRoute === 'admin.bookings' ? 'bg-white/20 text-primary-ink' : 'bg-warm/15 text-warm' }}">
                                    {{ $pendingVerificationCount }}
                                </span>
                            @endif
                        </a>
                    @endif

                    <div class="flex items-center justify-between rounded-lg px-3 py-2">
                        <span class="flex items-center gap-3">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6" />
                            </svg>
                            <span>Konten Ibadah</span>
                        </span>
                        <span
                            class="rounded border border-hairline px-1.5 py-0.5 text-[9px] uppercase tracking-wider">M3</span>
                    </div>

                    <div class="flex items-center justify-between rounded-lg px-3 py-2">
                        <span class="flex items-center gap-3">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 10h8M8 14h5m-9 6l2.5-2.5H19a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14z" />
                            </svg>
                            <span>Leads Konsultasi</span>
                        </span>
                        <span
                            class="rounded border border-hairline px-1.5 py-0.5 text-[9px] uppercase tracking-wider">M4</span>
                    </div>
                </div>
            </div>

            @if ($isAdmin)
                <div>
                    <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">Sistem</p>
                    <div class="space-y-0.5 text-ink-soft">
                        <div class="flex items-center justify-between rounded-lg px-3 py-2">
                            <span class="flex items-center gap-3">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M16 11a4 4 0 1 1-8 0 4 4 0 0 1 8 0zM4 20a8 8 0 0 1 16 0" />
                                </svg>
                                <span>Pengguna &amp; Undangan</span>
                            </span>
                            <span
                                class="rounded border border-hairline px-1.5 py-0.5 text-[9px] uppercase tracking-wider">M4</span>
                        </div>
                        <div class="flex items-center justify-between rounded-lg px-3 py-2">
                            <span class="flex items-center gap-3">
                                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12l2 2 4-4m5-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" />
                                </svg>
                                <span>Audit Log</span>
                            </span>
                            <span
                                class="rounded border border-hairline px-1.5 py-0.5 text-[9px] uppercase tracking-wider">M4</span>
                        </div>
                    </div>
                </div>
            @endif
        </nav>

        {{-- Bottom User Card --}}
        <div class="border-t border-hairline p-4">
            <div class="mb-3 flex items-center justify-between gap-2">
                <div class="min-w-0 text-start">
                    <p class="truncate text-xs font-medium text-ink">{{ $user?->name }}</p>
                    <p class="truncate font-mono text-[10px] uppercase tracking-wider text-warm">
                        {{ $user?->role?->slug }}
                    </p>
                </div>
                <a href="{{ route('home', ['locale' => $locale]) }}" target="_blank" title="Lihat Website"
                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg border border-hairline text-ink-muted transition-colors hover:border-hairline-strong hover:text-ink">
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M14 5h5v5m0-5L10 14M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5" />
                    </svg>
                </a>
            </div>

            <form method="POST" action="{{ route('logout', ['locale' => $locale]) }}">
                @csrf
                <x-ui.button type="submit" variant="outline" size="sm" class="w-full">
                    Keluar
                </x-ui.button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex min-h-screen flex-col lg:ps-64">
        {{-- Sticky Topbar --}}
        <header
            class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-hairline bg-canvas/95 px-4 backdrop-blur-sm sm:px-8">
            <div class="flex items-center gap-3">
                <button type="button" @click="sidebarOpen = true"
                    class="inline-flex size-9 items-center justify-center rounded-lg border border-hairline text-ink lg:hidden"
                    aria-label="Buka Menu">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
                <a href="{{ route('home', ['locale' => $locale]) }}" target="_blank"
                    class="hidden items-center gap-1.5 text-xs font-medium text-ink-muted transition-colors hover:text-ink sm:inline-flex">
                    <span>Lihat Website Publik</span>
                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5m0-5L10 14" />
                    </svg>
                </a>
            </div>

            <div class="flex items-center gap-2">
                <flux:dropdown position="bottom" align="end">
                    <flux:button variant="ghost" size="sm"
                        class="px-2 text-[12px] font-medium text-ink/80 hover:text-ink">
                        {{ strtoupper($locale) }}
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item href="{{ $adminLangUrl('id') }}">Indonesia (ID)</flux:menu.item>
                        <flux:menu.item href="{{ $adminLangUrl('en') }}">English (EN)</flux:menu.item>
                        <flux:menu.item href="{{ $adminLangUrl('ar') }}">العربية (AR)</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>

                <flux:dropdown position="bottom" align="end" x-data>
                    <flux:button variant="ghost" size="sm" class="px-2 text-ink/80 hover:text-ink">
                        <flux:icon name="sun" variant="mini" class="block size-4 dark:hidden" />
                        <flux:icon name="moon" variant="mini" class="hidden size-4 dark:block" />
                    </flux:button>
                    <flux:menu>
                        <flux:menu.item icon="sun"
                            x-on:click="window.rihlahTransition ? window.rihlahTransition(() => { $flux.appearance = 'light' }) : ($flux.appearance = 'light')">
                            Terang</flux:menu.item>
                        <flux:menu.item icon="moon"
                            x-on:click="window.rihlahTransition ? window.rihlahTransition(() => { $flux.appearance = 'dark' }) : ($flux.appearance = 'dark')">
                            Gelap</flux:menu.item>
                        <flux:menu.item icon="computer-desktop"
                            x-on:click="window.rihlahTransition ? window.rihlahTransition(() => { $flux.appearance = 'system' }) : ($flux.appearance = 'system')">
                            Sistem</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
            </div>
        </header>

        <main class="flex-1 p-5 sm:p-8">
            <div class="mx-auto max-w-[1200px]">
                {{ $slot }}
            </div>
        </main>
    </div>

    @fluxScripts
    <x-motion />
</body>

</html>