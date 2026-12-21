<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Minimal Telegram Bot API client. The bot token is read only from the environment. */
class Telegram
{
    public static function configured(): bool
    {
        return (bool) config('services.telegram.bot_token');
    }

    public static function canLink(): bool
    {
        return self::configured() && (bool) config('services.telegram.bot_username');
    }

    public static function call(string $method, array $params): ?array
    {
        if (! self::configured()) {
            return null;
        }
        try {
            $r = Http::timeout(15)->asJson()->post('https://api.telegram.org/bot'.config('services.telegram.bot_token').'/'.$method, $params);

            return $r->json() ?: ['ok' => false];
        } catch (\Throwable $e) {
            Log::warning('Telegram call failed', ['method' => $method, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /** Send a short message. Text is plain (no parse mode) so user content cannot break formatting. */
    public static function send(string $chatId, string $text, ?string $url = null, ?string $buttonText = null): bool
    {
        $params = ['chat_id' => $chatId, 'text' => mb_substr($text, 0, 4000), 'disable_web_page_preview' => true];
        if ($url && str_starts_with($url, 'https://')) {
            $params['reply_markup'] = ['inline_keyboard' => [[['text' => $buttonText ?: 'Open', 'url' => $url]]]];
        } elseif ($url) {
            $params['text'] .= "\n\n".$url;
        }

        return (bool) (self::call('sendMessage', $params)['ok'] ?? false);
    }
}
