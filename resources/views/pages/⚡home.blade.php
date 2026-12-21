<?php

use Livewire\Component;

new class extends Component {
    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title(__('ui.page_title'));
    }
};
?>

<div class="overflow-x-clip">
    {{-- 1. FULL-BLEED EDITORIAL HERO --}}
    <section class="relative flex min-h-[100svh] items-center pt-24 pb-16 lg:min-h-[820px] lg:pt-28 lg:pb-14">
        {{-- Atmospheric backdrop + optional real photography slot (public/images/hero.jpg) --}}
        <div class="hero-backdrop-base pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <img
            src="{{ asset('images/hero.jpg') }}"
            alt=""
            onerror="this.remove()"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center"
            loading="eager"
        >
        <div class="hero-scrim pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-canvas to-transparent" aria-hidden="true"></div>

        <div class="relative mx-auto w-full max-w-[1320px] px-5 sm:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-10">
                {{-- Left Column: High-contrast Editorial Copy --}}
                <div class="space-y-6 text-start lg:col-span-6">
                    <div class="inline-flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.2em] text-ink/75 rtl:tracking-normal">
                        <svg class="size-3.5 text-warm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 3v3M12 18v3M3 12h3M18 12h3"/>
                            <circle cx="12" cy="12" r="2.2" fill="currentColor" stroke="none"/>
                        </svg>
                        <span>{{ __('ui.hero.eyebrow') }}</span>
                    </div>

                    <h1 class="font-display max-w-[11ch] text-[52px] leading-[0.98] font-normal tracking-[-0.025em] text-ink sm:text-[68px] lg:text-[78px] rtl:max-w-[14ch] rtl:leading-[1.2] rtl:font-semibold">
                        {{ __('ui.hero.title') }}
                    </h1>

                    <div class="h-px w-10 bg-ink/35"></div>

                    <p class="max-w-md text-[15px] leading-[1.68] text-ink/80 sm:text-base">
                        {{ __('ui.hero.subtitle') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <x-ui.button href="#konsultasi" size="lg">
                            <span>{{ __('ui.hero.cta_primary') }}</span>
                            <svg class="size-4 rtl:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 10h12m0 0-4.2-4.2M16 10l-4.2 4.2"/>
                            </svg>
                        </x-ui.button>
                        <x-ui.button href="#paket" variant="soft" size="lg">
                            <span>{{ __('ui.hero.cta_secondary') }}</span>
                            <svg class="size-4 opacity-70 rtl:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 10h12m0 0-4.2-4.2M16 10l-4.2 4.2"/>
                            </svg>
                        </x-ui.button>
                    </div>

                    {{-- Micro Trust Strip --}}
                    <div class="grid max-w-lg grid-cols-1 gap-4 pt-8 sm:grid-cols-3 sm:gap-5">
                        @foreach (__('ui.hero.trust') as $trust)
                            <div class="flex items-start gap-2.5 text-start">
                                <span class="mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-full border border-ink/15 bg-surface/65 text-ink/80">
                                    @if ($loop->index === 0)
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M3 21h18M5 21V7l7-4 7 4v14"/></svg>
                                    @elseif ($loop->index === 1)
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a15 15 0 0 1 0 18M12 3a15 15 0 0 0 0 18"/></svg>
                                    @else
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 3a7 7 0 0 0-7 7v5a2 2 0 0 0 2 2h1v-6H5M19 11h-3v6h1a2 2 0 0 0 2-2v-5a7 7 0 0 0-7-7"/></svg>
                                    @endif
                                </span>
                                <div class="leading-tight">
                                    <p class="text-[12px] font-semibold text-ink">{{ $trust['label'] }}</p>
                                    <p class="mt-0.5 text-[9.5px] font-medium uppercase tracking-[0.14em] text-ink-muted rtl:tracking-normal">{{ $trust['meta'] }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Right Column: Stacked Floating Glass Bento Cards --}}
                <div
                    class="space-y-3.5 lg:col-span-6 lg:ps-8"
                    x-data="{
                        selected: [0, 2],
                        toggle(i) {
                            this.selected.includes(i)
                                ? this.selected = this.selected.filter(x => x !== i)
                                : this.selected.push(i);
                        },
                        reset() { this.selected = [0, 2]; }
                    }"
                >
                    {{-- Bento Card 1: Editorial Sample Itinerary --}}
                    <div class="glass-panel rounded-2xl p-5 sm:p-6">
                        <div class="flex items-center justify-between gap-4 pb-4">
                            <div class="flex items-center gap-3.5 text-start">
                                <div class="relative size-12 shrink-0 overflow-hidden rounded-full bg-gradient-to-br from-[#c9b393] via-[#6b6d72] to-[#1b2733] ring-1 ring-ink/10">
                                    <img
                                        src="{{ asset('images/thumb-makkah.jpg') }}"
                                        alt=""
                                        onerror="this.remove()"
                                        class="h-full w-full object-cover"
                                    >
                                </div>
                                <div>
                                    <h2 class="font-display text-[22px] leading-tight text-ink sm:text-2xl rtl:font-sans rtl:text-lg rtl:font-semibold">
                                        {{ __('ui.hero.itinerary.title') }}
                                    </h2>
                                    <p class="mt-0.5 flex items-center gap-1 text-xs text-ink-muted">
                                        <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path d="M12 21s-7-5.5-7-11a7 7 0 1 1 14 0c0 5.5-7 11-7 11Z"/>
                                            <circle cx="12" cy="10" r="2.2"/>
                                        </svg>
                                        <span>{{ __('ui.hero.itinerary.subtitle') }}</span>
                                    </p>
                                </div>
                            </div>
                            <span class="text-ink-soft" aria-hidden="true">•••</span>
                        </div>

                        <div class="divide-y divide-hairline border-t border-hairline">
                            @foreach (__('ui.hero.itinerary.days') as $row)
                                <div class="flex items-center justify-between gap-4 py-2.5 text-start text-[13px]">
                                    <div class="flex items-center gap-3.5">
                                        <span class="flex w-14 shrink-0 items-center gap-2 text-xs text-ink-soft">
                                            <span class="size-1.5 rounded-full {{ $loop->index === 4 ? 'bg-warm' : 'bg-ink/25' }}"></span>
                                            {{ $row['day'] }}
                                        </span>
                                        <span class="font-medium text-ink">{{ $row['label'] }}</span>
                                    </div>
                                    <svg class="size-3.5 shrink-0 text-ink-soft" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m0 0-4-4m4 4-4 4"/>
                                    </svg>
                                </div>
                            @endforeach
                        </div>

                        <a href="#paket" class="mt-1 flex items-center justify-between border-t border-hairline pt-3.5 text-xs font-medium text-ink transition-colors hover:text-warm">
                            <span>{{ __('ui.hero.itinerary.cta') }}</span>
                            <svg class="size-3.5 rtl:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 10h12m0 0-4-4m4 4-4 4"/>
                            </svg>
                        </a>
                    </div>

                    {{-- Bento Card 2: Dark Obsidian Interactive Preferences Bar --}}
                    <div class="rounded-2xl border border-white/10 bg-[#101925]/92 px-5 py-4 text-[#f3efe8] shadow-[0_18px_40px_-20px_rgba(0,0,0,0.5)] backdrop-blur-xl">
                        <div class="mb-3 flex items-center justify-between text-[10px] font-medium uppercase tracking-[0.18em] text-[#a9b3be] rtl:tracking-normal">
                            <span>{{ __('ui.hero.prefs.label') }}</span>
                            <button type="button" @click="reset()" class="text-[#d6cdc0] transition-colors hover:text-white">
                                {{ __('ui.hero.prefs.reset') }}
                            </button>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach (__('ui.hero.prefs.items') as $idx => $pref)
                                <button
                                    type="button"
                                    @click="toggle({{ $idx }})"
                                    :class="selected.includes({{ $idx }})
                                        ? 'border-[#d9cbb6]/60 bg-white/14 text-white'
                                        : 'border-white/12 bg-white/[0.04] text-[#aeb7c1] hover:bg-white/[0.08]'"
                                    class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-medium transition-all"
                                >
                                    <span
                                        :class="selected.includes({{ $idx }}) ? 'bg-[#d9cbb6]' : 'bg-white/25'"
                                        class="size-1.5 rounded-full transition-colors"
                                    ></span>
                                    {{ $pref }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Bento Card 3: Mini Hijaz Route Map & Timeline --}}
                    <div class="glass-panel grid grid-cols-12 overflow-hidden rounded-2xl">
                        {{-- Minimalist Cartographic SVG Thumbnail --}}
                        <div class="relative col-span-4 flex items-center justify-center bg-[#e7e2d9]/90 p-2 dark:bg-[#1a222c]">
                            <svg viewBox="0 0 140 120" class="h-full w-full max-h-[112px]" aria-hidden="true">
                                {{-- Red Sea abstract contour --}}
                                <path d="M0 0 H52 C48 22 58 44 66 64 C74 84 82 104 94 120 H0 Z" fill="#cfd6db" class="dark:fill-[#26313d]"/>
                                {{-- Hijaz landmass --}}
                                <path d="M52 0 H140 V120 H94 C82 104 74 84 66 64 C58 44 48 22 52 0 Z" fill="#ebe6dc" class="dark:fill-[#1d252e]"/>
                                {{-- Subtle grid lines --}}
                                <path d="M0 40 H140 M0 80 H140 M70 0 V120" stroke="#141c24" stroke-opacity="0.06" stroke-width="0.6"/>
                                {{-- Route curve Madinah -> Makkah -> Taif --}}
                                <path d="M84 32 Q74 58 84 78 Q96 86 106 90" fill="none" stroke="#8c7b6b" stroke-width="1.3" stroke-dasharray="2.5 2.5"/>
                                {{-- Waypoint pins --}}
                                <circle cx="84" cy="32" r="3" fill="#58616a"/>
                                <circle cx="84" cy="78" r="5" fill="#101925" class="dark:fill-[#efeae2]"/>
                                <circle cx="84" cy="78" r="1.8" fill="#f4f1ec" class="dark:fill-[#101925]"/>
                                <circle cx="106" cy="90" r="2.5" fill="#8c7b6b"/>
                            </svg>
                        </div>

                        {{-- Route Timeline --}}
                        <div class="col-span-8 flex flex-col justify-between p-4 text-start sm:p-5">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-display text-xl leading-none text-ink rtl:font-sans rtl:text-sm rtl:font-semibold">
                                        {{ __('ui.hero.route.title') }}
                                    </h3>
                                    <p class="mt-1 text-[11px] text-ink-muted">{{ __('ui.hero.route.meta') }}</p>
                                </div>
                                <a href="#destinasi" class="text-[11px] font-medium text-ink-muted transition-colors hover:text-ink">
                                    {{ __('ui.hero.route.cta') }} →
                                </a>
                            </div>

                            <div class="mt-4">
                                <div class="relative mb-2 flex items-center justify-between px-1">
                                    <span class="absolute inset-x-2 top-1/2 h-px -translate-y-1/2 bg-hairline-strong"></span>
                                    @foreach (__('ui.hero.route.stops') as $stop)
                                        <span class="relative z-10 size-2 rounded-full {{ $loop->index === 1 ? 'bg-primary ring-4 ring-primary/15' : 'bg-ink/35' }}"></span>
                                    @endforeach
                                </div>
                                <div class="grid grid-cols-4 gap-1">
                                    @foreach (__('ui.hero.route.stops') as $stop)
                                        <div class="leading-tight">
                                            <p class="truncate text-[10.5px] font-semibold text-ink">{{ $stop['city'] }}</p>
                                            <p class="truncate text-[9.5px] text-ink-soft">{{ $stop['sub'] }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. EDITORIAL PACKAGES SECTION --}}
    <section id="paket" class="scroll-mt-20 py-20 sm:py-28">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
            <div class="flex flex-col justify-between gap-6 border-b border-hairline pb-10 lg:flex-row lg:items-end">
                <div class="max-w-xl text-start">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                        {{ __('ui.packages.eyebrow') }}
                    </p>
                    <h2 class="font-display mt-3 text-4xl leading-[1.06] font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:leading-[1.25] rtl:font-semibold">
                        {{ __('ui.packages.title') }}
                    </h2>
                </div>
                <p class="max-w-md text-start text-sm leading-relaxed text-ink-muted">
                    {{ __('ui.packages.subtitle') }}
                </p>
            </div>

            @php
                $pkgGradients = [
                    'from-[#d8cfc2] via-[#8c8c8a] to-[#303a45]',
                    'from-[#2e3b48] via-[#1c2632] to-[#0f1722]',
                    'from-[#c7baaa] via-[#7f7468] to-[#2e2924]',
                ];
            @endphp

            <div class="mt-12 grid gap-6 lg:grid-cols-3">
                @foreach (__('ui.packages.items') as $item)
                    @php $isFeatured = $item['featured']; @endphp
                    <article class="group flex flex-col overflow-hidden rounded-2xl border text-start transition-all duration-300 hover:-translate-y-0.5 {{ $isFeatured ? 'border-[#101925] bg-[#101925] text-[#f2eee7] dark:border-white/15 dark:bg-[#151d28]' : 'border-hairline bg-surface text-ink hover:border-hairline-strong' }}">
                        {{-- Photo Frame (supports public/images/pkg-1.jpg .. pkg-3.jpg) --}}
                        <div class="relative aspect-[16/10] overflow-hidden bg-gradient-to-br {{ $pkgGradients[$loop->index % 3] }}">
                            <img
                                src="{{ asset('images/pkg-' . ($loop->index + 1) . '.jpg') }}"
                                alt="{{ $item['title'] }}"
                                onerror="this.remove()"
                                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                            >
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/35 via-transparent to-transparent"></div>
                            <div class="absolute start-4 top-4">
                                <span class="inline-flex rounded-md bg-[#f6f3ee]/90 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-[#141c24] backdrop-blur-sm rtl:tracking-normal">
                                    {{ $item['tier'] }}
                                </span>
                            </div>
                            @if ($isFeatured)
                                <div class="absolute end-4 top-4">
                                    <span class="inline-flex rounded-md border border-white/25 bg-[#101925]/70 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-[#f4f1ec] backdrop-blur-sm">
                                        {{ __('ui.packages.featured_badge') }}
                                    </span>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col p-7">
                            <h3 class="font-display text-3xl font-normal {{ $isFeatured ? 'text-white' : 'text-ink' }} rtl:font-sans rtl:text-xl rtl:font-semibold">
                                {{ $item['title'] }}
                            </h3>
                            <p class="mt-2.5 text-sm leading-relaxed {{ $isFeatured ? 'text-[#b7c0cb]' : 'text-ink-muted' }}">
                                {{ $item['desc'] }}
                            </p>

                            <div class="my-6 border-y py-4 {{ $isFeatured ? 'border-white/12' : 'border-hairline' }}">
                                <p class="text-[10px] font-medium uppercase tracking-[0.16em] {{ $isFeatured ? 'text-[#9aa5b1]' : 'text-ink-soft' }}">
                                    {{ __('ui.packages.from_label') }}
                                </p>
                                <p dir="ltr" class="mt-1 inline-block font-display text-[32px] leading-none {{ $isFeatured ? 'text-[#f2eee7]' : 'text-ink' }}">
                                    {{ $item['price'] }}
                                </p>
                            </div>

                            <ul class="mb-8 space-y-2.5 text-[13px] {{ $isFeatured ? 'text-[#dbe0e6]' : 'text-ink/85' }}">
                                @foreach ($item['features'] as $feature)
                                    <li class="flex items-start gap-2.5">
                                        <span class="mt-1.5 size-1 shrink-0 rounded-full {{ $isFeatured ? 'bg-[#cbb99f]' : 'bg-warm' }}"></span>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-auto">
                                @if ($isFeatured)
                                    <x-ui.button href="#konsultasi" variant="ivory" class="w-full justify-between">
                                        <span>{{ __('ui.packages.cta') }}</span>
                                        <span class="rtl:rotate-180">→</span>
                                    </x-ui.button>
                                @else
                                    <x-ui.button href="#konsultasi" variant="outline" class="w-full justify-between">
                                        <span>{{ __('ui.packages.cta') }}</span>
                                        <span class="rtl:rotate-180">→</span>
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <x-ui.callout class="mt-10 max-w-2xl">
                {{ __('ui.packages.note') }}
            </x-ui.callout>
        </div>
    </section>

    {{-- 3. MINIMALIST RITUAL STUDIO (TAWAF SIMULATION) --}}
    <section
        id="simulasi"
        class="scroll-mt-20 bg-[#0f1722] py-20 text-[#f1ece4] sm:py-28 dark:bg-[#090d12]"
        x-data="{
            lap: 1,
            circumference: 578.05,
            addLap() { if (this.lap < 7) this.lap++; },
            reset() { this.lap = 0; }
        }"
    >
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
            <div class="grid items-center gap-12 lg:grid-cols-12">
                {{-- Architectural Monochrome SVG Canvas --}}
                <div class="order-2 lg:order-1 lg:col-span-6">
                    <div class="mx-auto max-w-md rounded-2xl border border-white/10 bg-white/[0.03] p-6 sm:p-8">
                        <div class="flex items-center justify-between text-xs text-[#9fa9b5]">
                            <span>{{ __('ui.sim.counter_clockwise') }}</span>
                            <span dir="ltr" class="font-mono text-sm font-medium text-[#f1ece4]">
                                <span x-text="lap">1</span> / 7
                            </span>
                        </div>

                        <svg viewBox="0 0 280 280" class="mx-auto my-6 h-auto w-full max-w-[270px]" role="img" aria-label="{{ __('ui.sim.lap_label') }}">
                            <circle cx="140" cy="140" r="120" fill="none" stroke="#efeae2" stroke-opacity="0.06" stroke-width="0.7"/>
                            <circle cx="140" cy="140" r="64" fill="none" stroke="#efeae2" stroke-opacity="0.08" stroke-width="0.7"/>
                            <line x1="164" y1="164" x2="220" y2="220" stroke="#cbb99f" stroke-opacity="0.45" stroke-width="0.9" stroke-dasharray="3 4"/>

                            <g transform="translate(140, 140) rotate(45)">
                                <path d="M 92 0 A 92 92 0 1 0 -92 0 A 92 92 0 1 0 92 0" fill="none" stroke="var(--rihlah-sim-track)" stroke-width="2.5"/>
                                <path
                                    d="M 92 0 A 92 92 0 1 0 -92 0 A 92 92 0 1 0 92 0"
                                    fill="none"
                                    stroke="var(--rihlah-sim-active)"
                                    stroke-width="2.5"
                                    stroke-linecap="round"
                                    :stroke-dasharray="circumference"
                                    :stroke-dashoffset="circumference - (lap / 7) * circumference"
                                    class="transition-[stroke-dashoffset] duration-700 ease-out motion-reduce:transition-none"
                                />
                                <g
                                    :style="`transform: rotate(${-(lap * (360 / 7))}deg); transition: transform 0.7s cubic-bezier(0.22,1,0.36,1);`"
                                    class="motion-reduce:transition-none"
                                >
                                    <circle cx="92" cy="0" r="5.5" fill="#f6f3ee"/>
                                    <circle cx="92" cy="0" r="10" fill="none" stroke="#f6f3ee" stroke-opacity="0.3" stroke-width="1"/>
                                </g>
                            </g>

                            {{-- Hijr Ismail --}}
                            <path d="M 122 114 A 18 14 0 0 1 158 114" fill="none" stroke="#cbb99f" stroke-opacity="0.7" stroke-width="1.2"/>
                            {{-- Maqam Ibrahim --}}
                            <circle cx="182" cy="140" r="3.2" fill="#cbb99f" fill-opacity="0.8"/>

                            {{-- Minimal Top-Down Sanctuary Cube --}}
                            <g transform="translate(140, 140)">
                                <rect x="-22" y="-22" width="44" height="44" rx="2" fill="#090d12" stroke="#d9cbb6" stroke-opacity="0.8" stroke-width="1"/>
                                <circle cx="22" cy="22" r="3.8" fill="#f6f3ee" stroke="#0f1722" stroke-width="1.5"/>
                            </g>
                        </svg>

                        <div class="mb-6 flex flex-wrap justify-center gap-x-5 gap-y-1.5 text-[11px] text-[#9fa9b5]">
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-[#f6f3ee]"></span>{{ __('ui.sim.hajar_aswad') }}</span>
                            <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-[#cbb99f]"></span>{{ __('ui.sim.maqam') }}</span>
                            <span class="inline-flex items-center gap-1.5"><span class="h-px w-3 bg-[#cbb99f]"></span>{{ __('ui.sim.hijr_ismail') }}</span>
                        </div>

                        <div class="flex items-center justify-center gap-3">
                            <button
                                type="button"
                                @click="addLap()"
                                :disabled="lap >= 7"
                                class="rounded-lg bg-[#efeae2] px-5 py-2.5 text-xs font-semibold text-[#0f1722] transition hover:bg-white disabled:cursor-not-allowed disabled:opacity-45"
                            >
                                {{ __('ui.sim.add_lap') }}
                            </button>
                            <button
                                type="button"
                                @click="reset()"
                                class="rounded-lg border border-white/18 px-5 py-2.5 text-xs font-medium text-[#d8d2c7] transition hover:bg-white/8"
                            >
                                {{ __('ui.sim.reset') }}
                            </button>
                        </div>

                        <p x-show="lap === 7" x-cloak class="mt-4 text-center text-xs text-[#d9cbb6]">
                            {{ __('ui.sim.completed') }}
                        </p>
                    </div>
                </div>

                {{-- Editorial Text + Vocalized Arabic Block --}}
                <div class="order-1 space-y-6 text-start lg:order-2 lg:col-span-6">
                    <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#cbb99f] rtl:tracking-normal">
                        {{ __('ui.sim.eyebrow') }}
                    </p>

                    <h2 class="font-display text-4xl leading-[1.06] font-normal tracking-[-0.02em] text-white sm:text-5xl rtl:leading-[1.25] rtl:font-semibold">
                        {{ __('ui.sim.title') }}
                    </h2>

                    <p class="max-w-lg text-[15px] leading-relaxed text-[#a8b2be]">
                        {{ __('ui.sim.subtitle') }}
                    </p>

                    <div class="rounded-xl border border-white/10 bg-white/[0.03] p-5">
                        <p class="text-[10px] font-medium uppercase tracking-[0.16em] text-[#cbb99f] rtl:tracking-normal">
                            {{ __('ui.sim.arabic_label') }}
                        </p>
                        <p dir="rtl" lang="ar" class="font-arabic-script mt-3 text-right text-2xl text-[#f5f1ea] sm:text-3xl">
                            {{ __('ui.sim.arabic_quote') }}
                        </p>
                    </div>

                    <p class="text-xs leading-relaxed text-[#7f8a96]">
                        {{ __('ui.sim.disclaimer') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. PORTRAIT DESTINATIONS GALLERY --}}
    <section id="destinasi" class="scroll-mt-20 py-20 sm:py-28">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
            <div class="flex flex-col justify-between gap-6 pb-12 lg:flex-row lg:items-end">
                <div class="max-w-xl text-start">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                        {{ __('ui.destinations.eyebrow') }}
                    </p>
                    <h2 class="font-display mt-3 text-4xl leading-[1.06] font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:leading-[1.25] rtl:font-semibold">
                        {{ __('ui.destinations.title') }}
                    </h2>
                </div>
                <p class="max-w-md text-start text-sm leading-relaxed text-ink-muted">
                    {{ __('ui.destinations.subtitle') }}
                </p>
            </div>

            @php
                $destTones = [
                    'from-[#3a4652] via-[#1c2530] to-[#0f151d]',
                    'from-[#8d7d6a] via-[#4d433a] to-[#201c18]',
                    'from-[#69757a] via-[#384349] to-[#1a2126]',
                    'from-[#505860] via-[#272d34] to-[#12161b]',
                ];
            @endphp

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (__('ui.destinations.items') as $dest)
                    <article class="group text-start">
                        <div class="relative aspect-[3/4] overflow-hidden rounded-2xl bg-gradient-to-b {{ $destTones[$loop->index % 4] }}">
                            <img
                                src="{{ asset('images/dest-' . ($loop->index + 1) . '.jpg') }}"
                                alt="{{ $dest['name'] }}"
                                onerror="this.remove()"
                                class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.04]"
                            >
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black/70 via-black/15 to-transparent"></div>
                            <div class="absolute inset-x-5 bottom-5 text-white">
                                <p class="text-[10px] font-medium uppercase tracking-[0.18em] text-[#dfd5c7] rtl:tracking-normal">
                                    {{ $dest['region'] }}
                                </p>
                                <h3 class="font-display mt-1 text-3xl leading-none font-normal rtl:font-sans rtl:text-xl rtl:font-semibold">
                                    {{ $dest['name'] }}
                                </h3>
                            </div>
                        </div>
                        <p class="mt-3.5 text-sm leading-relaxed text-ink-muted">{{ $dest['desc'] }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. HAIRLINE PROCESS STEPS --}}
    <section id="alur" class="scroll-mt-20 border-t border-hairline bg-surface-alt/40 py-20 sm:py-28">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
            <div class="max-w-xl text-start">
                <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                    {{ __('ui.how.eyebrow') }}
                </p>
                <h2 class="font-display mt-3 text-4xl leading-[1.06] font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:leading-[1.25] rtl:font-semibold">
                    {{ __('ui.how.title') }}
                </h2>
            </div>

            <div class="mt-14 grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (__('ui.how.steps') as $step)
                    <div class="border-t border-hairline-strong pt-5 text-start">
                        <span dir="ltr" class="inline-block font-mono text-xs font-medium text-warm">
                            {{ $step['num'] }}
                        </span>
                        <h3 class="font-display mt-4 text-2xl font-normal text-ink rtl:font-sans rtl:text-lg rtl:font-semibold">
                            {{ $step['title'] }}
                        </h3>
                        <p class="mt-2.5 text-sm leading-relaxed text-ink-muted">{{ $step['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. QUIET LUXURY CONSULTATION CTA --}}
    <section id="konsultasi" class="scroll-mt-20 py-20 sm:py-28">
        <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
            <div class="flex flex-col items-start justify-between gap-8 rounded-3xl border border-hairline bg-surface p-8 sm:p-14 lg:flex-row lg:items-end">
                <div class="max-w-xl text-start">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                        {{ __('ui.cta.eyebrow') }}
                    </p>
                    <h2 class="font-display mt-3 text-4xl leading-[1.04] font-normal tracking-[-0.02em] text-ink sm:text-5xl lg:text-6xl rtl:leading-[1.25] rtl:font-semibold">
                        {{ __('ui.cta.title') }}
                    </h2>
                    <p class="mt-4 max-w-md text-sm leading-relaxed text-ink-muted sm:text-[15px]">
                        {{ __('ui.cta.subtitle') }}
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <x-ui.button href="#paket" size="lg">
                        <span>{{ __('ui.cta.primary') }}</span>
                        <span class="rtl:rotate-180">→</span>
                    </x-ui.button>
                    <x-ui.button href="#konsultasi" variant="outline" size="lg">
                        <span>{{ __('ui.cta.secondary') }}</span>
                    </x-ui.button>
                </div>
            </div>
        </div>
    </section>
</div>