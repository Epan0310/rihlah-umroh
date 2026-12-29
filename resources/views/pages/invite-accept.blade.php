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

        $rules = match (app()->getLocale()) {
            'en' => ['len' => '8+ chars', 'letter' => 'Letter', 'num' => 'Number', 'match' => 'Matches', 'show' => 'Show', 'hide' => 'Hide'],
            'ar' => ['len' => '8 أحرف+', 'letter' => 'حرف', 'num' => 'رقم', 'match' => 'متطابقة', 'show' => 'إظهار', 'hide' => 'إخفاء'],
            default => ['len' => '8+ karakter', 'letter' => 'Huruf', 'num' => 'Angka', 'match' => 'Cocok', 'show' => 'Lihat', 'hide' => 'Sembunyikan'],
        };

        return $this->view(['rules' => $rules])
            ->layout('layouts.auth')
            ->title($title . ' — ' . __('ui.brand_wordmark'));
    }
};
?>

<div class="rihlah-auth-stagger text-start">
    @if (!$isValid)
        <div class="space-y-6 py-2">
            <div class="rihlah-auth-pulse grid size-14 place-items-center rounded-full border border-amber-300/45 bg-amber-400/12 text-amber-200">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A2 2 0 004.5 20h15a2 2 0 001.71-3.14l-7.5-13a2 2 0 00-3.42 0z" />
                </svg>
            </div>

            <div class="space-y-2">
                <p class="text-[11px] font-medium uppercase tracking-[0.22em] text-[#e6cc93] rtl:tracking-normal">
                    {{ __('auth.invite_eyebrow') }}
                </p>
                <h1 class="font-display text-3xl leading-tight font-semibold text-white sm:text-4xl rtl:font-sans rtl:text-2xl">
                    {{ __('auth.invite_invalid_title') }}
                </h1>
                <p class="text-sm leading-relaxed text-[#b9cdc4]">
                    {{ __('auth.invite_invalid_body') }}
                </p>
            </div>

            <div class="flex flex-col gap-3 pt-2">
                <a wire:navigate.hover href="{{ route('login', ['locale' => app()->getLocale()]) }}" class="rihlah-auth-btn">
                    {{ __('auth.login_cta') }}
                </a>
                <a wire:navigate.hover href="{{ route('home', ['locale' => app()->getLocale()]) }}" class="rihlah-auth-btn-ghost">
                    {{ __('auth.back_home') }}
                </a>
            </div>
        </div>
    @else
        <p class="inline-flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.22em] text-[#e6cc93] rtl:tracking-normal">
            <span class="h-px w-6 bg-[#e6cc93]/65"></span>
            {{ __('auth.invite_eyebrow') }}
        </p>

        <h1 class="font-display mt-3 text-[2.1rem] leading-[1.08] font-semibold tracking-[-0.025em] text-white sm:text-[2.35rem] rtl:font-sans rtl:text-3xl rtl:leading-snug">
            {{ __('auth.invite_title') }}
        </h1>

        <p class="mt-2 text-sm leading-relaxed text-[#b9cdc4]">
            {{ __('auth.invite_subtitle') }}
        </p>

        <div class="mt-5 flex items-center justify-between gap-3 rounded-2xl border border-[#e6cc93]/22 bg-white/[0.04] px-4 py-2.5 text-xs backdrop-blur-md">
            <span dir="ltr" class="truncate font-mono text-[#eef5f1]">{{ $inviteEmail }}</span>
            <span class="shrink-0 rounded-full border border-[#e6cc93]/40 bg-[#e6cc93]/15 px-2.5 py-0.5 text-[11px] font-semibold text-[#f5e4bc]">
                {{ $inviteRoleName }}
            </span>
        </div>

        <form wire:submit="accept" x-data="{ showPw: false, pw: '', pwc: '' }" class="mt-6 space-y-4" novalidate>
            <div class="rihlah-auth-field">
                <label for="name" class="mb-1.5 block text-xs font-medium tracking-wide text-[#dce8e2]">
                    {{ __('auth.name') }}
                </label>
                <div class="relative">
                    <span class="rihlah-auth-icon pointer-events-none absolute inset-y-0 start-4 flex items-center">
                        <svg class="size-[1.05rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <circle cx="12" cy="8.25" r="3.5" />
                            <path stroke-linecap="round" d="M5 19.5c1.5-3.25 4-4.75 7-4.75s5.5 1.5 7 4.75" />
                        </svg>
                    </span>
                    <input id="name" type="text" wire:model="name" required class="rihlah-auth-input ps-11 pe-4">
                </div>
                @error('name')
                    <p class="rihlah-auth-error mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div class="rihlah-auth-field">
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <label for="password" class="text-xs font-medium tracking-wide text-[#dce8e2]">
                        {{ __('auth.password_new') }}
                    </label>
                    <button type="button" @click="showPw = !showPw"
                        class="text-[11px] font-medium text-[#e6cc93]/85 transition-colors hover:text-[#f5e4bc]">
                        <span x-show="!showPw">{{ $rules['show'] }}</span>
                        <span x-show="showPw" x-cloak>{{ $rules['hide'] }}</span>
                    </button>
                </div>
                <div class="relative">
                    <span class="rihlah-auth-icon pointer-events-none absolute inset-y-0 start-4 flex items-center">
                        <svg class="size-[1.05rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <rect x="4.5" y="10.5" width="15" height="10" rx="2.5" />
                            <path stroke-linecap="round" d="M8 10.5V7.5a4 4 0 018 0v3" />
                        </svg>
                    </span>
                    <input id="password" :type="showPw ? 'text' : 'password'" dir="ltr" wire:model="password"
                        x-on:input="pw = $event.target.value" autocomplete="new-password" required placeholder="••••••••"
                        class="rihlah-auth-input ps-11 pe-4">
                </div>
                @error('password')
                    <p class="rihlah-auth-error mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div class="rihlah-auth-field">
                <label for="password_confirmation" class="mb-1.5 block text-xs font-medium tracking-wide text-[#dce8e2]">
                    {{ __('auth.password_confirm') }}
                </label>
                <div class="relative">
                    <span class="rihlah-auth-icon pointer-events-none absolute inset-y-0 start-4 flex items-center">
                        <svg class="size-[1.05rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5 2a8 8 0 11-16 0 8 8 0 0116 0z" />
                        </svg>
                    </span>
                    <input id="password_confirmation" :type="showPw ? 'text' : 'password'" dir="ltr"
                        wire:model="password_confirmation" x-on:input="pwc = $event.target.value"
                        autocomplete="new-password" required placeholder="••••••••"
                        class="rihlah-auth-input ps-11 pe-4">
                </div>
            </div>

            <div class="flex flex-wrap gap-1.5 pt-0.5 text-[11px]">
                <span :class="pw.length >= 8 ? 'border-[#e6cc93]/55 bg-[#e6cc93]/14 text-[#f5e4bc]' : 'border-white/12 bg-white/[0.03] text-[#95aea4]'"
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 transition-all duration-300">
                    <span class="size-1.5 rounded-full transition-colors" :class="pw.length >= 8 ? 'bg-[#e6cc93]' : 'bg-white/25'"></span>
                    {{ $rules['len'] }}
                </span>
                <span :class="/[A-Za-z]/.test(pw) ? 'border-[#e6cc93]/55 bg-[#e6cc93]/14 text-[#f5e4bc]' : 'border-white/12 bg-white/[0.03] text-[#95aea4]'"
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 transition-all duration-300">
                    <span class="size-1.5 rounded-full transition-colors" :class="/[A-Za-z]/.test(pw) ? 'bg-[#e6cc93]' : 'bg-white/25'"></span>
                    {{ $rules['letter'] }}
                </span>
                <span :class="/\d/.test(pw) ? 'border-[#e6cc93]/55 bg-[#e6cc93]/14 text-[#f5e4bc]' : 'border-white/12 bg-white/[0.03] text-[#95aea4]'"
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 transition-all duration-300">
                    <span class="size-1.5 rounded-full transition-colors" :class="/\d/.test(pw) ? 'bg-[#e6cc93]' : 'bg-white/25'"></span>
                    {{ $rules['num'] }}
                </span>
                <span :class="(pwc.length > 0 && pw === pwc) ? 'border-emerald-400/55 bg-emerald-400/14 text-emerald-200' : 'border-white/12 bg-white/[0.03] text-[#95aea4]'"
                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 transition-all duration-300">
                    <span class="size-1.5 rounded-full transition-colors" :class="(pwc.length > 0 && pw === pwc) ? 'bg-emerald-300' : 'bg-white/25'"></span>
                    {{ $rules['match'] }}
                </span>
            </div>

            <div class="pt-1.5">
                <button type="submit" wire:loading.attr="disabled" class="rihlah-auth-btn group">
                    <span wire:loading.remove wire:target="accept" class="inline-flex items-center gap-2.5">
                        <span>{{ __('auth.invite_cta') }}</span>
                        <svg class="size-4 transition-transform duration-300 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                        </svg>
                    </span>
                    <span wire:loading wire:target="accept" class="inline-flex items-center gap-2.5">
                        <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                        </svg>
                        <span>{{ __('auth.loading') }}</span>
                    </span>
                </button>
            </div>
        </form>
    @endif
</div>