<x-layouts.public title="Membership verification" :noindex="true">
    <div class="container-page max-w-xl py-16">
        <div class="card p-8 text-center">
            @if ($membership && $membership->isActive())
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg></div>
                <h1 class="mt-4 text-2xl font-bold text-slate-900">Valid membership</h1>
                <dl class="mt-6 space-y-2 text-left text-sm">
                    <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">Name</dt><dd class="font-medium">{{ $membership->user->profile?->full_name }}</dd></div>
                    <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">Member no.</dt><dd class="font-mono">{{ $membership->user->profile?->member_no }}</dd></div>
                    <div class="flex justify-between border-b border-slate-100 pb-2"><dt class="text-slate-500">Category</dt><dd>{{ $membership->category->name }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Valid until</dt><dd>{{ local_date($membership->ends_on) }}</dd></div>
                </dl>
            @else
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-rose-100 text-rose-700"><svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M6 18L18 6"/></svg></div>
                <h1 class="mt-4 text-2xl font-bold text-slate-900">Not a current membership</h1>
                <p class="mt-2 text-sm text-slate-600">This verification code does not match an active membership.</p>
            @endif
            <p class="mt-6 text-xs text-slate-400">Checked {{ local_date(now(), 'j M Y H:i') }} EAT · {{ config('society.name') }}</p>
        </div>
    </div>
</x-layouts.public>
