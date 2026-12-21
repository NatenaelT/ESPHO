<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Create roles and choose their permissions. Guard rails:
 * - The super administrator role always has every permission and cannot be edited or deleted.
 * - Built-in roles can have their permissions changed but cannot be deleted.
 * - Only a super administrator may grant a permission they do not hold themselves.
 */
class RoleController extends Controller
{
    public function index()
    {
        return view('admin.roles.index', ['roles' => Role::withCount('users')->orderByDesc('is_system')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.roles.form', ['role' => new Role(['requires_mfa' => true, 'permissions' => ['admin.access']])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $slug = Str::slug($data['name'], '_');
        if ($slug === '' || Role::where('slug', $slug)->exists()) {
            return back()->withInput()->withErrors(['name' => 'A role with this name already exists.']);
        }
        $role = new Role(['slug' => $slug, 'name' => $data['name'], 'description' => $data['description'] ?? null, 'permissions' => $data['permissions'], 'requires_mfa' => true]);
        $role->forceFill(['is_system' => false])->save();
        AuditLogger::record('role.created', $role, ['permissions' => $role->permissions]);

        return redirect()->route('admin.roles.index')->with('success', 'Role "'.$role->name.'" created. Assign it to people on Users & roles.');
    }

    public function edit(Role $role)
    {
        abort_if($role->isSuperAdmin(), 403, 'The super administrator role always has every permission.');

        return view('admin.roles.form', ['role' => $role->loadCount('users')]);
    }

    public function update(Request $request, Role $role)
    {
        abort_if($role->isSuperAdmin(), 403);
        $data = $this->validated($request, $role);
        $before = $role->permissions ?? [];
        // Keep permissions this editor cannot grant exactly as they were.
        $locked = array_diff($before, $this->grantable($request));
        $permissions = array_values(array_unique(array_merge(array_intersect($data['permissions'], $this->grantable($request)), $locked)));

        if ($request->user()->roles->contains($role) && in_array('roles.manage', $before, true) && ! in_array('roles.manage', $permissions, true)
            && ! $request->user()->roles->where('id', '!=', $role->id)->contains(fn (Role $r) => $r->grants('roles.manage'))) {
            return back()->withInput()->withErrors(['permissions' => 'This would remove your own access to Roles. Ask another administrator to do it.']);
        }

        $role->update(['name' => $data['name'], 'description' => $data['description'] ?? null, 'permissions' => $permissions]);
        AuditLogger::record('role.updated', $role, ['permissions' => ['from' => $before, 'to' => $permissions]]);

        return redirect()->route('admin.roles.index')->with('success', 'Role "'.$role->name.'" saved.');
    }

    public function destroy(Request $request, Role $role)
    {
        if ($role->is_system) {
            return back()->withErrors(['role' => 'Built-in roles cannot be deleted. You can change their permissions instead.']);
        }
        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'Remove this role from everyone who has it before deleting it.']);
        }
        AuditLogger::record('role.deleted', $role, ['slug' => $role->slug, 'permissions' => $role->permissions]);
        $role->delete();

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted.');
    }

    /** @return list<string> */
    private function grantable(Request $request): array
    {
        return $request->user()->isSuperAdmin() ? Role::allPermissions() : $request->user()->permissions();
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:300'],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(Role::allPermissions())],
        ]);
        $data['permissions'] = array_values(array_unique($data['permissions'] ?? []));
        if (! $role) {
            $data['permissions'] = array_values(array_intersect($data['permissions'], $this->grantable($request)));
        }

        return $data;
    }
}
