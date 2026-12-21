<x-layouts.member title="Privacy">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Your privacy</h1>
    <p class="mt-1 text-sm text-slate-600">Read our <a class="link" href="{{ route('page', 'privacy') }}">privacy notice</a>. {{ \App\Models\Setting::get('privacy.retention_notice') }}</p>
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card p-6">
            <h2 class="text-lg font-semibold text-slate-900">Download your data</h2>
            <p class="mt-1 text-sm text-slate-600">Get a copy of the personal information we hold about you, in JSON format.</p>
            <a href="{{ route('member.privacy.export') }}" class="btn-secondary mt-4">Download my data</a>
        </section>
        <section class="card p-6">
            <h2 class="text-lg font-semibold text-slate-900">Make a request</h2>
            <form method="POST" action="{{ route('member.privacy.request') }}" class="mt-3 space-y-4">
                @csrf
                <x-select name="type" label="Request type" :options="['correction' => 'Correct my information', 'deletion' => 'Delete my information', 'access' => 'Other access request']" required />
                <x-field name="details" type="textarea" label="Details" required help="Financial and audit records are kept for the period required by society policy and applicable law." />
                <button class="btn-primary">Submit request</button>
            </form>
        </section>
    </div>
    @if ($requests->isNotEmpty())
        <ul class="card mt-6 divide-y divide-slate-100">@foreach ($requests as $r)<li class="flex justify-between p-4 text-sm"><span>{{ $r->subject }}</span>{!! status_badge($r->status) !!}</li>@endforeach</ul>
    @endif
</x-layouts.member>
