{{-- Conversation on a support ticket. Expects $ticket, $replies and $viewer ('requester' or 'staff'). --}}
<ol class="space-y-4">
    <li class="flex gap-3">
        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-slate-200 text-sm font-bold text-slate-700">{{ mb_strtoupper(mb_substr($ticket->name, 0, 1)) }}</span>
        <div class="min-w-0 flex-1 rounded-2xl rounded-tl-sm bg-white p-4 ring-1 ring-slate-200">
            <p class="text-xs text-slate-500"><strong class="text-slate-800">{{ $ticket->name }}</strong> · {{ local_date($ticket->created_at, 'j M Y H:i') }}</p>
            <p class="mt-2 whitespace-pre-line text-[15px] text-slate-800">{{ $ticket->message }}</p>
        </div>
    </li>
    @foreach ($replies as $r)
        <li class="flex gap-3 {{ $r->is_staff ? 'flex-row-reverse' : '' }}">
            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full text-sm font-bold {{ $r->is_staff ? 'bg-brand-700 text-white' : 'bg-slate-200 text-slate-700' }}">{{ $r->is_staff ? 'E' : mb_strtoupper(mb_substr($ticket->name, 0, 1)) }}</span>
            <div class="min-w-0 flex-1 rounded-2xl p-4 {{ $r->is_internal ? 'bg-amber-50 ring-1 ring-amber-200' : ($r->is_staff ? 'rounded-tr-sm bg-brand-50 ring-1 ring-brand-100' : 'rounded-tl-sm bg-white ring-1 ring-slate-200') }}">
                <p class="text-xs text-slate-500"><strong class="text-slate-800">{{ $r->is_staff ? ($viewer === 'staff' ? ($r->user?->name ?? 'Staff') : config('society.short_name').' support') : $ticket->name }}</strong>
                    @if ($r->is_internal)<span class="ml-1 rounded bg-amber-200 px-1.5 text-[11px] font-semibold text-amber-900">Internal note</span>@endif · {{ local_date($r->created_at, 'j M Y H:i') }}</p>
                <p class="mt-2 whitespace-pre-line text-[15px] text-slate-800">{{ $r->body }}</p>
            </div>
        </li>
    @endforeach
</ol>
