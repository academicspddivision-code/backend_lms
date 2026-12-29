<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomResetPassword extends Notification
{
    use Queueable;

    protected $token;
    protected $name;

    public function __construct($token)
    {
        $this->token = $token;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        // The link opens on the domain users log in on (LMS_FRONTEND_URL), not on whatever host
        // this request came in with.
        $params = ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()];
        $path = config('lms.spa_default')
            ? '/app/reset-password?'.http_build_query($params)
            : route('password.reset', $params, false);
        $frontend = config('lms.frontend_url');
        $resetLink = $frontend ? $frontend.$path : url($path);
        $expiration = config('auth.passwords.' . config('auth.defaults.passwords') . '.expire');
    
        return (new MailMessage)
            ->subject('Reset Password - PT Anagata Sisedu Nusantara')
            ->view('emails.reset_password', [
                'name' => $notifiable->name,
                'resetLink' => $resetLink,
                'expiration' => $expiration
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}