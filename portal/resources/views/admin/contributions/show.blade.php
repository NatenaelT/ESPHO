<x-layouts.admin :title="$item->typeLabel().': review'">
    <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
        <div class="card p-6">
            <p class="text-xs font-bold tracking-wide text-leaf-700 uppercase">{{ $item->typeLabel() }} {!! status_badge($item->status) !!}</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900">{{ $item->title }}</h2>
            <p class="mt-1 text-sm text-slate-600">{{ $item->authors }}@if ($item->year) · {{ $item->year }}@endif @if ($item->venue) · <em>{{ $item->venue }}</em>@endif</p>
            @if ($item->abstract)<p class="mt-4 whitespace-pre-line text-slate-700">{{ $item->abstract }}</p>@endif
            <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-2">
                @foreach (['Keywords' => $item->keywords, 'DOI' => $item->doi, 'Link' => $item->url, 'Grant status' => \App\Models\Contribution::GRANT_STATUSES[$item->grant_status] ?? null, 'Grant role' => $item->grant_role, 'Amount' => $item->grant_amount ? $item->grant_currency.' '.number_format((float) $item->grant_amount) : null, 'Visibility' => $item->visibility === 'members' ? 'Members only' : 'Everyone'] as $k => $v)
                    @if ($v)<div><dt class="text-xs text-slate-500">{{ $k }}</dt><dd class="break-words font-medium">{{ $v }}</dd></div>@endif
                @endforeach
            </dl>
            @if ($item->file_key)<a href="{{ route('admin.contributions.file', $item) }}" class="btn-secondary mt-6"><x-icon name="download" class="h-4 w-4" />{{ $item->file_name }}</a>@endif
        </div>
        <div class="space-y-6">
            <div class="card p-5 text-sm">
                <p class="text-xs text-slate-500">Submitted by</p>
                <p class="font-semibold">{{ $item->user->profile?->full_name ?? $item->user->name }}</p>
                <p class="text-slate-500">{{ $item->user->email }}</p>
                @if ($item->submitted_at)<p class="mt-2 text-xs text-slate-500">Submitted {{ local_date($item->submitted_at, 'j M Y H:i') }}</p>@endif
                @if ($item->reviewer)<p class="text-xs text-slate-500">Last reviewed by {{ $item->reviewer->name }}, {{ local_date($item->reviewed_at) }}</p>@endif
            </div>
            <form method="POST" action="{{ route('admin.contributions.decide', $item) }}" class="card space-y-4 p-5" x-data="{ d: 'approve' }">
                @csrf
                <h3 class="font-bold text-slate-900">Decision</h3>
                @foreach (['approve' => ['Publish', 'circle-check'], 'changes' => ['Ask for changes', 'pencil'], 'reject' => ['Do not accept', 'x']] + ($item->status === 'approved' ? ['unpublish' => ['Unpublish', 'eye']] : []) as $k => [$l, $ic])
                    <label class="flex items-center gap-2 text-sm"><input type="radio" name="decision" value="{{ $k }}" x-model="d"> <x-icon :name="$ic" class="h-4 w-4" />{{ $l }}</label>
                @endforeach
                <x-select name="visibility" label="Visible to" :options="['public' => 'Everyone', 'members' => 'Members only']" :value="$item->visibility" />
                <x-field name="note" type="textarea" rows="3" label="Note to the member" help="Required when asking for changes or declining." />
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900">Check that nothing could identify a patient before publishing.</p>
                <button class="btn-primary w-full">Record decision</button>
            </form>
        </div>
    </div>
    @can('content.publish')
        <form method="POST" action="{{ route('admin.contributions.destroy', $contribution) }}" class="mt-6" data-confirm="Delete this submission and its file permanently?">@csrf @method('DELETE')<button class="btn-ghost text-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Delete submission</button></form>
    @endcan
</x-layouts.admin>
