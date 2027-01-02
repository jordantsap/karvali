<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Password-reset email sent by the queue worker, never inside the web
 * request, so the user does not wait for SMTP after submitting the form.
 * The token is only placed in the reset URL; it is never logged.
 */
class QueuedResetPassword extends Notification implements ShouldQueue
{
    use Queueable;

    public $tries = 3;
    public $timeout = 60;
    public $backoff = [30, 120, 300];

    protected $token;
    protected $resetLocale;

    public function __construct(string $token, ?string $locale = null)
    {
        $this->token = $token;
        $this->resetLocale = in_array($locale, ['el', 'en'], true) ? $locale : 'el';
        $this->locale($this->resetLocale);
        $this->onQueue('mail');
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $locale = $this->resetLocale;
        $expire = (int) config('auth.passwords.users.expire', 60);
        // Queue worker has no real web request host: build the link from
        // APP_URL (locally http://karvali.local), never worker localhost.
        $base = rtrim((string) config('app.url'), '/');
        $path = '/' . $locale . '/password/reset/' . $this->token
            . '?email=' . urlencode($notifiable->getEmailForPasswordReset());
        $url = $base !== '' ? $base . $path : url($path);

        return (new MailMessage)
            ->subject(__('passwords.subject', [], $locale))
            ->markdown('emails.password-reset', [
                'locale' => $locale,
                'name' => $notifiable->fullname ?? $notifiable->username ?? '',
                'url' => $url,
                'expire' => $expire,
            ]);
    }
}
