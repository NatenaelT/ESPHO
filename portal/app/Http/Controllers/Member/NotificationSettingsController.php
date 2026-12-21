<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Telegram;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Each member chooses which updates they get, and where: portal, email or Telegram. */
class NotificationSettingsController extends Controller
{
    public function edit(Request $request)
    {
        return view('member.notification-settings', [
            'user' => $request->user(),
            'topics' => User::NOTIFY_TOPICS,
            'channels' => User::NOTIFY_CHANNELS,
            'telegramReady' => Telegram::canLink(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $old = $user->notification_prefs ?? [];
        $prefs = [];
        foreach (array_keys(User::NOTIFY_TOPICS) as $topic) {
            foreach (array_keys(User::NOTIFY_CHANNELS) as $channel) {
                if ($channel === 'telegram' && ! $user->telegram_chat_id) {
                    // Not linked yet: keep the earlier choice (default on) for when it is.
                    if (isset($old[$topic]['telegram'])) {
                        $prefs[$topic]['telegram'] = (bool) $old[$topic]['telegram'];
                    }

                    continue;
                }
                $prefs[$topic][$channel] = $request->boolean("prefs.$topic.$channel");
            }
        }
        $prefs['account']['email'] = true; // account notices by email cannot be switched off
        $user->forceFill(['notification_prefs' => $prefs])->save();

        return back()->with('success', 'Your notification choices are saved.');
    }

    /** Start linking: a one-time code that the member sends to the society bot via a deep link. */
    public function linkTelegram(Request $request)
    {
        abort_unless(Telegram::canLink(), 404);
        $token = Str::random(32);
        $request->user()->forceFill(['telegram_link_token' => $token, 'telegram_link_expires_at' => now()->addMinutes(30)])->save();

        return redirect()->away('https://t.me/'.ltrim(config('services.telegram.bot_username'), '@').'?start='.$token);
    }

    public function unlinkTelegram(Request $request)
    {
        $user = $request->user();
        if ($user->telegram_chat_id) {
            Telegram::send($user->telegram_chat_id, 'Your '.config('society.short_name').' account has been disconnected. You will no longer receive notifications here.');
        }
        $user->forceFill(['telegram_chat_id' => null, 'telegram_username' => null, 'telegram_linked_at' => null, 'telegram_link_token' => null])->save();
        AuditLogger::record('telegram.unlinked', $user);

        return back()->with('success', 'Telegram disconnected.');
    }

    public function testTelegram(Request $request)
    {
        $user = $request->user();
        abort_unless($user->telegram_chat_id, 404);
        $ok = Telegram::send($user->telegram_chat_id, 'Test message from '.config('society.short_name').'. Notifications are working.', route('member.dashboard'), 'Open my account');

        return back()->with($ok ? 'success' : 'error', $ok ? 'Test message sent to your Telegram.' : 'Telegram did not accept the message. Try reconnecting.');
    }
}
