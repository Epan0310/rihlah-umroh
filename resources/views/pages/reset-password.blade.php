<?php

use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Livewire\Component;

new class extends Component {
    public string $token = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    private function labels(string $locale): array
    {
        return match ($locale) {
            'en' => [
                'title' => 'Set New Password',
                'subtitle' => 'Create a strong new password for your account.',
                'new_password' => 'New Password',
                'confirm_password' => 'Confirm New Password',
                'rule_len' => '8+ chars',
                'rule_letter' => 'Letter',
                'rule_num' => 'Number',
                'rule_match' => 'Matches',
                'show' => 'Show',
                'hide' => 'Hide',
                'cta' => 'Save New Password',
                'invalid_token' => 'This reset link is invalid or has expired. Please request a new link.',
                'request_new' => 'Request a new reset link',
                'success_flash' => 'Your password has been updated. Please sign in with your new password.',
                'back_login' => 'Back to sign in',
            ],
            'ar' => [
                'title' => 'تعيين كلمة مرور جديدة',
                'subtitle' => 'أنشئ كلمة مرور جديدة وقوية لحسابك.',
                'new_password' => 'كلمة المرور الجديدة',
                'confirm_password' => 'تأكيد كلمة المرور الجديدة',
                'rule_len' => '8 أحرف+',
                'rule_letter' => 'حرف',
                'rule_num' => 'رقم',
                'rule_match' => 'متطابقة',
                'show' => 'إظهار',
                'hide' => 'إخفاء',
                'cta' => 'حفظ كلمة المرور الجديدة',
                'invalid_token' => 'رابط إعادة التعيين غير صالح أو منتهي الصلاحية. يرجى طلب رابط جديد.',
                'request_new' => 'طلب رابط جديد',
                'success_flash' => 'تم تحديث كلمة المرور بنجاح. يمكنك الآن تسجيل الدخول بكلمة المرور الجديدة.',
                'back_login' => 'العودة إلى تسجيل الدخول',
            ],
            default => [
                'title' => 'Buat Kata Sandi Baru',
                'subtitle' => 'Buat kata sandi baru yang aman untuk akun Anda.',
                'new_password' => 'Kata Sandi Baru',
                'confirm_password' => 'Ulangi Kata Sandi Baru',
                'rule_len' => '8+ karakter',
                'rule_letter' => 'Huruf',
                'rule_num' => 'Angka',
                'rule_match' => 'Cocok',
                'show' => 'Lihat',
                'hide' => 'Sembunyikan',
                'cta' => 'Simpan Kata Sandi Baru',
                'invalid_token' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.',
                'request_new' => 'Minta tautan reset baru',
                'success_flash' => 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.',
                'back_login' => 'Kembali ke halaman masuk',
            ],
        };
    }

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->email = Str::lower(trim((string) request()->query('email', '')));
    }

    public function resetPassword(AuditLogService $audit): void
    {
        $t = $this->labels(app()->getLocale());

        $this->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', PasswordRule::min(8)->letters()->numbers(), 'confirmed'],
        ]);

        $normalizedEmail = Str::lower(trim($this->email));
        $throttleKey = 'pw-reset:' . Str::transliterate($normalizedEmail . '|' . request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('email', __('auth.throttled', ['seconds' => $seconds]));

            return;
        }

        $candidate = User::with('role')->where('email', $normalizedEmail)->first();

        if ($candidate && (!$candidate->is_active || !$candidate->role || !$candidate->role->is_active)) {
            RateLimiter::hit($throttleKey, 60);
            $audit->log('auth.password_reset_blocked_inactive', $candidate, null, [
                'email' => $normalizedEmail,
            ], $candidate);
            $this->addError('email', $t['invalid_token']);

            return;
        }

        $status = Password::broker()->reset(
            [
                'email' => $normalizedEmail,
                'password' => $this->password,
                'password_confirmation' => $this->password_confirmation,
                'token' => $this->token,
            ],
            function (User $user, string $password) use ($audit): void {
                $user->loadMissing('role');

                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                $audit->log('auth.password_reset_completed', $user, null, [
                    'role' => $user->role?->slug,
                ], $user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            RateLimiter::hit($throttleKey, 60);
            $this->addError('email', $t['invalid_token']);

            return;
        }

        RateLimiter::clear($throttleKey);

        if (Auth::check()) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }

        session()->flash('status', $t['success_flash']);
        $this->redirectRoute('login', ['locale' => app()->getLocale()]);
    }

    public function render()
    {
        $t = $this->labels(app()->getLocale());

        return $this->view(['t' => $t])
            ->layout('layouts.auth')
            ->title($t['title'] . ' — ' . __('ui.brand_wordmark'));
    }
};
?>

<div class="rihlah-auth-stagger text-start">
    <p class="inline-flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.22em] text-[#e6cc93] rtl:tracking-normal">
        <span class="h-px w-6 bg-[#e6cc93]/65"></span>
        {{ __('auth.eyebrow') }}
    </p>

    <h1 class="font-display mt-3 text-[2.1rem] leading-[1.08] font-semibold tracking-[-0.025em] text-white sm:text-[2.35rem] rtl:font-sans rtl:text-3xl rtl:leading-snug">
        {{ $t['title'] }}
    </h1>

    <p class="mt-2 text-sm leading-relaxed text-[#b9cdc4]">
        {{ $t['subtitle'] }}
    </p>

    <form wire:submit="resetPassword" x-data="{ showPw: false, pw: '', pwc: '' }" class="mt-7 space-y-4" novalidate>
        <div class="rihlah-auth-field">
            <label for="email" class="mb-1.5 block text-xs font-medium tracking-wide text-[#dce8e2]">
                {{ __('auth.email') }}
            </label>
            <div class="relative">
                <span class="rihlah-auth-icon pointer-events-none absolute inset-y-0 start-4 flex items-center">
                    <svg class="size-[1.05rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5v10.5H3.75V6.75zm0 0l8.25 6.25 8.25-6.25" />
                    </svg>
                </span>
                <input id="email" type="email" dir="ltr" wire:model="email" autocomplete="email" required
                    placeholder="nama@domain.com" class="rihlah-auth-input ps-11 pe-4">
            </div>
            @error('email')
                <p class="rihlah-auth-error mt-1.5 text-xs text-rose-300">{{ $message }}</p>
                <a wire:navigate.hover href="{{ route('password.request', ['locale' => app()->getLocale()]) }}"
                    class="mt-1 inline-block text-xs font-medium text-[#e6cc93] underline underline-offset-4 hover:text-[#f5e4bc]">
                    {{ $t['request_new'] }}
                </a>
            @enderror
        </div>

        <div class="rihlah-auth-field">
            <div class="mb-1.5 flex items-center justify-between gap-2">
                <label for="password" class="text-xs font-medium tracking-wide text-[#dce8e2]">
                    {{ $t['new_password'] }}
                </label>
                <button type="button" @click="showPw = !showPw"
                    class="text-[11px] font-medium text-[#e6cc93]/85 transition-colors hover:text-[#f5e4bc]">
                    <span x-show="!showPw">{{ $t['show'] }}</span>
                    <span x-show="showPw" x-cloak>{{ $t['hide'] }}</span>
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
                {{ $t['confirm_password'] }}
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

        {{-- Live Checklist Syarat Password --}}
        <div class="flex flex-wrap gap-1.5 pt-0.5 text-[11px]">
            <span :class="pw.length >= 8 ? 'border-[#e6cc93]/55 bg-[#e6cc93]/14 text-[#f5e4bc]' : 'border-white/12 bg-white/[0.03] text-[#95aea4]'"
                class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 transition-all duration-300">
                <span class="size-1.5 rounded-full transition-colors" :class="pw.length >= 8 ? 'bg-[#e6cc93]' : 'bg-white/25'"></span>
                {{ $t['rule_len'] }}
            </span>
            <span :class="/[A-Za-z]/.test(pw) ? 'border-[#e6cc93]/55 bg-[#e6cc93]/14 text-[#f5e4bc]' : 'border-white/12 bg-white/[0.03] text-[#95aea4]'"
                class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 transition-all duration-300">
                <span class="size-1.5 rounded-full transition-colors" :class="/[A-Za-z]/.test(pw) ? 'bg-[#e6cc93]' : 'bg-white/25'"></span>
                {{ $t['rule_letter'] }}
            </span>
            <span :class="/\d/.test(pw) ? 'border-[#e6cc93]/55 bg-[#e6cc93]/14 text-[#f5e4bc]' : 'border-white/12 bg-white/[0.03] text-[#95aea4]'"
                class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 transition-all duration-300">
                <span class="size-1.5 rounded-full transition-colors" :class="/\d/.test(pw) ? 'bg-[#e6cc93]' : 'bg-white/25'"></span>
                {{ $t['rule_num'] }}
            </span>
            <span :class="(pwc.length > 0 && pw === pwc) ? 'border-emerald-400/55 bg-emerald-400/14 text-emerald-200' : 'border-white/12 bg-white/[0.03] text-[#95aea4]'"
                class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 transition-all duration-300">
                <span class="size-1.5 rounded-full transition-colors" :class="(pwc.length > 0 && pw === pwc) ? 'bg-emerald-300' : 'bg-white/25'"></span>
                {{ $t['rule_match'] }}
            </span>
        </div>

        <div class="pt-1.5">
            <button type="submit" wire:loading.attr="disabled" class="rihlah-auth-btn group">
                <span wire:loading.remove wire:target="resetPassword" class="inline-flex items-center gap-2.5">
                    <span>{{ $t['cta'] }}</span>
                    <svg class="size-4 transition-transform duration-300 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1"
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                    </svg>
                </span>
                <span wire:loading wire:target="resetPassword" class="inline-flex items-center gap-2.5">
                    <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
                    </svg>
                    <span>{{ __('auth.loading') }}</span>
                </span>
            </button>
        </div>
    </form>

    <div class="mt-6">
        <a wire:navigate.hover href="{{ route('login', ['locale' => app()->getLocale()]) }}"
            class="group inline-flex items-center gap-2 text-xs font-medium text-[#e6cc93]/85 transition-colors hover:text-[#f5e4bc]">
            <svg class="size-3.5 transition-transform duration-300 group-hover:-translate-x-1 rtl:rotate-180 rtl:group-hover:translate-x-1"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
            <span>{{ $t['back_login'] }}</span>
        </a>
    </div>
</div>