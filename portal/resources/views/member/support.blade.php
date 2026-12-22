<x-layouts.member title="Help & support">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><h1 class="text-2xl font-bold tracking-tight text-slate-900">Help &amp; support</h1><p class="mt-1 text-sm text-slate-600">Ask us anything. Most questions are answered in the <a class="link" href="{{ route('help.index') }}">help centre</a> in under a minute.</p></div>
        <a href="{{ route('help.index') }}" class="btn-secondary"><x-icon name="book-open" class="h-4 w-4" />Open the user manual</a>
    </div>
    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_1fr]">
        <form method="POST" action="{{ route('member.support.send') }}" class="card space-y-5 p-6">
            @csrf
            <h2 class="font-semibold text-slate-900">New request</h2>
            <x-select name="topic" label="Topic" :options="\App\Models\ContactMessage::TOPICS" placeholder="Choose a topic" />
            <x-field name="subject" label="Subject" required />
            <x-field name="message" type="textarea" label="How can we help?" rows="6" required help="Do not include patient information." />
            <button class="btn-primary"><x-icon name="send" class="h-4 w-4" />Send request</button>
        </form>
        <section>
            <h2 class="font-semibold text-slate-900">Your requests</h2>
            @if ($tickets->isEmpty())
                <x-empty class="mt-3" title="No requests yet">Requests you send will appear here with our replies.</x-empty>
            @else
                <ul class="card mt-3 divide-y divide-slate-100">
                    @foreach ($tickets as $t)
                        <li><a href="{{ route('member.support.show', $t) }}" class="flex items-center gap-3 p-4 hover:bg-slate-50">
                            <span class="min-w-0 flex-1"><span class="block truncate font-medium text-slate-900">{{ $t->subject }}</span><span class="text-xs text-slate-500">{{ $t->reference ?? '#'.$t->id }} · {{ local_date($t->created_at) }} · {{ $t->replies_count }} {{ Str::plural('reply', $t->replies_count) }}</span></span>
                            {!! status_badge($t->status) !!}</a></li>
                    @endforeach
                </ul>
                <div class="mt-3">{{ $tickets->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts.member>
