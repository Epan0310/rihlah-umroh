<?php

use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component {
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    public function mount(): void
    {
        if (Auth::check()) {
            $user = Auth::user()->load('role');

            if (!$user->is_active || !$user->role || !$user->role->is_active) {
                Auth::logout();
                request()->session()->invalidate();
                request()->session()->regenerateToken();

                return;
            }

            $this->redirectRoute(
                $user->role->slug === 'jamaah' ? 'portal' : 'dashboard',
                ['locale' => app()->getLocale()]
            );
        }
    }

    public function login(AuditLogService $audit): void
    {
        $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $normalizedEmail = Str::lower(trim($this->email));
        $throttleKey = Str::transliterate($normalizedEmail . '|' . request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', __('auth.throttled', ['seconds' => $seconds]));

            return;
        }

        if (!Auth::attempt(['email' => $normalizedEmail, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey, 60);
            $audit->log('auth.login_failed', null, null, ['email' => $normalizedEmail]);
            $this->addError('email', __('auth.failed'));

            return;
        }

        $user = Auth::user()->load('role');

        if (!$user->is_active || !$user->role || !$user->role->is_active) {
            $audit->log('auth.login_blocked_inactive', $user, null, ['email' => $normalizedEmail], $user);
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
            $this->addError('email', __('auth.inactive'));

            return;
        }

        RateLimiter::clear($throttleKey);
        request()->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->save();

        $audit->log('auth.login', $user, null, ['role' => $user->role->slug], $user);

        $targetRoute = $user->role->slug === 'jamaah' ? 'portal' : 'dashboard';
        $this->redirectRoute($targetRoute, ['locale' => app()->getLocale()]);
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title(__('auth.login_title') . ' — ' . __('ui.brand_wordmark'));
    }
};
?>

<section class="rihlah-auth relative flex min-h-[100svh] items-center justify-center px-5 pt-28 pb-20 sm:px-8">
    <div class="w-full max-w-[440px]">
        <div class="mb-8 text-center">
            <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                {{ __('auth.eyebrow') }}
            </p>
            <h1
                class="font-display mt-3 text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                {{ __('auth.login_title') }}
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                {{ __('auth.login_subtitle') }}
            </p>
        </div>

        <x-ui.card padding="p-6 sm:p-8" class="shadow-[0_24px_60px_-28px_rgba(16,25,37,0.18)]">
            <form wire:submit="login" class="space-y-5 text-start" novalidate>
                <div>
                    <label for="email" class="mb-1.5 block text-xs font-medium text-ink">
                        {{ __('auth.email') }}
                    </label>
                    <input id="email" type="email" dir="ltr" wire:model="email" autocomplete="email" required
                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-soft transition-colors focus:border-primary focus:outline-none"
                        placeholder="nama@domain.com">
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs font-medium text-ink">
                        {{ __('auth.password') }}
                    </label>
                    <input id="password" type="password" dir="ltr" wire:model="password" autocomplete="current-password"
                        required
                        class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink transition-colors focus:border-primary focus:outline-none">
                    @error('password')
                        <p class="mt-1.5 text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2.5 text-xs text-ink-muted">
                    <input type="checkbox" wire:model="remember"
                        class="size-4 rounded border-hairline-strong bg-canvas accent-[#101925] dark:accent-[#efeae2]">
                    <span>{{ __('auth.remember') }}</span>
                </label>

                <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="login">{{ __('auth.login_cta') }}</span>
                    <span wire:loading wire:target="login">{{ __('auth.loading') }}</span>
                </x-ui.button>
            </form>

            <x-ui.callout class="mt-6">
                {{ __('auth.invite_only_note') }}
            </x-ui.callout>
        </x-ui.card>

        <div class="mt-6 text-center">
            <a href="{{ route('home', ['locale' => app()->getLocale()]) }}"
                class="text-xs font-medium text-ink-muted transition-colors hover:text-ink">
                <span class="rtl:hidden">← </span>{{ __('auth.back_home') }}<span class="hidden rtl:inline"> →</span>
            </a>
        </div>
    </div>
</section>