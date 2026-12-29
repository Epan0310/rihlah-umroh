<div class="space-y-6 text-start">
    <div class="flex flex-col justify-between gap-4 border-b border-hairline pb-6 sm:flex-row sm:items-end">
        <div>
            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm">Jurnal &amp; Edukasi</p>
            <h1 class="font-display mt-1 text-4xl font-normal tracking-[-0.02em] text-ink">Manajemen Artikel Umrah</h1>
            <p class="mt-1 text-sm text-ink-muted">Kelola foto sampul, status tayang, kategori, dan bacaan multi-bahasa.
            </p>
        </div>

        <x-ui.button wire:navigate.hover
            href="{{ route('dashboard.articles.create', ['locale' => app()->getLocale()]) }}" size="sm">
            + Tambah Artikel
        </x-ui.button>
    </div>

    @if (session('status'))
        <div class="rounded-lg border border-hairline-strong bg-surface px-4 py-3 text-xs font-medium text-ink">
            {{ session('status') }}
        </div>
    @endif

    {{-- Filter Bar --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari judul artikel..."
            class="w-full rounded-lg border border-hairline-strong bg-surface px-3.5 py-2 text-xs text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none sm:max-w-xs">

        <div class="flex flex-wrap gap-2">
            <select wire:model.live="statusFilter"
                class="rounded-lg border border-hairline-strong bg-surface px-3.5 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                <option value="">Semua Status</option>
                <option value="published">Published</option>
                <option value="draft">Draft</option>
            </select>
        </div>
    </div>

    {{-- Tabel Artikel --}}
    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead
                    class="border-b border-hairline bg-surface-alt/50 text-[10px] uppercase tracking-[0.14em] text-ink-soft">
                    <tr>
                        <th class="px-5 py-3 text-start font-medium">Artikel</th>
                        <th class="px-5 py-3 text-start font-medium">Kategori &amp; Baca</th>
                        <th class="px-5 py-3 text-start font-medium">Status</th>
                        <th class="px-5 py-3 text-end font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hairline">
                    @forelse ($articles as $item)
                        <tr wire:key="article-row-{{ $item->id }}" class="hover:bg-surface-alt/30">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3.5">
                                    <div
                                        class="h-12 w-16 shrink-0 overflow-hidden rounded-lg border border-hairline bg-surface-alt">
                                        @if ($item->cover_url)
                                            <img src="{{ $item->cover_url }}" alt="{{ $item->localized('title') }}"
                                                class="h-full w-full object-cover">
                                        @else
                                            <div
                                                class="flex h-full w-full items-center justify-center text-[9px] font-medium uppercase tracking-wider text-ink-soft">
                                                No Img
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="max-w-xs truncate font-medium text-ink">{{ $item->localized('title') }}
                                        </p>
                                        <p class="max-w-xs truncate font-mono text-[10px] text-ink-soft">
                                            #{{ $item->sort_order }} · {{ $item->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-warm">
                                    {{ $item->categoryLabel() }}</p>
                                <p class="mt-0.5 text-[11px] text-ink-muted">{{ $item->reading_minutes }} mnt ·
                                    {{ number_format($item->views_count) }} views</p>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-ui.badge variant="{{ $item->status === 'published' ? 'ink' : 'muted' }}">
                                        {{ $item->status === 'published' ? 'Published' : 'Draft' }}
                                    </x-ui.badge>
                                    <button type="button" wire:click="toggleFeatured({{ $item->id }})"
                                        class="rounded border px-2 py-0.5 text-[10px] transition-colors {{ $item->is_featured ? 'border-warm/50 text-warm' : 'border-hairline text-ink-soft hover:text-ink' }}">
                                        {{ $item->is_featured ? 'Unggulan' : 'Biasa' }}
                                    </button>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="inline-flex items-center gap-3 whitespace-nowrap">
                                    <a wire:navigate.hover
                                        href="{{ route('dashboard.articles.edit', ['locale' => app()->getLocale(), 'article' => $item->id]) }}"
                                        class="text-xs font-medium text-ink hover:underline">
                                        Edit
                                    </a>
                                    <button type="button" wire:click="delete({{ $item->id }})"
                                        wire:confirm="Yakin hapus artikel ini secara permanen?"
                                        class="text-xs font-medium text-red-700 hover:underline dark:text-red-400">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center text-ink-muted">
                                Belum ada artikel yang cocok dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>

    @if ($articles->hasPages())
        <div class="pt-1">
            {{ $articles->links() }}
        </div>
    @endif
</div>