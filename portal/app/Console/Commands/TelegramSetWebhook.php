<?php

namespace App\Console\Commands;

use App\Services\Telegram;
use Illuminate\Console\Command;

class TelegramSetWebhook extends Command
{
    protected $signature = 'telegram:set-webhook {--remove}';

    protected $description = 'Register (or remove) the society bot webhook with Telegram';

    public function handle(): int
    {
        if (! Telegram::configured() || ! config('services.telegram.webhook_secret')) {
            $this->error('Set TELEGRAM_BOT_TOKEN and TELEGRAM_WEBHOOK_SECRET in .env first.');

            return self::FAILURE;
        }
        $r = $this->option('remove')
            ? Telegram::call('deleteWebhook', [])
            : Telegram::call('setWebhook', ['url' => route('webhooks.telegram'), 'secret_token' => config('services.telegram.webhook_secret'), 'allowed_updates' => ['message']]);
        $me = Telegram::call('getMe', []);
        $this->line(json_encode(['webhook' => $r, 'bot' => $me['result']['username'] ?? null]));

        return ($r['ok'] ?? false) ? self::SUCCESS : self::FAILURE;
    }
}
