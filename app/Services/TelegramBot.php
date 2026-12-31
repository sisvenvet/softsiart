<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramBot
{
    private const int LINK_SECONDS = 600;

    public function isConfigured(): bool
    {
        return filled(config('services.telegram.bot_token')) && filled(config('services.telegram.bot_username'));
    }

    /**
     * Opens a chat with the bot. Pressing Start there sends the token back to us.
     */
    public function linkFor(string $token): string
    {
        return 'https://t.me/'.config('services.telegram.bot_username')."?start={$token}";
    }

    /**
     * The chat where someone pressed Start after opening the link with this token.
     */
    public function chatIdFor(string $token): ?string
    {
        // Telegram hands out each message once, so one request at a time collects them for everybody.
        Cache::lock('telegram.updates', 30)->block(10, $this->collectStartMessages(...));

        return Cache::get("telegram.link.{$token}");
    }

    public function send(string $chatId, string $text): void
    {
        $this->call('sendMessage', ['chat_id' => $chatId, 'text' => $text]);
    }

    /**
     * Asking Telegram for messages works without a public address, which a webhook would need.
     */
    private function collectStartMessages(): void
    {
        do {
            $updates = $this->call('getUpdates', ['offset' => (int) Cache::get('telegram.offset', 0), 'limit' => 100]);

            foreach ($updates as $update) {
                $isPrivate = data_get($update, 'message.chat.type') === 'private';

                if ($isPrivate && preg_match('/^\/start (\w{32})$/', (string) data_get($update, 'message.text'), $match)) {
                    Cache::put("telegram.link.{$match[1]}", (string) data_get($update, 'message.chat.id'), self::LINK_SECONDS);
                }

                Cache::forever('telegram.offset', $update['update_id'] + 1);
            }
        } while (count($updates) === 100);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int|string, mixed>
     */
    private function call(string $method, array $data): array
    {
        try {
            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->post('https://api.telegram.org/bot'.config('services.telegram.bot_token')."/{$method}", $data);
        } catch (ConnectionException) {
            // The original message contains the address, and with it the bot's token.
            throw new RuntimeException("Telegram could not be reached for {$method}.");
        }

        if (! $response->json('ok')) {
            throw new RuntimeException("Telegram refused {$method}: ".$response->json('description', "status {$response->status()}"));
        }

        return $response->json('result');
    }
}
