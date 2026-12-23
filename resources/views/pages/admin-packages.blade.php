<?php

use App\Models\Package;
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
    public string $statusFilter = '';
    public bool $showForm = false;
    public ?int $editingId = null;
    public ?int $departureId = null;
    public string $langTab = 'id';
    public ?string $flashMessage = null;

    // Package core fields
    public string $slug = '';
    public string $tier = 'signature';
    public int $duration_days = 9;
    public int $starting_price = 39500000;
    public string $hotel_makkah = '';
    public string $hotel_madinah = '';
    public int $hotel_rating = 5;
    public string $airline = '';
    public bool $is_featured = false;
    public string $status = 'draft';
    public int $sort_order = 1;
    public ?string $existingCover = null;
    public $coverUpload = null;

    // Primary departure fields
    public string $departure_code = '';
    public string $departure_date = '';
    public string $return_date = '';
    public int $quota_total = 20;
    public int $price_quad = 39500000;
    public ?int $price_triple = null;
    public ?int $price_double = null;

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
            abort(403, 'Anda tidak memiliki akses ke manajemen paket.');
        }
    }

    private function emptyTranslations(): array
    {
        $empty = [];
        foreach (['id', 'en', 'ar'] as $loc) {
            $empty[$loc] = [
                'name' => '',
                'subtitle' => '',
                'summary' => '',
                'highlights' => '',
                'inclusions' => '',
                'exclusions' => '',
            ];
        }

        return $empty;
    }

    private function resetFormState(): void
    {
        $this->editingId = null;
        $this->departureId = null;
        $this->slug = '';
        $this->tier = 'signature';
        $this->duration_days = 9;
        $this->starting_price = 39500000;
        $this->hotel_makkah = '';
        $this->hotel_madinah = '';
        $this->hotel_rating = 5;
        $this->airline = '';
        $this->is_featured = false;
        $this->status = 'draft';
        $this->sort_order = (Package::max('sort_order') ?? 0) + 1;
        $this->existingCover = null;
        $this->coverUpload = null;
        $this->departure_code = 'RHL-' . strtoupper(Str::random(6));
        $this->departure_date = now()->addMonths(3)->format('Y-m-d');
        $this->return_date = now()->addMonths(3)->addDays(8)->format('Y-m-d');
        $this->quota_total = 20;
        $this->price_quad = 39500000;
        $this->price_triple = null;
        $this->price_double = null;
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

    public function startEdit(int $packageId): void
    {
        $this->authorizeCatalog();
        $this->flashMessage = null;
        $this->resetValidation();

        $package = Package::with(['translations', 'departures'])->findOrFail($packageId);

        $this->editingId = $package->id;
        $this->slug = $package->slug;
        $this->tier = $package->tier;
        $this->duration_days = $package->duration_days;
        $this->starting_price = $package->starting_price;
        $this->hotel_makkah = $package->hotel_makkah ?? '';
        $this->hotel_madinah = $package->hotel_madinah ?? '';
        $this->hotel_rating = $package->hotel_rating ?? 5;
        $this->airline = $package->airline ?? '';
        $this->is_featured = (bool) $package->is_featured;
        $this->status = $package->status;
        $this->sort_order = $package->sort_order;
        $this->existingCover = $package->cover_image;
        $this->coverUpload = null;

        $this->translations = $this->emptyTranslations();
        foreach ($package->translations as $tr) {
            if (!isset($this->translations[$tr->locale])) {
                continue;
            }
            $this->translations[$tr->locale] = [
                'name' => $tr->name,
                'subtitle' => $tr->subtitle ?? '',
                'summary' => $tr->summary ?? '',
                'highlights' => implode("\n", $tr->highlights ?? []),
                'inclusions' => implode("\n", $tr->inclusions ?? []),
                'exclusions' => implode("\n", $tr->exclusions ?? []),
            ];
        }

        $dep = $package->departures->first();
        if ($dep) {
            $this->departureId = $dep->id;
            $this->departure_code = $dep->departure_code;
            $this->departure_date = $dep->departure_date?->format('Y-m-d') ?? '';
            $this->return_date = $dep->return_date?->format('Y-m-d') ?? '';
            $this->quota_total = $dep->quota_total;
            $this->price_quad = $dep->price_quad;
            $this->price_triple = $dep->price_triple;
            $this->price_double = $dep->price_double;
        } else {
            $this->departureId = null;
            $this->departure_code = 'RHL-' . strtoupper(Str::random(6));
            $this->departure_date = now()->addMonths(3)->format('Y-m-d');
            $this->return_date = now()->addMonths(3)->addDays(max(1, $package->duration_days - 1))->format('Y-m-d');
            $this->quota_total = 20;
            $this->price_quad = $package->starting_price;
            $this->price_triple = null;
            $this->price_double = null;
        }

        $this->langTab = 'id';
        $this->showForm = true;
    }

    public function cancelForm(): void
    {
        $this->showForm = false;
        $this->resetFormState();
    }

    private function linesToArray(string $text): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $text) ?: []),
            fn(string $line) => $line !== ''
        ));
    }

    public function save(AuditLogService $audit): void
    {
        $this->authorizeCatalog();

        if (trim($this->slug) === '' && trim($this->translations['id']['name'] ?? '') !== '') {
            $this->slug = Str::slug($this->translations['id']['name'] . '-' . $this->duration_days . 'd');
        } else {
            $this->slug = Str::slug($this->slug);
        }

        $this->validate([
            'slug' => ['required', 'string', 'max:120', Rule::unique('packages', 'slug')->ignore($this->editingId)],
            'tier' => ['required', Rule::in(['signature', 'private', 'executive', 'seasonal'])],
            'duration_days' => ['required', 'integer', 'min:1', 'max:60'],
            'starting_price' => ['required', 'integer', 'min:1000000'],
            'hotel_makkah' => ['nullable', 'string', 'max:140'],
            'hotel_madinah' => ['nullable', 'string', 'max:140'],
            'hotel_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'airline' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'sort_order' => ['required', 'integer', 'min:0'],
            'coverUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'translations.id.name' => ['required', 'string', 'max:150'],
            'translations.id.subtitle' => ['nullable', 'string', 'max:220'],
            'translations.id.summary' => ['nullable', 'string', 'max:2000'],
            'translations.en.name' => ['nullable', 'string', 'max:150'],
            'translations.ar.name' => ['nullable', 'string', 'max:150'],
            'departure_code' => ['required', 'string', 'max:50', Rule::unique('package_departures', 'departure_code')->ignore($this->departureId)],
            'departure_date' => ['required', 'date'],
            'return_date' => ['required', 'date', 'after_or_equal:departure_date'],
            'quota_total' => ['required', 'integer', 'min:1', 'max:500'],
            'price_quad' => ['required', 'integer', 'min:1000000'],
            'price_triple' => ['nullable', 'integer', 'min:1000000'],
            'price_double' => ['nullable', 'integer', 'min:1000000'],
        ], [
            'translations.id.name.required' => 'Nama paket (Bahasa Indonesia) wajib diisi.',
            'coverUpload.image' => 'File sampul harus berupa gambar (JPG, PNG, atau WebP).',
            'coverUpload.max' => 'Ukuran gambar maksimal 3 MB.',
        ]);

        $coverPath = $this->existingCover;
        if ($this->coverUpload) {
            if ($coverPath && !str_starts_with($coverPath, 'images/') && !str_starts_with($coverPath, 'http')) {
                Storage::disk('public')->delete($coverPath);
            }
            $coverPath = $this->coverUpload->store('packages', 'public');
        }

        $isNew = $this->editingId === null;

        $package = DB::transaction(function () use ($coverPath, $isNew) {
            $data = [
                'slug' => $this->slug,
                'tier' => $this->tier,
                'duration_days' => $this->duration_days,
                'starting_price' => $this->starting_price,
                'currency' => 'IDR',
                'cover_image' => $coverPath,
                'hotel_makkah' => trim($this->hotel_makkah) ?: null,
                'hotel_madinah' => trim($this->hotel_madinah) ?: null,
                'hotel_rating' => $this->hotel_rating,
                'airline' => trim($this->airline) ?: null,
                'is_featured' => $this->is_featured,
                'status' => $this->status,
                'sort_order' => $this->sort_order,
            ];

            if ($isNew) {
                $data['created_by'] = Auth::id();
                $package = Package::create($data);
            } else {
                $package = Package::findOrFail($this->editingId);
                $package->update($data);
            }

            foreach (['id', 'en', 'ar'] as $loc) {
                $row = $this->translations[$loc] ?? [];
                $name = trim($row['name'] ?? '');
                if ($loc !== 'id' && $name === '') {
                    continue;
                }

                $package->translations()->updateOrCreate(
                    ['locale' => $loc],
                    [
                        'name' => $name,
                        'subtitle' => trim($row['subtitle'] ?? '') ?: null,
                        'summary' => trim($row['summary'] ?? '') ?: null,
                        'highlights' => $this->linesToArray($row['highlights'] ?? ''),
                        'inclusions' => $this->linesToArray($row['inclusions'] ?? ''),
                        'exclusions' => $this->linesToArray($row['exclusions'] ?? ''),
                    ]
                );
            }

            $departureData = [
                'departure_code' => strtoupper(trim($this->departure_code)),
                'departure_date' => $this->departure_date,
                'return_date' => $this->return_date,
                'quota_total' => $this->quota_total,
                'price_quad' => $this->price_quad,
                'price_triple' => $this->price_triple ?: null,
                'price_double' => $this->price_double ?: null,
            ];

            if ($this->departureId) {
                $package->departures()->whereKey($this->departureId)->update($departureData);
            } else {
                $package->departures()->create($departureData);
            }

            return $package;
        });

        $audit->log(
            $isNew ? 'package.created' : 'package.updated',
            $package,
            null,
            ['slug' => $package->slug, 'starting_price' => $package->starting_price, 'status' => $package->status]
        );

        $this->showForm = false;
        $this->resetFormState();
        $this->flashMessage = $isNew ? 'Paket baru berhasil ditambahkan.' : 'Perubahan paket berhasil disimpan.';
    }

    public function deletePackage(int $packageId, AuditLogService $audit): void
    {
        $this->authorizeCatalog();
        $package = Package::findOrFail($packageId);
        $originalSlug = $package->slug;

        $package->update(['slug' => $originalSlug . '-deleted-' . time(), 'status' => 'archived']);
        $package->delete();

        $audit->log('package.deleted', $package, ['slug' => $originalSlug], null);
        $this->flashMessage = 'Paket telah diarsipkan dan dihapus dari daftar aktif.';
    }

    public function toggleFeatured(int $packageId, AuditLogService $audit): void
    {
        $this->authorizeCatalog();
        $package = Package::findOrFail($packageId);
        $old = $package->is_featured;
        $package->update(['is_featured' => !$old]);

        $audit->log('package.toggle_featured', $package, ['is_featured' => $old], ['is_featured' => !$old]);
    }

    public function render()
    {
        $query = Package::with(['translations', 'departures'])->orderBy('sort_order')->latest('id');

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        if (trim($this->search) !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('slug', 'like', $term)
                    ->orWhereHas('translations', fn($tq) => $tq->where('name', 'like', $term));
            });
        }

        return $this->view([
            'packages' => $query->get(),
        ])->layout('layouts.admin')->title('Paket Umrah — Admin RIHLAH');
    }
};
?>

<div class="space-y-6 text-start">
    <div class="flex flex-col justify-between gap-4 border-b border-hairline pb-6 sm:flex-row sm:items-end">
        <div>
            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm">Katalog &amp; Harga</p>
            <h1 class="font-display mt-1 text-4xl font-normal tracking-[-0.02em] text-ink">Manajemen Paket Umrah</h1>
            <p class="mt-1 text-sm text-ink-muted">Atur foto sampul, harga Quad/Triple/Double, kuota kursi, hotel, dan
                konten multi-bahasa.</p>
        </div>

        @if (!$showForm)
            <x-ui.button wire:click="startCreate" size="sm">+ Tambah Paket</x-ui.button>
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
            {{-- Foto & Informasi Dasar --}}
            <x-ui.card class="space-y-5">
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">
                    {{ $editingId ? 'Edit Paket' : 'Tambah Paket Baru' }} — Informasi &amp; Media
                </h2>

                <div class="grid gap-5 md:grid-cols-3">
                    <div class="space-y-3">
                        <label class="block text-xs font-medium text-ink">Foto Sampul</label>
                        <div class="aspect-[4/3] w-full overflow-hidden rounded-lg border border-hairline bg-surface-alt">
                            @if ($coverUpload)
                                <img src="{{ $coverUpload->temporaryUrl() }}" alt="Preview" class="h-full w-full object-cover">
                            @elseif ($existingCover)
                                @php
                                    $previewUrl = str_starts_with($existingCover, 'http')
                                        ? $existingCover
                                        : (str_starts_with($existingCover, 'images/') ? asset($existingCover) : \Illuminate\Support\Facades\Storage::disk('public')->url($existingCover));
                                @endphp
                                <img src="{{ $previewUrl }}" alt="Cover" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full items-center justify-center text-xs text-ink-soft">Belum ada foto</div>
                            @endif
                        </div>
                        <input type="file" wire:model="coverUpload" accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-ink-muted file:me-3 file:rounded-lg file:border file:border-hairline-strong file:bg-canvas file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink">
                        <p class="text-[11px] text-ink-soft">JPG, PNG, atau WebP · maksimal 3 MB.</p>
                        @error('coverUpload')
                        <p class="text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 md:col-span-2">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Slug URL</label>
                            <input type="text" dir="ltr" wire:model="slug" placeholder="otomatis-dari-nama-id"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                            @error('slug')
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Tier Program</label>
                            <select wire:model="tier"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                                <option value="signature">Signature</option>
                                <option value="private">Private Family</option>
                                <option value="executive">Executive</option>
                                <option value="seasonal">Seasonal</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Durasi (Hari)</label>
                            <input type="number" wire:model="duration_days" min="1" max="60"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Harga Mulai (IDR)</label>
                            <input type="number" wire:model="starting_price" step="500000"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                            @error('starting_price')
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Hotel Makkah</label>
                            <input type="text" wire:model="hotel_makkah"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Hotel Madinah</label>
                            <input type="text" wire:model="hotel_madinah"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Maskapai</label>
                            <input type="text" wire:model="airline"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Rating Hotel (1–5)</label>
                            <input type="number" wire:model="hotel_rating" min="1" max="5"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Status Tayang</label>
                            <select wire:model="status"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                                <option value="draft">Draft</option>
                                <option value="published">Published (Tayang)</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Urutan Tampil</label>
                            <input type="number" wire:model="sort_order" min="0"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        </div>

                        <label class="flex items-center gap-2 text-xs font-medium text-ink sm:col-span-2">
                            <input type="checkbox" wire:model="is_featured"
                                class="size-4 rounded border-hairline-strong accent-[#101925]">
                            <span>Tampilkan di bagian unggulan beranda</span>
                        </label>
                    </div>
                </div>
            </x-ui.card>

            {{-- Jadwal & Harga Kamar --}}
            <x-ui.card class="space-y-4">
                <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">Jadwal Keberangkatan Utama &amp;
                    Harga Kamar</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink">Kode Keberangkatan</label>
                        <input type="text" dir="ltr" wire:model="departure_code"
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                        @error('departure_code')
                        <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink">Tanggal Berangkat</label>
                        <input type="date" dir="ltr" wire:model="departure_date"
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink">Tanggal Pulang</label>
                        <input type="date" dir="ltr" wire:model="return_date"
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                        @error('return_date')
                        <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink">Kuota Kursi</label>
                        <input type="number" wire:model="quota_total" min="1"
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink">Harga Quad (IDR)</label>
                        <input type="number" wire:model="price_quad" step="500000"
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink">Harga Triple (Opsional)</label>
                        <input type="number" wire:model="price_triple" step="500000"
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-ink">Harga Double (Opsional)</label>
                        <input type="number" wire:model="price_double" step="500000"
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                    </div>
                </div>
            </x-ui.card>

            {{-- Multi-bahasa --}}
            <x-ui.card class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">Konten Multi-Bahasa</h2>
                    <div class="flex gap-1 rounded-lg border border-hairline bg-canvas p-1 text-xs">
                        @foreach (['id' => 'ID (Wajib)', 'en' => 'EN', 'ar' => 'AR'] as $code => $label)
                            <button type="button" wire:click="$set('langTab', '{{ $code }}')"
                                class="rounded-md px-3 py-1 font-medium transition-colors {{ $langTab === $code ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:text-ink' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @foreach (['id', 'en', 'ar'] as $loc)
                    <div x-show="$wire.langTab === '{{ $loc }}'" class="grid gap-4 sm:grid-cols-2"
                        dir="{{ $loc === 'ar' ? 'rtl' : 'ltr' }}">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Nama Paket ({{ strtoupper($loc) }})</label>
                            <input type="text" wire:model="translations.{{ $loc }}.name"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                            @error("translations.$loc.name")
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Sub-judul Singkat</label>
                            <input type="text" wire:model="translations.{{ $loc }}.subtitle"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-ink">Ringkasan</label>
                            <textarea rows="2" wire:model="translations.{{ $loc }}.summary"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Keunggulan (1 baris per poin)</label>
                            <textarea rows="3" wire:model="translations.{{ $loc }}.highlights"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-ink">Termasuk (1 baris per poin)</label>
                            <textarea rows="3" wire:model="translations.{{ $loc }}.inclusions"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-medium text-ink">Belum Termasuk (1 baris per poin)</label>
                            <textarea rows="2" wire:model="translations.{{ $loc }}.exclusions"
                                class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none"></textarea>
                        </div>
                    </div>
                @endforeach
            </x-ui.card>

            <div class="flex flex-wrap items-center justify-end gap-3">
                <x-ui.button type="button" wire:click="cancelForm" variant="outline">Batal</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">Simpan Paket</span>
                    <span wire:loading wire:target="save">Menyimpan...</span>
                </x-ui.button>
            </div>
        </form>
    @else
        {{-- Filter Bar --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama paket atau slug..."
                class="w-full rounded-lg border border-hairline-strong bg-surface px-3.5 py-2 text-xs text-ink placeholder:text-ink-soft focus:border-primary focus:outline-none sm:max-w-xs">
            <select wire:model.live="statusFilter"
                class="rounded-lg border border-hairline-strong bg-surface px-3.5 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                <option value="">Semua Status</option>
                <option value="published">Published</option>
                <option value="draft">Draft</option>
                <option value="archived">Archived</option>
            </select>
        </div>

        {{-- Table --}}
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs">
                    <thead
                        class="border-b border-hairline bg-surface-alt/50 text-[10px] uppercase tracking-[0.14em] text-ink-soft">
                        <tr>
                            <th class="px-5 py-3 text-start font-medium">Paket</th>
                            <th class="px-5 py-3 text-start font-medium">Durasi &amp; Harga</th>
                            <th class="px-5 py-3 text-start font-medium">Keberangkatan</th>
                            <th class="px-5 py-3 text-start font-medium">Status</th>
                            <th class="px-5 py-3 text-end font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hairline">
                        @forelse ($packages as $pkg)
                            @php
                                $tr = $pkg->translation('id');
                                $dep = $pkg->departures->first();
                            @endphp
                            <tr class="hover:bg-surface-alt/30">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3.5">
                                        <div
                                            class="size-12 shrink-0 overflow-hidden rounded-lg border border-hairline bg-surface-alt">
                                            @if ($pkg->coverImageUrl())
                                                <img src="{{ $pkg->coverImageUrl() }}" alt="{{ $tr?->name }}"
                                                    class="h-full w-full object-cover">
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-ink">{{ $tr?->name ?? $pkg->slug }}</p>
                                            <p class="truncate font-mono text-[10px] text-ink-soft">{{ $pkg->slug }} ·
                                                {{ $pkg->tier }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-mono font-medium text-ink" dir="ltr">{{ $pkg->formattedPrice() }}</p>
                                    <p class="text-[11px] text-ink-muted">{{ $pkg->duration_days }} hari</p>
                                </td>
                                <td class="px-5 py-4">
                                    @if ($dep)
                                        <p class="font-mono text-ink" dir="ltr">{{ $dep->departure_date?->format('d M Y') }}</p>
                                        <p class="text-[11px] text-ink-muted">Sisa {{ $dep->remainingSeats() }} /
                                            {{ $dep->quota_total }} kursi</p>
                                    @else
                                        <span class="text-ink-soft">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-ui.badge
                                            variant="{{ $pkg->status === 'published' ? 'ink' : 'muted' }}">{{ $pkg->status }}</x-ui.badge>
                                        <button type="button" wire:click="toggleFeatured({{ $pkg->id }})"
                                            class="rounded border px-2 py-0.5 text-[10px] transition-colors {{ $pkg->is_featured ? 'border-warm/50 text-warm' : 'border-hairline text-ink-soft hover:text-ink' }}">
                                            {{ $pkg->is_featured ? 'Unggulan' : 'Biasa' }}
                                        </button>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-end">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="button" wire:click="startEdit({{ $pkg->id }})"
                                            class="text-xs font-medium text-ink hover:underline">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="deletePackage({{ $pkg->id }})"
                                            wire:confirm="Arsipkan & hapus paket ini dari daftar aktif?"
                                            class="text-xs font-medium text-red-700 hover:underline dark:text-red-400">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-ink-muted">
                                    Belum ada paket yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</div>