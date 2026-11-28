<?php

namespace App\Notifications;

use App\Branding\Branding;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email: "your subscription ends in X days" / "has expired".
 * Mail settings come from .env (MAIL_MAILER, MAIL_HOST …). With MAIL_MAILER=log the email
 * is written to storage/logs/laravel.log instead of being sent – handy for testing.
 */
class SubscriptionExpiringNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $companyName,
        public string $planName,
        public string $endsOn,
        public int $daysLeft,   // negative = already expired
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Portal name from Settings → Branding; also used in the email's header and footer
        $app = app(Branding::class)->name();
        config(['app.name' => $app]);

        if ($this->daysLeft < 0) {
            return (new MailMessage)
                ->subject("{$app}: your subscription has expired")
                ->greeting('Hello,')
                ->line("The {$this->planName} subscription of {$this->companyName} ended on {$this->endsOn}.")
                ->line('Your users can still log in for a short grace period. Please contact us to renew and avoid suspension.')
                ->action('Open '.$app, url('/'));
        }

        $when = $this->daysLeft <= 0 ? 'today' : ($this->daysLeft === 1 ? 'tomorrow' : "in {$this->daysLeft} days");

        return (new MailMessage)
            ->subject("{$app}: your subscription ends {$when}")
            ->greeting('Hello,')
            ->line("The {$this->planName} subscription of {$this->companyName} ends on {$this->endsOn} ({$when}).")
            ->line('Please contact us to renew so tracking continues without interruption.')
            ->action('View my subscription', url('/app/subscription'));
    }
}
