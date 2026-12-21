<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Telegram;
use Illuminate\Http\Request;

/** Receives updates from the society bot. Only /start <code>, /stop and /help are understood. */
class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $secret = (string) config('services.telegram.webhook_secret');
        abort_unless($secret !== '' && hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token')), 403);

        $message = $request->input('message');
        if (! is_array($message) || ($message['chat']['type'] ?? '') !== 'private') {
            return response()->json(['ok' => true]);
        }
        $chatId = (string) ($message['chat']['id'] ?? '');
        $text = trim((string) ($message['text'] ?? ''));
        $society = config('society.short_name');

        if (preg_match('/^\/start\s+([A-Za-z0-9]{32})$/', $text, $m)) {
            $user = User::where('telegram_link_token', $m[1])->where('telegram_link_expires_at', '>', now())->first();
            if (! $user) {
                Telegram::send($chatId, "This link has expired. Open your {$society} account, go to Notifications and press \"Connect Telegram\" again.");

                return response()->json(['ok' => true]);
            }
            User::where('telegram_chat_id', $chatId)->whereKeyNot($user->id)->update(['telegram_chat_id' => null, 'telegram_linked_at' => null]);
            $user->forceFill([
                'telegram_chat_id' => $chatId,
                'telegram_username' => isset($message['from']['username']) ? mb_substr((string) $message['from']['username'], 0, 64) : null,
                'telegram_linked_at' => now(), 'telegram_link_token' => null, 'telegram_link_expires_at' => null,
            ])->save();
            AuditLogger::record('telegram.linked', $user);
            Telegram::send($chatId, "Connected. You will get your {$society} notifications here: membership and payment updates, plus the news, events and knowledge-hub items you chose.\n\nSend /stop at any time to disconnect.", route('member.notifications.settings'), 'Choose what I get');
        } elseif ($text === '/stop') {
            if ($user = User::where('telegram_chat_id', $chatId)->first()) {
                $user->forceFill(['telegram_chat_id' => null, 'telegram_username' => null, 'telegram_linked_at' => null])->save();
                AuditLogger::record('telegram.unlinked', $user, ['via' => 'bot']);
            }
            Telegram::send($chatId, "Disconnected. You will no longer receive {$society} notifications here.");
        } else {
            Telegram::send($chatId, "This is the {$society} notification bot. To connect, sign in to your account, open Notifications and press \"Connect Telegram\".", route('member.notifications.settings'), 'Open settings');
        }

        return response()->json(['ok' => true]);
    }
}
