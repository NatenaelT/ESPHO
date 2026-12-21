<x-layouts.member title="My research & contributions">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">My research & contributions</h1>
            <p class="mt-1 text-sm text-slate-600">Share your publications, research, grants and presentations with the society's knowledge hub.</p>
        </div>
        @if ($canContribute)<a href="{{ route('member.contributions.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />New submission</a>@endif
    </div>

    @unless ($canContribute)
        <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <p class="font-semibold">Submissions open once your membership is active.</p>
            <p class="mt-1">Complete your application and pay your dues, then come back here to share your work.</p>
            <a href="{{ route('member.application.edit') }}" class="btn-primary btn-sm mt-3">Go to my application</a>
        </div>
    @endunless

    @if ($canContribute)
        <h2 class="mt-8 text-sm font-semibold tracking-wide text-slate-500 uppercase">What would you like to share?</h2>
        <ul class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach (\App\Models\Contribution::TYPES as $key => [$label, $hint, $ic])
                <li><a href="{{ route('member.contributions.create', ['type' => $key]) }}" class="card flex h-full items-start gap-3 p-4 hover:border-brand-300 hover:shadow-md">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$ic" /></span>
                    <span><span class="block text-sm font-bold text-slate-900">{{ $label }}</span><span class="block text-xs text-slate-500">{{ $hint }}</span></span>
                </a></li>
            @endforeach
        </ul>
    @endif

    <h2 class="mt-10 text-lg font-bold text-slate-900">My submissions</h2>
    @if ($items->isEmpty())
        <x-empty class="mt-4" title="Nothing submitted yet">Your drafts and submissions will appear here.</x-empty>
    @else
        <ul class="card mt-4 divide-y divide-slate-100">
            @foreach ($items as $c)
                <li class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-slate-100 text-slate-600"><x-icon :name="$c->typeIcon()" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-slate-900">{{ $c->title }}</p>
                        <p class="text-xs text-slate-500">{{ $c->typeLabel() }} · updated {{ local_date($c->updated_at) }}</p>
                        @if ($c->status === 'changes_requested' && $c->review_note)<p class="mt-1 rounded-lg bg-orange-50 px-3 py-2 text-sm text-orange-900"><strong>Reviewer:</strong> {{ $c->review_note }}</p>@endif
                        @if ($c->status === 'rejected' && $c->review_note)<p class="mt-1 text-sm text-rose-700">{{ $c->review_note }}</p>@endif
                    </div>
                    <div class="flex flex-none items-center gap-2">
                        {!! status_badge($c->status === 'approved' ? 'published' : ($c->status === 'changes_requested' ? 'needs_correction' : $c->status)) !!}
                        @if ($c->status === 'approved')<a href="{{ route('knowledge.show', $c->slug) }}" class="btn-ghost btn-sm"><x-icon name="eye" class="h-4 w-4" />View</a>@endif
                        @if ($c->isEditable())<a href="{{ route('member.contributions.edit', $c) }}" class="btn-secondary btn-sm"><x-icon name="pencil" class="h-4 w-4" />Edit</a>@endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-layouts.member>
