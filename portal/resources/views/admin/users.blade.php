<x-layouts.admin title="Users & roles">
    <form method="GET" class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <x-field name="q" label="Search" :value="request('q')" />
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="staff" value="1" @checked(request('staff'))> Staff only</label>
        <button class="btn-primary">Filter</button>
    </form>
    <p class="mb-4 text-sm text-slate-600">{{ config('society.mfa_required') ? 'All staff roles require two-factor authentication. ' : '' }}Grant only the roles needed (finance approver should be held by someone other than the finance officer).</p>
    <div class="space-y-3">
        @foreach ($users as $u)
            <form method="POST" action="{{ route('admin.users.roles', $u) }}" class="card grid gap-4 p-4 lg:grid-cols-[260px_1fr_160px_auto] lg:items-center">
                @csrf @method('PUT')
                <div><a href="{{ route('admin.users.show', $u) }}" class="font-medium hover:text-brand-700">{{ $u->name }}</a><p class="text-xs text-slate-500">{{ $u->email }}@if (config('society.mfa_required') || $u->hasMfa()) · MFA {{ $u->hasMfa() ? 'on' : 'off' }}@endif</p></div>
                <fieldset class="flex flex-wrap gap-x-4 gap-y-1 text-sm"><legend class="sr-only">Roles</legend>
                    @foreach ($roles as $r)<label class="flex items-center gap-1.5"><input type="checkbox" name="roles[]" value="{{ $r->id }}" @checked($u->roles->contains($r)) class="h-4 w-4"> {{ $r->name }}</label>@endforeach</fieldset>
                <select name="account_state" class="input" aria-label="Account state">@foreach (['active', 'suspended', 'closed'] as $s)<option value="{{ $s }}" @selected($u->account_state === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                <span class="flex gap-1"><button class="btn-secondary btn-sm">Save</button><a href="{{ route('admin.users.show', $u) }}" class="btn-ghost btn-sm">View</a></span>
            </form>
        @endforeach
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.admin>
