<x-layouts.admin title="Communication templates">
    <p class="mb-4 text-sm text-slate-600">Placeholders in braces, e.g. {name}, {invoice_number}, {amount}, {reason}, {expiry_date}, are replaced when sent.</p>
    <div class="space-y-4">
        @foreach ($templates as $t)
            <details class="card p-5"><summary class="cursor-pointer font-semibold text-slate-900">{{ $t->name }} <span class="font-mono text-xs font-normal text-slate-400">{{ $t->key }}</span></summary>
                <form method="POST" action="{{ route('admin.templates.update', $t) }}" class="mt-4 space-y-3">@csrf @method('PUT')
                    <x-field name="subject" label="Subject" :value="$t->subject" required id="s{{ $t->id }}" />
                    <x-field name="body" type="textarea" label="Body" :value="$t->body" rows="5" required id="b{{ $t->id }}" />
                    <div class="flex flex-wrap gap-6"><x-checkbox name="send_email" label="Send email" :checked="$t->send_email" /><x-checkbox name="send_in_app" label="Show in member portal" :checked="$t->send_in_app" /></div>
                    <button class="btn-primary btn-sm">Save template</button>
                </form></details>
        @endforeach
    </div>
    <h2 class="mt-8 font-semibold text-slate-900">Recent delivery status</h2>
    <div class="card mt-3 overflow-x-auto"><table class="table"><thead><tr><th>Time</th><th>Template</th><th>Channel</th><th>State</th><th>Error</th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse ($deliveries as $d)<tr><td>{{ local_date($d->created_at, 'j M H:i') }}</td><td class="font-mono text-xs">{{ $d->template_key }}</td><td>{{ $d->channel }}</td><td>{!! status_badge($d->state === 'sent' ? 'verified' : 'failed') !!}</td><td class="text-xs">{{ $d->error }}</td></tr>
        @empty<tr><td colspan="5" class="text-slate-500">No deliveries yet.</td></tr>@endforelse
    </tbody></table></div>
</x-layouts.admin>
