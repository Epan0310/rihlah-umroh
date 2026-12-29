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
        $copy = match (app()->getLocale()) {
            'en' => ['forgot' => 'Forgot password?', 'show' => 'Show password', 'hide' => 'Hide password'],
            'ar' => ['forgot' => 'نسيت كلمة المرور؟', 'show' => 'إظهار كلمة المرور', 'hide' => 'إخفاء كلمة المرور'],
            default => ['forgot' => 'Lupa kata sandi?', 'show' => 'Lihat kata sandi', 'hide' => 'Sembunyikan kata sandi'],
        };

        return $this->view(['copy' => $copy])
            ->layout('layouts.auth')
            ->title(__('auth.login_title') . ' — ' . __('ui.brand_wordmark'));
    }
};
?>

<div class="rihlah-auth-stagger text-start">
    <p class="inline-flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.22em] text-[#e6cc93] rtl:tracking-normal">
        <span class="h-px w-6 bg-[#e6cc93]/65"></span>
        {{ __('auth.eyebrow') }}
    </p>

    <h1 class="font-display mt-3.5 text-[2.35rem] leading-[1.08] font-semibold tracking-[-0.025em] text-white sm:text-[2.65rem] rtl:font-sans rtl:text-3xl rtl:leading-snug">
        {{ __('auth.login_title') }}
    </h1>

    <p class="mt-2.5 text-sm leading-relaxed text-[#b9cdc4]">
        {{ __('auth.login_subtitle') }}
    </p>

    @if (session('status'))
        <div role="status"
            class="mt-6 flex items-start gap-3 rounded-2xl border border-emerald-400/35 bg-emerald-400/10 px-4 py-3 text-xs leading-relaxed text-[#e6f5ee] backdrop-blur-md">
            <svg class="mt-0.5 size-4 shrink-0 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <form wire:submit="login" x-data="{ showPw: false }" class="mt-8 space-y-5" novalidate>
        {{-- Email --}}
        <div class="rihlah-auth-field">
            <label for="email" class="mb-2 block text-xs font-medium tracking-wide text-[#dce8e2]">
                {{ __('auth.email') }}
            </label>
            <div class="relative">
                <span class="rihlah-auth-icon pointer-events-none absolute inset-y-0 start-4 flex items-center">
                    <svg class="size-[1.1rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5v10.5H3.75V6.75zm0 0l8.25 6.25 8.25-6.25" />
                    </svg>
                </span>
                <input id="email" type="email" dir="ltr" wire:model="email" autocomplete="email" required
                    placeholder="nama@domain.com"
                    class="rihlah-auth-input ps-11 pe-4">
            </div>
            @error('email')
                <p class="rihlah-auth-error mt-2 text-xs text-rose-300">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div class="rihlah-auth-field">
            <div class="mb-2 flex items-center justify-between gap-2">
                <label for="password" class="text-xs font-medium tracking-wide text-[#dce8e2]">
                    {{ __('auth.password') }}
                </label>
                <a wire:navigate.hover href="{{ route('password.request', ['locale' => app()->getLocale()]) }}"
                    class="text-[11px] font-medium text-[#e6cc93]/85 underline-offset-4 transition-colors hover:text-[#f5e4bc] hover:underline">
                    {{ $copy['forgot'] }}
                </a>
            </div>
            <div class="relative">
                <span class="rihlah-auth-icon pointer-events-none absolute inset-y-0 start-4 flex items-center">
                    <svg class="size-[1.1rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <rect x="4.5" y="10.5" width="15" height="10" rx="2.5" />
                        <path stroke-linecap="round" d="M8 10.5V7.5a4 4 0 018 0v3" />
                    </svg>
                </span>
                <input id="password" :type="showPw ? 'text' : 'password'" dir="ltr" wire:model="password"
                    autocomplete="current-password" required placeholder="••••••••"
                    class="rihlah-auth-input ps-11 pe-12">
                <button type="button" @click="showPw = !showPw"
                    :aria-label="showPw ? '{{ $copy['hide'] }}' : '{{ $copy['show'] }}'"
                    class="absolute inset-y-0 end-3 flex items-center px-1.5 text-[#a9c2b8] transition-colors hover:text-[#f0daaa]">
                    <svg x-show="!showPw" class="size-[1.1rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z" />
                        <circle cx="12" cy="12" r="2.75" />
                    </svg>
                    <svg x-show="showPw" x-cloak class="size-[1.1rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58A2.75 2.75 0 0013.42 13.42M9.88 5.25A9.77 9.77 0 0112 5.25c6 0 9.75 6.75 9.75 6.75a16.8 16.8 0 01-2.55 3.4M6.61 6.61A16.7 16.7 0 002.25 12s3.75 6.75 9.75 6.75a9.9 9.9 0 003.41-.6" />
                    </svg>
                </button>
            </div>
            @error('password')
                <p class="rihlah-auth-error mt-2 text-xs text-rose-300">{{ $message }}</p>
            @enderror
        </div>

        {{-- Remember Me --}}
        <label class="flex cursor-pointer items-center gap-3 pt-0.5 text-xs text-[#b9cdc4] select-none transition-colors hover:text-white">
            <input type="checkbox" wire:model="remember" class="rihlah-auth-checkbox">
            <span>{{ __('auth.remember') }}</span>
        </label>

        {{-- Submit Button --}}
        <div class="pt-1.5">
            <button type="submit" wire:loading.attr="disabled" class="rihlah-auth-btn group">
                <span wire:loading.remove wire:target="login" class="inline-flex items-center gap-2.5">
                    <span>{{ __('auth.login_cta') }}</span>
                    <svg class="size-4 transition-transform duration-300 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                    </svg>
                </span>
                <span wire:loading wire:target="login" class="inline-flex items-center gap-2.5">
                    <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                    </svg>
                    <span>{{ __('auth.loading') }}</span>
                </span>
            </button>
        </div>
    </form>

    <div class="mt-8 flex items-start gap-3 border-t border-white/10 pt-5 text-xs leading-relaxed text-[#95aea4]">
        <svg class="mt-0.5 size-4 shrink-0 text-[#e6cc93]/75" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V7l7-4z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12l1.8 1.8 3.7-3.8" />
        </svg>
        <p>{{ __('auth.invite_only_note') }}</p>
    </div>
</div>