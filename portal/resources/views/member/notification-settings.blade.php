<x-layouts.member title="Notification settings">
    @include('member.partials.notification-tabs')
    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
        <form method="POST" action="{{ route('member.notifications.settings.update') }}" class="card overflow-hidden">
            @csrf @method('PUT')
            <div class="border-b border-slate-100 p-5"><h2 class="font-bold text-slate-900">What you hear about, and where</h2>
                <p class="mt-1 text-sm text-slate-600">Pick only what is useful to you. Account notices always come by email.</p></div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="bg-slate-50 text-xs text-slate-600 uppercase"><th class="px-5 py-3 text-left font-semibold">Topic</th>
                        @foreach ($channels as $ck => $cl)<th class="px-3 py-3 text-center font-semibold"><span class="inline-flex items-center gap-1"><x-icon :name="['in_app' => 'bell', 'email' => 'mail', 'telegram' => 'send'][$ck]" class="h-3.5 w-3.5" />{{ $cl }}</span></th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($topics as $tk => [$tl, $th, $ic])
                            <tr>
                                <td class="px-5 py-4"><span class="flex items-start gap-3"><x-icon :name="$ic" class="mt-0.5 h-5 w-5 text-brand-700" /><span><span class="block font-semibold text-slate-900">{{ $tl }}</span><span class="text-xs text-slate-500">{{ $th }}</span></span></span></td>
                                @foreach ($channels as $ck => $cl)
                                    @php($locked = $tk === 'account' && $ck === 'email')
                                    @php($disabled = $ck === 'telegram' && ! $user->telegram_chat_id)
                                    <td class="px-3 py-4 text-center">
                                        <input type="checkbox" name="prefs[{{ $tk }}][{{ $ck }}]" value="1" aria-label="{{ $tl }} by {{ $cl }}"
                                            @checked($locked || $user->wantsNotification($tk, $ck) || ($disabled && ($user->notification_prefs[$tk][$ck] ?? true)))
                                            @disabled($locked || $disabled) class="h-5 w-5 rounded border-slate-300 text-brand-700 disabled:opacity-40">
                                        @if ($locked)<input type="hidden" name="prefs[{{ $tk }}][{{ $ck }}]" value="1">@endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 p-5"><button class="btn-primary"><x-icon name="check" class="h-4 w-4" />Save choices</button></div>
        </form>

        <div class="card h-fit p-5">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-100 text-sky-700"><x-icon name="send" /></span>
                <div><h2 class="font-bold text-slate-900">Telegram</h2><p class="text-xs text-slate-500">Get your notifications instantly on Telegram.</p></div>
            </div>
            @if ($user->telegram_chat_id)
                <p class="mt-4 flex items-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800"><x-icon name="circle-check" class="h-4 w-4" />Connected{{ $user->telegram_username ? ' as @'.$user->telegram_username : '' }} since {{ local_date($user->telegram_linked_at) }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('member.telegram.test') }}">@csrf<button class="btn-secondary btn-sm"><x-icon name="bell-ring" class="h-4 w-4" />Send a test</button></form>
                    <form method="POST" action="{{ route('member.telegram.unlink') }}">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700"><x-icon name="x" class="h-4 w-4" />Disconnect</button></form>
                </div>
            @elseif ($telegramReady)
                <ol class="mt-4 space-y-1.5 text-sm text-slate-600">
                    <li>1. Press <strong>Connect Telegram</strong>. Telegram opens with the {{ config('society.short_name') }} bot.</li>
                    <li>2. Press <strong>Start</strong> in Telegram.</li>
                    <li>3. That's it. Come back here to choose topics.</li>
                </ol>
                <form method="POST" action="{{ route('member.telegram.link') }}" class="mt-4">@csrf<button class="btn-primary w-full"><x-icon name="send" class="h-4 w-4" />Connect Telegram</button></form>
                <p class="mt-2 text-xs text-slate-500">The link works for 30 minutes and only for your account.</p>
            @else
                <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600">Telegram notifications are being set up by the society and will be available soon.</p>
            @endif
        </div>
    </div>
</x-layouts.member>
