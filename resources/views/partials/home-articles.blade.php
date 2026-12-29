@php
    $featuredArticle = $latestArticles->first();
    $gridArticles = $latestArticles->slice(1);
@endphp

<section id="artikel" class="scroll-mt-24 border-t border-hairline bg-surface/50 py-20 sm:py-24">
    <div class="mx-auto max-w-[1320px] px-5 sm:px-8">
        <div class="rihlah-reveal mb-12 flex flex-col justify-between gap-4 text-start md:flex-row md:items-end">
            <div class="max-w-2xl">
                <p class="text-[11px] font-medium uppercase tracking-[0.22em] text-warm rtl:tracking-normal">
                    {{ $t['articles_eyebrow'] }}
                </p>
                <h2 class="font-display mt-2 text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                    {{ $t['articles_title'] }}
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-ink-muted sm:text-base">
                    {{ $t['articles_subtitle'] }}
                </p>
            </div>

            <x-ui.button wire:navigate.hover href="{{ route('articles.index', ['locale' => $locale]) }}" variant="outline" size="sm" class="self-start md:self-auto">
                {{ $t['articles_all'] }}
            </x-ui.button>
        </div>

        @if ($featuredArticle)
            <a wire:navigate.hover
                href="{{ route('articles.show', ['locale' => $locale, 'slug' => $featuredArticle->slug]) }}"
                class="rihlah-reveal rihlah-card group mb-8 grid overflow-hidden rounded-3xl border border-hairline bg-surface text-start transition hover:border-warm/60 lg:grid-cols-12">
                <div class="rihlah-shine relative aspect-[16/10] overflow-hidden bg-gradient-to-br from-[#0c3b32] via-[#092b24] to-[#0b1512] lg:col-span-7 lg:aspect-auto lg:min-h-[320px]">
                    @if ($featuredArticle->cover_url)
                        <img src="{{ $featuredArticle->cover_url }}" alt="{{ $featuredArticle->localized('title', $locale) }}" loading="lazy"
                            class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                    @else
                        <div class="flex h-full w-full flex-col justify-between p-8 bg-[radial-gradient(circle_at_80%_20%,rgba(230,204,147,0.22),transparent_55%)]">
                            <span class="w-fit rounded-full border border-[#e6cc93]/35 bg-[#e6cc93]/10 px-3.5 py-1 text-[11px] font-medium uppercase tracking-[0.2em] text-[#e6cc93] rtl:tracking-normal">
                                {{ $t['articles_featured'] }}
                            </span>
                            <p class="font-display max-w-md text-3xl leading-snug text-white/90 sm:text-4xl rtl:font-sans rtl:text-2xl">
                                {{ $featuredArticle->localized('title', $locale) }}
                            </p>
                        </div>
                    @endif
                    <span class="absolute start-4 top-4 rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-[#0b1512]">
                        ★ {{ $featuredArticle->categoryLabel($locale) }}
                    </span>
                </div>

                <div class="flex flex-col justify-center gap-4 p-7 sm:p-10 lg:col-span-5">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-medium text-warm">
                        <span>{{ optional($featuredArticle->published_at)->translatedFormat('d M Y') }}</span>
                        <span aria-hidden="true">·</span>
                        <span>{{ $featuredArticle->reading_minutes }} {{ $t['articles_min_read'] }}</span>
                    </div>
                    <h3 class="font-display text-2xl leading-snug text-ink transition-colors group-hover:text-warm sm:text-3xl rtl:font-sans rtl:text-2xl rtl:font-semibold">
                        {{ $featuredArticle->localized('title', $locale) }}
                    </h3>
                    <p class="text-sm leading-relaxed text-ink-muted line-clamp-3">
                        {{ $featuredArticle->localized('excerpt', $locale) }}
                    </p>
                    <span class="mt-2 inline-flex items-center gap-2 text-sm font-semibold text-ink transition-colors group-hover:text-warm">
                        <span>{{ $t['articles_read'] }}</span>
                        <span aria-hidden="true" class="inline-block transition-transform duration-300 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1">→</span>
                    </span>
                </div>
            </a>
        @endif

        @if ($gridArticles->isNotEmpty())
            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($gridArticles as $article)
                    <article wire:key="home-article-{{ $article->id }}"
                        class="rihlah-reveal rihlah-card group flex flex-col overflow-hidden rounded-3xl border border-hairline bg-surface text-start transition hover:border-warm/60">
                        <a wire:navigate.hover
                            href="{{ route('articles.show', ['locale' => $locale, 'slug' => $article->slug]) }}"
                            class="rihlah-shine relative block aspect-[16/10] overflow-hidden bg-gradient-to-br from-[#0c3b32] via-[#0a3129] to-[#0b1512]">
                            @if ($article->cover_url)
                                <img src="{{ $article->cover_url }}" alt="{{ $article->localized('title', $locale) }}" loading="lazy"
                                    class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full flex-col justify-between p-5 bg-[radial-gradient(circle_at_85%_15%,rgba(230,204,147,0.2),transparent_55%)]">
                                    <span class="text-[10px] font-medium uppercase tracking-[0.2em] text-[#e6cc93]/85 rtl:tracking-normal">
                                        {{ $article->categoryLabel($locale) }}
                                    </span>
                                    <span class="font-display line-clamp-2 text-lg leading-snug text-white/90 rtl:font-sans">
                                        {{ $article->localized('title', $locale) }}
                                    </span>
                                </div>
                            @endif
                            <span class="absolute start-3 top-3 rounded-full bg-black/55 px-3 py-1 text-[11px] font-medium text-[#e6cc93] backdrop-blur-md">
                                {{ $article->categoryLabel($locale) }}
                            </span>
                        </a>

                        <div class="flex flex-1 flex-col gap-3 p-6">
                            <p class="text-xs font-medium text-ink-soft">
                                {{ optional($article->published_at)->translatedFormat('d M Y') }} · {{ $article->reading_minutes }} {{ $t['articles_min_read'] }}
                            </p>
                            <h3 class="font-display line-clamp-2 text-xl leading-snug text-ink transition-colors group-hover:text-warm rtl:font-sans rtl:text-lg rtl:font-semibold">
                                <a wire:navigate.hover href="{{ route('articles.show', ['locale' => $locale, 'slug' => $article->slug]) }}">
                                    {{ $article->localized('title', $locale) }}
                                </a>
                            </h3>
                            <p class="line-clamp-2 text-sm leading-relaxed text-ink-muted">
                                {{ $article->localized('excerpt', $locale) }}
                            </p>
                            <div class="mt-auto border-t border-hairline pt-4">
                                <a wire:navigate.hover
                                    href="{{ route('articles.show', ['locale' => $locale, 'slug' => $article->slug]) }}"
                                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-ink transition-colors group-hover:text-warm">
                                    <span>{{ $t['articles_read'] }}</span>
                                    <span aria-hidden="true" class="inline-block transition-transform duration-300 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1">→</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>