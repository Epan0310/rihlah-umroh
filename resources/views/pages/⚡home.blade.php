<?php

use Livewire\Component;

new class extends Component {
    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title(__('ui.brand_dummy'));
    }
};
?>

<div id="preview" class="space-y-6">
    <section class="space-y-4 text-start">
        <x-ui.badge variant="success">{{ __('ui.preview.badge') }}</x-ui.badge>

        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
            {{ __('ui.preview.title') }}
        </h1>

        <p class="max-w-2xl text-base leading-relaxed text-slate-600 dark:text-slate-300">
            {{ __('ui.preview.subtitle') }}
        </p>

        <div class="flex flex-wrap gap-3 pt-2">
            <flux:button variant="primary" href="#preview">
                {{ __('ui.preview.cta_primary') }}
            </flux:button>
            <flux:button variant="outline" href="#preview">
                {{ __('ui.preview.cta_secondary') }}
            </flux:button>
        </div>
    </section>

    <x-ui.callout variant="warning" :title="__('ui.preview.callout_title')">
        {{ __('ui.preview.callout_body') }}
    </x-ui.callout>

    <div class="grid gap-4 md:grid-cols-2">
        <x-ui.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">
                {{ __('ui.preview.arabic_sample_label') }}
            </p>
            <p dir="rtl" lang="ar" class="font-arabic-script mt-3 text-end text-2xl sm:text-3xl">
                بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ
            </p>
            <p class="mt-3 text-xs text-slate-600 dark:text-slate-400">
                {{ __('ui.preview.arabic_sample_note') }}
            </p>
        </x-ui.card>

        <x-ui.card>
            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-400">
                {{ __('ui.preview.ltr_sample_label') }}
            </p>
            <div class="mt-3 space-y-2 text-sm">
                <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                    <span class="text-slate-600 dark:text-slate-400">REF / BK</span>
                    <span dir="ltr" class="inline-block font-mono font-semibold">REF-2026-0001 / BK-0042</span>
                </div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                    <span class="text-slate-600 dark:text-slate-400">Harga (Dummy)</span>
                    <span dir="ltr" class="inline-block font-semibold">Rp 32.500.000</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-slate-600 dark:text-slate-400">WhatsApp</span>
                    <span dir="ltr" class="inline-block font-mono">+62 800-0000-0000</span>
                </div>
            </div>
        </x-ui.card>
    </div>
</div>