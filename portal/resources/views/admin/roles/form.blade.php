@php($editing = $role->exists)
@php($mine = auth()->user()->isSuperAdmin() ? \App\Models\Role::allPermissions() : auth()->user()->permissions())
@php($checked = old('permissions', $role->permissions ?? []))
<x-layouts.admin :title="$editing ? 'Edit role: '.$role->name : 'New role'">
    <form method="POST" action="{{ $editing ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="space-y-6">
        @csrf @if ($editing) @method('PUT') @endif
        <section class="card grid gap-4 p-6 sm:grid-cols-2">
            <x-field name="name" label="Role name" :value="$role->name" required />
            <x-field name="description" label="What this role is for" :value="$role->description" />
            @if ($editing && $role->is_system)<p class="text-xs text-slate-500 sm:col-span-2">Built-in role. You can change its permissions, but it can't be deleted.</p>@endif
        </section>
        @error('permissions')<p class="rounded-lg bg-rose-50 p-3 text-sm text-rose-800">{{ $message }}</p>@enderror
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach (config('society.permissions') as $group => $perms)
                <fieldset class="card p-5">
                    <legend class="px-1 font-semibold text-slate-900">{{ $group }}</legend>
                    <div class="mt-2 space-y-2">
                        @foreach ($perms as $key => $label)
                            @php($allowed = in_array($key, $mine, true))
                            <label class="flex items-start gap-2 text-sm {{ $allowed ? '' : 'opacity-60' }}">
                                <input type="checkbox" name="permissions[]" value="{{ $key }}" class="mt-0.5 h-4 w-4" @checked(in_array($key, $checked, true)) @disabled(! $allowed)>
                                <span>{{ $label }} <span class="block text-xs text-slate-400">{{ $key }}{{ $allowed ? '' : ' · only someone who has this permission can grant it' }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
        <p class="text-sm text-slate-600">Tip: keep "Approve manual payments" and "Record transfers" in different roles, so one person can't both record and approve a payment.</p>
        <div class="flex gap-3"><button class="btn-primary">{{ $editing ? 'Save role' : 'Create role' }}</button><a href="{{ route('admin.roles.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
</x-layouts.admin>
