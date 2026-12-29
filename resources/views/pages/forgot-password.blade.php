<?php

use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

new class extends Component {
    public string $email = '';
    public bool $sent = false;
    public string $statusMessage = '';

    private function labels(string $locale): array
    {
        return match ($locale) {
            'en' => [
                'title' => 'Forgot Password',
                'subtitle' => 'Enter the email address registered to your account. We will send a secure link to create a new password.',
                'cta' => 'Send Reset Link',
                'sent_title' => 'Check your inbox',
                'sent_generic' => 'If that email address is registered and active, a password reset link has been sent. Check your spam folder if it does not arrive shortly.',
                'try_another' => 'Use a different email address',
                'security_note' => 'For account safety, we display the same message whether or not an email is registered. Reset links expire automatically.',
                'back_login' => 'Back to sign in',
            ],
            'ar' => [
                'title' => 'نسيت كلمة المرور',
                'subtitle' => 'أدخل البريد الإلكتروني المسجل في حسابك، وسنرسل لك رابطاً آمناً لإنشاء كلمة مرور جديدة.',
                'cta' => 'إرسال رابط إعادة التعيين',
                'sent_title' => 'تحقق من بريدك الوارد',
                'sent_generic' => 'إذا كان هذا البريد الإلكتروني مسجلاً ونشطاً، فقد تم إرسال رابط إعادة تعيين كلمة المرور. يرجى التحقق من مجلد الرسائل غير المرغوب فيها أيضاً.',
                'try_another' => 'استخدام بريد إلكتروني آخر',
                'security_note' => 'حفاظاً على أمان الحسابات، تظهر الرسالة نفسها سواء كان البريد مسجلاً أم لا. وتنتهي صلاحية الرابط تلقائياً.',
                'back_login' => 'العودة إلى تسجيل الدخول',
            ],
            default => [
                'title' => 'Lupa Kata Sandi',
                'subtitle' => 'Masukkan email yang terdaftar pada akun Anda. Kami akan mengirimkan tautan aman untuk membuat kata sandi baru.',
                'cta' => 'Kirim Tautan Reset',
                'sent_title' => 'Cek kotak masuk Anda',
                'sent_generic' => 'Jika email tersebut terdaftar dan aktif, tautan atur ulang kata sandi telah dikirimkan. Periksa juga folder spam jika belum masuk.',
                'try_another' => 'Gunakan alamat email lain',
                'security_note' => 'Demi keamanan akun, pesan yang sama selalu ditampilkan baik email terdaftar maupun tidak. Tautan reset memiliki batas waktu.',
                'back_login' => 'Kembali ke halaman masuk',
            ],
        };
    }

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

    public function sendResetLink(AuditLogService $audit): void
    {
        $this->validate([
            'email' => ['required', 'email'],
        ]);

        $normalizedEmail = Str::lower(trim($this->email));
        $emailThrottleKey = 'pw-forgot:' . Str::transliterate($normalizedEmail . '|' . request()->ip());
        $ipThrottleKey = 'pw-forgot-ip:' . request()->ip();

        if (RateLimiter::tooManyAttempts($emailThrottleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 15)) {
            $seconds = max(
                RateLimiter::availableIn($emailThrottleKey),
                RateLimiter::availableIn($ipThrottleKey)
            );
            $this->addError('email', __('auth.throttled', ['seconds' => $seconds]));

            return;
        }

        RateLimiter::hit($emailThrottleKey, 120);
        RateLimiter::hit($ipThrottleKey, 120);

        $user = User::with('role')->where('email', $normalizedEmail)->first();

        if (!$user) {
            $audit->log('auth.password_reset_unknown_email', null, null, [
                'email' => $normalizedEmail,
            ]);
        } elseif (!$user->is_active || !$user->role || !$user->role->is_active) {
            $audit->log('auth.password_reset_blocked_inactive', $user, null, [
                'email' => $normalizedEmail,
            ], $user);
        } else {
            $status = Password::broker()->sendResetLink(['email' => $normalizedEmail]);
            $audit->log('auth.password_reset_requested', $user, null, [
                'status' => $status,
                'locale' => app()->getLocale(),
            ], $user);
        }

        $this->resetErrorBag('email');
        $this->sent = true;
        $this->statusMessage = $this->labels(app()->getLocale())['sent_generic'];
    }

    public function resetForm(): void
    {
        $this->sent = false;
        $this->statusMessage = '';
        $this->resetValidation();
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
    @if ($sent)
        <div role="status" class="rihlah-auth-stagger space-y-6 py-2">
            <div
                class="rihlah-auth-pulse grid size-14 place-items-center rounded-full border border-[#e6cc93]/45 bg-[#e6cc93]/12 text-[#f0daaa]">
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M3.75 7.5h16.5v9.75a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V7.5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 7.5l8.25 5.75 8.25-5.75" />
                </svg>
            </div>

            <div class="space-y-2.5">
                <h1
                    class="font-display text-3xl leading-tight font-semibold text-white sm:text-4xl rtl:font-sans rtl:text-2xl">
                    {{ $t['sent_title'] }}
                </h1>
                <p class="text-sm leading-relaxed text-[#b9cdc4]">{{ $statusMessage }}</p>
            </div>

            <button type="button" wire:click="resetForm" class="rihlah-auth-btn-ghost">
                {{ $t['try_another'] }}
            </button>
        </div>
    @else
        <p
            class="inline-flex items-center gap-2 text-[11px] font-medium uppercase tracking-[0.22em] text-[#e6cc93] rtl:tracking-normal">
            <span class="h-px w-6 bg-[#e6cc93]/65"></span>
            {{ __('auth.eyebrow') }}
        </p>

        <h1
            class="font-display mt-3.5 text-[2.25rem] leading-[1.08] font-semibold tracking-[-0.025em] text-white sm:text-[2.5rem] rtl:font-sans rtl:text-3xl rtl:leading-snug">
            {{ $t['title'] }}
        </h1>

        <p class="mt-2.5 text-sm leading-relaxed text-[#b9cdc4]">
            {{ $t['subtitle'] }}
        </p>

        <form wire:submit="sendResetLink" class="mt-8 space-y-5" novalidate>
            <div class="rihlah-auth-field">
                <label for="email" class="mb-2 block text-xs font-medium tracking-wide text-[#dce8e2]">
                    {{ __('auth.email') }}
                </label>
                <div class="relative">
                    <span class="rihlah-auth-icon pointer-events-none absolute inset-y-0 start-4 flex items-center">
                        <svg class="size-[1.1rem]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M3.75 6.75h16.5v10.5H3.75V6.75zm0 0l8.25 6.25 8.25-6.25" />
                        </svg>
                    </span>
                    <input id="email" type="email" dir="ltr" wire:model="email" autocomplete="email" required
                        placeholder="nama@domain.com" class="rihlah-auth-input ps-11 pe-4">
                </div>
                @error('email')
                    <p class="rihlah-auth-error mt-2 text-xs text-rose-300">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-1">
                <button type="submit" wire:loading.attr="disabled" class="rihlah-auth-btn group">
                    <span wire:loading.remove wire:target="sendResetLink" class="inline-flex items-center gap-2.5">
                        <span>{{ $t['cta'] }}</span>
                        <svg class="size-4 transition-transform duration-300 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6" />
                        </svg>
                    </span>
                    <span wire:loading wire:target="sendResetLink" class="inline-flex items-center gap-2.5">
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
            <svg class="mt-0.5 size-4 shrink-0 text-[#e6cc93]/75" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.6">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M12 3l7 4v5c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V7l7-4z" />
            </svg>
            <p>{{ $t['security_note'] }}</p>
        </div>
    @endif

    <div class="mt-7">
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