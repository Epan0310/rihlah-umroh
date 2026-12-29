<?php

use App\Models\Booking;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component {
    #[Locked]
    public string $tokenHash = '';

    #[Locked]
    public bool $isValid = false;

    #[Locked]
    public string $inviteEmail = '';

    #[Locked]
    public string $inviteRoleName = '';

    public string $name = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        $rawToken = (string) request()->route('token', '');
        if ($rawToken === '') {
            return;
        }

        $this->tokenHash = hash('sha256', $rawToken);
        $invitation = UserInvitation::with('role')
            ->where('token_hash', $this->tokenHash)
            ->first();

        if (!$invitation || !$invitation->isValid() || !$invitation->role || !$invitation->role->is_active) {
            return;
        }

        $this->isValid = true;
        $this->inviteEmail = $invitation->email;
        $this->inviteRoleName = $invitation->role->name;
        $this->name = $invitation->name;
    }

    public function accept(AuditLogService $audit): void
    {
        $throttleKey = 'invite-accept:' . request()->ip() . ':' . substr($this->tokenHash, 0, 12);
        if (RateLimiter::tooManyAttempts($throttleKey, 8)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('name', "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.");

            return;
        }

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        RateLimiter::hit($throttleKey, 60);

        $createdUser = DB::transaction(function () use ($audit) {
            $invitation = UserInvitation::with('role')
                ->where('token_hash', $this->tokenHash)
                ->lockForUpdate()
                ->first();

            if (!$invitation || !$invitation->isValid() || !$invitation->role || !$invitation->role->is_active) {
                $this->isValid = false;

                return null;
            }

            $email = Str::lower(trim($invitation->email));
            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                $this->addError('name', __('auth.invite_email_taken'));

                return null;
            }

            $user = User::create([
                'role_id' => $invitation->role_id,
                'name' => trim($this->name),
                'email' => $email,
                'preferred_locale' => app()->getLocale(),
                'is_active' => true,
                'email_verified_at' => now(),
                'password' => $this->password,
                'last_login_at' => now(),
                'last_login_ip' => request()->ip(),
            ]);

            $invitation->forceFill(['accepted_at' => now()])->save();

            // Hanya hubungkan booking aktif yang sudah terverifikasi pembayarannya
            $linkedBookingIds = [];
            if ($invitation->role->slug === 'jamaah') {
                $linkedBookingIds = Booking::whereNull('user_id')
                    ->whereIn('status', ['partially_paid', 'paid', 'confirmed'])
                    ->whereHas('lead', fn($q) => $q->whereRaw('LOWER(email) = ?', [$email]))
                    ->pluck('id')
                    ->all();

                if (!empty($linkedBookingIds)) {
                    Booking::whereIn('id', $linkedBookingIds)->update(['user_id' => $user->id]);
                }
            }

            $audit->log(
                'invitation.accepted',
                $user,
                null,
                [
                    'invitation_id' => $invitation->id,
                    'role' => $invitation->role->slug,
                    'linked_booking_ids' => $linkedBookingIds,
                ],
                $user
            );

            return $user->load('role');
        });

        if (!$createdUser) {
            return;
        }

        RateLimiter::clear($throttleKey);
        Auth::login($createdUser);
        request()->session()->regenerate();

        $targetRoute = $createdUser->role?->slug === 'jamaah' ? 'portal' : 'dashboard';
        $this->redirectRoute($targetRoute, ['locale' => app()->getLocale()]);
    }

    public function render()
    {
        $title = $this->isValid
            ? __('auth.invite_title')
            : __('auth.invite_invalid_title');

        return $this->view()
            ->layout('layouts.app')
            ->title($title . ' — ' . __('ui.brand_wordmark'));
    }
};
?>

<section class="rihlah-auth relative flex min-h-[100svh] items-center justify-center px-5 pt-28 pb-20 sm:px-8">
    <div class="w-full max-w-[460px]">
        @if (!$isValid)
            <x-ui.card padding="p-8" class="text-center">
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                    {{ __('auth.invite_eyebrow') }}
                </p>
                <h1
                    class="font-display mt-3 text-3xl font-normal text-ink sm:text-4xl rtl:font-sans rtl:text-2xl rtl:font-semibold">
                    {{ __('auth.invite_invalid_title') }}
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                    {{ __('auth.invite_invalid_body') }}
                </p>
                <div class="mt-7 flex flex-wrap justify-center gap-3">
                    <x-ui.button href="{{ route('login', ['locale' => app()->getLocale()]) }}">
                        {{ __('auth.login_cta') }}
                    </x-ui.button>
                    <x-ui.button href="{{ route('home', ['locale' => app()->getLocale()]) }}" variant="outline">
                        {{ __('auth.back_home') }}
                    </x-ui.button>
                </div>
            </x-ui.card>
        @else
            <div class="mb-8 text-center">
                <p class="text-[11px] font-medium uppercase tracking-[0.2em] text-warm rtl:tracking-normal">
                    {{ __('auth.invite_eyebrow') }}
                </p>
                <h1
                    class="font-display mt-3 text-4xl font-normal tracking-[-0.02em] text-ink sm:text-5xl rtl:font-sans rtl:text-3xl rtl:font-semibold">
                    {{ __('auth.invite_title') }}
                </h1>
                <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                    {{ __('auth.invite_subtitle') }}
                </p>
            </div>

            <x-ui.card padding="p-6 sm:p-8" class="shadow-[0_24px_60px_-28px_rgba(16,25,37,0.18)]">
                <div
                    class="mb-6 flex items-center justify-between gap-3 rounded-lg border border-hairline bg-surface-alt/60 px-4 py-3 text-start text-xs">
                    <div class="min-w-0">
                        <p class="text-ink-soft">{{ __('auth.email') }}</p>
                        <p dir="ltr" class="truncate font-mono text-ink">{{ $inviteEmail }}</p>
                    </div>
                    <x-ui.badge variant="ink">{{ $inviteRoleName }}</x-ui.badge>
                </div>

                <form wire:submit="accept" class="space-y-5 text-start" novalidate>
                    <div>
                        <label for="name" class="mb-1.5 block text-xs font-medium text-ink">
                            {{ __('auth.name') }}
                        </label>
                        <input id="name" type="text" wire:model="name" required
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink transition-colors focus:border-primary focus:outline-none">
                        @error('name')
                            <p class="mt-1.5 text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-medium text-ink">
                            {{ __('auth.password_new') }}
                        </label>
                        <input id="password" type="password" dir="ltr" wire:model="password" autocomplete="new-password"
                            required
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink transition-colors focus:border-primary focus:outline-none">
                        <p class="mt-1 text-[11px] text-ink-soft">{{ __('auth.password_hint') }}</p>
                        @error('password')
                            <p class="mt-1 text-xs text-red-700 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-ink">
                            {{ __('auth.password_confirm') }}
                        </label>
                        <input id="password_confirmation" type="password" dir="ltr" wire:model="password_confirmation"
                            autocomplete="new-password" required
                            class="w-full rounded-lg border border-hairline-strong bg-canvas px-3.5 py-2.5 text-sm text-ink transition-colors focus:border-primary focus:outline-none">
                    </div>

                    <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="accept">{{ __('auth.invite_cta') }}</span>
                        <span wire:loading wire:target="accept">{{ __('auth.loading') }}</span>
                    </x-ui.button>
                </form>
            </x-ui.card>
        @endif
    </div>
</section>