<?php

use App\Models\Destination;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public string $search = '';
    public string $categoryFilter = '';
    public string $statusFilter = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public string $langTab = 'id';
    public ?string $flashMessage = null;

    // Destination core fields
    public string $slug = '';
    public string $city = 'Makkah';
    public string $country = 'Saudi Arabia';
    public string $category = 'haramain';
    public ?string $latitude = null;
    public ?string $longitude = null;
    public bool $is_featured = false;
    public bool $is_active = true;
    public int $sort_order = 1;
    public ?string $existingImage = null;
    public $imageUpload = null;

    // Localized translations
    public array $translations = [];

    public function mount(): void
    {
        $this->authorizeCatalog();
        $this->resetFormState();
    }

    private function authorizeCatalog(): void
    {
        if (!Auth::user()?->hasRole(['admin', 'content_manager'])) {
            abort(403, 'Anda tidak memiliki akses ke manajemen destinasi.');
        }
    }

    private function emptyTranslations(): array
    {
        $empty = [];
        foreach (['id', 'en', 'ar'] as $loc) {
            $empty[$loc] = [
                'name' => '',
                'tagline' => '',
                'description' => '',
                'visitor_tip' => '',
            ];
        }

        return $empty;
    }

    private function resetFormState(): void
    {
        $this->editingId = null;
        $this->slug = '';
        $this->city = 'Makkah';
        $this->country = 'Saudi Arabia';
        $this->category = 'haramain';
        $this->latitude = null;
        $this->longitude = null;
        $this->is_featured = false;
        $this->is_active = true;
        $this->sort_order = (Destination::max('sort_order') ?? 0) + 1;
        $this->existingImage = null;
        $this->imageUpload = null;
        $this->translations = $this->emptyTranslations();
        $this->langTab = 'id';
        $this->resetValidation();
    }

    public function startCreate(): void
    {
        $this->authorizeCatalog();
        $this->flashMessage = null;
        $this->resetFormState();
        $this->showForm = true;
    }

    public function startEdit(int $destinationId): void
    {
        $this->authorizeCatalog();
        $this->flashMessage = null;
        $this->resetValidation();

        $destination = Destination::with('translations')->findOrFail($destinationId);

        $this->editingId = $destination->id;
        $this->slug = $destination->slug;
        $this->city = $destination->city;
        $this->country = $destination->country;
        $this->category = $destination->category;
        $this->latitude = $destination->latitude !== null ? (string) $destination->latitude : null;
        $this->longitude = $destination->longitude !== null ? (string) $destination->longitude : null;
        $this->is_featured = (bool) $destination->is_featured;
        $this->is_active = (bool) $destination->is_active;
        $this->sort_order = $destination->sort_order;
        $this->existingImage = $destination->image_path;
        $this->imageUpload = null;

        $this->translations = $this->emptyTranslations();
        foreach ($destination->translations as $tr) {
            if (!isset($this->translations[$tr->locale])) {
                continue;
            }
            $this->translations[$tr->locale] = [
                'name' => $tr->name,
                'tagline' => $tr->tagline ?? '',
                'description' => $tr->description ?? '',
                'visitor_tip' => $tr->visitor_tip ?? '',
            ];
        }

        $this->langTab = 'id';
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetFormState();
    }

    public function save(AuditLogService $audit): void
    {
        $this->authorizeCatalog();

        if (trim($this->slug) === '' && trim($this->translations['id']['name'] ?? '') !== '') {
            $this->slug = Str::slug($this->translations['id']['name'] . '-' . $this->city);
        } else {
            $this->slug = Str::slug($this->slug);
        }

        $this->latitude = trim((string) $this->latitude) === '' ? null : trim((string) $this->latitude);
        $this->longitude = trim((string) $this->longitude) === '' ? null : trim((string) $this->longitude);

        $this->validate([
            'slug' => ['required', 'string', 'max:100', Rule::unique('destinations', 'slug')->ignore($this->editingId)],
            'city' => ['required', 'string', 'max:80'],
            'country' => ['required', 'string', 'max:80'],
            'category' => ['required', Rule::in(['haramain', 'historical', 'retreat'])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'imageUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'translations.id.name' => ['required', 'string', 'max:140'],
            'translations.id.tagline' => ['nullable', 'string', 'max:200'],
            'translations.id.description' => ['nullable', 'string', 'max:2000'],
            'translations.id.visitor_tip' => ['nullable', 'string', 'max:1000'],
            'translations.en.name' => ['nullable', 'string', 'max:140'],
            'translations.ar.name' => ['nullable', 'string', 'max:140'],
        ], [
            'translations.id.name.required' => 'Nama destinasi (Bahasa Indonesia) wajib diisi.',
            'latitude.between' => 'Latitude harus di antara -90 sampai 90.',
            'longitude.between' => 'Longitude harus di antara -180 sampai 180.',
            'imageUpload.image' => 'File harus berupa gambar (JPG, PNG, atau WebP).',
            'imageUpload.max' => 'Ukuran gambar maksimal 3 MB.',
        ]);

        $imagePath = $this->existingImage;
        if ($this->imageUpload) {
            if ($imagePath && !str_starts_with($imagePath, 'images/') && !str_starts_with($imagePath, 'http')) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $this->imageUpload->store('destinations', 'public');
        }

        $isNew = $this->editingId === null;

        $destination = DB::transaction(function () use ($imagePath, $isNew) {
            $data = [
                'slug' => $this->slug,
                'city' => trim($this->city),
                'country' => trim($this->country),
                'category' => $this->category,
                'image_path' => $imagePath,
                'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
                'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
                'is_featured' => $this->is_featured,
                'is_active' => $this->is_active,
                'sort_order' => $this->sort_order,
            ];

            if ($isNew) {
                $destination = Destination::create($data);
            } else {
                $destination = Destination::findOrFail($this->editingId);
                $destination->update($data);
            }

            foreach (['id', 'en', 'ar'] as $loc) {
                $row = $this->translations[$loc] ?? [];
                $name = trim($row['name'] ?? '');
                if ($loc !== 'id' && $name === '') {
                    continue;
                }

                $destination->translations()->updateOrCreate(
                    ['locale' => $loc],
                    [
                        'name' => $name,
                        'tagline' => trim($row['tagline'] ?? '') ?: null,
                        'description' => trim($row['description'] ?? '') ?: null,
                        'visitor_tip' => trim($row['visitor_tip'] ?? '') ?: null,
                    ]
                );
            }

            return $destination;
        });

        $audit->log(
            $isNew ? 'destination.created' : 'destination.updated',
            $destination,
            null,
            ['slug' => $destination->slug, 'city' => $destination->city, 'is_active' => $destination->is_active]
        );

        $this->showForm = false;
        $this->resetFormState();
        $this->flashMessage = $isNew ? 'Destinasi baru berhasil ditambahkan.' : 'Perubahan destinasi berhasil disimpan.';
    }

    public function toggleActive(int $destinationId, AuditLogService $audit): void
    {
        $this->authorizeCatalog();
        $destination = Destination::findOrFail($destinationId);
        $old = $destination->is_active;
        $destination->update(['is_active' => !$old]);

        $audit->log('destination.toggle_active', $destination, ['is_active' => $old], ['is_active' => !$old]);
    }

    public function toggleFeatured(int $destinationId, AuditLogService $audit): void
    {
        $this->authorizeCatalog();
        $destination = Destination::findOrFail($destinationId);
        $old = $destination->is_featured;
        $destination->update(['is_featured' => !$old]);

        $audit->log('destination.toggle_featured', $destination, ['is_featured' => $old], ['is_featured' => !$old]);
    }

    public function deleteDestination(int $destinationId, AuditLogService $audit): void
    {
        $this->authorizeCatalog();
        $destination = Destination::findOrFail($destinationId);
        $originalSlug = $destination->slug;
        $imagePath = $destination->image_path;

        if ($imagePath && !str_starts_with($imagePath, 'images/') && !str_starts_with($imagePath, 'http')) {
            Storage::disk('public')->delete($imagePath);
        }

        $audit->log('destination.deleted', $destination, ['slug' => $originalSlug], null);
        $destination->delete();

        $this->flashMessage = "Destinasi '{$originalSlug}' berhasil dihapus.";
    }

    public function render()
    {
        $query = Destination::with('translations')->orderBy('sort_order')->latest('id');

        if ($this->categoryFilter !== '') {
            $query->where('category', $this->categoryFilter);
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('slug', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhereHas('translations', fn($tq) => $tq->where('name', 'like', $term));
            });
        }

        return $this->view([
            'destinations' => $query->get(),
        ])->layout('layouts.admin')->title('Destinasi & Peta — Admin RIHLAH');
    }
};
?>

<div class="space-y-6 text-start">
    <div class="flex flex-col justify-between gap-4 border-b border-hairline pb-6 sm:flex-row sm:items-end">
        <div>
            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm">Katalog &amp; Peta</p>
            <h1 class="font-display mt-1 text-4xl font-normal tracking-[-0.02em] text-ink">Manajemen Destinasi &amp;
                Peta</h1>
            <p class="mt-1 text-sm text-ink-muted">Kelola foto, kategori, koordinat peta, tips ziarah, dan konten
                multi-bahasa untuk titik ziarah Haramain.</p>
        </div>

        @if (!$showForm)
            <x-ui.button wire:click="startCreate" size="sm">+ Tambah Destinasi</x-ui.button>
        @else
            <x-ui.button wire:click="cancelForm" variant="outline" size="sm">Kembali ke Daftar</x-ui.button>
        @endif
    </div>

    @if ($flashMessage)
        <div class="rounded-lg border border-hairline-strong bg-surface px-4 py-3 text-xs font-medium text-ink">
            {{ $flashMessage }}
        </div>
    @endif

    @if ($showForm)
        <form wire:submit="save" class="space-y-6">
            {{-- Media & Lokasi --}}
            <x-ui.card class="space-y-5">
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">
                    {{ $editingId ? 'Edit Destinasi' : 'Tambah Destinasi Baru' }} — Media &amp; Lokasi
                </h2>

                <div class="grid gap-5 md:grid-cols-3">
                    <div class="space-y-3">
                        <label class="block text-xs font-medium text-ink">Foto Destinasi</label>
                        <div
                            class="aspect-[4/5] max-h-72 w-full overflow-hidden rounded-lg border border-hairline bg-surface-alt">
                            @if ($imageUpload)
                                <img src="{{ $imageUpload->temporaryUrl() }}" alt="Preview" class="h-full w-full object-cover">
                            @elseif ($existingImage)
                                @php
                                    $previewUrl = str_starts_with($existingImage, 'http://') || str_starts_with($existingImage, 'https://')
                                        ? $existingImage
                                        : (str_starts_with($existingImage, 'images/')
                                            ? asset($existingImage)
                                            : \Illuminate\Support\Facades\Storage::disk('public')->url($existingImage));
                                @endphp
                                <img src="{{ $previewUrl }}" alt="Destination" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full items-center justify-center text-xs text-ink-soft">Belum ada foto</div>
                            @endif
                        </div>
                        <input type="file" wire:model="imageUpload" accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-ink-muted file:me-3 file:rounded-lg file:border file:border-hairline-strong file:bg-canvas file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink">
                        <p class="text-[11px] text-ink-soft">Disarankan rasio potret 4:5 · JPG/PNG/WebP maks 3 MB.</p>
                        @error('imageUpload')
                        <p class="text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 self-start sm:grid-cols-2 md:col-span-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Slug URL</label>
                            <input type="text" dir="ltr" wire:model="slug" placeholder="otomatis-dari-nama-id"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                            @error('slug')
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Kategori</label>
                            <select wire:model="category"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                                <option value="haramain">Haramain</option>
                                <option value="historical">Historical (Sejarah)</option>
                                <option value="retreat">Retreat</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Kota</label>
                            <input type="text" wire:model="city" placeholder="Makkah / Madinah / Thaif"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                            @error('city')
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Negara</label>
                            <input type="text" wire:model="country"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                            @error('country')
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Latitude</label>
                            <input type="text" dir="ltr" wire:model="latitude" placeholder="21.4224870"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                            @error('latitude')
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Longitude</label>
                            <input type="text" dir="ltr" wire:model="longitude" placeholder="39.8262060"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                            @error('longitude')
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        @if ($latitude !== null && $longitude !== null && is_numeric($latitude) && is_numeric($longitude))
                            <div class="sm:col-span-2">
                                <a href="https://www.openstreetmap.org/?mlat={{ $latitude }}&mlon={{ $longitude }}#map=15/{{ $latitude }}/{{ $longitude }}"
                                    target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 text-xs font-medium text-warm hover:underline">
                                    <span>Cek titik koordinat di OpenStreetMap</span>
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5h5v5m0-5L10 14" />
                                    </svg>
                                </a>
                            </div>
                        @endif

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Urutan Tampil</label>
                            <input type="number" wire:model="sort_order" min="0"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        </div>

                        <div class="flex flex-col justify-end gap-2 pb-1">
                            <label class="flex items-center gap-2 text-xs font-medium text-ink">
                                <input type="checkbox" wire:model="is_active"
                                    class="size-4 rounded border-hairline-strong accent-[#101925]">
                                <span>Aktif &amp; tampil di beranda</span>
                            </label>
                            <label class="flex items-center gap-2 text-xs font-medium text-ink">
                                <input type="checkbox" wire:model="is_featured"
                                    class="size-4 rounded border-hairline-strong accent-[#101925]">
                                <span>Tandai sebagai unggulan</span>
                            </label>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            {{-- Konten Multi-Bahasa --}}
            <x-ui.card class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">Konten Multi-Bahasa</h2>
                    <div class="flex gap-1 rounded-lg border border-hairline bg-canvas p-1 text-xs">
                        @foreach (['id' => 'ID (Wajib)', 'en' => 'EN', 'ar' => 'AR'] as $code => $label)
                            <button type="button" wire:click="$set('langTab', '{{ $code }}')"
                                class="rounded-md px-3 py-1 font-medium transition-colors {{ $langTab === $code ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:text-ink' }}">
                                {{ $label }}
                                @if ($errors->has("translations.$code.name"))
                                    <span class="ms-1 text-red-400">*</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>

                @foreach (['id', 'en', 'ar'] as $loc)
                    <div x-show="$wire.langTab === '{{ $loc }}'" class="grid gap-4 sm:grid-cols-2"
                        dir="{{ $loc === 'ar' ? 'rtl' : 'ltr' }}">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Nama Destinasi
                                ({{ strtoupper($loc) }})</label>
                            <input type="text" wire:model="translations.{{ $loc }}.name"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                            @error("translations.$loc.name")
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Tagline Singkat</label>
                            <input type="text" wire:model="translations.{{ $loc }}.tagline"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-ink">Deskripsi</label>
                            <textarea rows="3" wire:model="translations.{{ $loc }}.description"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-ink">Tips Kunjungan Jamaah (Opsional)</label>
                            <textarea rows="2" wire:model="translations.{{ $loc }}.visitor_tip"
                                placeholder="Waktu kunjungan terbaik, jarak tempuh, atau catatan untuk lansia..."
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none"></textarea>
                        </div>
                    </div>
                @endforeach
            </x-ui.card>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-ui.button type="button" wire:click="cancelForm" variant="outline">Batal</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">Simpan Destinasi</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-ui.button>
            </div>
        </form>
    @else
        {{-- Filter Bar --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <input type="search" wire:model.live.debounce.300ms="search"
                placeholder="Cari nama destinasi, kota, atau slug..."
                class="w-full rounded-lg border border-hairline-strong bg-surface px-3.5 py-2 text-xs text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none sm:max-w-xs">
            <div class="flex flex-wrap gap-2">
                <select wire:model.live="categoryFilter"
                    class="rounded-lg border border-hairline-strong bg-surface px-3.5 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                    <option value="">Semua Kategori</option>
                    <option value="haramain">Haramain</option>
                    <option value="historical">Historical</option>
                    <option value="retreat">Retreat</option>
                </select>
                <select wire:model.live="statusFilter"
                    class="rounded-lg border border-hairline-strong bg-surface px-3.5 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>
        </div>

        {{-- Table --}}
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs">
                    <thead
                        class="border-b border-hairline bg-surface-alt/50 text-[10px] uppercase tracking-[0.14em] text-ink-soft">
                        <tr>
                            <th class="px-5 py-3 text-start font-medium">Destinasi</th>
                            <th class="px-5 py-3 text-start font-medium">Lokasi &amp; Kategori</th>
                            <th class="px-5 py-3 text-start font-medium">Koordinat</th>
                            <th class="px-5 py-3 text-start font-medium">Status</th>
                            <th class="px-5 py-3 text-end font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @forelse ($destinations as $dest)
                            @php
                                $tr = $dest->translation('id');
                            @endphp
                            <tr class="hover:bg-surface-alt/30">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3.5">
                                        <div
                                            class="size-12 shrink-0 overflow-hidden rounded-lg border border-hairline bg-surface-alt">
                                            @if ($dest->imageUrl())
                                                <img src="{{ $dest->imageUrl() }}" alt="{{ $tr?->name }}"
                                                    class="h-full w-full object-cover">
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-ink">{{ $tr?->name ?? $dest->slug }}</p>
                                            <p class="truncate font-mono text-[10px] text-ink-soft">#{{ $dest->sort_order }} ·
                                                {{ $dest->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-ink">{{ $dest->city }}</p>
                                    <p class="text-[11px] uppercase tracking-wider text-warm">{{ $dest->category }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($dest->latitude !== null && $dest->longitude !== null)
                                        <a href="https://www.openstreetmap.org/?mlat={{ $dest->latitude }}&mlon={{ $dest->longitude }}#map=15/{{ $dest->latitude }}/{{ $dest->longitude }}"
                                            target="_blank" rel="noopener noreferrer" dir="ltr"
                                            class="inline-block font-mono text-[11px] text-ink-muted hover:text-ink hover:underline">
                                            {{ number_format((float) $dest->latitude, 4) }},
                                            {{ number_format((float) $dest->longitude, 4) }}
                                        </a>
                                    @else
                                        <span class="text-ink-soft">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button" wire:click="toggleActive({{ $dest->id }})">
                                            <x-ui.badge variant="{{ $dest->is_active ? 'ink' : 'muted' }}">
                                                {{ $dest->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </x-ui.badge>
                                        </button>
                                        <button type="button" wire:click="toggleFeatured({{ $dest->id }})"
                                            class="rounded border px-2 py-0.5 text-[10px] transition-colors {{ $dest->is_featured ? 'border-warm/50 text-warm' : 'border-hairline text-ink-soft hover:text-ink' }}">
                                            {{ $dest->is_featured ? 'Unggulan' : 'Biasa' }}
                                        </button>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-end">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" wire:click="startEdit({{ $dest->id }})"
                                            class="text-xs font-medium text-ink hover:underline">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="deleteDestination({{ $dest->id }})"
                                            wire:confirm="Hapus destinasi ini secara permanen?"
                                            class="text-xs font-medium text-red-700 hover:underline dark:text-red-400">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-ink-muted">
                                    Belum ada destinasi yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</div>