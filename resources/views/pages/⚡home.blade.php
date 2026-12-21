<?php

use Livewire\Component;

new class extends Component {
    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title(__('ui.brand_name') . ' — ' . __('ui.brand_sub'));
    }
};
?>

<div class="overflow-x-clip">
    {{-- 1. HERO SECTION --}}
    <section class="relative border-b border-hairline bg-canvas py-14 sm:py-20 lg:py-24">
        <div class="bg-geometric-pattern pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-gold/40 to-transparent" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid items-center gap-12 lg:grid-cols-12">
                {{-- Copy Column --}}
                <div class="space-y-6 text-start lg:col-span-7">
                    <x-ui.badge variant="gold">
                        <span class="size-1.5 rounded-full bg-gold"></span>
                        {{ __('ui.hero.eyebrow') }}
                    </x-ui.badge>

                    <h1 class="font-display text-4xl font-semibold leading-[1.1] tracking-tight text-ink sm:text-5xl lg:text-6xl">
                        {{ __('ui.hero.title') }}
                    </h1>

                    <p class="max-w-xl text-base leading-relaxed text-ink-muted sm:text-lg">
                        {{ __('ui.hero.subtitle') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <x-ui.button href="#paket" size="lg">
                            {{ __('ui.hero.cta_primary') }}
                            <svg class="size-4 rtl:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 10h12m0 0l-4.5-4.5M16 10l-4.5 4.5"/>
                            </svg>
                        </x-ui.button>
                        <x-ui.button href="#simulasi" variant="outline" size="lg">
                            {{ __('ui.hero.cta_secondary') }}
                        </x-ui.button>
                    </div>
                </div>

                {{-- Bespoke Architectural Arch SVG Visual --}}
                <div class="lg:col-span-5">
                    <div class="relative mx-auto max-w-md overflow-hidden rounded-[2rem] border border-gold/30 bg-gradient-to-br from-[#0b4a3b] via-[#0a3c30] to-[#06241d] p-7 text-[#f6f1e6] shadow-[0_24px_60px_-20px_rgba(11,74,59,0.45)] sm:p-8">
                        <div class="pointer-events-none absolute -top-16 -end-16 size-48 rounded-full bg-[#d9b36c]/15 blur-2xl"></div>
                        <div class="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-[#d9b36c]/60 to-transparent"></div>

                        <div class="relative flex flex-col items-center text-center">
                            <span class="text-[11px] font-semibold uppercase tracking-[0.2em] text-[#e6c98e]">
                                {{ __('ui.hero.card_label') }}
                            </span>

                            {{-- Vector Mosque Courtyard Arch & Ka'bah Minimalist Artwork --}}
                            <svg viewBox="0 0 280 230" class="my-5 h-auto w-full max-w-[270px]" role="img" aria-label="{{ __('ui.hero.card_title') }}">
                                <defs>
                                    <linearGradient id="archGold" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#f0d7a3"/>
                                        <stop offset="100%" stop-color="#9e742b"/>
                                    </linearGradient>
                                    <radialGradient id="sanctuaryGlow" cx="50%" cy="48%" r="48%">
                                        <stop offset="0%" stop-color="#d9b36c" stop-opacity="0.28"/>
                                        <stop offset="100%" stop-color="#0b4a3b" stop-opacity="0"/>
                                    </radialGradient>
                                </defs>

                                <circle cx="140" cy="118" r="88" fill="url(#sanctuaryGlow)"/>

                                {{-- Outer Pointed Arch --}}
                                <path d="M40 214 V120 C40 62 96 34 140 16 C184 34 240 62 240 120 V214" fill="none" stroke="url(#archGold)" stroke-width="1.6"/>
                                <path d="M52 214 V123 C52 72 100 47 140 31 C180 47 228 72 228 123 V214" fill="#0d5443" fill-opacity="0.45" stroke="#d9b36c" stroke-width="0.9" stroke-opacity="0.5"/>

                                {{-- Crescent & Star at Apex --}}
                                <circle cx="140" cy="60" r="8.5" fill="none" stroke="#f0d7a3" stroke-width="1.3"/>
                                <path d="M143 52.2 A7.5 7.5 0 1 0 143 67.8 A6 6 0 1 1 143 52.2 Z" fill="#f0d7a3"/>

                                {{-- Concentric Courtyard Rings --}}
                                <ellipse cx="140" cy="166" rx="72" ry="26" fill="none" stroke="#d9b36c" stroke-width="0.9" stroke-opacity="0.38" stroke-dasharray="4 5"/>
                                <ellipse cx="140" cy="166" rx="52" ry="18" fill="none" stroke="#d9b36c" stroke-width="1" stroke-opacity="0.58"/>

                                {{-- Stylized Isometric Ka'bah --}}
                                <g transform="translate(140, 146)">
                                    <polygon points="0,-24 22,-13 0,-2 -22,-13" fill="#18231f" stroke="#d9b36c" stroke-width="1.1"/>
                                    <polygon points="-22,-13 0,-2 0,24 -22,12" fill="#0d1412" stroke="#d9b36c" stroke-width="0.9"/>
                                    <polygon points="0,-2 22,-13 22,12 0,24" fill="#131c19" stroke="#d9b36c" stroke-width="0.9"/>
                                    {{-- Kiswah gold belt --}}
                                    <polygon points="-22,-4 0,7 0,11 -22,0" fill="#d9b36c" opacity="0.88"/>
                                    <polygon points="0,7 22,-4 22,0 0,11" fill="#b58432" opacity="0.95"/>
                                </g>

                                {{-- Base Line --}}
                                <line x1="22" y1="214" x2="258" y2="214" stroke="#d9b36c" stroke-width="1.2" stroke-opacity="0.65"/>
                            </svg>

                            <h2 class="font-display text-2xl font-semibold text-white">{{ __('ui.hero.card_title') }}</h2>
                            <p class="mt-1.5 max-w-xs text-xs leading-relaxed text-[#cfe0d9]">
                                {{ __('ui.hero.card_caption') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Trust Highlights Strip --}}
            <div class="mt-14 grid grid-cols-2 gap-4 border-t border-hairline pt-8 lg:grid-cols-4 lg:gap-8">
                @foreach (__('ui.hero.stats') as $stat)
                    <div class="text-start">
                        <p class="font-display text-2xl font-semibold text-brand sm:text-3xl dark:text-[#6ad3b2]">{{ $stat['value'] }}</p>
                        <p class="mt-1 text-xs leading-snug text-ink-muted sm:text-sm">{{ $stat['label'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 2. CURATED PACKAGES SECTION --}}
    <section id="paket" class="scroll-mt-20 py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl text-start">
                <x-ui.badge>{{ __('ui.packages.eyebrow') }}</x-ui.badge>
                <h2 class="font-display mt-4 text-3xl font-semibold tracking-tight text-ink sm:text-4xl lg:text-5xl">
                    {{ __('ui.packages.title') }}
                </h2>
                <p class="mt-3 text-base leading-relaxed text-ink-muted">
                    {{ __('ui.packages.subtitle') }}
                </p>
            </div>

            <div class="mt-10 grid gap-6 lg:grid-cols-3">
                @foreach (__('ui.packages.items') as $item)
                    @php $isFeatured = $item['featured']; @endphp
                    <article class="relative flex flex-col rounded-2xl border p-7 text-start transition-all duration-200 hover:-translate-y-0.5 {{ $isFeatured ? 'border-gold/70 bg-gradient-to-b from-[#0b4a3b] to-[#083429] text-[#f7f3eb] shadow-[0_20px_50px_-24px_rgba(11,74,59,0.55)] dark:from-[#12382c] dark:to-[#0c251d]' : 'border-hairline bg-surface text-ink hover:border-gold/50' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-[0.12em] {{ $isFeatured ? 'text-[#e8cb92]' : 'text-gold-ink' }}">
                                {{ $item['tier'] }}
                            </span>
                            @if ($isFeatured)
                                <x-ui.badge variant="dark-gold">{{ __('ui.packages.featured_badge') }}</x-ui.badge>
                            @endif
                        </div>

                        <h3 class="font-display mt-4 text-3xl font-semibold {{ $isFeatured ? 'text-white' : 'text-ink' }}">
                            {{ $item['title'] }}
                        </h3>

                        <p class="mt-2.5 text-sm leading-relaxed {{ $isFeatured ? 'text-[#d3e2dc]' : 'text-ink-muted' }}">
                            {{ $item['desc'] }}
                        </p>

                        <div class="my-6 border-y py-4 {{ $isFeatured ? 'border-white/15' : 'border-hairline' }}">
                            <p class="text-[11px] uppercase tracking-wider {{ $isFeatured ? 'text-[#cde0d8]' : 'text-ink-muted' }}">
                                {{ __('ui.packages.from_label') }}
                            </p>
                            <p dir="ltr" class="mt-1 inline-block font-display text-3xl font-semibold {{ $isFeatured ? 'text-[#f0d7a3]' : 'text-brand dark:text-[#6ad3b2]' }}">
                                {{ $item['price'] }}
                            </p>
                        </div>

                        <ul class="mb-8 space-y-3 text-sm {{ $isFeatured ? 'text-[#edf5f1]' : 'text-ink' }}">
                            @foreach ($item['features'] as $feature)
                                <li class="flex items-start gap-2.5">
                                    <svg class="mt-0.5 size-4 shrink-0 {{ $isFeatured ? 'text-[#e8cb92]' : 'text-brand dark:text-[#6ad3b2]' }}" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/>
                                    </svg>
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-auto">
                            @if ($isFeatured)
                                <x-ui.button href="#konsultasi" variant="gold" class="w-full">{{ __('ui.packages.cta') }}</x-ui.button>
                            @else
                                <x-ui.button href="#konsultasi" variant="outline" class="w-full">{{ __('ui.packages.cta') }}</x-ui.button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <x-ui.callout variant="gold" class="mt-8">
                {{ __('ui.packages.note') }}
            </x-ui.callout>
        </div>
    </section>

    {{-- 3. INTERACTIVE TAWAF SIMULATION SPOTLIGHT --}}
    <section
        id="simulasi"
        class="scroll-mt-20 border-y border-[#1e4a3d] bg-[#082d24] py-16 text-[#f5f1e8] sm:py-24 dark:bg-[#0c1d18]"
        x-data="{
            lap: 1,
            circumference: 578.05,
            addLap() { if (this.lap < 7) this.lap++; },
            reset() { this.lap = 0; }
        }"
    >
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="grid items-center gap-12 lg:grid-cols-12">
                {{-- Interactive SVG Canvas --}}
                <div class="order-2 lg:order-1 lg:col-span-6">
                    <div class="mx-auto max-w-md rounded-3xl border border-[#d9b36c]/30 bg-[#0b3a2f]/90 p-6 shadow-2xl sm:p-8 dark:bg-[#102720]">
                        <div class="flex items-center justify-between text-xs text-[#cde0d8]">
                            <span>{{ __('ui.sim.counter_clockwise') }}</span>
                            <span dir="ltr" class="font-mono text-sm font-semibold text-[#f0d7a3]">
                                <span x-text="lap">1</span> / 7
                            </span>
                        </div>

                        <svg viewBox="0 0 280 280" class="mx-auto my-4 h-auto w-full max-w-[290px]" role="img" aria-label="{{ __('ui.sim.lap_label') }}">
                            {{-- Subtle courtyard grid rings --}}
                            <circle cx="140" cy="140" r="118" fill="none" stroke="#d9b36c" stroke-width="0.6" stroke-opacity="0.22"/>
                            <circle cx="140" cy="140" r="64" fill="none" stroke="#d9b36c" stroke-width="0.6" stroke-opacity="0.22"/>

                            {{-- Start line toward Hajar Aswad (SE corner) --}}
                            <line x1="164" y1="164" x2="220" y2="220" stroke="#e6c47f" stroke-width="1.2" stroke-dasharray="4 4" stroke-opacity="0.75"/>

                            {{-- Counter-clockwise Tawaf Track --}}
                            <g transform="translate(140, 140) rotate(45)">
                                <path
                                    d="M 92 0 A 92 92 0 1 0 -92 0 A 92 92 0 1 0 92 0"
                                    fill="none"
                                    stroke="var(--rihlah-sim-track)"
                                    stroke-width="10"
                                />
                                <path
                                    d="M 92 0 A 92 92 0 1 0 -92 0 A 92 92 0 1 0 92 0"
                                    fill="none"
                                    stroke="var(--rihlah-sim-active)"
                                    stroke-width="10"
                                    stroke-linecap="round"
                                    :stroke-dasharray="circumference"
                                    :stroke-dashoffset="circumference - (lap / 7) * circumference"
                                    class="transition-[stroke-dashoffset] duration-700 ease-out motion-reduce:transition-none"
                                />
                                {{-- Moving Pilgrim Marker (CCW) --}}
                                <g
                                    :style="`transform: rotate(${-(lap * (360 / 7))}deg); transition: transform 0.7s cubic-bezier(0.22,1,0.36,1);`"
                                    class="motion-reduce:transition-none"
                                >
                                    <circle cx="92" cy="0" r="8" fill="#faf8f4" stroke="#0b4a3b" stroke-width="3"/>
                                </g>
                            </g>

                            {{-- Hijr Ismail (North arc) --}}
                            <path d="M 122 114 A 18 15 0 0 1 158 114" fill="none" stroke="#d9b36c" stroke-width="2" stroke-opacity="0.75"/>

                            {{-- Maqam Ibrahim (East marker) --}}
                            <circle cx="182" cy="140" r="4.5" fill="#d9b36c" fill-opacity="0.85"/>

                            {{-- Ka'bah Top-Down --}}
                            <g transform="translate(140, 140)">
                                <rect x="-24" y="-24" width="48" height="48" rx="3" fill="#0d1714" stroke="#d9b36c" stroke-width="1.6"/>
                                <rect x="-20" y="-20" width="40" height="40" rx="1.5" fill="none" stroke="#d9b36c" stroke-width="0.6" stroke-opacity="0.45"/>
                                {{-- Hajar Aswad Corner (SE) --}}
                                <circle cx="24" cy="24" r="4.8" fill="#47d1a5" stroke="#082d24" stroke-width="1.6"/>
                            </g>
                        </svg>

                        {{-- Legend --}}
                        <div class="mb-5 flex flex-wrap justify-center gap-x-4 gap-y-1.5 text-[11px] text-[#cfe0d8]">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 rounded-full bg-[#47d1a5]"></span>{{ __('ui.sim.hajar_aswad') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="size-2.5 rounded-full bg-[#d9b36c]"></span>{{ __('ui.sim.maqam') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-0.5 w-3 bg-[#d9b36c]"></span>{{ __('ui.sim.hijr_ismail') }}
                            </span>
                        </div>

                        {{-- Interactive Controls --}}
                        <div class="flex items-center justify-center gap-3">
                            <button
                                type="button"
                                @click="addLap()"
                                :disabled="lap >= 7"
                                class="inline-flex items-center justify-center rounded-full bg-[#d9b36c] px-6 py-2.5 text-sm font-semibold text-[#120d05] transition hover:bg-[#e8cb92] disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                {{ __('ui.sim.add_lap') }}
                            </button>
                            <button
                                type="button"
                                @click="reset()"
                                class="inline-flex items-center justify-center rounded-full border border-white/25 px-5 py-2.5 text-sm font-medium text-[#f2efe9] transition hover:bg-white/10"
                            >
                                {{ __('ui.sim.reset') }}
                            </button>
                        </div>

                        <p x-show="lap === 7" x-cloak class="mt-4 text-center text-xs font-semibold text-[#7ae0be]">
                            {{ __('ui.sim.completed') }}
                        </p>
                    </div>
                </div>

                {{-- Text & Arabic Sample --}}
                <div class="order-1 space-y-6 text-start lg:order-2 lg:col-span-6">
                    <x-ui.badge variant="dark-gold">{{ __('ui.sim.eyebrow') }}</x-ui.badge>

                    <h2 class="font-display text-3xl font-semibold leading-tight text-white sm:text-4xl lg:text-5xl">
                        {{ __('ui.sim.title') }}
                    </h2>

                    <p class="text-base leading-relaxed text-[#d1e1db]">
                        {{ __('ui.sim.subtitle') }}
                    </p>

                    <div class="rounded-2xl border border-[#d9b36c]/25 bg-white/5 p-5">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-[#e6c98e]">
                            {{ __('ui.sim.arabic_label') }}
                        </p>
                        <p dir="rtl" lang="ar" class="font-arabic-script mt-3 text-right text-2xl text-[#fcf8ef] sm:text-3xl">
                            {{ __('ui.sim.arabic_quote') }}
                        </p>
                    </div>

                    <p class="text-xs leading-relaxed text-[#b2c9c0]">
                        {{ __('ui.sim.disclaimer') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. DESTINATIONS TEASER --}}
    <section id="destinasi" class="scroll-mt-20 py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl text-start">
                <x-ui.badge variant="gold">{{ __('ui.destinations.eyebrow') }}</x-ui.badge>
                <h2 class="font-display mt-4 text-3xl font-semibold tracking-tight text-ink sm:text-4xl lg:text-5xl">
                    {{ __('ui.destinations.title') }}
                </h2>
                <p class="mt-3 text-base leading-relaxed text-ink-muted">
                    {{ __('ui.destinations.subtitle') }}
                </p>
            </div>

            @php
                $cardThemes = [
                    'from-[#0b4a3b] to-[#156953]',
                    'from-[#1c4b42] to-[#0e2d27]',
                    'from-[#7d5c23] to-[#4a3512]',
                    'from-[#243c36] to-[#12201d]',
                ];
            @endphp

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (__('ui.destinations.items') as $index => $dest)
                    <article class="group overflow-hidden rounded-2xl border border-hairline bg-surface text-start transition-all duration-200 hover:-translate-y-0.5 hover:border-gold/50">
                        <div class="relative flex h-40 flex-col justify-end overflow-hidden bg-gradient-to-br {{ $cardThemes[$index % count($cardThemes)] }} p-5 text-white">
                            <div class="bg-geometric-pattern pointer-events-none absolute inset-0 opacity-20" aria-hidden="true"></div>
                            <span class="relative text-[10px] font-semibold uppercase tracking-[0.16em] text-[#f0d7a3]">
                                {{ $dest['region'] }}
                            </span>
                            <h3 class="font-display relative mt-1 text-2xl font-semibold leading-tight text-white">
                                {{ $dest['name'] }}
                            </h3>
                        </div>
                        <div class="p-5">
                            <p class="text-sm leading-relaxed text-ink-muted">{{ $dest['desc'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. HOW IT WORKS --}}
    <section id="alur" class="scroll-mt-20 border-t border-hairline bg-surface-alt/55 py-16 sm:py-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="max-w-2xl text-start">
                <x-ui.badge>{{ __('ui.how.eyebrow') }}</x-ui.badge>
                <h2 class="font-display mt-4 text-3xl font-semibold tracking-tight text-ink sm:text-4xl lg:text-5xl">
                    {{ __('ui.how.title') }}
                </h2>
            </div>

            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (__('ui.how.steps') as $step)
                    <x-ui.card padding="p-6" class="text-start">
                        <span dir="ltr" class="inline-block font-display text-4xl font-semibold text-gold">
                            {{ $step['num'] }}
                        </span>
                        <h3 class="mt-3 text-base font-bold text-ink">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">{{ $step['desc'] }}</p>
                    </x-ui.card>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. FINAL CONSULTATION CTA --}}
    <section id="konsultasi" class="scroll-mt-20 py-16 sm:py-24">
        <div class="mx-auto max-w-5xl px-4 sm:px-6">
            <div class="relative overflow-hidden rounded-[2rem] border border-gold/40 bg-gradient-to-br from-[#0b4a3b] via-[#093b2f] to-[#06241d] px-6 py-12 text-center text-[#f7f3eb] shadow-[0_24px_60px_-22px_rgba(11,74,59,0.5)] sm:px-12 sm:py-16">
                <div class="bg-geometric-pattern pointer-events-none absolute inset-0 opacity-20" aria-hidden="true"></div>

                <div class="relative mx-auto max-w-2xl space-y-5">
                    <x-ui.badge variant="dark-gold">{{ __('ui.cta.eyebrow') }}</x-ui.badge>

                    <h2 class="font-display text-3xl font-semibold leading-tight text-white sm:text-5xl">
                        {{ __('ui.cta.title') }}
                    </h2>

                    <p class="text-sm leading-relaxed text-[#d4e3dd] sm:text-base">
                        {{ __('ui.cta.subtitle') }}
                    </p>

                    <div class="flex flex-wrap items-center justify-center gap-3 pt-3">
                        <x-ui.button href="#paket" variant="gold" size="lg">
                            {{ __('ui.cta.button') }}
                        </x-ui.button>
                        <x-ui.button href="#konsultasi" variant="surface-dark" size="lg">
                            {{ __('ui.cta.secondary') }}
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>