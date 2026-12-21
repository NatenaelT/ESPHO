<x-layouts.admin title="Membership categories & fees">
    <div class="card overflow-x-auto"><table class="table"><thead><tr><th>Category</th><th>For</th><th>Slug</th><th>Current fee</th><th>Documents</th><th>Active</th><th></th></tr></thead><tbody class="divide-y divide-slate-100">
        @forelse ($categories as $c)<tr><td class="font-medium">{{ $c->name }}@if ($c->voting_rights)<span class="ml-1 rounded-full bg-brand-100 px-2 text-xs text-brand-800">voting</span>@endif</td><td>{{ config('society.member_types.'.$c->member_type.'.label') }}</td><td class="font-mono text-xs">{{ $c->slug }}</td>
            <td>{!! $c->current_fee ? e(money($c->current_fee->amount_minor)).' <span class="text-xs text-slate-500">/ '.($c->current_fee->billing_period === 'calendar' ? 'calendar year' : $c->current_fee->period_months.' mo').'</span>' : '<span class="text-rose-700">No fee in effect</span>' !!}</td>
            <td>{{ $c->requires_documents ? 'Required' : 'No' }}</td><td>{{ $c->is_active ? 'Yes' : 'No' }}</td><td class="text-right"><a class="btn-secondary btn-sm" href="{{ route('admin.categories.edit', $c) }}">Edit</a></td></tr>
        @empty<tr><td colspan="7" class="text-center text-slate-500">No categories yet.</td></tr>@endforelse
    </tbody></table></div>
    <form method="POST" action="{{ route('admin.categories.store') }}" class="card mt-6 grid gap-4 p-6 sm:grid-cols-2">
        @csrf
        <h2 class="font-semibold text-slate-900 sm:col-span-2">Add category</h2>
        <x-field name="name" label="Name" required /><x-field name="slug" label="Slug" required help="Lower-case, used in imports (e.g. full, associate)." />
        <x-select name="member_type" label="Who it's for" :options="collect(config('society.member_types'))->map(fn ($t) => $t['label'])->all()" value="individual" />
        <div class="sm:col-span-2"><x-field name="description" type="textarea" label="Short description" rows="2" /></div>
        <x-field name="sort_order" type="number" label="Sort order" value="0" />
        <div class="space-y-2"><x-checkbox name="requires_documents" label="Requires supporting documents" :checked="true" /><x-checkbox name="is_active" label="Open for applications" :checked="true" /></div>
        <div class="sm:col-span-2"><button class="btn-primary">Create category</button></div>
    </form>
</x-layouts.admin>
