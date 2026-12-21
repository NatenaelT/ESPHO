<x-layouts.admin :title="$category->name">
    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="card space-y-4 p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold text-slate-900">Category details</h2>
            <div class="grid gap-4 sm:grid-cols-2"><x-field name="name" label="Name" :value="$category->name" required /><x-field name="slug" label="Slug" :value="$category->slug" required /></div>
            <x-select name="member_type" label="Who it's for" :options="collect(config('society.member_types'))->map(fn ($t) => $t['label'])->all()" :value="$category->member_type" />
            <x-field name="description" type="textarea" label="Short description" :value="$category->description" rows="2" />
            <x-field name="eligibility" type="textarea" label="Eligibility (Markdown)" :value="$category->eligibility" />
            <x-field name="benefits" type="textarea" label="Benefits (Markdown)" :value="$category->benefits" />
            <x-field name="sort_order" type="number" label="Sort order" :value="$category->sort_order" />
            <x-checkbox name="requires_documents" label="Requires supporting documents" :checked="$category->requires_documents" />
            <x-checkbox name="voting_rights" label="Members in this category can vote and stand for office" :checked="$category->voting_rights" />
            <x-field name="verification_note" label="What we verify" :value="$category->verification_note" help="E.g. medical license, letter from programme director, organization registration certificate." />
            <x-field name="representatives" type="number" label="Named representatives (organizations only)" :value="$category->representatives" help="How many staff of the organization get member access." />
            <x-checkbox name="is_active" label="Open for applications" :checked="$category->is_active" />
            <button class="btn-primary">Save</button>
        </form>
        <div class="space-y-6">
            <section class="card p-6">
                <h2 class="font-semibold text-slate-900">Fee versions</h2>
                <p class="mt-1 text-xs text-slate-500">Fee versions cannot be edited. Invoices keep a snapshot of the version used.</p>
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @forelse ($fees as $f)
                        <li class="py-2"><div class="flex justify-between"><span class="font-semibold">{{ money($f->amount_minor, $f->currency) }}</span>@if ($current?->id === $f->id)<span class="rounded-full bg-emerald-100 px-2 text-xs text-emerald-800">In effect</span>@endif</div>
                            <p class="text-xs text-slate-500">{{ local_date($f->effective_from) }} → {{ $f->effective_to ? local_date($f->effective_to) : 'open' }} · {{ $f->billing_period === 'calendar' ? 'calendar year' : $f->period_months.' months' }} · late renewal: {{ str_replace('_', ' ', $f->late_renewal_policy) }} @if ($f->notes)· {{ $f->notes }}@endif</p></li>
                    @empty<li class="py-2 text-rose-700">No fee versions — members cannot be invoiced.</li>@endforelse
                </ul>
            </section>
            @can('fees.manage')
            <form method="POST" action="{{ route('admin.categories.fees.store', $category) }}" class="card grid gap-4 p-6 sm:grid-cols-2">
                @csrf
                <h2 class="font-semibold text-slate-900 sm:col-span-2">Schedule a new fee version</h2>
                <x-field name="amount" label="Amount (ETB)" inputmode="decimal" required help="Use 0 for no-fee categories." />
                <x-field name="effective_from" type="date" label="Effective from" required :value="now(config('society.timezone'))->toDateString()" />
                <x-select name="billing_period" label="Billing period" :options="['rolling' => 'Rolling (from activation)', 'calendar' => 'Fixed calendar year']" value="rolling" />
                <x-field name="period_months" type="number" label="Period length (months)" value="12" />
                <x-field name="grace_days" type="number" label="Grace period (days)" value="30" />
                <x-select name="late_renewal_policy" label="Late renewal starts" :options="['from_payment' => 'From payment date', 'from_prior_expiry' => 'From previous expiry (back-dated)']" value="from_payment" />
                <div class="sm:col-span-2"><x-field name="notes" label="Approval reference / notes" help="E.g. general assembly resolution number." /></div>
                <div class="sm:col-span-2"><button class="btn-primary">Add fee version</button></div>
            </form>
            @endcan
        </div>
    </div>
</x-layouts.admin>
