<x-layouts.admin title="Knowledge-hub submissions">
    <nav class="flex flex-wrap gap-2">
        @foreach (['submitted' => 'To review', 'approved' => 'Published', 'changes_requested' => 'Changes requested', 'rejected' => 'Not accepted', 'draft' => 'Drafts', 'all' => 'All'] as $k => $l)
            <a href="{{ route('admin.contributions.index', ['status' => $k]) }}" class="btn-sm {{ $status === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $l }}@if ($k !== 'all' && ($counts[$k] ?? 0))<span class="rounded-full bg-black/10 px-1.5 text-[10px]">{{ $counts[$k] }}</span>@endif</a>
        @endforeach
    </nav>
    @if ($items->isEmpty())
        <x-empty class="mt-6" title="Nothing here" />
    @else
        <div class="card mt-6 overflow-x-auto">
            <table class="table">
                <thead><tr><th>Submission</th><th>Member</th><th>Status</th><th>Updated</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($items as $c)
                        <tr>
                            <td><span class="flex items-center gap-2"><x-icon :name="$c->typeIcon()" class="h-4 w-4 text-slate-500" /><span><span class="block font-semibold text-slate-900">{{ $c->title }}</span><span class="text-xs text-slate-500">{{ $c->typeLabel() }}</span></span></span></td>
                            <td>{{ $c->user->profile?->full_name ?? $c->user->name }}</td>
                            <td>{!! status_badge($c->status) !!}</td>
                            <td class="whitespace-nowrap">{{ local_date($c->updated_at) }}</td>
                            <td class="text-right"><a href="{{ route('admin.contributions.show', $c) }}" class="btn-secondary btn-sm">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $items->links() }}</div>
    @endif
</x-layouts.admin>
