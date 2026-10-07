<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class AdminResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = route('admin.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Pulihkan kata sandi admin SDN 1 Jatinom')
            ->greeting('Permintaan pemulihan akun admin')
            ->line('Kami menerima permintaan untuk mengganti kata sandi akun admin website.')
            ->action('Atur Kata Sandi Baru', $url)
            ->line('Tautan ini akan kedaluwarsa sesuai batas waktu keamanan website.')
            ->line('Abaikan email ini jika Anda tidak meminta pemulihan akun.');
    }
}
