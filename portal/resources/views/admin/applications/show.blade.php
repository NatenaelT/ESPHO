<x-layouts.admin :title="'Application #'.$application->id">
    @php($p = $application->profile_snapshot ?: ($application->user->profile?->toArray() ?? []))
    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <section class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div><p class="text-xl font-bold text-slate-900">{{ trim(($p['title'] ?? '').' '.($p['first_name'] ?? $application->user->name).' '.($p['middle_name'] ?? '').' '.($p['last_name'] ?? '')) }}</p><p class="text-sm text-slate-500">{{ $application->user->email }} · {{ $application->category->name }}</p></div>
                    {!! status_badge($application->state) !!}
                </div>
                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    @foreach (['phone' => 'Phone', 'region' => 'Region', 'city' => 'City', 'institution' => 'Institution', 'profession' => 'Profession', 'specialty' => 'Specialty', 'license_number' => 'License number'] as $k => $label)
                        <div><dt class="text-slate-500">{{ $label }}</dt><dd class="font-medium">{{ $p[$k] ?? '—' }}</dd></div>
                    @endforeach
                    <div><dt class="text-slate-500">Submitted</dt><dd class="font-medium">{{ local_date($application->submitted_on, 'j M Y H:i') }}</dd></div>
                </dl>
                @if ($application->statement)<div class="mt-6"><p class="text-sm text-slate-500">Statement</p><p class="mt-1 whitespace-pre-line text-sm">{{ $application->statement }}</p></div>@endif
            </section>
            <section class="card p-6">
                <h2 class="font-semibold text-slate-900">Documents</h2>
                @if ($application->documents->isEmpty())<p class="mt-2 text-sm text-slate-500">No documents.</p>@else
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($application->documents as $d)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                            <span>{{ config('society.document_types')[$d->document_type] ?? $d->document_type }} — {{ $d->original_name }} <span class="text-xs text-slate-400">scan: {{ $d->scan_state }}</span></span>
                            @can('documents.view')@if ($d->scan_state !== 'infected')<a class="btn-secondary btn-sm" href="{{ route('admin.documents.show', $d) }}" target="_blank" rel="noopener">View</a>@endif @endcan
                        </li>
                    @endforeach
                </ul>@endif
            </section>
            <section class="card p-6">
                <h2 class="font-semibold text-slate-900">History</h2>
                <ul class="mt-3 space-y-2 text-sm">@foreach ($history as $h)<li><span class="text-slate-500">{{ local_date($h->created_at, 'j M Y H:i') }}</span> · {{ str_replace(['application.', '_'], ['', ' '], $h->action) }} @if ($h->actor) by {{ $h->actor->name }}@endif @if (! empty($h->changes['reason']))— “{{ $h->changes['reason'] }}”@endif</li>@endforeach</ul>
            </section>
        </div>
        <aside class="space-y-6">
            @if (in_array($application->state, ['submitted', 'in_review']))
                <form method="POST" action="{{ route('admin.applications.decide', $application) }}" class="card space-y-4 p-6">
                    @csrf
                    <h2 class="font-semibold text-slate-900">Decision</h2>
                    <fieldset class="space-y-2 text-sm">
                        <legend class="sr-only">Decision</legend>
                        <label class="flex items-center gap-2"><input type="radio" name="decision" value="approve" required> Approve and issue invoice</label>
                        <label class="flex items-center gap-2"><input type="radio" name="decision" value="correction"> Request corrections</label>
                        <label class="flex items-center gap-2"><input type="radio" name="decision" value="reject"> Reject</label>
                    </fieldset>
                    <x-field name="reason" type="textarea" label="Reason / note to applicant" help="Required for corrections and rejections. The applicant will see this." />
                    <button class="btn-primary w-full">Record decision</button>
                </form>
            @else
                <div class="card p-6 text-sm">
                    <p class="font-semibold text-slate-900">Decided {{ local_date($application->decided_at, 'j M Y') }}</p>
                    @if ($application->decision_reason)<p class="mt-2">{{ $application->decision_reason }}</p>@endif
                    @if ($application->invoice)<p class="mt-2">Invoice {{ $application->invoice->number }} {!! status_badge($application->invoice->status) !!}</p>@endif
                </div>
            @endif
            @can('members.view')<a href="{{ route('admin.members.show', $application->user) }}" class="btn-secondary w-full">Member record</a>@endcan
            @can('members.manage')
                @unless ($application->invoice)
                    <form method="POST" action="{{ route('admin.applications.destroy', $application) }}" data-confirm="Delete this application and its uploaded documents permanently?">@csrf @method('DELETE')<button class="btn-ghost w-full text-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Delete application</button></form>
                @endunless
            @endcan
        </aside>
    </div>
</x-layouts.admin>
