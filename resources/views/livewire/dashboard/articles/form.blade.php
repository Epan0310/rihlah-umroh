<form wire:submit="save" class="space-y-6 text-start">
    <div class="flex flex-col justify-between gap-4 border-b border-hairline pb-6 sm:flex-row sm:items-end">
        <div>
            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm">Jurnal &amp; Edukasi</p>
            <h1 class="font-display mt-1 text-4xl font-normal tracking-[-0.02em] text-ink">
                {{ $article ? 'Edit Artikel' : 'Tambah Artikel Baru' }}
            </h1>
            <p class="mt-1 text-sm text-ink-muted">Atur foto sampul, metadata tayang, dan konten artikel multi-bahasa (ID, EN, AR).</p>
        </div>

        <x-ui.button wire:navigate.hover href="{{ route('dashboard.articles.index', ['locale' => app()->getLocale()]) }}" variant="outline" size="sm">
            Kembali ke Daftar
        </x-ui.button>
    </div>

    @if ($errors->any())
        <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-xs text-red-800 dark:border-red-500/40 dark:bg-red-500/10 dark:text-red-300">
            Periksa kembali kolom yang masih belum valid (judul, ringkasan, dan isi Bahasa Indonesia wajib diisi).
        </div>
    @endif

    {{-- Media & Informasi --}}
    <x-ui.card class="space-y-5">
        <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">
            {{ $article ? 'Edit Artikel' : 'Tambah Artikel Baru' }} — Media &amp; Informasi
        </h2>

        <div class="grid gap-5 md:grid-cols-12">
            <div class="space-y-3 md:col-span-4">
                <label class="block text-xs font-medium text-ink">Foto Sampul</label>
                <div class="flex aspect-[16/10] w-full items-center justify-center overflow-hidden rounded-lg border border-hairline bg-surface-alt">
                    @if ($cover)
                        <img src="{{ $cover->temporaryUrl() }}" alt="Preview" class="h-full w-full object-cover">
                    @elseif ($article?->cover_url)
                        <img src="{{ $article->cover_url }}" alt="Sampul" class="h-full w-full object-cover">
                    @else
                        <span class="text-xs text-ink-soft">Belum ada foto</span>
                    @endif
                </div>
                <input type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp"
                    class="block w-full text-xs text-ink-muted file:me-3 file:rounded-lg file:border file:border-hairline-strong file:bg-canvas file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink">
                <p wire:loading wire:target="cover" class="text-[11px] font-medium text-warm">Mengunggah pratinjau foto...</p>
                <p class="text-[11px] text-ink-soft">Disarankan rasio landscape 16:10 · JPG/PNG/WebP maks. 3 MB.</p>
                @error('cover')
                    <p class="text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 self-start sm:grid-cols-2 md:col-span-8">
                <div>
                    <label class="mb-1 block text-xs font-medium text-ink">Slug URL</label>
                    <input type="text" dir="ltr" wire:model="slug" placeholder="otomatis-dari-judul-id"
                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                    @error('slug')
                        <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-ink">Kategori</label>
                    <select wire:model="category"
                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        @foreach ($categories as $key => $labels)
                            <option value="{{ $key }}">{{ $labels['id'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-ink">Status Tayang</label>
                    <select wire:model="status"
                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-ink">Tanggal Tayang</label>
                    <input type="datetime-local" wire:model="published_at"
                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-ink">Penulis</label>
                    <input type="text" wire:model="author_name"
                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-ink">Urutan Tampil</label>
                    <input type="number" wire:model="sort_order" min="0"
                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                </div>

                <label class="flex items-center gap-2 pt-1 text-xs font-medium text-ink sm:col-span-2">
                    <input type="checkbox" wire:model="is_featured"
                        class="size-4 rounded border-hairline-strong accent-[#0c3b32]">
                    <span>Jadikan artikel unggulan (tampil di Hero Banner halaman Artikel)</span>
                </label>
            </div>
        </div>
    </x-ui.card>

    {{-- Konten Multi-Bahasa --}}
    <x-ui.card class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">Konten Multi-Bahasa</h2>
            <div class="flex gap-1 rounded-lg border border-hairline bg-canvas p-1 text-xs">
                @foreach (['id' => 'ID (Wajib)', 'en' => 'EN', 'ar' => 'AR'] as $code => $label)
                    <button type="button" wire:click="$set('activeTab', '{{ $code }}')"
                        class="rounded-md px-3 py-1 font-medium transition-colors {{ $activeTab === $code ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:text-ink' }}">
                        {{ $label }}
                        @if ($code === 'id' && ($errors->has('title.id') || $errors->has('excerpt.id') || $errors->has('content.id')))
                            <span class="ms-1 text-red-400">*</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        <div wire:key="article-lang-{{ $activeTab }}" dir="{{ $activeTab === 'ar' ? 'rtl' : 'ltr' }}" class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-medium text-ink">
                    Judul Artikel ({{ strtoupper($activeTab) }})
                </label>
                <input type="text" wire:model="title.{{ $activeTab }}"
                    class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                @error('title.id')
                    <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-ink">
                    Ringkasan Singkat ({{ strtoupper($activeTab) }})
                </label>
                <textarea rows="2" wire:model="excerpt.{{ $activeTab }}"
                    class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none"></textarea>
                @error('excerpt.id')
                    <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-ink">
                    Isi Artikel HTML ({{ strtoupper($activeTab) }}) — dukung &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;, &lt;table&gt;, &lt;div class="rihlah-callout"&gt;
                </label>
                <textarea rows="14" wire:model="content.{{ $activeTab }}"
                    class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-3 font-mono text-xs leading-relaxed text-ink focus:border-primary focus:outline-none"></textarea>
                @error('content.id')
                    <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </x-ui.card>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <x-ui.button wire:navigate.hover href="{{ route('dashboard.articles.index', ['locale' => app()->getLocale()]) }}" variant="outline">
            Batal
        </x-ui.button>
        <x-ui.button type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="save">Simpan Artikel</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </x-ui.button>
    </div>
</form>