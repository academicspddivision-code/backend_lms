<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as VerifyEmailBase;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

class CustomVerifyEmail extends VerifyEmailBase
{
    public function toMail($notifiable)
    {
        $verificationUrl = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verifikasi Email Anda 🚀')
            ->view('emails.verify-email', [
                'url' => $verificationUrl,
                'name' => $notifiable->name,
        ]);
    }

    protected function verificationUrl($notifiable)
    {
        // Signed without the host: the link opens on the domain users log in on (LMS_FRONTEND_URL)
        $path = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
            false
        );
        $frontend = config('lms.frontend_url');

        return $frontend ? $frontend.$path : url($path);
    }
}
