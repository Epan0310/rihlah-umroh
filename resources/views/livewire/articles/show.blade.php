<div x-data="{
        progress: 0,
        headings: [],
        copied: false,
        init() {
            const nodes = this.$refs.body.querySelectorAll('h2');
            this.headings = Array.from(nodes).map((el, i) => {
                if (!el.id) el.id = 'bagian-' + (i + 1);
                return { id: el.id, text: el.textContent };
            });
            window.addEventListener('scroll', () => {
                const max = document.documentElement.scrollHeight - window.innerHeight;
                this.progress = max > 0 ? Math.min(100, Math.round((window.scrollY / max) * 100)) : 0;
            }, { passive: true });
        },
        copyLink() {
            navigator.clipboard.writeText(window.location.href);
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        }
    }" class="min-h-screen bg-[#F7F4EE] dark:bg-[#051612] text-emerald-950 dark:text-[#F5F1E8] pb-24">
    {{-- Reading Progress Bar Emas --}}
    <div class="fixed top-0 inset-x-0 z-50 h-1 bg-emerald-950/20">
        <div class="h-full bg-gradient-to-r from-[#C9A45C] via-[#E8CE97] to-[#C9A45C] transition-all duration-100"
            :style="`width: ${progress}%`"></div>
    </div>

    {{-- Editorial Hero Header --}}
    <header class="relative bg-gradient-to-b from-emerald-950 via-[#07261F] to-[#051612] text-[#F5F1E8] pt-24 pb-16">
        <div class="mx-auto max-w-5xl px-6">
            <a href="{{ route('articles.index', ['locale' => app()->getLocale()]) }}" wire:navigate
                class="inline-flex items-center gap-2 text-xs text-[#E8CE97]/85 hover:text-[#E8CE97] mb-6">
                ← Kembali ke Semua Artikel
            </a>

            <div class="flex flex-wrap items-center gap-3 text-xs text-[#E8CE97] mb-4">
                <span
                    class="rounded-full border border-[#E8CE97]/35 bg-[#E8CE97]/10 px-3 py-1 uppercase tracking-widest">{{ $article->categoryLabel() }}</span>
                <span
                    class="text-emerald-100/70">{{ optional($article->published_at)->translatedFormat('d F Y') }}</span>
                <span class="text-emerald-100/40">•</span>
                <span class="text-emerald-100/70">{{ $article->reading_minutes }} menit baca</span>
                <span class="text-emerald-100/40">•</span>
                <span class="text-emerald-100/70">{{ number_format($article->views_count) }} pembaca</span>
            </div>

            <h1 class="font-serif text-3xl md:text-5xl font-semibold leading-tight max-w-4xl">
                {{ $article->localized('title') }}
            </h1>
            <p class="mt-4 text-base md:text-lg text-emerald-100/75 max-w-3xl leading-relaxed">
                {{ $article->localized('excerpt') }}
            </p>
            <p class="mt-5 text-xs text-emerald-200/60">Ditulis oleh <strong
                    class="text-[#E8CE97]">{{ $article->author_name }}</strong></p>

            @if ($article->cover_url)
                <div class="mt-10 overflow-hidden rounded-3xl border border-[#E8CE97]/20 shadow-2xl aspect-[16/8]">
                    <img src="{{ $article->cover_url }}" alt="{{ $article->localized('title') }}"
                        class="h-full w-full object-cover">
                </div>
            @endif
        </div>
    </header>

    {{-- Body + Sticky TOC --}}
    <div class="mx-auto max-w-5xl px-6 mt-12 grid lg:grid-cols-12 gap-12">
        <aside class="lg:col-span-3 order-2 lg:order-1">
            <div class="lg:sticky lg:top-24 space-y-6">
                <template x-if="headings.length > 0">
                    <div
                        class="rounded-2xl border border-emerald-900/10 dark:border-emerald-300/15 bg-white dark:bg-[#08241E] p-5">
                        <p
                            class="text-[11px] uppercase tracking-[0.2em] text-amber-700 dark:text-[#E8CE97] font-semibold mb-3">
                            Daftar Isi</p>
                        <ul class="space-y-2 text-xs">
                            <template x-for="h in headings" :key="h.id">
                                <li>
                                    <a :href="'#' + h.id"
                                        class="block leading-snug text-stone-600 dark:text-emerald-100/70 hover:text-emerald-900 dark:hover:text-[#E8CE97] transition"
                                        x-text="h.text"></a>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>

                <div
                    class="rounded-2xl border border-emerald-900/10 dark:border-emerald-300/15 bg-white dark:bg-[#08241E] p-5 space-y-2">
                    <p
                        class="text-[11px] uppercase tracking-[0.2em] text-amber-700 dark:text-[#E8CE97] font-semibold mb-2">
                        Bagikan</p>
                    <a :href="'https://wa.me/?text=' + encodeURIComponent(document.title + ' ' + window.location.href)"
                        target="_blank" rel="noopener"
                        class="block w-full rounded-xl bg-emerald-900 px-4 py-2.5 text-center text-xs font-medium text-[#E8CE97] hover:bg-emerald-800 transition">
                        WhatsApp
                    </a>
                    <button @click="copyLink()"
                        class="w-full rounded-xl border border-emerald-900/15 dark:border-emerald-300/20 px-4 py-2.5 text-xs font-medium hover:border-[#E8CE97] transition">
                        <span x-text="copied ? 'Tautan Tersalin ✓' : 'Salin Tautan'"></span>
                    </button>
                </div>
            </div>
        </aside>

        <article class="lg:col-span-9 order-1 lg:order-2">
            <div x-ref="body" class="rihlah-prose">
                {!! $article->localized('content') !!}
            </div>

            <div
                class="mt-12 rounded-3xl border border-[#E8CE97]/30 bg-gradient-to-br from-emerald-950 to-[#0A2F27] p-8 text-[#F5F1E8] flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                <div>
                    <p class="text-[11px] uppercase tracking-[0.22em] text-[#E8CE97] mb-1">Siap Berangkat?</p>
                    <h3 class="font-serif text-2xl font-semibold">Lihat Pilihan Paket Umrah Rihlah</h3>
                    <p class="text-sm text-emerald-100/75 mt-1">Program Signature, Executive, dan Private dengan
                        pendampingan penuh.</p>
                </div>
                <a href="{{ url('/' . app()->getLocale()) }}"
                    class="shrink-0 rounded-full bg-[#E8CE97] px-6 py-3 text-sm font-semibold text-emerald-950 hover:bg-[#f0dba9] transition">
                    Jelajahi Paket
                </a>
            </div>
        </article>
    </div>

    {{-- Artikel Terkait --}}
    @if ($related->isNotEmpty())
        <section class="mx-auto max-w-5xl px-6 mt-20">
            <h2 class="font-serif text-2xl font-semibold mb-6">Bacaan Terkait Lainnya</h2>
            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($related as $rel)
                    <a href="{{ route('articles.show', ['locale' => app()->getLocale(), 'slug' => $rel->slug]) }}" wire:navigate
                        class="group rounded-2xl border border-emerald-900/10 dark:border-emerald-300/15 bg-white dark:bg-[#08241E] p-5 hover:border-[#E8CE97]/50 transition">
                        <span
                            class="text-[10px] uppercase tracking-widest text-amber-700 dark:text-[#E8CE97]">{{ $rel->categoryLabel() }}</span>
                        <h3
                            class="mt-2 font-serif text-base font-semibold leading-snug line-clamp-2 group-hover:text-emerald-700 dark:group-hover:text-[#E8CE97]">
                            {{ $rel->localized('title') }}
                        </h3>
                        <p class="mt-2 text-xs text-stone-500 dark:text-emerald-200/55">{{ $rel->reading_minutes }} menit baca
                        </p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>