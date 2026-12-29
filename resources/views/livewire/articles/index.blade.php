<div class="min-h-screen bg-[#F7F4EE] dark:bg-[#051612] text-emerald-950 dark:text-[#F5F1E8] pb-24">
    {{-- Header Editorial --}}
    <section
        class="relative overflow-hidden border-b border-emerald-900/10 dark:border-emerald-300/10 pt-24 pb-14 bg-gradient-to-b from-emerald-950 via-[#07261F] to-[#051612] text-[#F5F1E8]">
        <div
            class="absolute inset-0 opacity-20 bg-[radial-gradient(circle_at_20%_20%,#E8CE97_0%,transparent_45%),radial-gradient(circle_at_80%_70%,#10b981_0%,transparent_40%)]">
        </div>
        <div class="relative mx-auto max-w-6xl px-6">
            <p class="text-xs uppercase tracking-[0.28em] text-[#E8CE97] mb-3">Jurnal &amp; Wawasan Rihlah</p>
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
                <div>
                    <h1 class="font-serif text-4xl md:text-5xl font-semibold leading-tight">
                        Panduan Nyata Menuju <span class="text-[#E8CE97]">Baitullah</span>
                    </h1>
                    <p class="mt-3 max-w-xl text-sm md:text-base text-emerald-100/75">
                        {{ $totalCount }} artikel terkurasi seputar regulasi 2026, cuaca, kesehatan, kereta cepat,
                        hingga catatan perjalanan jamaah.
                    </p>
                </div>
                <div class="w-full md:w-80">
                    <input wire:model.live.debounce.300ms="search" type="search"
                        placeholder="Cari artikel (insulin, kereta, nusuk)..."
                        class="w-full rounded-full border border-emerald-200/20 bg-white/10 px-5 py-3 text-sm text-white placeholder:text-emerald-100/50 backdrop-blur focus:border-[#E8CE97] focus:outline-none">
                </div>
            </div>

            {{-- Filter Kategori --}}
            <div class="mt-8 flex flex-wrap gap-2">
                <button wire:click="setCategory('semua')"
                    class="rounded-full px-4 py-2 text-xs font-medium transition {{ $category === 'semua' ? 'bg-[#E8CE97] text-emerald-950' : 'border border-emerald-200/20 bg-white/5 text-emerald-100/80 hover:border-[#E8CE97]/50' }}">
                    Semua
                </button>
                @foreach ($categories as $key => $labels)
                    <button wire:click="setCategory('{{ $key }}')"
                        class="rounded-full px-4 py-2 text-xs font-medium transition {{ $category === $key ? 'bg-[#E8CE97] text-emerald-950' : 'border border-emerald-200/20 bg-white/5 text-emerald-100/80 hover:border-[#E8CE97]/50' }}">
                        {{ $labels[app()->getLocale()] ?? $labels['id'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    <main class="mx-auto max-w-6xl px-6 mt-12">
        {{-- Featured Hero Article --}}
        @if ($featured)
            <a href="{{ route('articles.show', ['locale' => app()->getLocale(), 'slug' => $featured->slug]) }}"
                wire:navigate
                class="group relative grid md:grid-cols-12 overflow-hidden rounded-3xl border border-emerald-900/10 dark:border-emerald-300/15 bg-white dark:bg-[#08241E] shadow-xl mb-12">
                <div
                    class="md:col-span-7 relative min-h-[280px] overflow-hidden bg-gradient-to-br from-emerald-900 via-[#0A342B] to-[#041410]">
                    @if ($featured->cover_url)
                        <img src="{{ $featured->cover_url }}" alt="{{ $featured->localized('title') }}"
                            class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                    @else
                        <div
                            class="h-full w-full flex flex-col justify-between p-8 bg-[radial-gradient(circle_at_75%_25%,rgba(232,206,151,0.22),transparent_55%)]">
                            <span
                                class="inline-flex w-fit rounded-full border border-[#E8CE97]/40 px-3 py-1 text-[11px] uppercase tracking-widest text-[#E8CE97]">Artikel
                                Pilihan</span>
                            <div class="font-serif text-5xl text-[#E8CE97]/25 select-none">Rihlah Journal</div>
                        </div>
                    @endif
                </div>
                <div class="md:col-span-5 p-8 md:p-10 flex flex-col justify-center">
                    <div class="flex items-center gap-3 text-xs text-amber-700 dark:text-[#E8CE97] mb-3">
                        <span class="uppercase tracking-widest font-semibold">{{ $featured->categoryLabel() }}</span>
                        <span>•</span>
                        <span>{{ $featured->reading_minutes }} menit baca</span>
                    </div>
                    <h2
                        class="font-serif text-2xl md:text-3xl font-semibold leading-snug group-hover:text-emerald-700 dark:group-hover:text-[#E8CE97] transition">
                        {{ $featured->localized('title') }}
                    </h2>
                    <p class="mt-4 text-sm leading-relaxed text-stone-600 dark:text-emerald-100/70">
                        {{ $featured->localized('excerpt') }}
                    </p>
                    <div class="mt-6 flex items-center justify-between text-xs text-stone-500 dark:text-emerald-200/55">
                        <span>{{ optional($featured->published_at)->translatedFormat('d M Y') }}</span>
                        <span
                            class="font-semibold text-emerald-900 dark:text-[#E8CE97] group-hover:translate-x-1 transition">Baca
                            Artikel →</span>
                    </div>
                </div>
            </a>
        @endif

        {{-- Grid Artikel --}}
        <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3" wire:loading.class="opacity-50">
            @forelse ($articles as $item)
                <a href="{{ route('articles.show', ['locale' => app()->getLocale(), 'slug' => $item->slug]) }}"
                    wire:navigate
                    class="group flex flex-col overflow-hidden rounded-2xl border border-emerald-900/10 dark:border-emerald-300/10 bg-white dark:bg-[#08241E] transition hover:-translate-y-1 hover:border-[#E8CE97]/50 hover:shadow-2xl">
                    <div
                        class="relative aspect-[16/10] overflow-hidden bg-gradient-to-br from-emerald-900 via-[#0C352C] to-[#041410]">
                        @if ($item->cover_url)
                            <img src="{{ $item->cover_url }}" alt="{{ $item->localized('title') }}"
                                class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                        @else
                            <div
                                class="flex h-full w-full flex-col justify-between p-5 bg-[radial-gradient(circle_at_85%_15%,rgba(232,206,151,0.2),transparent_55%)]">
                                <span
                                    class="text-[10px] uppercase tracking-[0.22em] text-[#E8CE97]/80">{{ $item->categoryLabel() }}</span>
                                <span
                                    class="font-serif text-lg leading-snug text-[#F5F1E8]/85 line-clamp-2">{{ $item->localized('title') }}</span>
                            </div>
                        @endif
                        <span
                            class="absolute top-3 start-3 rounded-full bg-emerald-950/75 backdrop-blur px-3 py-1 text-[11px] font-medium text-[#E8CE97] border border-[#E8CE97]/25">
                            {{ $item->categoryLabel() }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col p-6">
                        <div class="text-[11px] text-stone-500 dark:text-emerald-200/55 mb-2 flex items-center gap-2">
                            <span>{{ optional($item->published_at)->translatedFormat('d M Y') }}</span>
                            <span>•</span>
                            <span>{{ $item->reading_minutes }} menit baca</span>
                        </div>
                        <h3
                            class="font-serif text-lg font-semibold leading-snug line-clamp-2 group-hover:text-emerald-700 dark:group-hover:text-[#E8CE97] transition">
                            {{ $item->localized('title') }}
                        </h3>
                        <p
                            class="mt-2.5 text-sm leading-relaxed text-stone-600 dark:text-emerald-100/65 line-clamp-3 flex-1">
                            {{ $item->localized('excerpt') }}
                        </p>
                        <div
                            class="mt-5 pt-4 border-t border-emerald-900/10 dark:border-emerald-300/10 flex items-center justify-between text-xs">
                            <span class="text-stone-500 dark:text-emerald-200/50">{{ $item->author_name }}</span>
                            <span class="font-semibold text-emerald-900 dark:text-[#E8CE97]">Baca →</span>
                        </div>
                    </div>
                </a>
            @empty
                <div
                    class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-emerald-900/20 dark:border-emerald-300/20 p-12 text-center">
                    <p class="text-stone-600 dark:text-emerald-100/70">Belum ada artikel yang cocok dengan pencarianmu.</p>
                </div>
            @endforelse
        </div>

        <div class="mt-12">
            {{ $articles->links() }}
        </div>
    </main>
</div>