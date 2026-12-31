<?php

namespace App\Notifications;

use App\Enums\TwoFactorMethod;
use App\Notifications\Channels\TelegramChannel;
use App\Services\TwoFactorCode;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The job is encrypted because it contains the code.
 */
class TwoFactorCodeNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $code, public readonly TwoFactorMethod $method) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return [$this->method === TwoFactorMethod::Telegram ? TelegramChannel::class : 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your sign-in code')
            ->line('Enter this code to continue:')
            ->line("**{$this->code}**")
            ->line('It works for '.TwoFactorCode::MINUTES.' minutes, in the browser where you asked for it.')
            ->line("If this wasn't you, someone knows your password. Change it now.");
    }

    public function toTelegram(): string
    {
        return "{$this->code} is your AI toolbox code. It works for ".TwoFactorCode::MINUTES." minutes.\n\nIf this wasn't you, someone knows your password. Change it now.";
    }
}
