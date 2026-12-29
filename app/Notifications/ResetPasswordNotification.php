<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(
        public string $token,
        public ?string $targetLocale = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = in_array($this->targetLocale, ['id', 'en', 'ar'], true)
            ? $this->targetLocale
            : (in_array($notifiable->preferred_locale ?? null, ['id', 'en', 'ar'], true)
                ? $notifiable->preferred_locale
                : config('app.locale', 'id'));

        $email = $notifiable->getEmailForPasswordReset();
        $url = route('password.reset', [
            'locale' => $locale,
            'token' => $this->token,
            'email' => $email,
        ]);

        $broker = config('auth.defaults.passwords', 'users');
        $expire = (int) config("auth.passwords.{$broker}.expire", 60);
        $brand = 'RIHLAH';
        $name = trim((string) ($notifiable->name ?? ''));

        $copy = match ($locale) {
            'en' => [
                'subject' => "Reset Your {$brand} Account Password",
                'greeting' => $name !== '' ? "Assalamu'alaikum, {$name}" : "Assalamu'alaikum,",
                'line1' => "We received a request to reset the password for your {$brand} account.",
                'action' => 'Reset Password',
                'line2' => "This password reset link will expire in {$expire} minutes.",
                'line3' => 'If you did not request a password reset, no further action is needed.',
                'salutation' => "Warm regards,\n{$brand} Concierge",
            ],
            'ar' => [
                'subject' => "إعادة تعيين كلمة المرور لحساب {$brand}",
                'greeting' => $name !== '' ? "السلام عليكم، {$name}" : 'السلام عليكم،',
                'line1' => "تلقينا طلباً لإعادة تعيين كلمة المرور الخاصة بحسابك في {$brand}.",
                'action' => 'إعادة تعيين كلمة المرور',
                'line2' => "ستنتهي صلاحية هذا الرابط خلال {$expire} دقيقة.",
                'line3' => 'إذا لم تطلب إعادة تعيين كلمة المرور، يمكنك تجاهل هذه الرسالة بأمان.',
                'salutation' => "مع خالص التحية،\nفريق {$brand}",
            ],
            default => [
                'subject' => "Atur Ulang Kata Sandi Akun {$brand}",
                'greeting' => $name !== '' ? "Assalamu'alaikum, {$name}" : "Assalamu'alaikum,",
                'line1' => "Kami menerima permintaan untuk mengatur ulang kata sandi akun {$brand} Anda.",
                'action' => 'Atur Ulang Kata Sandi',
                'line2' => "Tautan ini hanya berlaku selama {$expire} menit.",
                'line3' => 'Jika Anda tidak merasa meminta reset kata sandi, abaikan saja email ini.',
                'salutation' => "Salam hangat,\nTim {$brand}",
            ],
        };

        return (new MailMessage)
            ->subject($copy['subject'])
            ->greeting($copy['greeting'])
            ->line($copy['line1'])
            ->action($copy['action'], $url)
            ->line($copy['line2'])
            ->line($copy['line3'])
            ->salutation($copy['salutation']);
    }
}