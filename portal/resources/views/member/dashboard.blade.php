<x-layouts.member title="My account">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Welcome, {{ $user->profile?->first_name ?? $user->name }}</h1>
    <p class="mt-1 text-sm text-slate-500">Manage your membership, payments and profile.</p>

    <ul class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach ([
            [$openInvoices->isNotEmpty() ? 'Pay dues ('.$openInvoices->count().')' : 'Invoices', 'credit-card', route('member.invoices.index'), $openInvoices->isNotEmpty() ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600'],
            ['Share research', 'file-up', route('member.contributions.create'), 'bg-violet-100 text-violet-700'],
            ['Knowledge hub', 'book-open', route('knowledge.index'), 'bg-sky-100 text-sky-700'],
            [$user->telegram_chat_id ? 'Notifications' : 'Get Telegram alerts', $user->telegram_chat_id ? 'bell' : 'send', route('member.notifications.settings'), 'bg-leaf-100 text-leaf-700'],
        ] as [$label, $ic, $url, $tone])
            <li><a href="{{ $url }}" class="card flex h-full items-center gap-3 p-3 hover:shadow-md">
                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl {{ $tone }}"><x-icon :name="$ic" /></span>
                <span class="text-sm font-bold text-slate-900">{{ $label }}</span>
            </a></li>
        @endforeach
    </ul>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <section class="card p-6 xl:col-span-2" aria-labelledby="ms-h">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="ms-h" class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Membership</h2>
                    @if ($membership)
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ $membership->category->name }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">{!! status_badge($membership->status) !!}
                            @if ($user->profile?->member_no)<span class="font-mono text-slate-700">{{ $user->profile->member_no }}</span>@endif
                            @if ($membership->ends_on)<span class="text-slate-600">{{ $membership->status === 'active' ? 'Valid until' : 'Ended' }} {{ local_date($membership->ends_on) }}</span>@endif
                        </div>
                    @else
                        <p class="mt-2 text-lg font-semibold text-slate-900">You are not a member yet</p>
                    @endif
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($membership && $membership->status === 'active' && $user->profile?->member_no)
                        <a href="{{ route('member.card') }}" class="btn-secondary btn-sm"><x-icon name="id-card" class="h-4 w-4" />Member card</a>
                        <a href="{{ route('member.certificate') }}" class="btn-secondary btn-sm"><x-icon name="award" class="h-4 w-4" />Certificate</a>
                    @endif
                    @if ($canRenew)
                        <form method="POST" action="{{ route('member.renew') }}">@csrf<button class="btn-accent btn-sm">Renew membership</button></form>
                    @endif
                </div>
            </div>
            @if ($membership && $membership->status === 'active' && ($membership->daysRemaining() ?? 99) <= 30)
                <p class="mt-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">Your membership ends in {{ $membership->daysRemaining() }} day(s). Renew now to keep uninterrupted access.</p>
            @elseif ($membership && $membership->status === 'expired')
                <p class="mt-4 rounded-lg bg-rose-50 px-4 py-3 text-sm text-rose-900">Your membership has expired. Renew to restore member access.</p>
            @endif

            @if ($membership && $membership->periods->isNotEmpty())
                <h3 class="mt-6 text-sm font-semibold text-slate-700">Membership history</h3>
                <div class="mt-2 overflow-x-auto"><table class="table"><thead><tr><th>Period</th><th>Category</th><th>Source</th></tr></thead><tbody class="divide-y divide-slate-100">
                    @foreach ($membership->periods as $p)<tr><td>{{ local_date($p->starts_on) }} – {{ local_date($p->ends_on) }}</td><td>{{ $p->category->name }}</td><td class="capitalize">{{ $p->source }}</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>

        <section class="card p-6" aria-labelledby="app-h">
            <h2 id="app-h" class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Application</h2>
            @if ($application)
                <p class="mt-2 font-semibold text-slate-900">{{ $application->category->name }}</p>
                <div class="mt-2">{!! status_badge($application->state) !!}</div>
                @php($steps = ['draft' => 'Draft', 'submitted' => 'Submitted', 'in_review' => 'In review', 'approved' => 'Decision'])
                @php($order = array_keys($steps))
                @php($pos = array_search(in_array($application->state, ['needs_correction', 'rejected']) ? ($application->state === 'rejected' ? 'approved' : 'in_review') : $application->state, $order))
                <ol class="mt-4 space-y-2 text-sm">
                    @foreach ($steps as $k => $label)
                        @php($i = array_search($k, $order))
                        <li class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full {{ $i <= $pos ? 'bg-leaf-500' : 'bg-slate-200' }}"></span><span class="{{ $i <= $pos ? 'text-slate-900' : 'text-slate-400' }}">{{ $label }}</span></li>
                    @endforeach
                </ol>
                @if ($application->decision_reason && in_array($application->state, ['needs_correction', 'rejected']))
                    <p class="mt-4 rounded-lg bg-orange-50 px-3 py-2 text-sm text-orange-900"><strong>Note from the reviewer:</strong> {{ $application->decision_reason }}</p>
                @endif
                @if ($application->isEditable())<a href="{{ route('member.application.edit') }}" class="btn-primary btn-sm mt-4">{{ $application->state === 'draft' ? 'Continue application' : 'Update and resubmit' }}</a>@endif
                @if ($application->state === 'rejected')<a href="{{ route('member.application.edit') }}" class="btn-secondary btn-sm mt-4">Start a new application</a>@endif
            @else
                <p class="mt-2 text-sm text-slate-600">Apply for membership to join the society.</p>
                <a href="{{ route('member.application.edit') }}" class="btn-accent mt-4">Start application</a>
            @endif
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-6">
            <h2 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Invoices due</h2>
            @forelse ($openInvoices as $inv)
                <div class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3">
                    <div><p class="font-mono text-sm">{{ $inv->number }}</p><p class="text-sm font-semibold">{{ money($inv->total_minor, $inv->currency) }}</p><p class="text-xs text-slate-500">Due {{ local_date($inv->due_on) }}</p></div>
                    <a href="{{ route('member.invoices.show', $inv) }}" class="btn-primary btn-sm">Pay now</a>
                </div>
            @empty<p class="mt-3 text-sm text-slate-500">You have no outstanding invoices.</p>@endforelse
        </section>
        <section class="card p-6">
            <div class="flex items-center justify-between"><h2 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Recent receipts</h2><a href="{{ route('member.invoices.index') }}" class="link text-sm">All</a></div>
            @forelse ($receipts as $r)
                <a href="{{ route('member.receipts.show', $r) }}" class="mt-3 flex items-center justify-between rounded-lg border border-slate-200 p-3 hover:border-brand-300"><span class="font-mono text-sm">{{ $r->number }}</span><span class="text-sm">{{ money($r->amount_minor, $r->currency) }} · {{ local_date($r->issued_at) }}</span></a>
            @empty<p class="mt-3 text-sm text-slate-500">No receipts yet.</p>@endforelse
        </section>
    </div>

    @if ($memberContent !== null)
        <section class="card mt-6 p-6">
            <h2 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">Members' corner</h2>
            @forelse ($memberContent as $item)
                <a href="{{ $item['url'] }}" class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-slate-200 p-3 hover:border-brand-300">
                    <span><span class="mr-2 rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $item['type'] }}</span><span class="font-medium text-slate-900">{{ $item['title'] }}</span></span>
                    <span class="shrink-0 text-xs text-slate-500">{{ $item['date'] ? local_date($item['date']) : '' }}</span>
                </a>
            @empty<p class="mt-3 text-sm text-slate-500">Member-only news, events and resources will appear here.</p>@endforelse
        </section>
    @endif

    @if ($notifications->isNotEmpty())
        <section class="card mt-6 p-6">
            <div class="flex items-center justify-between"><h2 class="text-sm font-semibold tracking-wide text-slate-500 uppercase">New messages</h2><a href="{{ route('member.notifications') }}" class="link text-sm">View all</a></div>
            <ul class="mt-3 divide-y divide-slate-100">@foreach ($notifications as $n)<li class="py-3"><p class="font-medium text-slate-900">{{ $n->data['subject'] ?? 'Notification' }}</p><p class="text-xs text-slate-500">{{ local_date($n->created_at, 'j M Y H:i') }}</p></li>@endforeach</ul>
        </section>
    @endif
</x-layouts.member>
