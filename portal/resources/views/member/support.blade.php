<x-layouts.member title="Support">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Request support</h1>
    <form method="POST" action="{{ route('member.support.send') }}" class="card mt-6 space-y-5 p-6">
        @csrf
        <x-field name="subject" label="Subject" required />
        <x-field name="message" type="textarea" label="How can we help?" rows="6" required help="Do not include patient information." />
        <button class="btn-primary">Send request</button>
    </form>
    @if ($requests->isNotEmpty())
        <h2 class="mt-8 text-lg font-semibold text-slate-900">Your recent requests</h2>
        <ul class="card mt-3 divide-y divide-slate-100">@foreach ($requests as $r)<li class="flex items-center justify-between p-4 text-sm"><span>{{ $r->subject }}</span><span class="flex items-center gap-3">{!! status_badge($r->status) !!}<span class="text-slate-500">{{ local_date($r->created_at) }}</span></span></li>@endforeach</ul>
    @endif
</x-layouts.member>
