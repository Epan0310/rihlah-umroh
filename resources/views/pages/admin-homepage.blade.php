<?php

use App\Models\HomepageSection;
use App\Models\SiteSetting;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $activeTab = 'sections';
    public ?string $flashMessage = null;

    // Section editor state
    public ?int $editingSectionId = null;
    public string $sectionKey = '';
    public string $sectionLang = 'id';
    public bool $is_visible = true;
    public int $sort_order = 1;
    public string $cta_url = '';
    public ?string $existingMedia = null;
    public $mediaUpload = null;
    public array $sectionText = [];

    // Site settings state
    public array $settingsForm = [];

    public function mount(): void
    {
        $this->authorizeCatalog();
        $this->loadSettingsForm();
    }

    private function authorizeCatalog(): void
    {
        if (! Auth::user()?->hasRole(['admin', 'content_manager'])) {
            abort(403, 'Anda tidak memiliki akses ke manajemen beranda.');
        }
    }

    private function loadSettingsForm(): void
    {
        $this->settingsForm = [];
        foreach (SiteSetting::orderBy('group')->orderBy('sort_order')->get() as $setting) {
            if ($setting->is_translatable) {
                $tr = $setting->translations ?? [];
                $this->settingsForm[$setting->key] = [
                    'is_translatable' => true,
                    'id' => $tr['id'] ?? '',
                    'en' => $tr['en'] ?? '',
                    'ar' => $tr['ar'] ?? '',
                ];
            } else {
                $this->settingsForm[$setting->key] = [
                    'is_translatable' => false,
                    'value' => $setting->value ?? '',
                ];
            }
        }
    }

    public function toggleVisibility(int $sectionId, AuditLogService $audit): void
    {
        $this->authorizeCatalog();
        $section = HomepageSection::findOrFail($sectionId);
        $old = $section->is_visible;
        $section->update([
            'is_visible' => ! $old,
            'updated_by' => Auth::id(),
        ]);

        $audit->log('homepage.toggle_visibility', $section, ['is_visible' => $old], ['is_visible' => ! $old]);
    }

    public function editSection(int $sectionId): void
    {
        $this->authorizeCatalog();
        $this->flashMessage = null;
        $this->resetValidation();

        $section = HomepageSection::findOrFail($sectionId);
        $this->editingSectionId = $section->id;
        $this->sectionKey = $section->key;
        $this->is_visible = (bool) $section->is_visible;
        $this->sort_order = $section->sort_order;
        $this->cta_url = $section->cta_url ?? '';
        $this->existingMedia = $section->media_path;
        $this->mediaUpload = null;
        $this->sectionLang = 'id';

        $this->sectionText = [];
        foreach (['id', 'en', 'ar'] as $loc) {
            $this->sectionText[$loc] = [
                'eyebrow' => $section->eyebrow[$loc] ?? '',
                'title' => $section->title[$loc] ?? '',
                'subtitle' => $section->subtitle[$loc] ?? '',
                'cta_label' => $section->cta_label[$loc] ?? '',
            ];
        }
    }

    public function closeSectionEditor(): void
    {
        $this->editingSectionId = null;
        $this->mediaUpload = null;
        $this->resetValidation();
    }

    public function saveSection(AuditLogService $audit): void
    {
        $this->authorizeCatalog();
        $section = HomepageSection::findOrFail($this->editingSectionId);

        $this->validate([
            'sort_order' => ['required', 'integer', 'min:0'],
            'cta_url' => ['nullable', 'string', 'max:255'],
            'mediaUpload' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'sectionText.id.title' => ['required', 'string', 'max:200'],
        ], [
            'sectionText.id.title.required' => 'Judul section (Bahasa Indonesia) wajib diisi.',
            'mediaUpload.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        $mediaPath = $section->media_path;
        if ($this->mediaUpload) {
            if ($mediaPath && ! str_starts_with($mediaPath, 'images/') && ! str_starts_with($mediaPath, 'http')) {
                Storage::disk('public')->delete($mediaPath);
            }
            $mediaPath = $this->mediaUpload->store('cms', 'public');
        }

        $pack = function (string $field): array {
            $out = [];
            foreach (['id', 'en', 'ar'] as $loc) {
                $val = trim($this->sectionText[$loc][$field] ?? '');
                if ($val !== '') {
                    $out[$loc] = $val;
                }
            }

            return $out;
        };

        $section->update([
            'is_visible' => $this->is_visible,
            'sort_order' => $this->sort_order,
            'cta_url' => trim($this->cta_url) ?: null,
            'media_path' => $mediaPath,
            'eyebrow' => $pack('eyebrow'),
            'title' => $pack('title'),
            'subtitle' => $pack('subtitle'),
            'cta_label' => $pack('cta_label'),
            'updated_by' => Auth::id(),
        ]);

        $audit->log('homepage.section_updated', $section, null, ['key' => $section->key, 'is_visible' => $this->is_visible]);

        $this->editingSectionId = null;
        $this->mediaUpload = null;
        $this->flashMessage = "Section '{$section->key}' berhasil diperbarui.";
    }

    public function saveSettings(AuditLogService $audit): void
    {
        $this->authorizeCatalog();

        foreach (SiteSetting::all() as $setting) {
            $input = $this->settingsForm[$setting->key] ?? null;
            if (! $input) {
                continue;
            }

            if ($setting->is_translatable) {
                $setting->update([
                    'translations' => [
                        'id' => trim($input['id'] ?? ''),
                        'en' => trim($input['en'] ?? ''),
                        'ar' => trim($input['ar'] ?? ''),
                    ],
                    'updated_by' => Auth::id(),
                ]);
            } else {
                $setting->update([
                    'value' => trim($input['value'] ?? ''),
                    'updated_by' => Auth::id(),
                ]);
            }
        }

        $audit->log('site_settings.updated', null, null, ['keys' => array_keys($this->settingsForm)]);
        $this->flashMessage = 'Identitas brand dan kontak footer berhasil disimpan.';
    }

    public function render()
    {
        return $this->view([
            'sections' => HomepageSection::orderBy('sort_order')->get(),
            'settings' => SiteSetting::orderBy('group')->orderBy('sort_order')->get(),
        ])->layout('layouts.admin')->title('Manajemen Beranda — Admin RIHLAH');
    }
};
?>

<div class="space-y-6 text-start">
    <div class="flex flex-col justify-between gap-4 border-b border-hairline pb-6 sm:flex-row sm:items-end">
        <div>
            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm">CMS Dinamis</p>
            <h1 class="font-display mt-1 text-4xl font-normal tracking-[-0.02em] text-ink">Manajemen Beranda &amp; Situs</h1>
            <p class="mt-1 text-sm text-ink-muted">Edit foto hero, judul setiap section, urutan tampil, serta kontak dan disclaimer footer.</p>
        </div>

        <div class="flex gap-1 rounded-lg border border-hairline bg-surface p-1 text-xs">
            <button
                type="button"
                wire:click="$set('activeTab', 'sections')"
                class="rounded-md px-3.5 py-1.5 font-medium transition-colors {{ $activeTab === 'sections' ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:text-ink' }}"
            >
                Section Beranda
            </button>
            <button
                type="button"
                wire:click="$set('activeTab', 'settings')"
                class="rounded-md px-3.5 py-1.5 font-medium transition-colors {{ $activeTab === 'settings' ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:text-ink' }}"
            >
                Brand &amp; Kontak
            </button>
        </div>
    </div>

    @if ($flashMessage)
        <div class="rounded-lg border border-hairline-strong bg-surface px-4 py-3 text-xs font-medium text-ink">
            {{ $flashMessage }}
        </div>
    @endif

    @if ($activeTab === 'sections')
        @if ($editingSectionId)
            <form wire:submit="saveSection" class="space-y-5">
                <x-ui.card class="space-y-5">
                    <div class="flex items-center justify-between border-b border-hairline pb-4">
                        <div>
                            <p class="font-mono text-[11px] uppercase tracking-wider text-warm">{{ $sectionKey }}</p>
                            <h2 class="font-display text-2xl text-ink">Edit Konten Section</h2>
                        </div>
                        <x-ui.button type="button" wire:click="closeSectionEditor" variant="outline" size="sm">Tutup</x-ui.button>
                    </div>

                    <div class="grid gap-5 md:grid-cols-3">
                        <div class="space-y-3">
                            <label class="block text-xs font-medium text-ink">Foto / Visual Section</label>
                            <div class="aspect-[16/10] overflow-hidden rounded-lg border border-hairline bg-surface-alt">
                                @if ($mediaUpload)
                                    <img src="{{ $mediaUpload->temporaryUrl() }}" alt="Preview" class="h-full w-full object-cover">
                                @elseif ($existingMedia)
                                    @php
                                        $url = str_starts_with($existingMedia, 'http')
                                            ? $existingMedia
                                            : (str_starts_with($existingMedia, 'images/') ? asset($existingMedia) : \Illuminate\Support\Facades\Storage::disk('public')->url($existingMedia));
                                    @endphp
                                    <img src="{{ $url }}" alt="{{ $sectionKey }}" class="h-full w-full object-cover">
                                @else
                                    <div class="flex h-full items-center justify-center text-xs text-ink-soft">Tidak ada media</div>
                                @endif
                            </div>
                            <input
                                type="file"
                                wire:model="mediaUpload"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-xs text-ink-muted file:me-3 file:rounded-lg file:border file:border-hairline-strong file:bg-canvas file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-ink"
                            >
                            @error('mediaUpload') <p class="text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div class="space-y-4 md:col-span-2">
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-ink">Urutan</label>
                                    <input type="number" wire:model="sort_order" min="0" class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-ink">URL Tombol CTA</label>
                                    <input type="text" dir="ltr" wire:model="cta_url" placeholder="#konsultasi" class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                                </div>
                            </div>

                            <label class="flex items-center gap-2 text-xs font-medium text-ink">
                                <input type="checkbox" wire:model="is_visible" class="size-4 rounded border-hairline-strong accent-[#101925]">
                                <span>Tampilkan section ini di beranda</span>
                            </label>

                            <div class="flex gap-1 rounded-lg border border-hairline bg-canvas p-1 text-xs w-fit">
                                @foreach (['id' => 'ID (Wajib)', 'en' => 'EN', 'ar' => 'AR'] as $code => $label)
                                    <button
                                        type="button"
                                        wire:click="$set('sectionLang', '{{ $code }}')"
                                        class="rounded-md px-3 py-1 font-medium transition-colors {{ $sectionLang === $code ? 'bg-primary text-primary-ink' : 'text-ink-muted hover:text-ink' }}"
                                    >
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>

                            @foreach (['id', 'en', 'ar'] as $loc)
                                <div x-show="$wire.sectionLang === '{{ $loc }}'" class="grid gap-3" dir="{{ $loc === 'ar' ? 'rtl' : 'ltr' }}">
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-ink">Eyebrow ({{ strtoupper($loc) }})</label>
                                        <input type="text" wire:model="sectionText.{{ $loc }}.eyebrow" class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-ink">Judul Utama ({{ strtoupper($loc) }})</label>
                                        <input type="text" wire:model="sectionText.{{ $loc }}.title" class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                                        @error("sectionText.$loc.title") <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-ink">Sub-judul / Deskripsi</label>
                                        <textarea rows="2" wire:model="sectionText.{{ $loc }}.subtitle" class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none"></textarea>
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-xs font-medium text-ink">Label Tombol CTA</label>
                                        <input type="text" wire:model="sectionText.{{ $loc }}.cta_label" class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2.5 border-t border-hairline pt-4">
                        <x-ui.button type="button" wire:click="closeSectionEditor" variant="outline" size="sm">Batal</x-ui.button>
                        <x-ui.button type="submit" size="sm">Simpan Section</x-ui.button>
                    </div>
                </x-ui.card>
            </form>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($sections as $section)
                    <x-ui.card class="flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-[10px] uppercase tracking-wider text-warm">#{{ $section->sort_order }} · {{ $section->key }}</span>
                                    <x-ui.badge variant="{{ $section->is_visible ? 'ink' : 'muted' }}">
                                        {{ $section->is_visible ? 'Tampil' : 'Tersembunyi' }}
                                    </x-ui.badge>
                                </div>
                                <h3 class="font-display mt-1.5 text-2xl leading-snug text-ink">
                                    {{ $section->localized('title', 'id') ?? $section->key }}
                                </h3>
                                <p class="mt-1 line-clamp-2 text-xs text-ink-muted">
                                    {{ $section->localized('subtitle', 'id') }}
                                </p>
                            </div>

                            @if ($section->mediaUrl())
                                <img src="{{ $section->mediaUrl() }}" alt="{{ $section->key }}" class="size-16 shrink-0 rounded-lg border border-hairline object-cover">
                            @endif
                        </div>

                        <div class="flex items-center justify-between border-t border-hairline pt-3">
                            <button
                                type="button"
                                wire:click="toggleVisibility({{ $section->id }})"
                                class="text-xs font-medium text-ink-muted hover:text-ink"
                            >
                                {{ $section->is_visible ? 'Sembunyikan' : 'Tampilkan' }}
                            </button>
                            <x-ui.button wire:click="editSection({{ $section->id }})" variant="outline" size="sm">
                                Edit Konten
                            </x-ui.button>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    @else
        <form wire:submit="saveSettings" class="space-y-5">
            <x-ui.card class="space-y-5">
                @foreach ($settings as $setting)
                    <div class="border-b border-hairline pb-5 last:border-b-0 last:pb-0">
                        <div class="mb-2 flex items-center justify-between">
                            <label class="text-xs font-semibold text-ink">{{ $setting->label }}</label>
                            <span class="font-mono text-[10px] text-ink-soft">{{ $setting->key }}</span>
                        </div>

                        @if ($setting->is_translatable)
                            <div class="grid gap-3 md:grid-cols-3">
                                @foreach (['id' => 'ID', 'en' => 'EN', 'ar' => 'AR'] as $loc => $lbl)
                                    <div dir="{{ $loc === 'ar' ? 'rtl' : 'ltr' }}">
                                        <span class="mb-1 block text-[10px] font-medium uppercase text-ink-soft">{{ $lbl }}</span>
                                        @if ($setting->type === 'textarea')
                                            <textarea rows="2" wire:model="settingsForm.{{ $setting->key }}.{{ $loc }}" class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none"></textarea>
                                        @else
                                            <input type="text" wire:model="settingsForm.{{ $setting->key }}.{{ $loc }}" class="w-full rounded-lg border border-hairline-strong bg-canvas px-3 py-2 text-xs text-ink focus:border-primary focus:outline-none">
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <input type="text" dir="ltr" wire:model="settingsForm.{{ $setting->key }}.value" class="w-full max-w-md rounded-lg border border-hairline-strong bg-canvas px-3 py-2 font-mono text-xs text-ink focus:border-primary focus:outline-none">
                        @endif
                    </div>
                @endforeach

                <div class="flex justify-end pt-2">
                    <x-ui.button type="submit" size="sm">Simpan Pengaturan Situs</x-ui.button>
                </div>
            </x-ui.card>
        </form>
    @endif
</div>