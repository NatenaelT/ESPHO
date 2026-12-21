<x-layouts.admin title="Roles & permissions">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-2xl text-sm text-slate-600">A role is a named set of permissions. Give people roles on <a href="{{ route('admin.users.index') }}" class="link">Users &amp; roles</a>.{{ config('society.mfa_required') ? ' Every staff role requires two-factor sign-in.' : '' }}</p>
        <a href="{{ route('admin.roles.create') }}" class="btn-primary">New role</a>
    </div>
    @error('role')<p class="mb-4 rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $message }}</p>@enderror
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $role)
            <section class="card flex flex-col p-5">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="font-semibold text-slate-900">{{ $role->name }}</h2>
                    <span class="shrink-0 rounded-full px-2 py-0.5 text-xs {{ $role->is_system ? 'bg-slate-100 text-slate-700' : 'bg-emerald-100 text-emerald-800' }}">{{ $role->is_system ? 'Built-in' : 'Custom' }}</span>
                </div>
                @if ($role->description)<p class="mt-1 text-sm text-slate-600">{{ $role->description }}</p>@endif
                <p class="mt-3 text-xs text-slate-500">{{ $role->users_count }} {{ Str::plural('person', $role->users_count) }} ·
                    {{ $role->isSuperAdmin() ? 'All permissions' : count($role->effectivePermissions()).' of '.count(\App\Models\Role::allPermissions()).' permissions' }}</p>
                <div class="mt-auto flex gap-2 pt-4">
                    @unless ($role->isSuperAdmin())
                        <a href="{{ route('admin.roles.edit', $role) }}" class="btn-secondary btn-sm">Edit permissions</a>
                    @endunless
                    @unless ($role->is_system)
                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Delete the role {{ $role->name }}?">@csrf @method('DELETE')<button class="btn-danger btn-sm">Delete</button></form>
                    @endunless
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.admin>
