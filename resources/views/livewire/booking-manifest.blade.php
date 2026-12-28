<section dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="space-y-4">
    {{-- Header & Ringkasan Progres --}}
    <div class="rounded-2xl border border-hairline bg-surface p-5 sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <p class="text-[10px] font-semibold uppercase tracking-[0.18em] text-ink-soft">
                    {{ $t['eyebrow'] }}
                </p>
                <h3 class="text-base font-semibold text-ink sm:text-lg">
                    {{ $t['title'] }}
                </h3>
                <p class="max-w-2xl text-xs leading-relaxed text-ink-muted sm:text-sm">
                    {{ $t['subtitle'] }}
                </p>
            </div>

            @if ($canEdit && !$showForm && $summary['empty_slots'] > 0)
                <button type="button" wire:click="startCreate"
                    class="inline-flex shrink-0 items-center justify-center rounded-xl bg-ink px-4 py-2.5 text-xs font-medium text-canvas transition-opacity duration-200 hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-ink/30 focus:ring-offset-2 focus:ring-offset-surface sm:text-sm">
                    + {{ $t['add_btn'] }}
                </button>
            @endif
        </div>

        @if ($isAdminContext)
            <div class="mt-4 rounded-xl border border-hairline bg-canvas px-4 py-3 text-xs leading-relaxed text-ink-muted">
                {{ $t['admin_hint'] }}
            </div>
        @endif

        @if (!$canEdit)
            <div class="mt-4 rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-xs font-medium text-ink">
                {{ $t['cancelled_notice'] }}
            </div>
        @endif

        {{-- Bar Progres & Ringkasan Status --}}
        <div class="mt-5 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-semibold text-ink">
                    {{ str_replace([':complete', ':total'], [$summary['complete_count'], $summary['pax_count']], $t['progress_label']) }}
                </span>
                <span class="font-medium text-ink-muted">{{ $summary['progress_percent'] }}%</span>
            </div>

            <div class="h-1.5 w-full overflow-hidden rounded-full bg-hairline">
                <div class="h-full rounded-full bg-ink transition-[width] duration-300 ease-out"
                    style="width: {{ $summary['progress_percent'] }}%"></div>
            </div>

            <div class="flex flex-wrap gap-2 pt-1 text-[11px] font-medium">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-emerald-500/35 bg-emerald-500/10 px-2.5 py-0.5 text-ink">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ $t['status_complete'] }}: {{ $summary['complete_count'] }}
                </span>
                @if ($summary['passport_pending_count'] > 0)
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-hairline bg-canvas px-2.5 py-0.5 text-ink-muted">
                        <span class="h-1.5 w-1.5 rounded-full bg-ink-soft"></span>
                        {{ $t['status_passport_pending'] }}: {{ $summary['passport_pending_count'] }}
                    </span>
                @endif
                @if ($summary['passport_expiring_count'] > 0)
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-amber-500/40 bg-amber-500/10 px-2.5 py-0.5 text-ink">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        {{ $t['status_passport_expiring'] }}: {{ $summary['passport_expiring_count'] }}
                    </span>
                @endif
                @if ($summary['empty_slots'] > 0)
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-hairline bg-canvas px-2.5 py-0.5 text-ink-muted">
                        <span class="h-1.5 w-1.5 rounded-full bg-ink-soft"></span>
                        {{ $t['empty_title'] }}: {{ $summary['empty_slots'] }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- Notifikasi Sukses / Gagal --}}
    @if ($feedbackMessage)
        <div class="flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-xs font-medium text-ink sm:text-sm {{ $feedbackType === 'success' ? 'border-emerald-500/40 bg-emerald-500/10' : 'border-rose-500/40 bg-rose-500/10' }}"
            role="status">
            <span>{{ $feedbackMessage }}</span>
            <button type="button" wire:click="clearFeedback"
                class="shrink-0 text-xs font-medium text-ink-muted underline underline-offset-2 transition-colors hover:text-ink">
                {{ $t['close_btn'] }}
            </button>
        </div>
    @endif

    {{-- Form Tambah / Edit Data Jamaah --}}
    @if ($showForm && $canEdit)
        <form wire:submit="savePilgrim" wire:key="manifest-form-{{ $editingPilgrimId ?? 'new' }}"
            class="rounded-2xl border border-hairline bg-surface p-5 sm:p-6">
            <div class="mb-5 flex items-center justify-between gap-3 border-b border-hairline pb-4">
                <h4 class="text-sm font-semibold text-ink sm:text-base">
                    {{ $editingPilgrimId ? $t['form_edit_title'] : $t['form_add_title'] }}
                </h4>
                <button type="button" wire:click="cancelForm"
                    class="text-xs font-medium text-ink-muted transition-colors hover:text-ink">
                    {{ $t['cancel_btn'] }}
                </button>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                {{-- Nama Lengkap --}}
                <div class="sm:col-span-2">
                    <label for="mf-fullName" class="mb-1 block text-xs font-semibold text-ink">
                        {{ $t['label_name'] }} <span class="text-rose-500">*</span>
                    </label>
                    <input id="mf-fullName" type="text" wire:model="fullName" autocapitalize="characters"
                        placeholder="{{ $t['placeholder_name'] }}"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-sm uppercase text-ink placeholder:normal-case placeholder:text-ink-soft focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink" />
                    <p class="mt-1 text-[11px] text-ink-muted">{{ $t['help_name'] }}</p>
                    @error('fullName')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Jenis Kelamin --}}
                <div>
                    <label for="mf-gender" class="mb-1 block text-xs font-semibold text-ink">
                        {{ $t['label_gender'] }} <span class="text-rose-500">*</span>
                    </label>
                    <select id="mf-gender" wire:model="gender"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-sm text-ink focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink">
                        <option value="">{{ $t['gender_placeholder'] }}</option>
                        <option value="male">{{ $t['gender_male'] }}</option>
                        <option value="female">{{ $t['gender_female'] }}</option>
                    </select>
                    @error('gender')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Tanggal Lahir --}}
                <div>
                    <label for="mf-birthDate" class="mb-1 block text-xs font-semibold text-ink">
                        {{ $t['label_birth_date'] }} <span class="text-rose-500">*</span>
                    </label>
                    <input id="mf-birthDate" type="date" wire:model="birthDate"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-sm text-ink focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink" />
                    @error('birthDate')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Hubungan --}}
                <div>
                    <label for="mf-relationship" class="mb-1 block text-xs font-semibold text-ink">
                        {{ $t['label_relationship'] }} <span class="text-rose-500">*</span>
                    </label>
                    <select id="mf-relationship" wire:model="relationship"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-sm text-ink focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink">
                        <option value="">{{ $t['relationship_placeholder'] }}</option>
                        @foreach ($relationships as $rel)
                            <option value="{{ $rel }}">{{ $t['rel_' . $rel] }}</option>
                        @endforeach
                    </select>
                    @error('relationship')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Kewarganegaraan --}}
                <div>
                    <label for="mf-nationality" class="mb-1 block text-xs font-semibold text-ink">
                        {{ $t['label_nationality'] }}
                    </label>
                    <input id="mf-nationality" type="text" wire:model="nationality"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-sm text-ink focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink" />
                    @error('nationality')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- No HP --}}
                <div class="sm:col-span-2">
                    <label for="mf-phone" class="mb-1 block text-xs font-semibold text-ink">
                        {{ $t['label_phone'] }}
                    </label>
                    <input id="mf-phone" type="tel" inputmode="tel" wire:model="phone" placeholder="0812xxxxxxxx"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink" />
                    <p class="mt-1 text-[11px] text-ink-muted">{{ $t['help_phone'] }}</p>
                    @error('phone')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- NIK --}}
                <div class="sm:col-span-2">
                    <label for="mf-nik" class="mb-1 block text-xs font-semibold text-ink">
                        {{ $t['label_nik'] }}
                    </label>
                    <input id="mf-nik" type="text" inputmode="numeric" wire:model="nik" autocomplete="off"
                        placeholder="{{ $editingHasNik ? '••••••••••••' : '16 digit NIK' }}"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-sm tracking-wider text-ink placeholder:tracking-normal placeholder:text-ink-soft focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink" />
                    <p class="mt-1 text-[11px] text-ink-muted">
                        {{ $editingHasNik ? $t['help_nik_saved'] : $t['help_nik_new'] }}
                    </p>
                    @error('nik')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Nomor Paspor --}}
                <div>
                    <label for="mf-passport" class="mb-1 block text-xs font-semibold text-ink">
                        {{ $t['label_passport'] }}
                    </label>
                    <input id="mf-passport" type="text" wire:model="passportNumber" autocomplete="off"
                        autocapitalize="characters" placeholder="{{ $editingHasPassport ? '••••••••' : 'C1234567' }}"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-sm uppercase tracking-wider text-ink placeholder:normal-case placeholder:tracking-normal placeholder:text-ink-soft focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink" />
                    <p class="mt-1 text-[11px] text-ink-muted">
                        {{ $editingHasPassport ? $t['help_passport_saved'] : $t['help_passport_new'] }}
                    </p>
                    @error('passportNumber')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Masa Berlaku Paspor --}}
                <div>
                    <label for="mf-passportExpiry" class="mb-1 block text-xs font-semibold text-ink">
                        {{ $t['label_passport_expiry'] }}
                    </label>
                    <input id="mf-passportExpiry" type="date" wire:model="passportExpiryDate"
                        class="w-full rounded-xl border border-hairline bg-canvas px-3.5 py-2.5 text-sm text-ink focus:border-ink focus:outline-none focus:ring-1 focus:ring-ink" />
                    <p class="mt-1 text-[11px] text-ink-muted">{{ $t['help_passport_expiry'] }}</p>
                    @error('passportExpiryDate')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-hairline pt-4">
                <button type="submit" wire:loading.attr="disabled" wire:target="savePilgrim"
                    class="inline-flex items-center justify-center rounded-xl bg-ink px-5 py-2.5 text-xs font-medium text-canvas transition-opacity duration-200 hover:opacity-90 disabled:opacity-50 sm:text-sm">
                    <span wire:loading.remove wire:target="savePilgrim">{{ $t['save_btn'] }}</span>
                    <span wire:loading wire:target="savePilgrim">{{ $t['saving_btn'] }}</span>
                </button>
                <button type="button" wire:click="cancelForm"
                    class="rounded-xl border border-hairline bg-canvas px-4 py-2.5 text-xs font-medium text-ink transition-colors duration-200 hover:border-ink/40 sm:text-sm">
                    {{ $t['cancel_btn'] }}
                </button>
            </div>
        </form>
    @endif

    {{-- Grid Kartu per Jamaah --}}
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        @foreach ($summary['items'] as $item)
            @php
                $pilgrim = $item['pilgrim'];
                [$badgeClasses, $dotClass] = match ($item['status']) {
                    'complete' => ['border-emerald-500/35 bg-emerald-500/10 text-ink', 'bg-emerald-500'],
                    'passport_expiring' => ['border-amber-500/40 bg-amber-500/10 text-ink', 'bg-amber-500'],
                    'passport_pending' => ['border-hairline bg-canvas text-ink-muted', 'bg-ink-soft'],
                    default => ['border-rose-500/40 bg-rose-500/10 text-ink', 'bg-rose-500'],
                };
            @endphp

            <article wire:key="pilgrim-card-{{ $pilgrim->id }}"
                class="flex flex-col justify-between rounded-2xl border border-hairline bg-surface p-5">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">
                                {{ str_replace(':number', $item['slot'], $t['slot_label']) }}
                            </p>
                            <h4 class="mt-0.5 truncate text-sm font-semibold text-ink sm:text-base">
                                {{ $pilgrim->full_name }}
                            </h4>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                @if ($pilgrim->relationship)
                                    {{ $t['rel_' . $pilgrim->relationship] ?? ucfirst($pilgrim->relationship) }}
                                @endif
                                @if ($pilgrim->gender)
                                    · {{ $pilgrim->gender === 'male' ? $t['gender_male'] : $t['gender_female'] }}
                                @endif
                            </p>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-medium {{ $badgeClasses }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
                            {{ $t['status_' . $item['status']] }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-2 gap-x-4 gap-y-2.5 border-t border-hairline pt-3 text-xs">
                        <div>
                            <dt class="text-ink-soft">{{ $t['field_birth'] }}</dt>
                            <dd class="mt-0.5 font-medium text-ink">
                                {{ $pilgrim->birth_date ? $pilgrim->birth_date->translatedFormat('d M Y') : $t['not_filled'] }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-soft">{{ $t['field_nik'] }}</dt>
                            <dd class="mt-0.5 font-medium text-ink">
                                {{ $item['nik_masked'] ?? $t['not_filled'] }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-soft">{{ $t['field_passport'] }}</dt>
                            <dd class="mt-0.5 font-medium text-ink">
                                {{ $item['passport_masked'] ?? $t['not_filled'] }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-ink-soft">{{ $t['field_expiry'] }}</dt>
                            <dd class="mt-0.5 font-medium text-ink">
                                {{ $pilgrim->passport_expiry_date ? $pilgrim->passport_expiry_date->translatedFormat('d M Y') : $t['not_filled'] }}
                            </dd>
                        </div>
                    </dl>

                    @if ($item['passport_issue'] === 'expired')
                        <p
                            class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-[11px] leading-relaxed text-ink">
                            {{ $t['passport_expired_warn'] }}
                        </p>
                    @elseif ($item['passport_issue'] === 'expiring_soon')
                        <p
                            class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-[11px] leading-relaxed text-ink">
                            {{ $t['passport_expiring_warn'] }}
                        </p>
                    @elseif ($item['status'] === 'passport_pending')
                        <p
                            class="rounded-xl border border-hairline bg-canvas px-3 py-2 text-[11px] leading-relaxed text-ink-muted">
                            {{ $t['passport_pending_note'] }}
                        </p>
                    @endif

                    <div class="text-[11px] text-ink-muted">
                        <span class="font-medium text-ink">{{ $t['field_docs'] }}:</span>
                        @if ($pilgrim->documents->isNotEmpty())
                            {{ $pilgrim->documents->pluck('document_type')->map(fn($d) => strtoupper((string) $d))->join(', ') }}
                        @else
                            {{ $t['docs_none'] }}
                        @endif
                    </div>
                </div>

                @if ($canEdit)
                    <div class="mt-4 border-t border-hairline pt-3">
                        @if ($confirmDeleteId === $pilgrim->id)
                            <div class="space-y-2 rounded-xl border border-rose-500/40 bg-rose-500/10 p-3">
                                <p class="text-xs font-semibold text-ink">{{ $t['confirm_delete_title'] }}</p>
                                <p class="text-[11px] leading-relaxed text-ink-muted">{{ $t['confirm_delete_note'] }}</p>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <button type="button" wire:click="deletePilgrim"
                                        class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-rose-700">
                                        {{ $t['confirm_delete_yes'] }}
                                    </button>
                                    <button type="button" wire:click="cancelDelete"
                                        class="rounded-lg border border-hairline bg-surface px-3 py-1.5 text-xs font-medium text-ink transition-colors hover:border-ink/40">
                                        {{ $t['cancel_btn'] }}
                                    </button>
                                </div>
                            </div>
                        @else
                            <div class="flex items-center gap-3">
                                <button type="button" wire:click="startEdit({{ $pilgrim->id }})"
                                    class="rounded-lg border border-hairline bg-canvas px-3 py-1.5 text-xs font-medium text-ink transition-colors duration-200 hover:border-ink/40">
                                    {{ $t['edit_btn'] }}
                                </button>
                                <button type="button" wire:click="requestDelete({{ $pilgrim->id }})"
                                    class="text-xs font-medium text-ink-soft transition-colors duration-200 hover:text-rose-500">
                                    {{ $t['delete_btn'] }}
                                </button>
                            </div>
                        @endif
                    </div>
                @endif
            </article>
        @endforeach

        {{-- Slot Kosong Sesuai Jumlah Pax --}}
        @for ($i = 0; $i < $summary['empty_slots']; $i++)
            <div wire:key="empty-slot-{{ $i }}"
                class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-dashed border-hairline bg-surface/60 p-5 transition-colors duration-200 hover:border-ink-soft">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">
                        {{ str_replace(':number', $summary['saved_count'] + $i + 1, $t['slot_label']) }}
                    </p>
                    <h4 class="mt-1 text-sm font-semibold text-ink">{{ $t['empty_title'] }}</h4>
                    <p class="mt-1 text-xs leading-relaxed text-ink-muted">{{ $t['empty_desc'] }}</p>
                </div>

                @if ($canEdit)
                    <button type="button" wire:click="startCreate"
                        class="rounded-xl border border-hairline bg-canvas px-3.5 py-2 text-xs font-medium text-ink transition-colors duration-200 hover:bg-ink hover:text-canvas">
                        + {{ $t['fill_btn'] }}
                    </button>
                @endif
            </div>
        @endfor
    </div>
</section>