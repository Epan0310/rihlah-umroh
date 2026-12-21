<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public function render()
    {
        $user = Auth::user()->load('role.permissions');

        return $this->view(['user' => $user])
            ->layout('layouts.app')
            ->title(__('auth.dashboard_eyebrow') . ' — ' . __('ui.brand_wordmark'));
    }
};
?>

<section class="min-h-[85svh] px-5 pt-28 pb-20 sm:px-8">
    <div class="mx-auto max-w-[1160px] space-y-8 text-start">
        <div class="flex flex-col justify-between gap-4 border-b border-hairline pb-8 sm:flex-row sm:items-end">
            <div>
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                    {{ __('auth.dashboard_eyebrow') }}
                </p>
                <h1
                    class="font-display mt-2 text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                    {{ __('auth.dashboard_title', ['name' => $user->name]) }}
                </h1>
                <p class="mt-2 text-sm text-ink-muted">{{ __('auth.dashboard_subtitle') }}</p>
            </div>

            <form method="POST" action="{{ route('logout', ['locale' => app()->getLocale()]) }}">
                @csrf
                <x-ui.button type="submit" variant="outline" size="sm">
                    {{ __('auth.logout') }}
                </x-ui.button>
            </form>
        </div>

        <div class="grid gap-5 md:grid-cols-3">
            <x-ui.card>
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">
                    {{ __('auth.role_label') }}</p>
                <p class="font-display mt-2 text-2xl text-ink rtl:font-sans rtl:text-lg rtl:font-semibold">
                    {{ $user->role?->name }}</p>
                <p dir="ltr" class="mt-1 inline-block font-mono text-xs text-warm">{{ $user->role?->slug }}</p>
            </x-ui.card>

            <x-ui.card>
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">
                    {{ __('auth.email_label') }}</p>
                <p dir="ltr" class="mt-2 truncate font-mono text-sm text-ink">{{ $user->email }}</p>
            </x-ui.card>

            <x-ui.card>
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-ink-soft">
                    {{ __('auth.last_login_label') }}</p>
                <p dir="ltr" class="mt-2 font-mono text-sm text-ink">
                    {{ $user->last_login_at?->format('d M Y, H:i') ?? '—' }}
                </p>
            </x-ui.card>
        </div>

        <x-ui.card>
            <h2 class="text-xs font-semibold uppercase tracking-[0.16em] text-ink">{{ __('auth.permissions_title') }}
            </h2>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ($user->role?->permissions ?? [] as $permission)
                    <x-ui.badge variant="muted">{{ $permission->slug }}</x-ui.badge>
                @endforeach
            </div>
        </x-ui.card>

        <x-ui.callout>
            {{ __('auth.m1b_notice') }}
        </x-ui.callout>
    </div>
</section>