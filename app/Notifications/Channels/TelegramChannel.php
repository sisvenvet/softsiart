<?php

namespace App\Notifications\Channels;

use App\Models\User;
use App\Notifications\TwoFactorCodeNotification;
use App\Services\TelegramBot;

class TelegramChannel
{
    public function __construct(private TelegramBot $telegramBot) {}

    public function send(User $notifiable, TwoFactorCodeNotification $notification): void
    {
        $this->telegramBot->send($notifiable->telegram_chat_id, $notification->toTelegram());
    }
}
