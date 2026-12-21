<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public function render()
    {
        $user = Auth::user()->load('role');

        return $this->view(['user' => $user])
            ->layout('layouts.app')
            ->title(__('auth.portal_eyebrow') . ' — ' . __('ui.brand_wordmark'));
    }
};
?>

<section class="min-h-[85svh] px-5 pt-28 pb-20 sm:px-8">
    <div class="mx-auto max-w-[960px] space-y-8 text-start">
        <div class="flex flex-col justify-between gap-4 border-b border-hairline pb-8 sm:flex-row sm:items-end">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                    {{ __('auth.portal_eyebrow') }}
                </p>
                <h1
                    class="font-display mt-2 text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                    {{ __('auth.portal_title', ['name' => $user->name]) }}
                </h1>
                <p class="mt-2 text-sm text-ink-muted">{{ __('auth.portal_subtitle') }}</p>
            </div>

            <form method="POST" action="{{ route('logout', ['locale' => app()->getLocale()]) }}">
                @csrf
                <x-ui.button type="submit" variant="outline" size="sm">
                    {{ __('auth.logout') }}
                </x-ui.button>
            </form>
        </div>

        <x-ui.card>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">
                        {{ __('auth.email_label') }}</p>
                    <p dir="ltr" class="mt-1 font-mono text-sm text-ink">{{ $user->email }}</p>
                </div>
                <x-ui.badge variant="ink">{{ $user->role?->name }}</x-ui.badge>
            </div>
        </x-ui.card>

        <x-ui.callout>
            {{ __('auth.portal_notice') }}
        </x-ui.callout>
    </div>
</section>